<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Exercise;
use App\Models\User;
use App\Services\ExerciseGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_accounts_get_their_own_copy_of_the_standard_equipment(): void
    {
        $user = $this->userWithEquipment(['boxsack']);

        $this->assertSame(
            ['boxsack', 'hanteln', 'fitnessbaender', 'bauchrad', 'vibrationsboard', 'klimmzugstange', Equipment::BODYWEIGHT],
            $user->devices()->pluck('slug')->all(),
        );
        $this->assertSame(['boxsack', Equipment::BODYWEIGHT], $user->equipment()->pluck('slug')->all());
        $this->assertNotNull($user->devices()->where('slug', 'vibrationsboard')->value('description'));
    }

    public function test_profile_lists_devices_with_management_actions(): void
    {
        $user = $this->userWithEquipment();

        $this->actingAs($user)->get('/profil')
            ->assertOk()
            ->assertSee('Gerät hinzufügen')
            ->assertSee('Klimmzugstange bearbeiten')
            ->assertSee('Immer dabei');
    }

    public function test_device_can_be_created(): void
    {
        $user = $this->userWithEquipment();

        $this->actingAs($user)->post('/profil/geraete', [
            'name' => 'Kettlebell 8 kg',
            'slug' => '',
            'description' => 'Mit beiden Händen greifen, Rücken gerade.',
            'is_active' => '1',
        ])->assertRedirect('/profil')->assertSessionHas('status');

        $device = $user->devices()->where('slug', 'kettlebell-8-kg')->firstOrFail();
        $this->assertSame('Kettlebell 8 kg', $device->name);
        $this->assertTrue($device->is_active);
        $this->assertContains('kettlebell-8-kg', $user->equipment()->pluck('slug')->all());
    }

    public function test_device_slug_must_be_unique_per_user_only(): void
    {
        $user = $this->userWithEquipment();
        $other = $this->userWithEquipment();

        $this->actingAs($user)->post('/profil/geraete', ['name' => 'Boxsack', 'slug' => 'boxsack', 'is_active' => '1'])
            ->assertSessionHasErrorsIn('device', 'slug');

        // Gleicher Slug bei einer anderen Nutzerin ist erlaubt
        $this->actingAs($user)->post('/profil/geraete', ['name' => 'Stepper', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->actingAs($other)->post('/profil/geraete', ['name' => 'Stepper', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(2, Equipment::query()->where('slug', 'stepper')->count());
    }

    public function test_device_can_be_edited_and_standard_slug_stays_fixed(): void
    {
        $user = $this->userWithEquipment();
        $board = $user->devices()->where('slug', 'vibrationsboard')->firstOrFail();

        $this->actingAs($user)->put("/profil/geraete/{$board->id}", [
            'name' => 'Vibrationsplatte',
            'slug' => 'anderer-slug',
            'description' => 'Nur Stufe 1 und 2.',
            'is_active' => '0',
        ])->assertRedirect('/profil');

        $board->refresh();
        $this->assertSame('Vibrationsplatte', $board->name);
        $this->assertSame('vibrationsboard', $board->slug);
        $this->assertSame('Nur Stufe 1 und 2.', $board->description);
        $this->assertFalse($board->is_active);
    }

    public function test_devices_are_isolated_per_user(): void
    {
        $owner = $this->userWithEquipment();
        $intruder = $this->userWithEquipment();
        $device = $owner->devices()->where('slug', 'boxsack')->firstOrFail();

        $this->actingAs($intruder)->put("/profil/geraete/{$device->id}", ['name' => 'Gehackt', 'is_active' => '1'])->assertForbidden();
        $this->actingAs($intruder)->delete("/profil/geraete/{$device->id}")->assertForbidden();
        $this->actingAs($intruder)->patchJson("/profil/geraete/{$device->id}/aktiv", ['active' => false])->assertForbidden();
        $this->actingAs($intruder)->post("/profil/geraete/{$device->id}/uebungen")->assertForbidden();

        $this->assertSame('Boxsack', $device->fresh()?->name);
    }

    public function test_bodyweight_cannot_be_edited_or_deleted(): void
    {
        $user = $this->userWithEquipment();
        $bodyweight = $user->devices()->where('is_bodyweight', true)->firstOrFail();

        $this->actingAs($user)->delete("/profil/geraete/{$bodyweight->id}")->assertForbidden();
        $this->actingAs($user)->put("/profil/geraete/{$bodyweight->id}", ['name' => 'x', 'is_active' => '0'])->assertForbidden();
    }

    public function test_deleting_a_device_archives_linked_own_exercises_but_keeps_the_catalog(): void
    {
        $user = $this->userWithEquipment();
        $device = $user->devices()->where('slug', 'hanteln')->firstOrFail();
        $result = app(ExerciseGeneratorService::class)->generateForEquipment($user, $device, 3);
        $this->assertSame(3, $result->createdCount());
        $catalogCount = Exercise::query()->whereNull('user_id')->count();

        $this->actingAs($user)->delete("/profil/geraete/{$device->id}")
            ->assertRedirect('/profil')
            ->assertSessionHas('status', fn (string $m) => str_contains($m, '3 eigene Übungen'));

        $this->assertNull($device->fresh());
        $this->assertSame(0, Exercise::query()->visibleTo($user)->whereNotNull('user_id')->count());
        $this->assertSame(3, Exercise::query()->where('user_id', $user->id)->whereNotNull('archived_at')->whereNull('equipment_id')->count());
        $this->assertDatabaseMissing('equipment_exercise', ['equipment_id' => $device->id]);
        $this->assertSame($catalogCount, Exercise::query()->whereNull('user_id')->count());

        // Ohne Hanteln keine Hantel-Übungen mehr in neuen Einheiten
        $this->assertNotContains('hanteln', $user->equipment()->pluck('slug')->all());
    }

    public function test_exercises_can_be_generated_for_a_device_from_the_profile(): void
    {
        $user = $this->userWithEquipment();
        $device = $user->devices()->where('slug', 'klimmzugstange')->firstOrFail();

        $this->actingAs($user)->post("/profil/geraete/{$device->id}/uebungen", ['count' => 2])
            ->assertRedirect('/profil')
            ->assertSessionHas('status', fn (string $m) => str_contains($m, '2 neue Übungen angelegt'));

        $this->assertSame(2, $user->exercises()->where('equipment_id', $device->id)->count());
    }

    public function test_other_users_device_changes_do_not_leak(): void
    {
        $a = $this->userWithEquipment();
        $b = User::factory()->create();

        $this->actingAs($a)->post('/profil/geraete', ['name' => 'Medizinball', 'is_active' => '1']);

        $this->flushSession();
        $this->assertSame(0, $b->devices()->count());
        $this->actingAs($b)->get('/profil')->assertDontSee('Medizinball');
    }
}
