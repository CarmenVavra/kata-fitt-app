<?php

namespace Database\Seeders;

use App\Models\BodyRegion;
use Illuminate\Database\Seeder;

class BodyRegionSeeder extends Seeder
{
    /**
     * @var list<array{slug: string, name: string, short_name: string}>
     */
    public const ITEMS = [
        ['slug' => 'bauch-core', 'name' => 'Bauch & Core', 'short_name' => 'Bauch & Core'],
        ['slug' => 'ruecken-schultern', 'name' => 'Rücken & Schultern', 'short_name' => 'Rücken & Schultern'],
        ['slug' => 'brust-arme', 'name' => 'Brust & Arme', 'short_name' => 'Brust & Arme'],
        ['slug' => 'beine-huefte', 'name' => 'Beine, Hüfte & Gesäß', 'short_name' => 'Beine & Hüfte'],
        ['slug' => 'ganzkoerper', 'name' => 'Ganzkörper / Karate-Kette', 'short_name' => 'Ganzkörper'],
    ];

    public function run(): void
    {
        foreach (self::ITEMS as $i => $item) {
            BodyRegion::updateOrCreate(['slug' => $item['slug']], [...$item, 'sort_order' => $i + 1]);
        }
    }
}
