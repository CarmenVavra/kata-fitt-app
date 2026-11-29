<?php

namespace Tests\Feature\Services;

use App\Data\WorkoutOptions;
use App\Models\Exercise;
use App\Models\WorkoutItem;
use App\Services\WorkoutCompletionService;
use App\Services\WorkoutGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkoutFocusAndAlternativeTest extends TestCase
{
    use RefreshDatabase;

    private function generator(): WorkoutGeneratorService
    {
        return app(WorkoutGeneratorService::class);
    }

    private function regionHits(int $workoutId, string $region): int
    {
        return WorkoutItem::query()->where('workout_id', $workoutId)->with('exercise.bodyRegions')->get()
            ->filter(fn (WorkoutItem $i) => in_array($region, $i->exercise->regionSlugs(), true))
            ->count();
    }

    public function test_body_region_focus_prioritises_matching_exercises_and_keeps_four_phases(): void
    {
        $user = $this->userWithEquipment();

        $neutral = $this->generator()->generate($user, new WorkoutOptions(dayType: 'B'), seed: 11);
        $focused = $this->generator()->generate($user, new WorkoutOptions(dayType: 'B', regions: ['bauch-core']), seed: 11);

        $this->assertGreaterThan($this->regionHits($neutral->id, 'bauch-core'), $this->regionHits($focused->id, 'bauch-core'));
        $this->assertCount(4, $focused->phases);
        $this->assertSame([0, 1, 2, 3], $focused->items()->pluck('phase_index')->unique()->sort()->values()->all());
    }

    public function test_dashboard_offers_and_stores_region_focus(): void
    {
        $user = $this->userWithEquipment();

        $this->actingAs($user)->get('/heute')->assertOk()->assertSee('Körperbereich-Fokus');

        $this->actingAs($user)->patch('/heute/optionen', ['adjust' => 1, 'day_type' => 'B', 'equipment' => ['hanteln'], 'regions' => ['bauch-core']])
            ->assertRedirect('/heute');

        $this->actingAs($user)->get('/heute')->assertSee('Körperfokus:');

        $this->actingAs($user)->post('/training')->assertRedirect();
        $workout = $user->workouts()->latest('id')->firstOrFail();
        $this->assertGreaterThan(0, $this->regionHits($workout->id, 'bauch-core'));
    }

    public function test_alternative_swaps_to_a_new_exercise_for_the_same_region(): void
    {
        $user = $this->userWithEquipment();
        $workout = $this->generator()->generate($user, new WorkoutOptions(dayType: 'B'), seed: 5);
        /** @var WorkoutItem $item */
        $item = $workout->items()->with('exercise.bodyRegions')->get()->first(fn (WorkoutItem $i) => $i->phase_index === 2);
        $before = $item->exercise;
        $regions = $before->regionSlugs();
        $inWorkout = $workout->items()->pluck('exercise_id')->all();

        $response = $this->actingAs($user)
            ->postJson("/training/{$workout->id}/uebungen/{$item->id}/alternative")
            ->assertOk()
            ->assertJsonPath('data.id', $item->id);

        $after = Exercise::query()->with('bodyRegions')->findOrFail($item->fresh()?->exercise_id);
        $this->assertNotSame($before->id, $after->id);
        $this->assertNotContains($after->id, $inWorkout, 'Alternative darf nicht schon in der Einheit sein');
        $this->assertNotEmpty(array_intersect($regions, $after->regionSlugs()));
        $this->assertTrue($after->isPossibleWith([...$workout->equipment, 'koerpergewicht']));
        $response->assertJsonPath('data.name', $after->name);
    }

    public function test_alternative_respects_gentle_follow_up(): void
    {
        $user = $this->userWithEquipment();
        $completion = app(WorkoutCompletionService::class);
        $first = $this->generator()->generate($user, new WorkoutOptions, seed: 1);
        $completion->complete($first, 1500);
        $completion->checkIn($first, 1, 2);

        $gentle = $this->generator()->generate($user->fresh(), new WorkoutOptions(dayType: 'A'), seed: 2);
        $this->assertTrue($gentle->is_gentle);

        foreach ($gentle->items()->get() as $item) {
            $swapped = $this->generator()->swapForAlternative($item, $user->fresh());
            if ($swapped !== null) {
                $this->assertLessThanOrEqual(2, $swapped->exercise->intensity);
                $this->assertFalse($swapped->exercise->is_impact);
            }
        }
    }

    public function test_alternative_is_isolated_per_user_and_reports_when_exhausted(): void
    {
        $owner = $this->userWithEquipment();
        $intruder = $this->userWithEquipment();
        $workout = $this->generator()->generate($owner, new WorkoutOptions(dayType: 'C'), seed: 9);
        $item = $workout->items()->firstOrFail();

        $this->actingAs($intruder)->postJson("/training/{$workout->id}/uebungen/{$item->id}/alternative")->assertForbidden();

        // Immer weiter tauschen, bis keine Alternative mehr übrig ist → 422 mit Hinweis
        $status = 200;
        for ($i = 0; $i < 80 && $status === 200; $i++) {
            $status = $this->actingAs($owner)->postJson("/training/{$workout->id}/uebungen/{$item->id}/alternative")->status();
        }
        $this->assertSame(422, $status);
    }

    public function test_items_of_other_workouts_cannot_be_swapped(): void
    {
        $user = $this->userWithEquipment();
        $a = $this->generator()->generate($user, new WorkoutOptions(dayType: 'A'), seed: 1);
        $foreignItem = $a->items()->firstOrFail();
        $b = $this->generator()->generate($user, new WorkoutOptions(dayType: 'B'), seed: 1);

        $this->actingAs($user)->postJson("/training/{$b->id}/uebungen/{$foreignItem->id}/alternative")->assertNotFound();
    }
}
