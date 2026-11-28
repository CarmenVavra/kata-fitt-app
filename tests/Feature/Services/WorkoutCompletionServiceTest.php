<?php

namespace Tests\Feature\Services;

use App\Enums\WorkoutStatus;
use App\Models\Workout;
use App\Services\WorkoutCompletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WorkoutCompletionServiceTest extends TestCase
{
    use RefreshDatabase;

    private WorkoutCompletionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(WorkoutCompletionService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_completion_awards_xp_and_starts_streak(): void
    {
        $user = $this->userWithEquipment();
        $workout = Workout::factory()->for($user)->create();

        $this->service->complete($workout, 1500);

        $workout->refresh();
        $user->refresh();
        $this->assertSame(WorkoutStatus::Completed, $workout->status);
        $this->assertSame(85, $workout->xp_earned);
        $this->assertSame(1500, $workout->duration_seconds);
        $this->assertTrue($workout->streak_increased);
        $this->assertSame(85, $user->xp);
        $this->assertSame(1, $user->current_streak);
        $this->assertSame(1, $user->longest_streak);
        $this->assertTrue($user->last_workout_on->isToday());
    }

    public function test_short_workout_awards_less_xp(): void
    {
        $user = $this->userWithEquipment();
        $workout = Workout::factory()->for($user)->create(['is_short' => true]);

        $this->service->complete($workout, 600);

        $this->assertSame(40, $user->fresh()->xp);
    }

    public function test_completion_is_idempotent(): void
    {
        $user = $this->userWithEquipment();
        $workout = Workout::factory()->for($user)->create();

        $this->service->complete($workout, 100);
        $this->service->complete($workout->fresh(), 100);

        $this->assertSame(85, $user->fresh()->xp);
    }

    public function test_streak_continues_with_one_rest_day_and_breaks_after_two(): void
    {
        $user = $this->userWithEquipment();

        Carbon::setTestNow('2026-11-01 18:00');
        $this->service->complete(Workout::factory()->for($user)->create(), 100);

        Carbon::setTestNow('2026-11-02 18:00'); // nächster Tag
        $this->service->complete(Workout::factory()->for($user)->create(), 100);

        Carbon::setTestNow('2026-11-04 18:00'); // ein Ruhetag dazwischen
        $this->service->complete(Workout::factory()->for($user)->create(), 100);
        $this->assertSame(3, $user->fresh()->current_streak);

        Carbon::setTestNow('2026-11-04 19:00'); // gleicher Tag: zählt nicht doppelt
        $second = Workout::factory()->for($user)->create();
        $this->service->complete($second, 100);
        $this->assertSame(3, $user->fresh()->current_streak);
        $this->assertFalse($second->fresh()->streak_increased);

        Carbon::setTestNow('2026-11-07 18:00'); // zwei Ruhetage → neue Serie
        $this->service->complete(Workout::factory()->for($user)->create(), 100);
        $user->refresh();
        $this->assertSame(1, $user->current_streak);
        $this->assertSame(3, $user->longest_streak);
    }

    public function test_active_streak_expires_when_training_is_missed(): void
    {
        $user = $this->userWithEquipment();
        Carbon::setTestNow('2026-11-01 18:00');
        $this->service->complete(Workout::factory()->for($user)->create(), 100);

        Carbon::setTestNow('2026-11-03 10:00');
        $this->assertSame(1, $user->fresh()->activeStreak());

        Carbon::setTestNow('2026-11-04 10:00');
        $this->assertSame(0, $user->fresh()->activeStreak());
    }

    public function test_check_in_stores_ratings(): void
    {
        $user = $this->userWithEquipment();
        $workout = Workout::factory()->for($user)->completed()->create();

        $this->service->checkIn($workout, 2, 5);

        $this->assertSame(2, $workout->fresh()->joint_rating);
        $this->assertTrue($workout->fresh()->needsGentleFollowUp());
    }
}
