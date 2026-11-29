<?php

namespace App\Policies;

use App\Models\Exercise;
use App\Models\User;

/**
 * Standard-Übungen sind für alle sichtbar; bearbeiten darf man nur eigene.
 */
class ExercisePolicy
{
    public function view(User $user, Exercise $exercise): bool
    {
        return $exercise->user_id === null || $exercise->user_id === $user->id;
    }

    public function update(User $user, Exercise $exercise): bool
    {
        return $exercise->user_id === $user->id && $exercise->archived_at === null;
    }

    public function delete(User $user, Exercise $exercise): bool
    {
        return $this->update($user, $exercise);
    }
}
