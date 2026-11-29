<?php

namespace Tests\Feature;

use App\Data\WorkoutOptions;
use App\Models\Exercise;
use App\Services\ExerciseGeneratorService;
use App\Services\WorkoutCompletionService;
use App\Services\WorkoutGeneratorService;
use App\Support\CanonicalKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeduplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_canonical_key_ignores_case_umlauts_fillers_and_word_order(): void
    {
        $this->assertSame(
            CanonicalKey::make('Sanfte Kniebeugen mit dem Fitnessband'),
            CanonicalKey::make('kniebeuge (sanft) – Fitnessband'),
        );
        $this->assertSame(CanonicalKey::make('Schulterdrücken mit 3 kg Hanteln'), CanonicalKey::make('Hanteln: Schulterdruecken'));
        $this->assertNotSame(CanonicalKey::make('Kniebeuge mit Hanteln'), CanonicalKey::make('Kniebeuge mit Hanteln – im Zeitlupentempo'));
    }

    public function test_similarity_compares_only_the_differing_words(): void
    {
        $sim = fn (string $a, string $b): float => CanonicalKey::similarity(CanonicalKey::make($a), CanonicalKey::make($b));

        $this->assertGreaterThanOrEqual(85, $sim('Bizeps-Curls mit Hanteln', 'Bizepscurls mit 3 kg Hanteln'));
        $this->assertLessThan(85, $sim('Gesäß ausrollen mit der Faszienrolle', 'Waden ausrollen mit der Faszienrolle'));
        $this->assertLessThan(85, $sim('Oberschenkelvorderseite ausrollen', 'Oberschenkelrückseite ausrollen'));
    }

    public function test_seeded_catalog_has_no_duplicates(): void
    {
        $keys = Exercise::query()->whereNull('user_id')->pluck('canonical_key');

        $this->assertGreaterThanOrEqual(40, $keys->count());
        $this->assertSame($keys->count(), $keys->unique()->count());
    }

    public function test_generator_never_stores_duplicates_and_reports_skips(): void
    {
        $user = $this->userWithEquipment();
        $device = $user->devices()->where('slug', 'hanteln')->firstOrFail();
        $generator = app(ExerciseGeneratorService::class);

        // „Kniebeuge mit Hanteln“ & Co. gibt es schon im Katalog → werden übersprungen
        $first = $generator->generateForEquipment($user, $device, 6);
        $this->assertGreaterThan(0, $first->skippedDuplicates);
        $this->assertStringContainsString('Duplikat', $first->message());

        $second = $generator->generateForEquipment($user, $device, 6);
        $this->assertGreaterThanOrEqual(6, $second->skippedDuplicates);

        $firstNames = collect($first->created)->pluck('name');
        $this->assertEmpty($firstNames->intersect(collect($second->created)->pluck('name')));

        $keys = Exercise::query()->visibleTo($user)->pluck('canonical_key');
        $this->assertSame($keys->count(), $keys->unique()->count());
    }

    public function test_generation_until_exhausted_stays_duplicate_free(): void
    {
        $user = $this->userWithEquipment();
        $device = $user->devices()->where('slug', 'klimmzugstange')->firstOrFail();
        $generator = app(ExerciseGeneratorService::class);

        do {
            $result = $generator->generateForEquipment($user, $device, ExerciseGeneratorService::MAX_COUNT);
        } while ($result->createdCount() > 0);

        $this->assertStringContainsString('Keine neuen Übungen', $result->message());
        $keys = Exercise::query()->visibleTo($user)->pluck('canonical_key');
        $this->assertSame($keys->count(), $keys->unique()->count());
    }

    public function test_manual_duplicate_is_rejected(): void
    {
        $user = $this->userWithEquipment();

        $this->actingAs($user)->post('/dojo/uebungen', $this->exercisePayload(['name' => 'Kniebeugen mit Hanteln', 'equipment_slug' => 'hanteln']))
            ->assertSessionHasErrorsIn('exercise', 'name');

        $this->assertSame(0, $user->exercises()->count());
    }

    public function test_similar_name_with_same_gear_and_region_is_rejected(): void
    {
        $user = $this->userWithEquipment();

        // Katalog: „Bizepscurls mit 3 kg Hanteln“ (Brust & Arme)
        $this->actingAs($user)->post('/dojo/uebungen', $this->exercisePayload([
            'name' => 'Bizeps-Curls mit Hanteln', 'equipment_slug' => 'hanteln', 'region' => 'brust-arme',
        ]))->assertSessionHasErrorsIn('exercise', 'name');
    }

    public function test_workout_contains_no_duplicate_exercises(): void
    {
        $user = $this->userWithEquipment([]); // kleiner Pool: nur Körpergewicht
        $generator = app(WorkoutGeneratorService::class);

        foreach (['A', 'B', 'C'] as $day) {
            $workout = $generator->generate($user, new WorkoutOptions(dayType: $day), seed: 7);
            $ids = $workout->items()->pluck('exercise_id');

            $this->assertGreaterThan(0, $ids->count());
            $this->assertSame($ids->count(), $ids->unique()->count(), "Tag {$day} enthält doppelte Übungen");
        }
    }

    public function test_recent_workouts_are_rotated_for_variety(): void
    {
        $user = $this->userWithEquipment();
        $generator = app(WorkoutGeneratorService::class);
        $completion = app(WorkoutCompletionService::class);

        $first = $generator->generate($user, new WorkoutOptions(dayType: 'A'), seed: 3);
        $completion->complete($first, 1500);
        $firstIds = $first->items()->pluck('exercise_id');

        // Gleicher Zufalls-Seed – ohne Rotation wäre die Einheit identisch
        $second = $generator->generate($user->fresh(), new WorkoutOptions(dayType: 'A'), seed: 3);
        $secondIds = $second->items()->pluck('exercise_id');

        $this->assertLessThan($firstIds->count(), $firstIds->intersect($secondIds)->count());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function exercisePayload(array $overrides = []): array
    {
        return [
            'name' => 'Ruhige Armwelle',
            'category' => 'warmup',
            'equipment_slug' => 'koerpergewicht',
            'region' => 'ruecken-schultern',
            'regions' => ['brust-arme'],
            'difficulty_level' => 1,
            'load_level' => 'gentle',
            'duration_seconds' => 40,
            'reps' => '',
            'focus' => 'Schultern lockern',
            'steps_text' => "Aufrecht stehen.\nArme wellenförmig bewegen.\nLangsam ausklingen lassen.",
            'tips' => ['Schultern tief', 'Ruhig atmen', 'Locker bleiben'],
            ...$overrides,
        ];
    }
}
