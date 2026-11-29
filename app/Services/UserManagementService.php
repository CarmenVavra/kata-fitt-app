<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rollen ändern und Konten löschen – mit Schutz vor dem Aussperren aller Admins.
 */
class UserManagementService
{
    /**
     * @throws ValidationException
     */
    public function changeRole(User $actor, User $target, UserRole $role): void
    {
        if ($actor->is($target)) {
            throw ValidationException::withMessages(['role' => 'Deine eigene Rolle kannst du hier nicht ändern.'])->errorBag('users');
        }

        if ($role !== UserRole::Admin && $target->isLastAdmin()) {
            throw ValidationException::withMessages(['role' => 'Es muss mindestens eine Admin-Person geben.'])->errorBag('users');
        }

        $target->role = $role;
        $target->save();
    }

    /**
     * @throws ValidationException
     */
    public function delete(User $actor, User $target): void
    {
        if ($actor->is($target)) {
            throw ValidationException::withMessages(['user' => 'Dein eigenes Konto löschst du im Profil.'])->errorBag('users');
        }

        if ($target->isLastAdmin()) {
            throw ValidationException::withMessages(['user' => 'Die letzte Admin-Person kann nicht gelöscht werden.'])->errorBag('users');
        }

        // Konto inkl. Einheiten, Geräte & eigener Übungen (Cascade) entfernen
        DB::transaction(fn () => $target->delete());
    }
}
