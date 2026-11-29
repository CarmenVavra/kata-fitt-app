<?php

namespace App\Services;

use App\Data\WorkoutOptions;
use App\Data\WorkoutPlan;
use App\Enums\WorkoutStatus;
use App\Models\Equipment;
use App\Models\Exercise;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutItem;
use App\Support\Belts;
use App\Support\FitnessLevels;
use App\Support\Plans;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Erzeugt Einheiten nach der 3-Säulen-Rotation (A/B/C).
 *
 * - nutzt nur das aktive Equipment der Nutzerin (bzw. die Tagesauswahl)
 * - bestimmt den nächsten Rotationstag
 * - berücksichtigt den letzten Gelenk-/Energie-Check und den sanften Modus
 * - Schwierigkeit nach Fitness-Stufe bzw. Gürtel (das Höhere zählt), Beschwerden-Filter
 * - erzeugt reguläre (22–30 Min.) und 10-Minuten-Einheiten
 */
class WorkoutGeneratorService
{
    public const DAYS = ['A', 'B', 'C'];

    /**
     * Nächster Rotationstag: folgt auf die letzte reguläre (nicht 10-Minuten-)Einheit.
     */
    public function nextDayType(User $user): string
    {
        /** @var string|null $last */
        $last = $user->completedWorkouts()
            ->where('is_short', false)
            ->latest('completed_at')
            ->latest('id')
            ->value('day_type');

        if ($last === null) {
            return 'A';
        }

        $index = array_search($last, self::DAYS, true);

        return self::DAYS[((int) $index + 1) % count(self::DAYS)];
    }

    /**
     * Sanft, wenn der letzte Check-in bei Gelenken oder Energie ≤ Schwellwert lag.
     */
    public function shouldBeGentle(User $user): bool
    {
        $last = $user->completedWorkouts()->latest('completed_at')->latest('id')->first();

        return $last !== null && $last->needsGentleFollowUp();
    }

    public function plan(User $user, WorkoutOptions $options): WorkoutPlan
    {
        $rotationDay = $this->nextDayType($user);
        $day = $options->dayType ?? $rotationDay;
        $config = $this->dayConfig($day);

        $owned = $user->equipment()->pluck('slug')->all();
        $selected = $options->equipment !== null
            ? array_values(array_intersect($options->equipment, $owned))
            : array_values(array_intersect($config['equipment'], $owned));

        $available = array_values(array_unique([...$selected, Equipment::BODYWEIGHT]));

        $equipment = $user->devices()
            ->whereIn('slug', $selected === [] ? [Equipment::BODYWEIGHT] : $selected)
            ->get();

        $gentleReason = match (true) {
            $user->gentle_mode => 'mode',
            $this->shouldBeGentle($user) => 'checkin',
            default => null,
        };

        $shortMinutes = (array) config('katafit.short_mode.minutes');
        $phases = [];
        foreach ($config['phases'] as $i => $phase) {
            $phases[] = [
                'name' => (string) $phase['name'],
                'description' => (string) $phase['description'],
                'minutes' => $options->short ? (int) $shortMinutes[$i] : (int) $phase['minutes'],
            ];
        }

        // Sanft: 2 Min. längeres Aufwärmen, dafür kürzerer Hauptteil – Gesamtdauer bleibt gleich
        $extra = (int) config('katafit.gentle_extra_warmup_minutes', 2);
        if ($gentleReason !== null && ! $options->short && count($phases) > 1 && $phases[1]['minutes'] > $extra + 3) {
            $phases[0]['minutes'] += $extra;
            $phases[1]['minutes'] -= $extra;
        }

        return new WorkoutPlan(
            dayType: $day,
            title: (string) $config['title'],
            subtitle: $options->short ? (string) config('katafit.short_mode.subtitle') : (string) $config['subtitle'],
            minutes: array_sum(array_column($phases, 'minutes')),
            phases: $phases,
            equipment: $equipment,
            availableSlugs: $available,
            isShort: $options->short,
            isGentle: $gentleReason !== null,
            isRotationDay: $day === $rotationDay,
            regions: $options->regions,
            gentleReason: $gentleReason,
            maxDifficulty: $this->maxDifficulty($user, $gentleReason !== null),
        );
    }

