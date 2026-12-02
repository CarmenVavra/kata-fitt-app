<?php

namespace App\Support;

/**
 * Findet selbst gehostete Übungsvideos und -bilder in public/exercise-media/.
 *
 * Konvention: <slug>.webm und/oder <slug>.mp4, optional Vorschaubild <slug>.jpg / <slug>.webp.
 * Gibt es nur ein Bild (ohne Video), wird es als Standbild gezeigt (`image`).
 * Fehlt beides, zeigt die App weiter den gestreiften Platzhalter.
 */
final class ExerciseMedia
{
    public const DIRECTORY = 'exercise-media';

    private const VIDEO_TYPES = ['webm' => 'video/webm', 'mp4' => 'video/mp4'];

    private const POSTER_TYPES = ['webp', 'jpg', 'jpeg', 'png'];

    /**
     * @return array{sources: list<array{src: string, type: string}>, poster: string|null, image: string|null}|null
     */
    public static function for(string $slug): ?array
    {
        $sources = [];
        foreach (self::VIDEO_TYPES as $ext => $type) {
            $file = self::path($slug, $ext);
            if (is_file($file)) {
                $sources[] = ['src' => self::url($slug, $ext, $file), 'type' => $type];
            }
        }

        $poster = null;
        foreach (self::POSTER_TYPES as $ext) {
            $file = self::path($slug, $ext);
            if (is_file($file)) {
                $poster = self::url($slug, $ext, $file);
                break;
            }
        }

        if ($sources === []) {
            return $poster === null ? null : ['sources' => [], 'poster' => $poster, 'image' => $poster];
        }

        return ['sources' => $sources, 'poster' => $poster, 'image' => null];
    }

    private static function path(string $slug, string $ext): string
    {
        return public_path(self::DIRECTORY.'/'.$slug.'.'.$ext);
    }

    /**
     * URL mit Änderungszeitpunkt, damit ersetzte Clips nicht aus dem Cache kommen.
     */
    private static function url(string $slug, string $ext, string $file): string
    {
        return asset(self::DIRECTORY.'/'.$slug.'.'.$ext).'?v='.filemtime($file);
    }
}
