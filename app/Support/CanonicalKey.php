<?php

namespace App\Support;

/**
 * Normalisierter Schlüssel zur Erkennung doppelter Übungen.
 *
 * „Sanfte Kniebeugen mit dem Fitnessband“ und „Kniebeuge (sanft) mit Fitnessbändern“
 * ergeben denselben Schlüssel: kleingeschrieben, Umlaute umgeschrieben, Füllwörter
 * und Sonderzeichen entfernt, einfache Endungen gekürzt, Wörter sortiert.
 */
final class CanonicalKey
{
    /** @var list<string> */
    private const STOPWORDS = [
        'mit', 'und', 'oder', 'der', 'die', 'das', 'den', 'dem', 'des', 'ein', 'eine', 'einer', 'einem', 'einen',
        'am', 'an', 'auf', 'im', 'in', 'zum', 'zur', 'zu', 'fuer', 'von', 'vom', 'bei', 'aus', 'je', 'pro', 'ueber',
        'variante', 'uebung', 'leicht', 'leichte', 'einfach', 'einfache', 'kg', 'x', 'sek', 'wdh',
    ];

    public static function make(string $name): string
    {
        $tokens = self::tokens($name);
        sort($tokens);

        return implode('-', $tokens);
    }

    /**
     * @return list<string>
     */
    public static function tokens(string $name): array
    {
        $text = mb_strtolower($name);
        $text = strtr($text, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', '×' => 'x']);
        $text = (string) preg_replace('/[^a-z0-9]+/', ' ', $text);

        $tokens = [];
        foreach (preg_split('/\s+/', trim($text)) ?: [] as $word) {
            if ($word === '' || ctype_digit($word) || in_array($word, self::STOPWORDS, true)) {
                continue;
            }
            $tokens[] = self::stem($word);
        }

        return array_values(array_unique($tokens));
    }

    /**
     * Ähnlichkeit zweier Schlüssel (0–100): Wortüberdeckung bzw. Zeichenvergleich
     * nur der abweichenden Wörter – „bizep-curl“ ≈ „bizepscurl“, aber
     * „waden ausrollen“ ≠ „gesäß ausrollen“ trotz gemeinsamer Wörter.
     */
    public static function similarity(string $a, string $b): float
    {
        if ($a === '' || $b === '') {
            return 0.0;
        }

        $ta = explode('-', $a);
        $tb = explode('-', $b);
        $jaccard = count(array_intersect($ta, $tb)) / max(1, count(array_unique([...$ta, ...$tb])));

        $restA = implode('', array_diff($ta, $tb));
        $restB = implode('', array_diff($tb, $ta));
        if ($restA === '' || $restB === '') {
            return $restA === $restB ? 100.0 : $jaccard * 100;
        }

        similar_text($restA, $restB, $percent);

        return max($jaccard * 100, $percent);
    }

    private static function stem(string $word): string
    {
        if (strlen($word) <= 4 || ctype_digit($word)) {
            return $word;
        }

        foreach (['ern', 'en', 'er', 'es', 'e', 'n', 's'] as $suffix) {
            if (str_ends_with($word, $suffix) && strlen($word) - strlen($suffix) >= 4) {
                return substr($word, 0, -strlen($suffix));
            }
        }

        return $word;
    }
}
