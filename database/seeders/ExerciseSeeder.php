<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\Exercise;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ExerciseSeeder extends Seeder
{
    public function run(): void
    {
        /** @var list<array<string, mixed>> $items */
        $items = require database_path('data/exercises.php');

        $equipmentIds = Equipment::query()->pluck('id', 'slug');
        $bodyweightId = $equipmentIds[Equipment::BODYWEIGHT] ?? null;

        DB::transaction(function () use ($items, $equipmentIds, $bodyweightId): void {
            foreach ($items as $item) {
                $exercise = Exercise::updateOrCreate(
                    ['slug' => $item['slug']],
                    [
                        'name' => $item['name'],
                        'category' => $item['category'],
                        'muscle_group' => $item['muscle'],
                        'duration_seconds' => $item['dur'],
                        'belt_level' => $item['belt'],
                        'intensity' => $item['intensity'],
                        'is_impact' => $item['impact'],
                        'focus' => $item['focus'],
                        'steps' => $item['steps'],
                        'tips' => $item['tips'],
                    ],
                );

                /** @var list<string> $slugs */
                $slugs = $item['equipment'];
                $ids = collect($slugs)->map(fn (string $slug) => $equipmentIds[$slug])->all();
                if ($ids === [] && $bodyweightId !== null) {
                    $ids = [$bodyweightId];
                }
                $exercise->equipment()->sync($ids);
            }
        });
    }
}