    /**
     * Erstellt und speichert eine Einheit inkl. Übungsfolge.
     */
    public function generate(User $user, WorkoutOptions $options, ?int $seed = null): Workout
    {
        $plan = $this->plan($user, $options);
        $config = $this->dayConfig($plan->dayType);
        $rng = new Randomizer(new Mt19937($seed ?? random_int(1, PHP_INT_MAX)));

        $rest = FitnessLevels::restSeconds($user->fitness_level, $plan->isGentle);

        $pool = $this->pool($user, $plan->availableSlugs, $plan->maxDifficulty);
        $recentIds = $this->recentExerciseIds($user);

        $items = [];
        $usedIds = [];

        foreach ($config['phases'] as $phaseIndex => $phaseConfig) {
            $seconds = $plan->phases[$phaseIndex]['minutes'] * 60;
            $count = max(1, (int) round($seconds / (int) config('katafit.target_block_seconds')));

            $chosen = $this->pickForPhase($pool, $phaseConfig, $plan, $config['equipment'], $count, $usedIds, $recentIds, $rng);
            if ($chosen === []) {
                continue;
            }

            // Zeit der Phase auf die tatsächlich gewählten (einzigartigen) Übungen verteilen
            $duration = max(20, (int) (round(($seconds / count($chosen) - $rest) / 5) * 5));

            foreach ($chosen as $exercise) {
                $usedIds[] = $exercise->id;
                $items[] = [
                    'exercise_id' => $exercise->id,
                    'phase_index' => $phaseIndex,
                    'phase_name' => $plan->phases[$phaseIndex]['name'],
                    'duration_seconds' => $duration,
                    'rest_seconds' => $rest,
                ];
            }
        }

        if ($items !== []) {
            $items[array_key_last($items)]['rest_seconds'] = 0;
        }

        return DB::transaction(function () use ($user, $plan, $items): Workout {
            // Offene, nie beendete Einheiten aufräumen
            $user->workouts()
                ->where('status', WorkoutStatus::InProgress->value)
                ->update(['status' => WorkoutStatus::Aborted->value]);

            $workout = $user->workouts()->create([
                'day_type' => $plan->dayType,
                'is_short' => $plan->isShort,
                'is_gentle' => $plan->isGentle,
                'status' => WorkoutStatus::InProgress,
                'planned_minutes' => $plan->minutes,
                'phases' => $plan->phases,
                'equipment' => $plan->equipment->pluck('slug')->all(),
                'started_at' => now(),
            ]);

            foreach ($items as $position => $item) {
                $workout->items()->create([...$item, 'position' => $position + 1]);
            }

            return $workout;
        });
    }

