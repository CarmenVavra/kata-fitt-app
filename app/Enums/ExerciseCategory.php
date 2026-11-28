<?php

namespace App\Enums;

enum ExerciseCategory: string
{
    case Warmup = 'warmup';
    case KarateTech = 'karate_tech';
    case Strength = 'strength';
    case Cardio = 'cardio';
    case Stretching = 'stretching';

    public function label(): string
    {
        return match ($this) {
            self::Warmup => 'Warm-up',
            self::KarateTech => 'Karate-Technik',
            self::Strength => 'Kraft',
            self::Cardio => 'Cardio',
            self::Stretching => 'Dehnen',
        };
    }

    /**
     * Farbton des Kategorie-Tags: rot (Karate), jade (Dehnen), neutral (Rest).
     */
    public function tone(): string
    {
        return match ($this) {
            self::KarateTech => 'brand',
            self::Stretching => 'jade',
            default => 'neutral',
        };
    }

    /**
     * Reihenfolge der Filter-Chips laut Design.
     *
     * @return list<self>
     */
    public static function filterOrder(): array
    {
        return [self::KarateTech, self::Strength, self::Cardio, self::Stretching, self::Warmup];
    }
}
