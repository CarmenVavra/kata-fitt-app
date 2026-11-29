<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            EquipmentSeeder::class,
            BodyRegionSeeder::class,
            ExerciseSeeder::class,
        ]);

        // Demo-Nutzerin nur lokal anlegen (nie in Produktion)
        if (app()->environment('local')) {
            $this->call(DemoUserSeeder::class);
        }
    }
}
