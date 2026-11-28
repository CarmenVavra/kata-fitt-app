<?php

namespace Database\Factories;

use App\Enums\WorkoutStatus;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Workout>
 */
class WorkoutFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'day_type' => 'A',
            'is_short' => false,
            'is_gentle' => false,
            'status' => WorkoutStatus::InProgress,
            'planned_minutes' => 28,
            'phases' => [],
            'equipment' => [],
            'started_at' => now(),
        ];
    }

    public function completed(?int $joint = null, ?int $energy = null): static
    {
        return $this->state(fn () => [
            'status' => WorkoutStatus::Completed,
            'completed_at' => now(),
            'duration_seconds' => 28 * 60,
            'joint_rating' => $joint,
            'energy_rating' => $energy,
        ]);
    }
}
