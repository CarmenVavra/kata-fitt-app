<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_shows_equipment_settings_and_legal_links(): void
    {
        $user = $this->userWithEquipment(['boxsack']);

        $this->actingAs($user)->get('/profil')
            ->assertOk()
            ->assertSee('Mein Equipment')
            ->assertSee('Klimmzugstange')
            ->assertSee('Sound &amp; Erinnerungen', false)
            ->assertSee('Impressum')
            ->assertSee('Datenschutzerklärung')
            ->assertSee('Abmelden');
    }

    public function test_equipment_can_be_toggled_via_json(): void
    {
        $user = $this->userWithEquipment(['boxsack']);
        $hanteln = $user->devices()->where('slug', 'hanteln')->firstOrFail();
        $boxsack = $user->devices()->where('slug', 'boxsack')->firstOrFail();

        $this->actingAs($user)->patchJson("/profil/geraete/{$hanteln->id}/aktiv", ['active' => true])
            ->assertOk()
            ->assertJsonPath('data.slug', 'hanteln')
            ->assertJsonPath('data.active', true);

        $this->actingAs($user)->patchJson("/profil/geraete/{$boxsack->id}/aktiv", ['active' => false])
            ->assertOk()
            ->assertJsonPath('data.active', false);

        $this->assertSame(['hanteln', 'koerpergewicht'], $user->equipment()->pluck('slug')->all());
    }

    public function test_bodyweight_cannot_be_toggled(): void
    {
        $user = $this->userWithEquipment();
        $bodyweight = $user->devices()->where('is_bodyweight', true)->firstOrFail();

        $this->actingAs($user)->patchJson("/profil/geraete/{$bodyweight->id}/aktiv", ['active' => false])->assertForbidden();
    }

    public function test_settings_are_saved_via_json(): void
    {
        $user = $this->userWithEquipment();

        $this->actingAs($user)->patchJson('/profil/einstellungen', [
            'theme' => 'light',
            'sound_gong' => false,
            'volume' => 3,
        ])->assertOk()->assertJsonPath('data.theme', 'light')->assertJsonPath('data.volume', 3);

        $user->refresh();
        $this->assertSame('light', $user->theme);
        $this->assertFalse($user->sound_gong);

        $this->actingAs($user)->patchJson('/profil/einstellungen', ['theme' => 'pink', 'volume' => 9])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['theme', 'volume']);
    }

    public function test_server_theme_is_rendered_without_flicker(): void
    {
        $user = $this->userWithEquipment(attributes: ['theme' => 'light']);

        $this->actingAs($user)->get('/heute')->assertSee('data-theme="light"', false);
    }

    public function test_account_data_can_be_updated(): void
    {
        $user = $this->userWithEquipment();

        $this->actingAs($user)->put('/profil/konto', [
            'first_name' => 'Petra',
            'last_name' => 'Sommer',
            'email' => 'petra.sommer@example.de',
        ])->assertRedirect('/profil')->assertSessionHasNoErrors();

        $this->assertSame('Sommer', $user->fresh()->last_name);
    }

    public function test_password_can_be_changed(): void
    {
        $user = $this->userWithEquipment();

        $this->actingAs($user)->put('/profil/passwort', [
            'current_password' => 'falsch',
            'password' => 'neuesPasswort1',
            'password_confirmation' => 'neuesPasswort1',
        ])->assertSessionHasErrorsIn('password', 'current_password');

        $this->actingAs($user)->put('/profil/passwort', [
            'current_password' => 'password',
            'password' => 'neuesPasswort1',
            'password_confirmation' => 'neuesPasswort1',
        ])->assertRedirect('/profil');

        $this->assertTrue(Hash::check('neuesPasswort1', $user->fresh()->password));
    }

    public function test_account_can_be_deleted_with_password(): void
    {
        $user = $this->userWithEquipment();

        $this->actingAs($user)->delete('/profil', ['password' => 'falsch'])
            ->assertSessionHasErrorsIn('deletion', 'password');
        $this->assertNotNull($user->fresh());

        $this->actingAs($user)->delete('/profil', ['password' => 'password'])->assertRedirect('/anmelden');

        $this->assertGuest();
        $this->assertNull(User::find($user->id));
        $this->assertDatabaseMissing('equipment', ['user_id' => $user->id]);
    }
}