    /**
     * Wählt die Übungen einer Phase. Lockert Filter schrittweise, falls zu wenige passen.
     *
     * @param  Collection<int, Exercise>  $pool
     * @param  array<string, mixed>  $phase
     * @param  list<string>  $dayEquipment
     * @param  list<int>  $usedIds  bereits in dieser Einheit gewählt (niemals doppelt)
     * @param  list<int>  $recentIds  in den letzten Einheiten genutzt (nachrangig)
     * @return list<Exercise>
     */
    private function pickForPhase(
        Collection $pool,
        array $phase,
        WorkoutPlan $plan,
        array $dayEquipment,
        int $count,
        array $usedIds,
        array $recentIds,
        Randomizer $rng,
    ): array {
        $pool = $pool->reject(fn (Exercise $e): bool => in_array($e->id, $usedIds, true));

        $categories = $plan->isGentle && isset($phase['gentle_categories'])
            ? $phase['gentle_categories']
            : $phase['categories'];

        $required = $phase['require_equipment'] ?? null;
        if ($required !== null && ! in_array($required, $plan->availableSlugs, true)) {
            $categories = $phase['fallback_categories'] ?? $categories;
            $required = null;
        }

        $maxIntensity = $phase['max_intensity'] ?? 3;
        if ($plan->isGentle) {
            $maxIntensity = min($maxIntensity, 2);
        }

        $base = $pool->filter(fn (Exercise $e): bool => in_array($e->category->value, $categories, true)
            && ($required === null || $e->equipment->contains('slug', $required)));

        // Stufen: strengster Filter zuerst, dann lockern
        $stages = [
            fn (Exercise $e): bool => $e->intensity <= $maxIntensity
                && ! ($plan->isGentle && $e->is_impact)
                && (! isset($phase['muscle_groups']) || in_array($e->muscle_group, $phase['muscle_groups'], true)),
            fn (Exercise $e): bool => $e->intensity <= $maxIntensity && ! ($plan->isGentle && $e->is_impact),
            fn (Exercise $e): bool => ! $e->is_impact || ! $plan->isGentle,
        ];

        $candidates = collect();
        foreach ($stages as $stage) {
            $candidates = $base->filter($stage)->values();
            if ($candidates->count() >= min($count, 2)) {
                break;
            }
        }

        if ($candidates->isEmpty()) {
            // Letzte Rückfallebene: sanftes Dehnen ohne Gerät geht immer
            $candidates = $pool->filter(fn (Exercise $e): bool => $e->category->value === 'stretching')->values();
        }

        if ($candidates->isEmpty()) {
            return [];
        }

        // Mischen, dann Körperbereich-Fokus, Tagesgeräte und Abwechslung bevorzugen
        $shuffled = $rng->shuffleArray($candidates->all());
        usort($shuffled, function (Exercise $a, Exercise $b) use ($dayEquipment, $plan, $recentIds): int {
            return $this->score($a, $dayEquipment, $plan, $recentIds) <=> $this->score($b, $dayEquipment, $plan, $recentIds);
        });

        // Keine Übung doppelt: lieber weniger, dafür längere Blöcke
        return array_slice($shuffled, 0, $count);
    }

    /**
     * Niedriger = bevorzugt.
     *
     * @param  list<string>  $dayEquipment
     * @param  list<int>  $recentIds
     */
    private function score(Exercise $exercise, array $dayEquipment, WorkoutPlan $plan, array $recentIds): int
    {
        $score = in_array($exercise->id, $recentIds, true) ? 2 : 0;

        if ($plan->regions !== []) {
            $regions = $exercise->regionSlugs();
            $score += match (true) {
                in_array($regions[0] ?? null, $plan->regions, true) => -4,
                array_intersect($regions, $plan->regions) !== [] => -2,
                default => 0,
            };
        }

        $usesDayGear = $exercise->equipment->contains(
            fn (Equipment $e): bool => in_array($e->slug, $plan->availableSlugs, true)
                && in_array($e->slug, $dayEquipment, true)
        );

        return $score + ($usesDayGear ? 0 : 1);
    }

    /**
     * Sucht eine nicht doppelte Alternative für denselben Körperbereich
     * (mit dem Equipment der Einheit) und tauscht sie ein.
     */
    public function swapForAlternative(WorkoutItem $item, User $user, bool $easier = false): ?WorkoutItem
    {
        $alternative = $this->alternativeFor($item, $user, $easier);
        if ($alternative === null) {
            return null;
        }

        $item->update([
            'exercise_id' => $alternative->id,
            'swapped_exercise_ids' => array_values(array_unique([...($item->swapped_exercise_ids ?? []), $item->exercise_id])),
        ]);
        $item->setRelation('exercise', $alternative);

        return $item;
    }

