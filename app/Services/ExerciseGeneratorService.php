<?php

namespace App\Services;

use App\Models\BodyRegion;
use App\Models\Equipment;
use App\Models\Exercise;
use App\Models\User;
use App\Services\ExerciseGeneration\DuplicateExerciseException;
use App\Services\ExerciseGeneration\ExerciseDeduplicator;
use App\Services\ExerciseGeneration\ExerciseDraft;
use App\Services\ExerciseGeneration\ExerciseIdeaProvider;
use App\Services\ExerciseGeneration\GenerationRequest;
use App\Services\ExerciseGeneration\GenerationResult;
use App\Services\ExerciseGeneration\TemplateIdeaProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Generiert neue Übungen – für ein Gerät oder für Körperbereiche – und speichert
 * nur, was es noch nicht gibt. Nutzt den konfigurierten Ideen-Provider (z. B. KI)
 * und fällt bei Fehlern zuverlässig auf die lokalen Vorlagen zurück.
 */
class ExerciseGeneratorService
{
    public const MAX_COUNT = 12;

    /** Muskelgruppe (für die Phasen-Regeln) je primärem Körperbereich */
    private const MUSCLE_BY_REGION = [
        'bauch-core' => 'core',
        'ruecken-schultern' => 'pull',
        'brust-arme' => 'upper',
        'beine-huefte' => 'lower',
        'ganzkoerper' => 'full',
    ];

    public function __construct(
        private readonly ExerciseIdeaProvider $provider,
        private readonly TemplateIdeaProvider $fallback,
    ) {}

    /**
     * Übungen speziell für ein Gerät der Nutzerin.
     */
    public function generateForEquipment(User $user, Equipment $device, int $count = 5): GenerationResult
    {
        $request = new GenerationRequest($user, $device, [], [$device->slug], $this->clamp($count));

        return $this->run($request);
    }

    /**
     * Übungen für einen oder mehrere Körperbereiche (optional nur mit aktivem Equipment).
     *
     * @param  list<string>  $regions
     */
    public function generateForRegions(User $user, array $regions, int $count = 5, bool $onlyActiveEquipment = true): GenerationResult
    {
        $gear = $onlyActiveEquipment
            ? $user->equipment()->pluck('slug')->all()
            : Equipment::query()->system()->pluck('slug')->all();
        $gear = array_values(array_unique([...$gear, Equipment::BODYWEIGHT]));

        $request = new GenerationRequest($user, null, $regions, $gear, $this->clamp($count));

        return $this->run($request);
    }

    /**
     * Eigene Übung anlegen (Formular). Wirft bei Duplikaten.
     */
    public function createOwn(User $user, ExerciseDraft $draft): Exercise
    {
        $guard = ExerciseDeduplicator::for($user);
        $existing = $guard->duplicateOf($draft->name, $draft->gearSlug, $draft->primaryRegion());
        if ($existing !== null) {
            throw new DuplicateExerciseException($existing);
        }

        return $this->store($user, $draft, generated: false);
    }

    /**
     * Eigene Übung bearbeiten. Wirft, wenn sie dadurch eine andere doppelt.
     */
    public function updateOwn(Exercise $exercise, ExerciseDraft $draft): Exercise
    {
        /** @var User $user */
        $user = $exercise->user;
        $existing = ExerciseDeduplicator::for($user, ignoreId: $exercise->id)
            ->duplicateOf($draft->name, $draft->gearSlug, $draft->primaryRegion());
        if ($existing !== null) {
            throw new DuplicateExerciseException($existing);
        }

        return DB::transaction(function () use ($exercise, $user, $draft): Exercise {
            $device = $this->deviceFor($user, $draft->gearSlug);
            $exercise->update([...$this->attributes($draft, $device), 'slug' => $exercise->slug]);
            $this->syncRelations($exercise, $draft, $device);

            return $exercise;
        });
    }

