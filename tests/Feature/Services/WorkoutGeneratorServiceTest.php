<?php

namespace Tests\Feature\Services;

use App\Data\WorkoutOptions;
use App\Enums\WorkoutStatus;
use App\Models\Equipment;
use App\Models\Exercise;
use App\Models\Workout;
use App\Services\WorkoutGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkoutGeneratorServiceTest extends TestCase
{
    use RefreshDatabase;

    private WorkoutGeneratorService $generator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->generator = app(WorkoutGeneratorService::class);
    }

    public function test_seeder_provides_enough_exercises_for_all_categories_and_equipment(): void
    {
        $this->assertGreaterThanOrEqual(40, Exercise::count());

        foreach (['warmup', 'karate_tech', 'strength', 'cardio', 'stretching'] as $category) {
            $this->assertGreaterThan(3, Exercise::where('category', $category)->count(), $category);
        }
        foreach (Equipment::toggleable()->get() as $equipment) {
            $this->assertGreaterThan(0, $equipment->exercises()->count(), $equipment->slug);
        }
        $this->assertDatabaseHas('exercises', ['slug' => 'oi-zuki']);
        $this->assertDatabaseHas('exercises', ['slug' => 'mae-geri']);
        $this->assertDatabaseHas('exercises', ['slug' => 'gedan-barai']);
        $this->assertDatabaseHas('exercises', ['slug' => 'kiba-dachi']);
    }

    public function test_rotation_starts_with_a_and_cycles_through_b_and_c(): void
    {
        $user = $this->userWithEquipment();
        $this->assertSame('A', $this->generator->nextDayType($user));

        foreach (['A' => 'B', 'B' => 'C', 'C' => 'A'] as $done => $expected) {
            Workout::factory()->for($user)->completed()->create(['day_type' => $done, 'completed_at' => now()->addMinutes(count($user->workouts()->get()))]);
            $this->assertSame($expected, $this->generator->nextDayType($user->fresh()));
        }
    }

    public function test_ten_minute_workouts_do_not_advance_the_rotation(): void
    {
        $user = $this->userWithEquipment();
        Workout::factory()->for($user)->completed()->create(['day_type' => 'A', 'completed_at' => now()->subDay()]);
        Workout::factory()->for($user)->completed()->create(['day_type' => 'B', 'is_short' => true, 'completed_at' => now()]);

        $this->assertSame('B', $this->generator->nextDayType($user));
    }

    public function test_regular_workout_has_four_phases_and_realistic_length(): void
    {
        $user = $this->userWithEquipment();

        $workout = $this->generator->generate($user, new WorkoutOptions, seed: 42);

        $this->assertSame('A', $workout->day_type);
        $this->assertSame(WorkoutStatus::InProgress, $workout->status);
        $this->assertSame(28, $workout->planned_minutes);
        $this->assertCount(4, $workout->phases);

        $items = $workout->items()->with('exercise')->get();
        $this->assertSame([0, 1, 2, 3], $items->pluck('phase_index')->unique()->values()->all());

        $seconds = $items->sum(fn ($i) => $i->duration_seconds + $i->rest_seconds);
        $this->assertGreaterThanOrEqual(25 * 60, $seconds);
        $this->assertLessThanOrEqual(35 * 60, $seconds);

        // Phasen-Kategorien Tag A: Warm-up → Karate-Technik → Cardio → Dehnen
        $categories = $items->groupBy('phase_index')->map(fn ($g) => $g->pluck('exercise.category.value')->unique()->values()->all());
        $this->assertSame(['warmup'], $categories[0]);
        $this->assertSame(['karate_tech'], $categories[1]);
        $this->assertSame(['cardio'], $categories[2]);
        $this->assertSame(['stretching'], $categories[3]);

        // Am Karate-Tag kommt der Boxsack zum Einsatz
        $this->assertTrue($items->contains(fn ($i) => $i->exercise->equipment()->where('slug', 'boxsack')->exists()));
    }

    public function test_only_owned_equipment_is_used(): void
    {
        $user = $this->userWithEquipment(['hanteln']);

        foreach (['A', 'B', 'C'] as $day) {
            $workout = $this->generator->generate($user, new WorkoutOptions(dayType: $day), seed: 7);
            $used = $workout->items()->with('exercise.equipment')->get()
                ->flatMap(fn ($i) => $i->exercise->equipment->pluck('slug'))
                ->unique()->values()->all();

            $this->assertEmpty(array_diff($used, ['hanteln', Equipment::BODYWEIGHT]), "Tag {$day}: ".implode(',', $used));
        }
    }

    public function test_day_selection_restricts_equipment(): void
    {
        $user = $this->userWithEquipment();

        $plan = $this->generator->plan($user, new WorkoutOptions(dayType: 'B', equipment: ['fitnessbaender']));
        $this->assertSame(['fitnessbaender'], $plan->equipment->pluck('slug')->all());
        $this->assertFalse($plan->isRotationDay);

        $workout = $this->generator->generate($user, new WorkoutOptions(dayType: 'B', equipment: ['fitnessbaender']), seed: 3);
        $used = $workout->items()->with('exercise.equipment')->get()->flatMap(fn ($i) => $i->exercise->equipment->pluck('slug'))->unique();
        $this->assertNotContains('hanteln', $used);
        $this->assertNotContains('klimmzugstange', $used);
    }

    public function test_ten_minute_mode_creates_short_workout(): void
    {
        $user = $this->userWithEquipment();

        $plan = $this->generator->plan($user, new WorkoutOptions(short: true));
        $this->assertSame(10, $plan->minutes);
        $this->assertSame([2, 4, 3, 1], array_column($plan->phases, 'minutes'));

        $workout = $this->generator->generate($user, new WorkoutOptions(short: true), seed: 1);
        $this->assertTrue($workout->is_short);
        $this->assertSame(10, $workout->planned_minutes);

        $seconds = $workout->items->sum(fn ($i) => $i->duration_seconds + $i->rest_seconds);
        $this->assertGreaterThanOrEqual(8 * 60, $seconds);
        $this->assertLessThanOrEqual(11 * 60, $seconds);
    }

    public function test_low_check_in_makes_next_workout_gentle(): void
    {
        $user = $this->userWithEquipment();
        Workout::factory()->for($user)->completed(joint: 2, energy: 4)->create(['day_type' => 'C']);

        $this->assertTrue($this->generator->shouldBeGentle($user));

        foreach ([1, 2, 3] as $seed) {
            $workout = $this->generator->generate($user, new WorkoutOptions, seed: $seed);
            $this->assertSame('A', $workout->day_type);
            $this->assertTrue($workout->is_gentle);

            $items = $workout->items()->with('exercise')->get();
            $this->assertTrue($items->every(fn ($i) => $i->exercise->intensity <= 2), 'Keine fordernden Übungen');
            $this->assertTrue($items->every(fn ($i) => ! $i->exercise->is_impact), 'Keine Sprünge');
            $this->assertSame(30, $items->first()->rest_seconds);
        }
    }

    public function test_good_check_in_keeps_regular_plan(): void
    {
        $user = $this->userWithEquipment();
        Workout::factory()->for($user)->completed(joint: 4, energy: 5)->create();

        $this->assertFalse($this->generator->shouldBeGentle($user));
        $this->assertFalse($this->generator->generate($user, new WorkoutOptions, seed: 5)->is_gentle);
    }

    public function test_starting_a_new_workout_aborts_open_ones(): void
    {
        $user = $this->userWithEquipment();
        $first = $this->generator->generate($user, new WorkoutOptions, seed: 1);
        $this->generator->generate($user, new WorkoutOptions, seed: 2);

        $this->assertSame(WorkoutStatus::Aborted, $first->fresh()->status);
    }

    public function test_beginner_does_not_get_advanced_belt_exercises(): void
    {
        $user = $this->userWithEquipment();

        $workout = $this->generator->generate($user, new WorkoutOptions(dayType: 'B'), seed: 9);
        $levels = $workout->items()->with('exercise')->get()->pluck('exercise.belt_level')->filter(fn ($l) => $l !== null);

        $this->assertTrue($levels->every(fn ($l) => $l <= 1));
    }
}
