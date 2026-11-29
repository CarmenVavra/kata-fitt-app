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
     * Farbton des Kategorie-Tags: jede Kategorie hat ihre eigene Farbe.
     */
    public function tone(): string
    {
        return match ($this) {
            self::KarateTech => 'brand',
            self::Stretching => 'jade',
            self::Strength => 'gold',
            self::Cardio => 'sky',
            self::Warmup => 'violet',
        };
    }

    /**
     * Tailwind-Klassen des Kategorie-Tags (heller Hintergrund + kräftige Schrift).
     */
    public function toneClasses(): string
    {
        return match ($this->tone()) {
            'brand' => 'bg-brand-soft text-brand-ink',
            'jade' => 'bg-jade-soft text-jade-ink',
            'gold' => 'bg-gold-soft text-gold-ink',
            'sky' => 'bg-sky-soft text-sky-ink',
            default => 'bg-violet-soft text-violet-ink',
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
