<?php

use App\Services\ExerciseGeneration\TemplateIdeaProvider;

/*
|--------------------------------------------------------------------------
| KataFit – Fachliche Konfiguration
|--------------------------------------------------------------------------
| Rotation A/B/C, Phasen, XP-Regeln und Gürtelstufen.
| Phasen-Regeln steuern, aus welchen Kategorien der WorkoutGeneratorService
| die Übungen einer Phase wählt.
*/

return [

    // Pause zwischen zwei Übungen (Sekunden)
    'rest_seconds' => 20,
    'rest_seconds_gentle' => 30,

    // Sanft (Modus oder niedriger Check-in): so viele Minuten längeres Aufwärmen
    'gentle_extra_warmup_minutes' => 2,

    // Angestrebte Länge eines Übungsblocks inkl. Pause (Sekunden)
    'target_block_seconds' => 90,

    // Ab diesem Check-in-Wert (Gelenke ODER Energie) wird die nächste Einheit sanfter
    'gentle_threshold' => 2,

    // Max. Tage zwischen zwei Einheiten, damit die Serie bestehen bleibt (alle 1–2 Tage)
    'streak_max_gap_days' => 2,

    'xp' => [
        'regular' => 85,
        'short' => 40,
    ],

    // Übungs-Generator: 'local' = Vorlagen ohne KI. Eigene Provider (z. B. KI) hier
    // registrieren – bei Fehlern wird automatisch auf die lokalen Vorlagen zurückgegriffen.
    'generator' => [
        'provider' => env('KATAFIT_EXERCISE_PROVIDER', 'local'),
        'providers' => [
            'local' => TemplateIdeaProvider::class,
        ],
    ],

    // Abwechslung: Übungen der letzten n Einheiten werden nachrangig gewählt
    'rotation_lookback' => 3,

    // Wochenziel (Trainings pro Woche)
    'weekly_goal' => 3,

    'short_mode' => [
        'minutes' => [2, 4, 3, 1],
        'subtitle' => 'Mini-Einheit: kurz, aber die Serie lebt weiter',
    ],

    'belts' => [
        ['name' => 'Weiß', 'long' => 'Weißer Gürtel', 'dative' => 'Weißen Gürtel', 'kyu' => '9. Kyu', 'xp' => 0, 'color' => '#F3F4F6', 'swatch' => 'bg-[#F3F4F6]'],
        ['name' => 'Gelb', 'long' => 'Gelber Gürtel', 'dative' => 'Gelben Gürtel', 'kyu' => '8. Kyu', 'xp' => 500, 'color' => '#FACC15', 'swatch' => 'bg-[#FACC15]'],
        ['name' => 'Orange', 'long' => 'Oranger Gürtel', 'dative' => 'Orangen Gürtel', 'kyu' => '7. Kyu', 'xp' => 1200, 'color' => '#FB923C', 'swatch' => 'bg-[#FB923C]'],
        ['name' => 'Grün', 'long' => 'Grüner Gürtel', 'dative' => 'Grünen Gürtel', 'kyu' => '6. Kyu', 'xp' => 2200, 'color' => '#22C55E', 'swatch' => 'bg-[#22C55E]'],
        ['name' => 'Blau', 'long' => 'Blauer Gürtel', 'dative' => 'Blauen Gürtel', 'kyu' => '5. Kyu', 'xp' => 3500, 'color' => '#3B82F6', 'swatch' => 'bg-[#3B82F6]'],
        ['name' => 'Braun', 'long' => 'Brauner Gürtel', 'dative' => 'Braunen Gürtel', 'kyu' => '3. Kyu', 'xp' => 5000, 'color' => '#92400E', 'swatch' => 'bg-[#92400E]'],
        ['name' => 'Schwarz', 'long' => 'Schwarzer Gürtel', 'dative' => 'Schwarzen Gürtel', 'kyu' => '1. Dan', 'xp' => 7000, 'color' => '#0A0B0F', 'swatch' => 'bg-[#0A0B0F]'],
    ],

    'plans' => [
        'A' => [
            'title' => 'Karate & Boxsack',
            'subtitle' => 'Technik + Cardio',
            'equipment' => ['boxsack'],
            'phases' => [
                ['name' => 'Warm-up', 'description' => 'Schultern lockern, Puls hochfahren', 'minutes' => 4, 'categories' => ['warmup']],
                ['name' => 'Karate-Technik', 'description' => 'Mae-Geri, Gedan-Barai, Oi-Zuki', 'minutes' => 10, 'categories' => ['karate_tech']],
                ['name' => 'Kraft & Cardio', 'description' => 'Boxsack-Kombinationen & Intervalle', 'minutes' => 10, 'categories' => ['cardio'], 'gentle_categories' => ['cardio', 'strength']],
                ['name' => 'Cool-down & Dehnen', 'description' => 'Hüfte und Schultern lösen', 'minutes' => 4, 'categories' => ['stretching']],
            ],
        ],
        'B' => [
            'title' => 'Kraft & Core',
            'subtitle' => 'Hanteln, Bänder, Klimmzugstange, Bauchrad',
            'equipment' => ['hanteln', 'fitnessbaender', 'klimmzugstange', 'bauchrad'],
            'phases' => [
                ['name' => 'Warm-up', 'description' => 'Gelenke mobilisieren', 'minutes' => 5, 'categories' => ['warmup']],
                ['name' => 'Oberkörper', 'description' => 'Schulterdrücken, Rudern mit Band', 'minutes' => 10, 'categories' => ['strength'], 'muscle_groups' => ['upper', 'lower']],
                ['name' => 'Core & Zug', 'description' => 'Klimmzug-Negative, Bauchrad', 'minutes' => 10, 'categories' => ['strength'], 'muscle_groups' => ['core', 'pull']],
                ['name' => 'Cool-down & Dehnen', 'description' => 'Rücken und Brust dehnen', 'minutes' => 5, 'categories' => ['stretching']],
            ],
        ],
        'C' => [
            'title' => 'Mobilität & Dehnen',
            'subtitle' => 'Vibrationsboard + Karate-Stretch',
            'equipment' => ['vibrationsboard'],
            'phases' => [
                ['name' => 'Warm-up', 'description' => 'Sanft ankommen', 'minutes' => 3, 'categories' => ['warmup'], 'max_intensity' => 1],
                ['name' => 'Vibrationsboard', 'description' => 'Beine und Hüfte lockern', 'minutes' => 7, 'categories' => ['strength', 'stretching'], 'require_equipment' => 'vibrationsboard', 'fallback_categories' => ['stretching']],
                ['name' => 'Karate-Stretch', 'description' => 'Tiefe Stände & Hüftöffner', 'minutes' => 8, 'categories' => ['stretching', 'karate_tech'], 'max_intensity' => 2, 'muscle_groups' => ['mobility', 'lower']],
                ['name' => 'Atmung & Cool-down', 'description' => 'Ruhig ausklingen', 'minutes' => 4, 'categories' => ['stretching'], 'max_intensity' => 1],
            ],
        ],
    ],
];
