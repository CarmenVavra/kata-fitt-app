<?php

namespace App\Support;

/**
 * Fitness-Stufe (1–10), Gürtel-Freischaltung und Belastungsanpassung.
 *
 * Es zählt das Höhere von Stufe und Gürtel: Wer sportlich startet, bekommt sofort
 * schwerere Übungen; wer vorsichtig startet, schaltet sie über die Gürtel frei.
 * Der sanfte Modus deckelt alles auf Schwierigkeit 2.
 */
final class FitnessLevels
{
    public const MIN = 1;

    public const MAX = 10;

    public const DEFAULT = 5;

    public const GENTLE_MAX_DIFFICULTY = 2;

    /**
     * @var array<int, array{label: string, hint: string}>
     */
    private const BANDS = [
        3 => ['label' => 'Wenig aktiv', 'hint' => 'Ich bewege mich selten oder steige gerade wieder ein.'],
        6 => ['label' => 'Regelmäßig aktiv', 'hint' => 'Spaziergänge, Radfahren oder leichter Sport pro Woche.'],
        8 => ['label' => 'Sportlich', 'hint' => 'Ich trainiere mehrmals pro Woche, auch mit Kraft oder Ausdauer.'],
        10 => ['label' => 'Sehr sportlich', 'hint' => 'Intensives Training ist für mich Alltag.'],
    ];

    public static function clamp(int $level): int
    {
        return max(self::MIN, min(self::MAX, $level));
    }

    /**
     * @return array{label: string, hint: string}
     */
    public static function band(int $level): array
    {
        foreach (self::BANDS as $max => $band) {
            if (self::clamp($level) <= $max) {
                return $band;
            }
        }

        return self::BANDS[10];
    }

    /**
     * @return array<int, array{label: string, hint: string}>
     */
    public static function all(): array
    {
        $out = [];
        for ($i = self::MIN; $i <= self::MAX; $i++) {
            $out[$i] = self::band($i);
        }

        return $out;
    }

    /**
     * Start-Schwierigkeit aus der Stufe: 1–3 → 2, 4–6 → 3, 7–8 → 4, 9–10 → 5.
     */
    public static function difficultyForLevel(int $level): int
    {
        return match (true) {
            $level <= 3 => 2,
            $level <= 6 => 3,
            $level <= 8 => 4,
            default => 5,
        };
    }

    /**
     * Freischaltung über den Gürtel: Weiß → 2, Gelb → 3, Orange → 4, ab Grün → 5.
     */
    public static function difficultyForBelt(int $beltLevel): int
    {
        return min(5, 2 + max(0, $beltLevel));
    }

    public static function maxDifficulty(int $level, int $beltLevel, bool $gentle): int
    {
        $max = max(self::difficultyForLevel(self::clamp($level)), self::difficultyForBelt($beltLevel));

        return $gentle ? min($max, self::GENTLE_MAX_DIFFICULTY) : $max;
    }

    /**
     * Pause zwischen den Übungen: niedrige Stufen und sanfter Modus bekommen mehr Erholung.
     */
    public static function restSeconds(int $level, bool $gentle): int
    {
        if ($gentle) {
            return (int) config('katafit.rest_seconds_gentle');
        }

        return match (true) {
            $level <= 3 => (int) config('katafit.rest_seconds_gentle'),
            $level >= 9 => max(10, (int) config('katafit.rest_seconds') - 5),
            default => (int) config('katafit.rest_seconds'),
        };
    }
}
