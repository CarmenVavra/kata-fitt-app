<?php

namespace Database\Seeders;

use App\Models\Equipment;
use Illuminate\Database\Seeder;

/**
 * System-Katalog des Standard-Equipments (Vorlage für jedes neue Konto).
 */
class EquipmentSeeder extends Seeder
{
    /**
     * @var list<array{slug: string, name: string, short_name: string, glyph: string, description: string, is_bodyweight?: bool}>
     */
    public const ITEMS = [
        ['slug' => 'boxsack', 'name' => 'Boxsack', 'short_name' => 'Boxsack', 'glyph' => 'M12 2v4M9 6h6a2 2 0 0 1 2 2v9a3 3 0 0 1-3 3h-4a3 3 0 0 1-3-3V8a2 2 0 0 1 2-2zM7 11h10',
            'description' => 'Mit Bandagen oder Handschuhen schlagen, Handgelenk gerade halten. Lieber locker und sauber als hart.'],
        ['slug' => 'hanteln', 'name' => '2× 3 kg Hanteln', 'short_name' => 'Hanteln 3 kg', 'glyph' => 'M6.5 7v10M17.5 7v10M3.5 9.5v5M20.5 9.5v5M6.5 12h11',
            'description' => 'Langsam und kontrolliert bewegen, Ellbogen nie ganz durchstrecken. Ausatmen bei der Anstrengung.'],
        ['slug' => 'fitnessbaender', 'name' => 'Elastische Fitnessbänder', 'short_name' => 'Fitnessbänder', 'glyph' => 'M3 12c2.5-7 5.5 7 9 0s6.5 7 9 0',
            'description' => 'Band vor jeder Nutzung auf Risse prüfen. Zugspannung langsam zurückführen – schont die Gelenke.'],
        ['slug' => 'bauchrad', 'name' => 'Bauchmuskeltrainingsrad', 'short_name' => 'Bauchrad', 'glyph' => 'M12 6a6 6 0 1 0 0 12a6 6 0 1 0 0-12M12 10a2 2 0 1 0 0 4a2 2 0 1 0 0-4M2 12h4M18 12h4',
            'description' => 'Immer kniend und mit kurzem Rollweg starten, Knie polstern. Bauch fest, kein Hohlkreuz.'],
        ['slug' => 'vibrationsboard', 'name' => 'Vibrationsboard', 'short_name' => 'Vibrationsboard', 'glyph' => 'M4 15h16a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-2a1 1 0 0 1 1-1zM8 11V7M12 11V4M16 11V7',
            'description' => 'Niedrige Stufe wählen, Knie leicht gebeugt. Nicht bei akuten Entzündungen, Implantaten oder Schwangerschaft nutzen.'],
        ['slug' => 'klimmzugstange', 'name' => 'Klimmzugstange', 'short_name' => 'Klimmzugstange', 'glyph' => 'M4 3v18M20 3v18M4 7h16M9 7v4M15 7v4',
            'description' => 'Festen Sitz vor jedem Training prüfen. Mit Hängen und Negativ-Klimmzügen einsteigen, Schultern aktiv halten.'],
        ['slug' => Equipment::BODYWEIGHT, 'name' => 'Ohne Gerät / Körpergewicht', 'short_name' => 'Ohne Gerät', 'glyph' => 'M12 4a2 2 0 1 0 0 4a2 2 0 1 0 0-4M12 10v6M8 12h8M10 21l2-5 2 5',
            'description' => 'Immer verfügbar. Rutschfeste Unterlage nutzen und im eigenen Tempo trainieren.', 'is_bodyweight' => true],
    ];

    public function run(): void
    {
        foreach (self::ITEMS as $i => $item) {
            Equipment::updateOrCreate(
                ['user_id' => null, 'slug' => $item['slug']],
                [
                    'name' => $item['name'],
                    'short_name' => $item['short_name'],
                    'glyph' => $item['glyph'],
                    'description' => $item['description'],
                    'is_bodyweight' => $item['is_bodyweight'] ?? false,
                    'is_active' => true,
                    'sort_order' => $i + 1,
                ],
            );
        }
    }
}