    private function run(GenerationRequest $request): GenerationResult
    {
        [$ideas, $providerName] = $this->ideas($request);

        $guard = ExerciseDeduplicator::for($request->user);
        $created = [];
        $skipped = 0;
        $seen = [];

        DB::transaction(function () use ($ideas, $request, $guard, &$created, &$skipped, &$seen): void {
            foreach ($ideas as $draft) {
                if (count($created) >= $request->count) {
                    break;
                }

                // Gleiche Idee doppelt vom Provider → nicht als Duplikat zählen
                $key = $draft->canonicalKey();
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                if ($guard->isDuplicate($draft)) {
                    $skipped++;

                    continue;
                }

                $exercise = $this->store($request->user, $draft, generated: true);
                $guard->remember($exercise, $draft->gearSlug, $draft->primaryRegion());
                $created[] = $exercise;
            }
        });

        return new GenerationResult($created, $skipped, $providerName);
    }

    /**
     * @return array{0: list<ExerciseDraft>, 1: string}
     */
    private function ideas(GenerationRequest $request): array
    {
        if (! $this->provider instanceof TemplateIdeaProvider) {
            try {
                $ideas = $this->provider->ideas($request);
                if ($ideas !== []) {
                    // Lokale Vorlagen ergänzen, falls der Provider zu wenig Neues liefert
                    return [[...$ideas, ...$this->fallback->ideas($request)], class_basename($this->provider)];
                }
            } catch (Throwable $e) {
                Log::warning('Übungs-Provider fehlgeschlagen, nutze lokale Vorlagen.', ['error' => $e->getMessage()]);
            }
        }

        return [$this->fallback->ideas($request), 'local'];
    }

    private function store(User $user, ExerciseDraft $draft, bool $generated): Exercise
    {
        return DB::transaction(function () use ($user, $draft, $generated): Exercise {
            $device = $this->deviceFor($user, $draft->gearSlug);

            $exercise = $user->exercises()->create([
                ...$this->attributes($draft, $device),
                'slug' => $this->uniqueSlug($draft->name, $user),
                'is_generated' => $generated,
            ]);
            $this->syncRelations($exercise, $draft, $device);

            return $exercise;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(ExerciseDraft $draft, ?Equipment $device): array
    {
        $primary = $draft->primaryRegion();

        return [
            'name' => $draft->name,
            'canonical_key' => $draft->canonicalKey(),
            'category' => $draft->category,
            'equipment_id' => $device?->id,
            'muscle_group' => $draft->category->value === 'stretching' ? 'mobility' : (self::MUSCLE_BY_REGION[$primary] ?? 'full'),
            'duration_seconds' => $draft->durationSeconds,
            'reps' => $draft->reps,
            'belt_level' => $draft->beltLevel,
            'difficulty_level' => $draft->difficulty,
            'intensity' => $draft->load->intensity(),
            'load_level' => $draft->load,
            'is_impact' => $draft->isImpact,
            'joint_stress' => $draft->joints,
            'focus' => $draft->focus,
            'steps' => $draft->steps,
            'tips' => $draft->tips,
        ];
    }

    private function syncRelations(Exercise $exercise, ExerciseDraft $draft, ?Equipment $device): void
    {
        $exercise->equipment()->sync($device !== null ? [$device->id] : []);

        $regionIds = BodyRegion::query()->whereIn('slug', $draft->regions)->pluck('id', 'slug');
        $weights = [70, 40, 25];
        $sync = [];
        foreach ($draft->regions as $i => $slug) {
            if (isset($regionIds[$slug])) {
                $sync[$regionIds[$slug]] = ['is_primary' => $i === 0, 'focus_weight' => $weights[$i] ?? 20];
            }
        }
        $exercise->bodyRegions()->sync($sync);
    }

    /**
     * Gerät der Nutzerin zum Slug (sonst Eintrag aus dem System-Katalog).
     */
    private function deviceFor(User $user, string $slug): ?Equipment
    {
        return $user->devices()->where('slug', $slug)->first()
            ?? Equipment::query()->system()->where('slug', $slug)->first();
    }

    private function uniqueSlug(string $name, User $user): string
    {
        $base = Str::limit(Str::slug($name), 80, '').'-u'.$user->id;
        $slug = $base;
        $i = 2;
        while (Exercise::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function clamp(int $count): int
    {
        return max(1, min(self::MAX_COUNT, $count));
    }
}
