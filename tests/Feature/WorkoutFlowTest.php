<?php

namespace Tests\Feature;

use App\Enums\WorkoutStatus;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkoutFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_todays_rotation_plan(): void
    {
        $user = $this->userWithEquipment(attributes: ['first_name' => 'Petra']);

        $this->actingAs($user)->get('/heute')
            ->assertOk()
            ->assertSee('Hallo Petra')
            ->assertSee('Tag A')
            ->assertSee('Karate &amp; Boxsack', false)
            ->assertSee('Heutiges Training starten')
            ->assertSee('Heute nur 10 Minuten')
            ->assertSee('Geräte &amp; Fokus anpassen', false)
            ->assertSee('28');
    }

    public function test_ten_minute_mode_can_be_toggled(): void
    {
        $user = $this->userWithEquipment();

        $this->actingAs($user)->patch('/heute/optionen', ['short' => 1])->assertRedirect('/heute');
        $this->actingAs($user)->get('/heute')
            ->assertSee('10-Minuten-Modus aktiv')
            ->assertSee('Mini-Einheit: kurz, aber die Serie lebt weiter');

        $this->actingAs($user)->patch('/heute/optionen', ['short' => 0]);
        $this->actingAs($user)->get('/heute')->assertSee('Heute nur 10 Minuten');
    }

    public function test_focus_and_equipment_can_be_adjusted_and_reset(): void
    {
        $user = $this->userWithEquipment();

        $this->actingAs($user)->patch('/heute/optionen', ['adjust' => 1, 'day_type' => 'B', 'equipment' => ['hanteln']])
            ->assertSessionHasNoErrors();

        $this->actingAs($user)->get('/heute')
            ->assertSee('Tag B')
            ->assertSee('Heute selbst gewählt');

        $this->actingAs($user)->post('/training')->assertRedirect();
        $workout = $user->workouts()->latest('id')->firstOrFail();
        $this->assertSame('B', $workout->day_type);
        $this->assertSame(['hanteln'], $workout->equipment);

        $this->actingAs($user)->patch('/heute/optionen', ['reset' => 1]);
        $this->actingAs($user)->get('/heute')->assertSee('Kein Nachdenken nötig');
    }

    public function test_full_workout_flow_start_play_complete_check_in(): void
    {
        $user = $this->userWithEquipment(attributes: ['first_name' => 'Petra']);

        $response = $this->actingAs($user)->post('/training');
        $workout = $user->workouts()->firstOrFail();
        $response->assertRedirect(route('workouts.show', $workout));

        $this->actingAs($user)->get(route('workouts.show', $workout))
            ->assertOk()
            ->assertSee('workoutPlayer', false)
            ->assertSee('Training beenden')
            ->assertSee('Auf diese 3 Dinge achten');

        $this->actingAs($user)->post(route('workouts.complete', $workout), ['duration_seconds' => 1680])
            ->assertRedirect(route('workouts.done', $workout));

        $user->refresh(); // actingAs hält sonst das alte In-Memory-Objekt
        $this->actingAs($user)->get(route('workouts.done', $workout))
            ->assertOk()
            ->assertSee('Stark gemacht, Petra!')
            ->assertSee('+85')
            ->assertSee('Dojo-XP verdient')
            ->assertSee('Noch 415 XP bis zum Gelben Gürtel');

        $this->actingAs($user)->post(route('workouts.check-in', $workout), ['joint_rating' => 2, 'energy_rating' => 4])
            ->assertRedirect('/heute')
            ->assertSessionHas('status', 'Gespeichert. Die nächste Einheit wird etwas sanfter.');

        $this->assertSame(WorkoutStatus::Completed, $workout->fresh()->status);
        $this->assertSame(85, $user->fresh()->xp);
        $this->actingAs($user)->get('/heute')->assertSee('Tag B')->assertSee('Sanfter geplant');
    }

    public function test_check_in_requires_valid_ratings(): void
    {
        $user = $this->userWithEquipment();
        $workout = Workout::factory()->for($user)->completed()->create();

        $this->actingAs($user)->post(route('workouts.check-in', $workout), ['joint_rating' => 7])
            ->assertSessionHasErrors(['joint_rating', 'energy_rating']);
    }

    public function test_workout_can_be_aborted(): void
    {
        $user = $this->userWithEquipment();
        $this->actingAs($user)->post('/training');
        $workout = $user->workouts()->firstOrFail();

        $this->actingAs($user)->post(route('workouts.abort', $workout))->assertRedirect('/heute');

        $this->assertSame(WorkoutStatus::Aborted, $workout->fresh()->status);
        $this->assertSame(0, $user->fresh()->xp);
        $this->actingAs($user)->get(route('workouts.show', $workout))->assertRedirect('/heute');
    }

    public function test_workouts_are_isolated_per_user(): void
    {
        $owner = $this->userWithEquipment();
        $other = User::factory()->create();
        $this->actingAs($owner)->post('/training');
        $workout = $owner->workouts()->firstOrFail();

        $this->actingAs($other)->get(route('workouts.show', $workout))->assertForbidden();
        $this->actingAs($other)->post(route('workouts.complete', $workout), ['duration_seconds' => 10])->assertForbidden();
        $this->actingAs($other)->post(route('workouts.abort', $workout))->assertForbidden();
        $this->actingAs($other)->get(route('workouts.done', $workout))->assertForbidden();

        $this->assertSame(WorkoutStatus::InProgress, $workout->fresh()->status);
    }

    public function test_check_in_only_for_completed_workouts(): void
    {
        $user = $this->userWithEquipment();
        $workout = Workout::factory()->for($user)->create();

        $this->actingAs($user)->post(route('workouts.check-in', $workout), ['joint_rating' => 3, 'energy_rating' => 3])
            ->assertForbidden();
    }
}
