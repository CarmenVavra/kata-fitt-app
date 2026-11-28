<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/anmelden')
            ->assertOk()
            ->assertSee('Willkommen zurück')
            ->assertSee('Angemeldet bleiben')
            ->assertSee('Passwort vergessen?');
    }

    public function test_root_redirects_guests_to_login(): void
    {
        $this->get('/')->assertRedirect('/anmelden');
    }

    public function test_users_can_authenticate(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/anmelden', ['email' => $user->email, 'password' => 'password', 'remember' => '1']);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('home'));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/anmelden', ['email' => $user->email, 'password' => 'falsch'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/anmelden', ['email' => $user->email, 'password' => 'falsch']);
        }

        $this->post('/anmelden', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/abmelden')->assertRedirect('/anmelden');

        $this->assertGuest();
    }

    public function test_guests_are_redirected_from_protected_pages(): void
    {
        foreach (['/heute', '/dojo', '/fortschritt', '/profil'] as $url) {
            $this->get($url)->assertRedirect('/anmelden');
        }
    }

    public function test_authenticated_users_are_redirected_away_from_login(): void
    {
        $this->actingAs(User::factory()->create())->get('/anmelden')->assertRedirect(route('home'));
    }
}
