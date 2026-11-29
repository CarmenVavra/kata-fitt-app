<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Invitation;
use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return $this->userWithEquipment(attributes: ['role' => 'admin']);
    }

    public function test_only_admins_can_open_the_admin_area(): void
    {
        $this->get('/verwaltung')->assertRedirect(route('login'));

        $user = $this->userWithEquipment();
        $this->actingAs($user)->get('/verwaltung')->assertForbidden();
        $this->actingAs($user)->post('/verwaltung/einladungen', ['role' => 'admin', 'days' => 14])->assertForbidden();
        $this->actingAs($user)->get('/profil')->assertDontSee('Einladungen &amp; Nutzer:innen', false);

        $admin = $this->admin();
        $this->actingAs($admin)->get('/verwaltung')->assertOk()->assertSee('Neue Einladung')->assertSee($user->full_name);
        $this->actingAs($admin)->get('/profil')->assertSee('Einladungen &amp; Nutzer:innen', false);
    }

    public function test_admin_creates_invitation_and_sees_it_again(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/verwaltung/einladungen', ['role' => 'admin', 'note' => 'Anna vom Dojo', 'days' => 30])
            ->assertRedirect(route('admin.index'));

        $invitation = Invitation::query()->firstOrFail();
        $this->assertSame(UserRole::Admin, $invitation->role);
        $this->assertSame('Anna vom Dojo', $invitation->note);
        $this->assertSame($admin->id, $invitation->created_by);
        $this->assertEqualsWithDelta(30, now()->diffInDays($invitation->expires_at), 0.01);

        // Code bleibt in der Liste sichtbar und teilbar
        $this->actingAs($admin)->get('/verwaltung')->assertSee($invitation->code)->assertSee('Anna vom Dojo')->assertSee('Offen');
    }

    public function test_invitation_input_is_validated(): void
    {
        $this->actingAs($this->admin())->post('/verwaltung/einladungen', ['role' => 'chef', 'days' => 99])
            ->assertSessionHasErrorsIn('invitation', ['role', 'days']);

        $this->assertSame(0, Invitation::count());
    }

    public function test_admin_can_revoke_and_remove_invitations(): void
    {
        $admin = $this->admin();
        $invitation = app(InvitationService::class)->create($admin, UserRole::User);

        $this->actingAs($admin)->patch("/verwaltung/einladungen/{$invitation->id}/widerrufen")->assertRedirect(route('admin.index'));
        $this->assertNotNull($invitation->fresh()?->revoked_at);
        $this->assertNull(app(InvitationService::class)->findUsable($invitation->code));

        $this->actingAs($admin)->delete("/verwaltung/einladungen/{$invitation->id}")->assertRedirect(route('admin.index'));
        $this->assertSame(0, Invitation::count());
    }

    public function test_admin_changes_roles_but_not_own_role(): void
    {
        $admin = $this->admin();
        $user = $this->userWithEquipment();

        $this->actingAs($admin)->patch("/verwaltung/nutzer/{$user->id}/rolle", ['role' => 'admin'])->assertRedirect(route('admin.index'));
        $this->assertSame(UserRole::Admin, $user->fresh()?->role);

        $this->actingAs($admin)->patch("/verwaltung/nutzer/{$user->id}/rolle", ['role' => 'user']);
        $this->assertSame(UserRole::User, $user->fresh()?->role);

        $this->actingAs($admin)->patch("/verwaltung/nutzer/{$admin->id}/rolle", ['role' => 'user'])->assertSessionHasErrorsIn('users', 'role');
        $this->assertSame(UserRole::Admin, $admin->fresh()?->role);
    }

    public function test_admin_deletes_other_accounts_with_all_data(): void
    {
        $admin = $this->admin();
        $user = $this->userWithEquipment();
        $invitation = app(InvitationService::class)->create($admin, UserRole::User);
        $invitation->forceFill(['used_by' => $user->id, 'used_at' => now()])->save();

        $this->actingAs($admin)->delete("/verwaltung/nutzer/{$user->id}")->assertRedirect(route('admin.index'));

        $this->assertModelMissing($user);
        $this->assertSame(0, $user->devices()->count());
        // Einladung bleibt als Verlauf erhalten
        $this->assertNull($invitation->fresh()?->used_by);

        $this->actingAs($admin)->delete("/verwaltung/nutzer/{$admin->id}")->assertSessionHasErrorsIn('users', 'user');
        $this->assertModelExists($admin);
    }

    public function test_last_admin_cannot_delete_own_account_but_others_can(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->delete('/profil', ['password' => 'password'])->assertSessionHasErrorsIn('deletion', 'password');
        $this->assertModelExists($admin);

        // Mit einer zweiten Admin-Person geht es
        $this->userWithEquipment(attributes: ['role' => 'admin']);
        $this->actingAs($admin)->delete('/profil', ['password' => 'password'])->assertRedirect(route('login'));
        $this->assertModelMissing($admin);

        // Normale Nutzer:innen können ihr Konto jederzeit selbst löschen
        $user = $this->userWithEquipment();
        $this->actingAs($user)->delete('/profil', ['password' => 'password'])->assertRedirect(route('login'));
        $this->assertModelMissing($user);
    }
}
