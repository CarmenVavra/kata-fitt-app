<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Invitation;
use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function registration(string $code, array $overrides = []): array
    {
        return [
            'code' => $code,
            'fitness_level' => 5,
            'health_ack' => '1',
            'first_name' => 'Anna',
            'last_name' => 'Berger',
            'email' => 'anna@example.de',
            'password' => 'geheim1234',
            'password_confirmation' => 'geheim1234',
            'skip_equipment' => '1',
            ...$overrides,
        ];
    }

    private function invite(UserRole $role = UserRole::User, int $days = 14): Invitation
    {
        return app(InvitationService::class)->create(null, $role, 'Test', $days);
    }

    public function test_codes_are_readable_and_unique(): void
    {
        $codes = collect(range(1, 50))->map(fn () => $this->invite()->code);

        $this->assertSame(50, $codes->unique()->count());
        foreach ($codes as $code) {
            $this->assertMatchesRegularExpression('/^KATA-[ABCDEFGHJKMNPQRSTUVWXYZ2-9]{4}-[ABCDEFGHJKMNPQRSTUVWXYZ2-9]{4}$/', $code);
        }
    }

    public function test_code_input_is_normalized(): void
    {
        $code = $this->invite()->code;
        $bare = str_replace(['KATA-', '-'], '', $code);

        $this->assertSame($code, Invitation::normalize(mb_strtolower($code)));
        $this->assertSame($code, Invitation::normalize(' '.substr($bare, 0, 4).' '.substr($bare, 4).' '));
    }

    public function test_registration_without_code_is_rejected(): void
    {
        $this->post('/registrieren', $this->registration(''))->assertSessionHasErrors('code');
        $this->post('/registrieren', $this->registration('KATA-AAAA-BBBB'))->assertSessionHasErrors('code');

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_link_prefills_the_code(): void
    {
        $invitation = $this->invite();

        $this->get($invitation->registerUrl())->assertOk()->assertSee('value="'.$invitation->code.'"', false);
    }

    public function test_valid_code_registers_with_role_and_is_used_up(): void
    {
        $invitation = $this->invite(UserRole::Admin);

        $this->post('/registrieren', $this->registration(mb_strtolower($invitation->code)))->assertRedirect(route('home'));

        $user = User::where('email', 'anna@example.de')->firstOrFail();
        $this->assertSame(UserRole::Admin, $user->role);
        $invitation->refresh();
        $this->assertSame($user->id, $invitation->used_by);
        $this->assertNotNull($invitation->used_at);

        // Zweites Mal geht nicht
        auth()->logout();
        $this->post('/registrieren', $this->registration($invitation->code, ['email' => 'zweite@example.de']))
            ->assertSessionHasErrors('code');
        $this->assertSame(1, User::count());
    }

    public function test_role_cannot_be_chosen_by_the_registering_person(): void
    {
        $invitation = $this->invite(UserRole::User);

        $this->post('/registrieren', $this->registration($invitation->code, ['role' => 'admin']))->assertRedirect(route('home'));

        $this->assertSame(UserRole::User, User::firstOrFail()->role);
    }

    public function test_expired_and_revoked_codes_are_rejected(): void
    {
        $expired = $this->invite(days: 7);
        $revoked = $this->invite();
        app(InvitationService::class)->revoke($revoked);

        Carbon::setTestNow(now()->addDays(8));

        $this->post('/registrieren', $this->registration($expired->code))->assertSessionHasErrors('code');
        $this->post('/registrieren', $this->registration($revoked->code))->assertSessionHasErrors('code');
        $this->assertSame(0, User::count());

        Carbon::setTestNow();
    }

    public function test_registration_attempts_are_throttled(): void
    {
        foreach (range(1, 10) as $i) {
            $this->post('/registrieren', $this->registration('KATA-AAAA-BBBB'));
        }

        $this->post('/registrieren', $this->registration('KATA-AAAA-BBBB'))->assertStatus(429);
    }

    public function test_artisan_command_promotes_user_or_creates_admin_code(): void
    {
        $user = User::factory()->create(['email' => 'chefin@example.de']);

        $this->artisan('katafit:admin', ['email' => 'Chefin@Example.de'])->assertSuccessful();
        $this->assertSame(UserRole::Admin, $user->fresh()?->role);

        $this->artisan('katafit:admin', ['email' => 'gibtsnicht@example.de'])->assertFailed();

        $this->artisan('katafit:admin')->expectsOutputToContain('Code: KATA-')->assertSuccessful();
        $this->assertSame(UserRole::Admin, Invitation::query()->latest('id')->firstOrFail()->role);
    }

    public function test_artisan_command_creates_admin_account_with_password(): void
    {
        $this->artisan('katafit:admin', ['email' => 'neu@example.de', '--password' => 'kurz'])->assertFailed();
        $this->assertDatabaseMissing('users', ['email' => 'neu@example.de']);

        $this->artisan('katafit:admin', ['email' => 'Neu@Example.de', '--name' => 'Erika Muster', '--password' => 'password'])
            ->assertSuccessful();

        $user = User::where('email', 'neu@example.de')->firstOrFail();
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertSame('Erika', $user->first_name);
        $this->assertSame('Muster', $user->last_name);
        $this->assertTrue($user->devices()->exists());

        $this->post('/anmelden', ['email' => 'neu@example.de', 'password' => 'password'])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }
}
