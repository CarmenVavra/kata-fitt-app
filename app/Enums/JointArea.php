<?php

namespace App\Enums;

/**
 * Gelenke/Bereiche, die bei Beschwerden geschont werden können.
 */
enum JointArea: string
{
    case Knee = 'knie';
    case Hip = 'huefte';
    case Back = 'ruecken';
    case Shoulder = 'schulter';
    case Wrist = 'handgelenk';

    public function label(): string
    {
        return match ($this) {
            self::Knee => 'Knie',
            self::Hip => 'Hüfte',
            self::Back => 'Rücken',
            self::Shoulder => 'Schultern',
            self::Wrist => 'Handgelenke',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @param  list<string>  $values
     * @return list<string>
     */
    public static function labelsFor(array $values): array
    {
        return array_values(array_map(
            fn (JointArea $j): string => $j->label(),
            array_filter(self::cases(), fn (JointArea $j): bool => in_array($j->value, $values, true)),
        ));
    }
}
