<?php

namespace Database\Factories;

use App\Enums\ExerciseCategory;
use App\Models\Exercise;
use App\Support\CanonicalKey;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exercise>
 */
class ExerciseFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'slug' => str($name)->slug()->toString(),
            'name' => ucfirst($name),
            'canonical_key' => CanonicalKey::make($name),
            'category' => fake()->randomElement(ExerciseCategory::cases()),
            'muscle_group' => 'full',
            'duration_seconds' => 45,
            'belt_level' => null,
            'intensity' => 2,
            'is_impact' => false,
            'focus' => 'Ganzkörper',
            'steps' => ['Schritt 1', 'Schritt 2', 'Schritt 3', 'Schritt 4'],
            'tips' => ['Tipp 1', 'Tipp 2', 'Tipp 3'],
        ];
    }
}
