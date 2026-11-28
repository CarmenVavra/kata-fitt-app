<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_screen_can_be_rendered(): void
    {
        $this->get('/passwort-vergessen')->assertOk()->assertSee('Reset-Link senden');
    }

    public function test_reset_link_is_sent_and_confirmation_shown(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/passwort-vergessen', ['email' => $user->email])
            ->assertRedirect('/passwort-vergessen');

        Notification::assertSentTo($user, ResetPasswordNotification::class);
        $this->assertInstanceOf(ShouldQueue::class, new ResetPasswordNotification('x'));

        $this->get('/passwort-vergessen')
            ->assertSee('Link wurde gesendet')
            ->assertSee($user->email)
            ->assertSee('30 Minuten');
    }

    public function test_unknown_email_shows_same_confirmation(): void
    {
        Notification::fake();

        $this->post('/passwort-vergessen', ['email' => 'niemand@example.de'])
            ->assertRedirect('/passwort-vergessen')
            ->assertSessionHasNoErrors();

        Notification::assertNothingSent();
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/passwort-vergessen', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($user) {
            $this->get('/passwort-zuruecksetzen/'.$notification->token.'?email='.urlencode($user->email))
                ->assertOk()
                ->assertSee('Neues Passwort setzen');

            $this->post('/passwort-zuruecksetzen', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'neuesPasswort1',
                'password_confirmation' => 'neuesPasswort1',
            ])->assertRedirect('/anmelden')->assertSessionHasNoErrors();

            return true;
        });

        $this->assertTrue(Hash::check('neuesPasswort1', $user->fresh()->password));
    }

    public function test_invalid_token_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->post('/passwort-zuruecksetzen', [
            'token' => 'ungueltig',
            'email' => $user->email,
            'password' => 'neuesPasswort1',
            'password_confirmation' => 'neuesPasswort1',
        ])->assertSessionHasErrors('email');
    }
}
