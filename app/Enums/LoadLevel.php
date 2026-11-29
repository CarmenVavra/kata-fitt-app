<?php

namespace App\Enums;

/**
 * Belastung / Gelenkschonung einer Übung.
 */
enum LoadLevel: string
{
    case Gentle = 'gentle';
    case Moderate = 'moderate';
    case Intense = 'intense';

    public function label(): string
    {
        return match ($this) {
            self::Gentle => 'Gelenkschonend',
            self::Moderate => 'Moderat',
            self::Intense => 'Fordernd',
        };
    }

    public static function fromIntensity(int $intensity): self
    {
        return match (true) {
            $intensity <= 1 => self::Gentle,
            $intensity >= 3 => self::Intense,
            default => self::Moderate,
        };
    }

    public function intensity(): int
    {
        return match ($this) {
            self::Gentle => 1,
            self::Moderate => 2,
            self::Intense => 3,
        };
    }
}
