<?php

namespace App\Policies;

use App\Models\Equipment;
use App\Models\User;

/**
 * Geräte gehören strikt ihrer Nutzerin. „Ohne Gerät“ ist Systembasis und bleibt.
 */
class EquipmentPolicy
{
    public function view(User $user, Equipment $equipment): bool
    {
        return $equipment->user_id === $user->id;
    }

    public function update(User $user, Equipment $equipment): bool
    {
        return $equipment->user_id === $user->id && ! $equipment->is_bodyweight;
    }

    public function delete(User $user, Equipment $equipment): bool
    {
        return $this->update($user, $equipment);
    }
}
