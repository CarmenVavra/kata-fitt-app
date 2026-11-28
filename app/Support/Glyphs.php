<?php

namespace App\Support;

/**
 * Linien-Icons (24×24, Strich 2) aus dem KataFit-Design.
 */
final class Glyphs
{
    public const PATHS = [
        'home' => 'M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z',
        'list' => 'M4 6h16M4 12h16M4 18h10',
        'chart' => 'M5 20v-8M12 20V5M19 20V9',
        'user' => 'M12 4a4 4 0 1 0 0 8a4 4 0 1 0 0-8M4 21a8 8 0 0 1 16 0',
        'sun' => 'M12 7a5 5 0 1 0 0 10a5 5 0 1 0 0-10M12 1v2M12 21v2M4.2 4.2l1.4 1.4M18.4 18.4l1.4 1.4M1 12h2M21 12h2M4.2 19.8l1.4-1.4M18.4 5.6l1.4-1.4',
        'moon' => 'M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z',
        'flame' => 'M12 2c1 4 6 6 6 12a6 6 0 0 1-12 0c0-3 2-4 3-7 1 1 2 2 3 2 0-3 0-5 0-7z',
        'play' => 'M7 4l13 8-13 8z',
        'pause' => 'M7 4h4v16H7zM13 4h4v16h-4z',
        'skip' => 'M5 5l10 7-10 7zM19 5v14',
        'plus' => 'M12 5v14M5 12h14',
        'vol' => 'M4 9v6h4l5 4V5L8 9zM16 9a4 4 0 0 1 0 6M19 6.5a8 8 0 0 1 0 11',
        'mute' => 'M4 9v6h4l5 4V5L8 9zM17 9l5 6M22 9l-5 6',
        'check' => 'M5 12l5 5L20 7',
        'arrow' => 'M5 12h14M13 6l6 6-6 6',
        'x' => 'M6 6l12 12M18 6L6 18',
        'search' => 'M11 4a7 7 0 1 0 0 14a7 7 0 1 0 0-14M21 21l-5-5',
        'clock' => 'M12 3a9 9 0 1 0 0 18a9 9 0 1 0 0-18M12 7v5l3 2',
        'out' => 'M10 4H5v16h5M15 8l4 4-4 4M19 12H9',
        'back' => 'M15 6l-6 6 6 6',
        'sliders' => 'M4 7h10M18 7h2M4 17h2M10 17h10M14 4v6M6 14v6',
        'person' => 'M12 4a2 2 0 1 0 0 4a2 2 0 1 0 0-4M12 10v6M8 12h8M10 21l2-5 2 5',
        'shield' => 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z',
        'key' => 'M15 7a4 4 0 1 0 0 8a4 4 0 1 0 0-8M11.5 12.5L4 20M7 17l2 2',
        'expand' => 'M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5',
        'trash' => 'M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3',
    ];

    public static function path(string $name): string
    {
        return self::PATHS[$name] ?? '';
    }
}
