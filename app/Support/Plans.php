<?php

namespace App\Support;

/**
 * Typisierter Zugriff auf die Rotationspläne A/B/C aus config/katafit.php.
 *
 * @phpstan-type Phase array{name: string, description: string, minutes: int, categories: list<string>, gentle_categories?: list<string>, muscle_groups?: list<string>, max_intensity?: int, require_equipment?: string, fallback_categories?: list<string>}
 * @phpstan-type Plan array{title: string, subtitle: string, equipment: list<string>, phases: list<Phase>}
 */
final class Plans
{
    /**
     * @return array<string, Plan>
     */
    public static function all(): array
    {
        /** @var array<string, Plan> */
        return config('katafit.plans');
    }

    /**
     * @return Plan
     */
    public static function get(string $day): array
    {
        return self::all()[$day];
    }

    /**
     * Standardgeräte je Tag, reduziert auf die vorhandenen Geräte.
     *
     * @param  list<string>  $owned
     * @return array<string, list<string>>
     */
    public static function defaultEquipment(array $owned): array
    {
        return array_map(
            fn (array $plan): array => array_values(array_intersect($plan['equipment'], $owned)),
            self::all(),
        );
    }
}
