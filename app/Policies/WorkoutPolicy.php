<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workout;

/**
 * Einheiten gehören strikt ihrer Nutzerin.
 */
class WorkoutPolicy
{
    public function view(User $user, Workout $workout): bool
    {
        return $workout->user_id === $user->id;
    }

    public function update(User $user, Workout $workout): bool
    {
        return $workout->user_id === $user->id;
    }
}
