<?php

namespace App\Services;

use App\Data\WorkoutOptions;
use App\Data\WorkoutPlan;
use App\Enums\WorkoutStatus;
use App\Models\Equipment;
use App\Models\Exercise;
use App\Models\User;
use App\Models\Workout;
use App\Support\Belts;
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
 * - berücksichtigt den letzten Gelenk-/Energie-Check (sanftere Einheit)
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

        $equipment = Equipment::query()
            ->whereIn('slug', $selected === [] ? [Equipment::BODYWEIGHT] : $selected)
            ->orderBy('sort_order')
            ->get();

        $shortMinutes = (array) config('katafit.short_mode.minutes');
        $phases = [];
        foreach ($config['phases'] as $i => $phase) {
            $phases[] = [
                'name' => (string) $phase['name'],
                'description' => (string) $phase['description'],
                'minutes' => $options->short ? (int) $shortMinutes[$i] : (int) $phase['minutes'],
            ];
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
            isGentle: $this->shouldBeGentle($user),
            isRotationDay: $day === $rotationDay,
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

        $rest = (int) config($plan->isGentle ? 'katafit.rest_seconds_gentle' : 'katafit.rest_seconds');
        $maxBelt = Belts::levelForXp($user->xp) + 1;

        /** @var Collection<int, Exercise> $pool */
        $pool = Exercise::query()->with('equipment')->get()
            ->filter(fn (Exercise $e): bool => $e->isPossibleWith($plan->availableSlugs)
                && ($e->belt_level === null || $e->belt_level <= $maxBelt))
            ->values();

        $items = [];
        $usedIds = [];

        foreach ($config['phases'] as $phaseIndex => $phaseConfig) {
            $seconds = $plan->phases[$phaseIndex]['minutes'] * 60;
            $count = max(1, (int) round($seconds / (int) config('katafit.target_block_seconds')));
            $duration = max(20, (int) (round(($seconds / $count - $rest) / 5) * 5));

            $chosen = $this->pickForPhase($pool, $phaseConfig, $plan, $config['equipment'], $count, $usedIds, $rng);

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
     * @param  list<int>  $usedIds
     * @return list<Exercise>
     */
    private function pickForPhase(
        Collection $pool,
        array $phase,
        WorkoutPlan $plan,
        array $dayEquipment,
        int $count,
        array $usedIds,
        Randomizer $rng,
    ): array {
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

        // Mischen, dann Tagesgeräte (z. B. Boxsack an Tag A) und Unbenutztes bevorzugen
        $shuffled = $rng->shuffleArray($candidates->all());
        usort($shuffled, function (Exercise $a, Exercise $b) use ($dayEquipment, $plan, $usedIds): int {
            return $this->score($a, $dayEquipment, $plan, $usedIds) <=> $this->score($b, $dayEquipment, $plan, $usedIds);
        });

        $picked = [];
        for ($i = 0; $i < $count; $i++) {
            $picked[] = $shuffled[$i % count($shuffled)];
        }

        return $picked;
    }

    /**
     * Niedriger = bevorzugt.
     *
     * @param  list<string>  $dayEquipment
     * @param  list<int>  $usedIds
     */
    private function score(Exercise $exercise, array $dayEquipment, WorkoutPlan $plan, array $usedIds): int
    {
        $score = in_array($exercise->id, $usedIds, true) ? 10 : 0;

        $usesDayGear = $exercise->equipment->contains(
            fn (Equipment $e): bool => in_array($e->slug, $plan->availableSlugs, true)
                && in_array($e->slug, $dayEquipment, true)
        );

        return $score + ($usesDayGear ? 0 : 1);
    }

    /**
     * @return array{title: string, subtitle: string, equipment: list<string>, phases: list<array<string, mixed>>}
     */
    private function dayConfig(string $day): array
    {
        return Plans::get($day);
    }
}
