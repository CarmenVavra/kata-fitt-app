<?php

namespace Tests\Feature;

use App\Data\WorkoutOptions;
use App\Enums\UserRole;
use App\Models\Exercise;
use App\Models\User;
use App\Models\Workout;
use App\Services\ExerciseGeneratorService;
use App\Services\FitnessProfileService;
use App\Services\InvitationService;
use App\Services\WorkoutCompletionService;
use App\Services\WorkoutGeneratorService;
use App\Support\FitnessLevels;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class FitnessProfileTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return Collection<int, Exercise>
     */
    private function exercisesOf(Workout $workout): Collection
    {
        return $workout->items()->with('exercise')->get()->pluck('exercise');
    }

    /**
     * @return Collection<int, Exercise>
     */
    private function allDays(User $user, int $seed = 11): Collection
    {
        $generator = app(WorkoutGeneratorService::class);

        return collect(['A', 'B', 'C'])->flatMap(
            fn (string $day) => $this->exercisesOf($generator->generate($user->fresh() ?? $user, new WorkoutOptions(dayType: $day), seed: $seed))
        );
    }

    public function test_level_and_belt_unlock_difficulty_the_higher_one_wins(): void
    {
        $this->assertSame(2, FitnessLevels::maxDifficulty(1, 0, false));
        $this->assertSame(3, FitnessLevels::maxDifficulty(5, 0, false));
        $this->assertSame(4, FitnessLevels::maxDifficulty(8, 0, false));
        $this->assertSame(5, FitnessLevels::maxDifficulty(10, 0, false));
        // Gürtel schaltet frei: Gelb 3, Orange 4, Grün 5
        $this->assertSame(3, FitnessLevels::maxDifficulty(1, 1, false));
        $this->assertSame(4, FitnessLevels::maxDifficulty(1, 2, false));
        $this->assertSame(5, FitnessLevels::maxDifficulty(1, 3, false));
        // Sanfter Modus deckelt immer auf 2
        $this->assertSame(2, FitnessLevels::maxDifficulty(10, 6, true));
    }

    public function test_beginner_only_gets_easy_exercises_until_belts_unlock_more(): void
    {
        $user = $this->userWithEquipment(attributes: ['fitness_level' => 1]);

        $this->assertTrue($this->allDays($user)->every(fn (Exercise $e): bool => $e->difficulty_level <= 2));

        // Grüner Gürtel (2200 XP) schaltet alles frei
        $user->forceFill(['xp' => 2200])->save();
        $this->assertSame(5, app(WorkoutGeneratorService::class)->maxDifficulty($user, false));
    }

    public function test_sporty_level_unlocks_harder_exercises_right_away(): void
    {
        $user = $this->userWithEquipment(attributes: ['fitness_level' => 9]);
        $plan = app(WorkoutGeneratorService::class)->plan($user, new WorkoutOptions(dayType: 'B'));

        $this->assertSame(5, $plan->maxDifficulty);
        $this->assertSame(15, FitnessLevels::restSeconds(9, false));
        $this->assertSame(30, FitnessLevels::restSeconds(2, false));
    }

    public function test_gentle_mode_plans_easy_workouts_with_longer_warmup_and_rests(): void
    {
        $user = $this->userWithEquipment(attributes: ['fitness_level' => 10, 'gentle_mode' => true]);
        $generator = app(WorkoutGeneratorService::class);

        $normal = $generator->plan($this->userWithEquipment(attributes: ['fitness_level' => 10]), new WorkoutOptions(dayType: 'A'));
        $gentle = $generator->plan($user, new WorkoutOptions(dayType: 'A'));

        $this->assertSame('mode', $gentle->gentleReason);
        $this->assertSame($normal->minutes, $gentle->minutes);
        $this->assertSame($normal->phases[0]['minutes'] + 2, $gentle->phases[0]['minutes']);

        $exercises = $this->allDays($user);
        $this->assertTrue($exercises->every(fn (Exercise $e): bool => $e->difficulty_level <= 2 && $e->intensity <= 2 && ! $e->is_impact));

        $workout = $generator->generate($user, new WorkoutOptions(dayType: 'B'), seed: 3);
        $this->assertTrue($workout->is_gentle);
        $this->assertSame(30, $workout->items()->orderBy('position')->value('rest_seconds'));
    }

    public function test_joint_limits_exclude_exercises_that_stress_those_joints(): void
    {
        $this->assertTrue(Exercise::where('slug', 'kniebeuge-hanteln')->firstOrFail()->stressesAny(['knie']));

        $user = $this->userWithEquipment(attributes: ['fitness_level' => 10, 'joint_limits' => ['knie', 'schulter']]);

        foreach ([3, 7, 21] as $seed) {
            $exercises = $this->allDays($user, $seed);
            $this->assertNotEmpty($exercises);
            $this->assertTrue($exercises->every(fn (Exercise $e): bool => ! $e->stressesAny(['knie', 'schulter'])));
        }
    }

    public function test_too_hard_button_swaps_for_an_easier_exercise(): void
    {
        $user = $this->userWithEquipment(attributes: ['fitness_level' => 10]);
        $workout = app(WorkoutGeneratorService::class)->generate($user, new WorkoutOptions(dayType: 'B'), seed: 5);
        $item = $workout->items()->with('exercise')->get()->sortByDesc(fn ($i) => $i->exercise->difficulty_level)->firstOrFail();
        $before = $item->exercise;

        $this->actingAs($user)
            ->postJson("/training/{$workout->id}/uebungen/{$item->id}/alternative", ['easier' => true])
            ->assertOk();

        $after = $item->fresh()?->exercise;
        $this->assertNotNull($after);
        $this->assertTrue(
            $after->difficulty_level < $before->difficulty_level
            || ($after->difficulty_level === $before->difficulty_level && $after->intensity < $before->intensity)
        );
    }

    public function test_too_hard_reports_when_nothing_easier_exists(): void
    {
        $user = $this->userWithEquipment([], ['fitness_level' => 1]);
        $workout = app(WorkoutGeneratorService::class)->generate($user, new WorkoutOptions(dayType: 'C'), seed: 2);
        $item = $workout->items()->with('exercise')->get()
            ->first(fn ($i) => $i->exercise->difficulty_level === 1 && $i->exercise->intensity === 1);
        $this->assertNotNull($item);

        $this->actingAs($user)
            ->postJson("/training/{$workout->id}/uebungen/{$item->id}/alternative", ['easier' => true])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Für diesen Bereich gibt es gerade keine leichtere Übung. Überspringen ist völlig okay.');
    }

    public function test_registration_stores_fitness_profile_and_requires_health_notice(): void
    {
        $code = app(InvitationService::class)->create(null, UserRole::User)->code;
        $payload = [
            'code' => $code, 'first_name' => 'Anna', 'last_name' => 'Berger', 'email' => 'anna@example.de',
            'password' => 'geheim1234', 'password_confirmation' => 'geheim1234', 'skip_equipment' => '1',
            'fitness_level' => 3, 'gentle_mode' => '1', 'joint_limits' => ['knie', 'ruecken'],
        ];

        $this->post('/registrieren', $payload)->assertSessionHasErrors('health_ack');
        $this->post('/registrieren', [...$payload, 'health_ack' => '1', 'fitness_level' => 11, 'joint_limits' => ['nase']])
            ->assertSessionHasErrors(['fitness_level', 'joint_limits.0']);
        $this->assertSame(0, User::count());

        $this->post('/registrieren', [...$payload, 'health_ack' => '1'])->assertRedirect(route('home'));

        $user = User::firstOrFail();
        $this->assertSame(3, $user->fitness_level);
        $this->assertTrue($user->gentle_mode);
        $this->assertSame(['knie', 'ruecken'], $user->jointLimits());
        $this->assertNotNull($user->health_acknowledged_at);
        $this->assertNotNull($user->fitness_confirmed_at);
    }

    public function test_profile_saves_training_settings(): void
    {
        $user = $this->userWithEquipment();

        $this->actingAs($user)->get('/profil')->assertOk()->assertSee('Mein Training')->assertSee('Sanfter Modus');

        $this->actingAs($user)->put('/profil/training', ['fitness_level' => 8, 'gentle_mode' => '0', 'joint_limits' => ['handgelenk']])
            ->assertRedirect(route('profile').'#training-title');

        $user->refresh();
        $this->assertSame(8, $user->fitness_level);
        $this->assertFalse($user->gentle_mode);
        $this->assertSame(['handgelenk'], $user->jointLimits());
        $this->assertNotNull($user->fitness_level_changed_at);
        $this->assertNotNull($user->fitness_confirmed_at);

        $this->actingAs($user)->put('/profil/training', ['fitness_level' => 0])->assertSessionHasErrorsIn('training', 'fitness_level');
    }

    public function test_existing_accounts_are_asked_once_to_check_their_level(): void
    {
        $user = $this->userWithEquipment();
        $this->assertNull($user->fitness_confirmed_at);

        $this->actingAs($user)->get('/heute')->assertSee('Neu: Training nach deinem Fitness-Stand');

        $this->actingAs($user)->post('/heute/vorschlag', ['type' => 'confirm', 'action' => 'dismiss'])->assertRedirect(route('home'));
        $this->assertNotNull($user->fresh()?->fitness_confirmed_at);
        $this->actingAs($user)->get('/heute')->assertDontSee('Neu: Training nach deinem Fitness-Stand');
    }

    public function test_low_check_ins_suggest_gentle_mode(): void
    {
        $user = $this->userWithEquipment(attributes: ['fitness_confirmed_at' => now()]);
        $this->completeWithCheckIn($user, 2, 4);
        $this->assertNull(app(FitnessProfileService::class)->suggestionFor($user->fresh() ?? $user));

        $this->completeWithCheckIn($user, 4, 1);
        $this->actingAs($user)->get('/heute')->assertSee('Eine Weile sanfter trainieren?');

        $this->actingAs($user)->post('/heute/vorschlag', ['type' => 'gentle_on', 'action' => 'accept'])->assertRedirect(route('home'));
        $this->assertTrue($user->fresh()?->gentle_mode);
    }

    public function test_good_check_ins_suggest_next_level_and_never_change_it_automatically(): void
    {
        $user = $this->userWithEquipment(attributes: ['fitness_confirmed_at' => now(), 'fitness_level' => 4]);
        foreach (range(1, 4) as $i) {
            $this->completeWithCheckIn($user, 5, 4);
        }

        $this->assertSame(4, $user->fresh()?->fitness_level);
        $this->actingAs($user)->get('/heute')->assertSee('Auf Stufe 5 erhöhen');

        // Falscher Typ wird ignoriert
        $this->actingAs($user)->post('/heute/vorschlag', ['type' => 'gentle_off', 'action' => 'accept']);
        $this->assertSame(4, $user->fresh()?->fitness_level);

        $this->actingAs($user)->post('/heute/vorschlag', ['type' => 'level_up', 'action' => 'accept'])->assertRedirect(route('home'));
        $fresh = $user->fresh();
        $this->assertSame(5, $fresh?->fitness_level);
        $this->assertNull(app(FitnessProfileService::class)->suggestionFor($fresh ?? $user));
    }

    public function test_good_check_ins_in_gentle_mode_suggest_normal_mode_and_can_be_dismissed(): void
    {
        $user = $this->userWithEquipment(attributes: ['fitness_confirmed_at' => now(), 'gentle_mode' => true]);
        foreach (range(1, 4) as $i) {
            $this->completeWithCheckIn($user, 4, 5);
        }

        $this->actingAs($user)->get('/heute')->assertSee('Bereit für den normalen Modus?');
        $this->actingAs($user)->post('/heute/vorschlag', ['type' => 'gentle_off', 'action' => 'dismiss']);

        $this->assertTrue($user->fresh()?->gentle_mode);
        $this->actingAs($user)->get('/heute')->assertDontSee('Bereit für den normalen Modus?');
    }

    public function test_own_and_generated_exercises_carry_joint_stress(): void
    {
        $user = $this->userWithEquipment();

        $this->actingAs($user)->post('/dojo/uebungen', [
            'name' => 'Tiefer Reiterstand mit Armkreisen', 'category' => 'karate_tech', 'equipment_slug' => 'koerpergewicht',
            'region' => 'beine-huefte', 'regions' => [], 'joints' => ['knie', 'huefte'], 'difficulty_level' => 2,
            'load_level' => 'moderate', 'duration_seconds' => 40, 'reps' => '', 'focus' => 'Beine und Stand',
            'steps_text' => "Breit stellen.\nTief sinken.\nArme kreisen.", 'tips' => ['Knie nach außen', 'Rücken gerade', 'Ruhig atmen'],
        ])->assertSessionHasNoErrors();

        $own = $user->exercises()->firstOrFail();
        $this->assertSame(['knie', 'huefte'], $own->joint_stress);

        $this->actingAs($user)->get('/dojo')->assertSee('Belastet besonders');

        $device = $user->devices()->where('slug', 'hanteln')->firstOrFail();
        $generated = app(ExerciseGeneratorService::class)->generateForEquipment($user, $device, 6)->created;
        $squat = collect($generated)->first(fn (Exercise $e): bool => str_contains($e->name, 'Kniebeuge'));
        $this->assertNotNull($squat);
        $this->assertContains('knie', $squat->joint_stress ?? []);
    }

    private function completeWithCheckIn(User $user, int $joints, int $energy): void
    {
        $workout = app(WorkoutGeneratorService::class)->generate($user->fresh() ?? $user, new WorkoutOptions, seed: random_int(1, 999));
        $completion = app(WorkoutCompletionService::class);
        $completion->complete($workout, 1200);
        $completion->checkIn($workout->fresh() ?? $workout, $joints, $energy);
        $this->travel(1)->days();
    }
}
