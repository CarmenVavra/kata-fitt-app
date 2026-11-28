<?php

namespace Database\Factories;

use App\Models\Equipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->word();

        return [
            'slug' => str($name)->slug()->toString(),
            'name' => ucfirst($name),
            'short_name' => ucfirst($name),
            'glyph' => 'M4 4h16v16H4z',
            'is_bodyweight' => false,
            'sort_order' => fake()->numberBetween(1, 50),
        ];
    }
}
