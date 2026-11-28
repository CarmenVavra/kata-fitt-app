<?php

namespace Database\Seeders;

use App\Models\Equipment;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    /**
     * @var list<array{slug: string, name: string, short_name: string, glyph: string, is_bodyweight?: bool}>
     */
    public const ITEMS = [
        ['slug' => 'boxsack', 'name' => 'Boxsack', 'short_name' => 'Boxsack', 'glyph' => 'M12 2v4M9 6h6a2 2 0 0 1 2 2v9a3 3 0 0 1-3 3h-4a3 3 0 0 1-3-3V8a2 2 0 0 1 2-2zM7 11h10'],
        ['slug' => 'hanteln', 'name' => '2× 3 kg Hanteln', 'short_name' => 'Hanteln 3 kg', 'glyph' => 'M6.5 7v10M17.5 7v10M3.5 9.5v5M20.5 9.5v5M6.5 12h11'],
        ['slug' => 'fitnessbaender', 'name' => 'Elastische Fitnessbänder', 'short_name' => 'Fitnessbänder', 'glyph' => 'M3 12c2.5-7 5.5 7 9 0s6.5 7 9 0'],
        ['slug' => 'bauchrad', 'name' => 'Bauchmuskeltrainingsrad', 'short_name' => 'Bauchrad', 'glyph' => 'M12 6a6 6 0 1 0 0 12a6 6 0 1 0 0-12M12 10a2 2 0 1 0 0 4a2 2 0 1 0 0-4M2 12h4M18 12h4'],
        ['slug' => 'vibrationsboard', 'name' => 'Vibrationsboard', 'short_name' => 'Vibrationsboard', 'glyph' => 'M4 15h16a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-2a1 1 0 0 1 1-1zM8 11V7M12 11V4M16 11V7'],
        ['slug' => 'klimmzugstange', 'name' => 'Klimmzugstange', 'short_name' => 'Klimmzugstange', 'glyph' => 'M4 3v18M20 3v18M4 7h16M9 7v4M15 7v4'],
        ['slug' => Equipment::BODYWEIGHT, 'name' => 'Ohne Gerät / Körpergewicht', 'short_name' => 'Ohne Gerät', 'glyph' => 'M12 4a2 2 0 1 0 0 4a2 2 0 1 0 0-4M12 10v6M8 12h8M10 21l2-5 2 5', 'is_bodyweight' => true],
    ];

    public function run(): void
    {
        foreach (self::ITEMS as $i => $item) {
            Equipment::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'name' => $item['name'],
                    'short_name' => $item['short_name'],
                    'glyph' => $item['glyph'],
                    'is_bodyweight' => $item['is_bodyweight'] ?? false,
                    'sort_order' => $i + 1,
                ],
            );
        }
    }
}