    /**
     * @param  bool  $easier  „Zu schwer“: nur leichtere Übungen (Schwierigkeit oder Intensität niedriger)
     */
    public function alternativeFor(WorkoutItem $item, User $user, bool $easier = false): ?Exercise
    {
        $item->loadMissing(['workout.items', 'exercise.bodyRegions']);
        $workout = $item->workout;
        $current = $item->exercise;

        $available = array_values(array_unique([...$workout->equipment, Equipment::BODYWEIGHT]));
        // Weder doppelt in der Einheit noch eine bereits weggetauschte Übung
        $inWorkout = [...$workout->items->pluck('exercise_id')->all(), ...($item->swapped_exercise_ids ?? [])];
        $region = $current->primaryRegion()?->slug;
        $regions = $current->regionSlugs();

        $candidates = $this->pool($user, $available, $this->maxDifficulty($user, $workout->is_gentle))
            ->reject(fn (Exercise $e): bool => in_array($e->id, $inWorkout, true))
            ->reject(fn (Exercise $e): bool => $workout->is_gentle && ($e->is_impact || $e->intensity > 2))
            ->filter(fn (Exercise $e): bool => $regions === [] || array_intersect($e->regionSlugs(), $regions) !== []);

        if ($easier) {
            $candidates = $candidates->filter(fn (Exercise $e): bool => $e->difficulty_level < $current->difficulty_level
                || ($e->difficulty_level === $current->difficulty_level && $e->intensity < $current->intensity));

            // Leichteste zuerst, bei Gleichstand gleiche Kategorie & Bereich
            return $candidates->sortBy(fn (Exercise $e): array => [
                $e->difficulty_level,
                $e->intensity,
                $e->category === $current->category ? 0 : 1,
                ($e->primaryRegion()?->slug === $region) ? 0 : 1,
                $e->name,
            ])->first();
        }

        // Bevorzugt: gleiche Kategorie & gleicher primärer Bereich, dann ähnliche Belastung
        return $candidates
            ->sortBy(fn (Exercise $e): array => [
                $e->category === $current->category ? 0 : 1,
                ($e->primaryRegion()?->slug === $region) ? 0 : 1,
                abs($e->intensity - $current->intensity),
                $e->name,
            ])
            ->first();
    }

    /**
     * Höchste erlaubte Schwierigkeit: Stufe oder Gürtel (das Höhere), im sanften Modus max. 2.
     */
    public function maxDifficulty(User $user, bool $gentle): int
    {
        return FitnessLevels::maxDifficulty($user->fitness_level, Belts::levelForXp($user->xp), $gentle);
    }

    /**
     * Alle für die Nutzerin sichtbaren, mit dem Equipment möglichen Übungen –
     * gefiltert nach Gürtel, freigeschalteter Schwierigkeit und zu schonenden Gelenken.
     *
     * @param  list<string>  $availableSlugs
     * @return Collection<int, Exercise>
     */
    private function pool(User $user, array $availableSlugs, int $maxDifficulty): Collection
    {
        $maxBelt = Belts::levelForXp($user->xp) + 1;
        $limits = $user->jointLimits();

        return Exercise::query()->visibleTo($user)->with(['equipment', 'bodyRegions'])->orderBy('id')->get()
            ->filter(fn (Exercise $e): bool => $e->isPossibleWith($availableSlugs)
                && ($e->belt_level === null || $e->belt_level <= $maxBelt)
                && $e->difficulty_level <= $maxDifficulty
                && ! $e->stressesAny($limits))
            ->values();
    }

    /**
     * Übungen der letzten Einheiten – werden für mehr Abwechslung nachrangig gewählt.
     *
     * @return list<int>
     */
    private function recentExerciseIds(User $user): array
    {
        $ids = $user->completedWorkouts()
            ->latest('completed_at')
            ->limit((int) config('katafit.rotation_lookback', 3))
            ->pluck('id');

        return WorkoutItem::query()->whereIn('workout_id', $ids)->distinct()->pluck('exercise_id')
            ->map(fn ($id): int => (int) $id)->values()->all();
    }

    /**
     * @return array{title: string, subtitle: string, equipment: list<string>, phases: list<array<string, mixed>>}
     */
    private function dayConfig(string $day): array
    {
        return Plans::get($day);
    }
}
