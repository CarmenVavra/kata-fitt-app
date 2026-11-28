<?php

namespace App\Support;

/**
 * Karate-Gürtelsystem (Weiß → Schwarz) auf Basis von Dojo-XP.
 */
final class Belts
{
    /**
     * @return list<array{name: string, long: string, kyu: string, xp: int, color: string, swatch: string, dative: string}>
     */
    public static function all(): array
    {
        /** @var list<array{name: string, long: string, kyu: string, xp: int, color: string, swatch: string, dative: string}> */
        return config('katafit.belts');
    }

    public static function levelForXp(int $xp): int
    {
        $level = 0;
        foreach (self::all() as $i => $belt) {
            if ($xp >= $belt['xp']) {
                $level = $i;
            }
        }

        return $level;
    }

    /**
     * @return array{name: string, long: string, kyu: string, xp: int, color: string, swatch: string, dative: string}
     */
    public static function get(int $level): array
    {
        $belts = self::all();

        return $belts[max(0, min($level, count($belts) - 1))];
    }

    /**
     * Fortschritt zum nächsten Gürtel.
     *
     * @return array{level: int, current: array<string, mixed>, next: array<string, mixed>|null, xp: int, xp_in_level: int, xp_for_level: int, xp_to_next: int, percent: int}
     */
    public static function progress(int $xp): array
    {
        $level = self::levelForXp($xp);
        $current = self::get($level);
        $belts = self::all();
        $next = $belts[$level + 1] ?? null;

        if ($next === null) {
            return [
                'level' => $level, 'current' => $current, 'next' => null, 'xp' => $xp,
                'xp_in_level' => $xp, 'xp_for_level' => $xp, 'xp_to_next' => 0, 'percent' => 100,
            ];
        }

        $span = $next['xp'] - $current['xp'];
        $in = $xp - $current['xp'];

        return [
            'level' => $level,
            'current' => $current,
            'next' => $next,
            'xp' => $xp,
            'xp_in_level' => $in,
            'xp_for_level' => $span,
            'xp_to_next' => $next['xp'] - $xp,
            'percent' => (int) floor($in / max(1, $span) * 100),
        ];
    }

    public static function exerciseLabel(?int $level): string
    {
        if ($level === null) {
            return 'Alle Stufen';
        }
        $belt = self::get($level);

        return $belt['name'].' · '.$belt['kyu'];
    }

    public static function color(?int $level): string
    {
        return $level === null ? 'var(--muted)' : self::get($level)['color'];
    }
}
