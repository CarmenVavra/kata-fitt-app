<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function code(UserRole $role = UserRole::User): string
    {
        return app(InvitationService::class)->create(null, $role)->code;
    }

    public function test_registration_screen_shows_both_steps(): void
    {
        $this->get('/registrieren')
            ->assertOk()
            ->assertSee('Einladungscode')
            ->assertSee('Konto erstellen')
            ->assertSee('Was hast du zu Hause?')
            ->assertSee('Bauchmuskeltrainingsrad');
    }

    public function test_new_users_can_register_with_equipment(): void
    {
        $response = $this->post('/registrieren', [
            'code' => $this->code(),
            'fitness_level' => 5,
            'health_ack' => '1',
            'first_name' => 'Petra',
            'last_name' => 'Winter',
            'email' => 'Petra.Winter@Example.de',
            'password' => 'geheim1234',
            'password_confirmation' => 'geheim1234',
            'equipment' => ['boxsack', 'hanteln'],
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated();

        $user = User::where('email', 'petra.winter@example.de')->firstOrFail();
        $this->assertSame('Petra', $user->first_name);
        $this->assertEqualsCanonicalizing(['boxsack', 'hanteln', 'koerpergewicht'], $user->equipment()->pluck('slug')->all());
        // Standard-Equipment wird als eigene, bearbeitbare Geräte angelegt (inaktive inklusive)
        $this->assertSame(7, $user->devices()->count());
        $this->assertSame('dark', $user->theme);
        $this->assertSame(UserRole::User, $user->role);
    }

    public function test_equipment_can_be_skipped(): void
    {
        $this->post('/registrieren', [
            'code' => $this->code(),
            'fitness_level' => 5,
            'health_ack' => '1',
            'first_name' => 'Petra',
            'last_name' => 'Winter',
            'email' => 'petra@example.de',
            'password' => 'geheim1234',
            'password_confirmation' => 'geheim1234',
            'equipment' => ['boxsack'],
            'skip_equipment' => '1',
        ])->assertRedirect(route('home'));

        $this->assertSame(['koerpergewicht'], User::firstOrFail()->equipment()->pluck('slug')->all());
    }

    public function test_registration_validates_input(): void
    {
        User::factory()->create(['email' => 'vergeben@example.de']);

        $this->post('/registrieren', [
            'code' => $this->code(),
            'fitness_level' => 5,
            'health_ack' => '1',
            'first_name' => '',
            'last_name' => 'Winter',
            'email' => 'vergeben@example.de',
            'password' => 'kurz',
            'password_confirmation' => 'anders',
            'equipment' => ['koerpergewicht', 'gibtsnicht'],
        ])->assertSessionHasErrors(['first_name', 'email', 'password', 'equipment.0', 'equipment.1']);

        $this->assertGuest();
    }
}
