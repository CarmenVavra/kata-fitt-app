<?php

namespace Database\Seeders;

use App\Enums\LoadLevel;
use App\Models\BodyRegion;
use App\Models\Equipment;
use App\Models\Exercise;
use App\Support\CanonicalKey;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ExerciseSeeder extends Seeder
{
    /**
     * Körperbereiche je Muskelgruppe: primär zuerst, dann sekundär.
     *
     * @var array<string, list<string>>
     */
    public const REGIONS_BY_MUSCLE = [
        'core' => ['bauch-core'],
        'upper' => ['brust-arme', 'ruecken-schultern'],
        'pull' => ['ruecken-schultern', 'brust-arme'],
        'lower' => ['beine-huefte', 'bauch-core'],
        'full' => ['ganzkoerper', 'beine-huefte'],
        'mobility' => ['ganzkoerper', 'ruecken-schultern'],
    ];

    /**
     * Genauere Zuordnung für Mobilitäts- und Dehnübungen.
     *
     * @var array<string, list<string>>
     */
    private const REGION_OVERRIDES = [
        'hueftkreisen' => ['beine-huefte', 'ruecken-schultern'],
        'katzenbuckel-pferderuecken' => ['ruecken-schultern', 'bauch-core'],
        'ausfallschritt-rotation' => ['beine-huefte', 'bauch-core'],
        'tsuru-ashi-dachi' => ['beine-huefte', 'bauch-core'],
        'hueftoeffner-reiterstand' => ['beine-huefte'],
        'schulter-nackendehnung' => ['ruecken-schultern'],
        'hueftbeuger-dehnung' => ['beine-huefte'],
        'adduktoren-dehnung' => ['beine-huefte'],
        'beinrueckseite-band' => ['beine-huefte'],
        'vorbeuge-sitzend' => ['beine-huefte', 'ruecken-schultern'],
        'brustdehnung-tuerrahmen' => ['brust-arme', 'ruecken-schultern'],
        'kindhaltung' => ['ruecken-schultern'],
        'bauchatmung' => ['bauch-core'],
        'hiza-geri-boxsack' => ['bauch-core', 'beine-huefte'],
        'rudern-fitnessband' => ['ruecken-schultern', 'brust-arme'],
        'schulterdruecken-hanteln' => ['ruecken-schultern', 'brust-arme'],
    ];

    /**
     * Gelenke, die eine Übung besonders belastet (Filter „Beschwerden“).
     *
     * @var array<string, list<string>>
     */
    public const JOINT_STRESS = [
        'gyaku-zuki-boxsack' => ['schulter', 'handgelenk'],
        'boxsack-kombination' => ['schulter', 'handgelenk', 'knie'],
        'boxsack-intervall' => ['schulter', 'handgelenk'],
        'boxsack-ausdauer-locker' => ['schulter', 'handgelenk'],
        'hiza-geri-boxsack' => ['knie', 'huefte'],
        'schattenkampf' => ['schulter'],
        'skater-schritte' => ['knie', 'huefte'],
        'mae-geri' => ['knie', 'huefte'],
        'oi-zuki' => ['knie'],
        'age-uke' => ['schulter'],
        'soto-uke' => ['schulter'],
        'uchi-uke' => ['schulter'],
        'kizami-zuki' => ['schulter'],
        'kihon-kombination' => ['knie'],
        'yoko-geri-keage' => ['knie', 'huefte'],
        'mawashi-geri-boxsack' => ['knie', 'huefte'],
        'kiba-dachi' => ['knie', 'huefte'],
        'zenkutsu-dachi' => ['knie'],
        'schulterdruecken-hanteln' => ['schulter'],
        'seitheben-hanteln' => ['schulter'],
        'kniebeuge-hanteln' => ['knie'],
        'band-monster-walk' => ['knie', 'huefte'],
        'wand-liegestuetz' => ['schulter', 'handgelenk'],
        'klimmzug-negativ' => ['schulter'],
        'haengen-klimmzugstange' => ['schulter'],
        'knieheben-haengend' => ['schulter', 'ruecken'],
        'bauchrad-kniend' => ['ruecken', 'schulter', 'knie'],
        'unterarmstuetz' => ['ruecken'],
        'vibration-ausfallschritt' => ['knie'],
        'vibration-unterarmstuetz' => ['ruecken'],
        'vibration-kniebeuge' => ['knie'],
        'hueftoeffner-reiterstand' => ['knie', 'huefte'],
        'hueftbeuger-dehnung' => ['knie'],
        'adduktoren-dehnung' => ['knie', 'huefte'],
        'vorbeuge-sitzend' => ['ruecken'],
        'brustdehnung-tuerrahmen' => ['schulter'],
        'kindhaltung' => ['knie'],
        'hampelmann-sanft' => ['knie'],
        'katzenbuckel-pferderuecken' => ['handgelenk', 'knie'],
        'band-schulterpass' => ['schulter'],
        'ausfallschritt-rotation' => ['knie'],
        'band-liegestuetz' => ['schulter', 'handgelenk'],
        'band-schulterdruecken' => ['schulter'],
        'band-ueberkopf-kniebeuge' => ['schulter', 'knie'],
        'band-kniebeuge-druecken' => ['schulter', 'knie'],
        'band-kniebeuge' => ['knie'],
        'band-kniebeuge-reverse-fly' => ['knie'],
        'band-ausfallschritt' => ['knie'],
        'band-ausfallschritt-rueckwaerts' => ['knie'],
        'band-kreuzheben' => ['ruecken'],
        'band-kreuzheben-einbeinig' => ['ruecken', 'knie'],
        'band-pull-through' => ['ruecken'],
        'band-rudern-vorgebeugt' => ['ruecken'],
        'band-vorgebeugter-fly' => ['ruecken'],
        'band-trizeps-kickback' => ['ruecken'],
        'band-crunch-kniend' => ['knie'],
        'band-holzhacker-kniend' => ['knie'],
        'band-kickback-po' => ['knie', 'handgelenk'],
        'band-klimmzug-knie' => ['schulter'],
        'band-klimmzug-fuss' => ['schulter'],
        'band-laufen-stationaer' => ['knie', 'huefte'],
    ];

    public function run(): void
    {
        /** @var list<array<string, mixed>> $items */
        $items = array_merge(
            require database_path('data/exercises.php'),
            require database_path('data/band_exercises.php'),
        );

        $equipmentIds = Equipment::query()->system()->pluck('id', 'slug');
        $bodyweightId = $equipmentIds[Equipment::BODYWEIGHT] ?? null;
        /** @var array<string, int> $regionIds */
        $regionIds = BodyRegion::query()->pluck('id', 'slug')->all();

        DB::transaction(function () use ($items, $equipmentIds, $bodyweightId, $regionIds): void {
            foreach ($items as $item) {
                /** @var list<string> $slugs */
                $slugs = $item['equipment'];
                $ids = collect($slugs)->map(fn (string $slug) => $equipmentIds[$slug])->all();
                if ($ids === [] && $bodyweightId !== null) {
                    $ids = [$bodyweightId];
                }

                $intensity = (int) $item['intensity'];
                $belt = $item['belt'] === null ? 0 : (int) $item['belt'];

                $exercise = Exercise::updateOrCreate(
                    ['slug' => $item['slug']],
                    [
                        'user_id' => null,
                        'name' => $item['name'],
                        'canonical_key' => CanonicalKey::make((string) $item['name']),
                        'category' => $item['category'],
                        'equipment_id' => $ids[0] ?? null,
                        'muscle_group' => $item['muscle'],
                        'duration_seconds' => $item['dur'],
                        'reps' => $item['reps'] ?? null,
                        'belt_level' => $item['belt'],
                        'difficulty_level' => max(1, min(5, $intensity + intdiv($belt + 1, 2))),
                        'intensity' => $intensity,
                        'load_level' => LoadLevel::fromIntensity($intensity),
                        'is_impact' => $item['impact'],
                        'joint_stress' => self::JOINT_STRESS[$item['slug']] ?? [],
                        'focus' => $item['focus'],
                        'steps' => $item['steps'],
                        'tips' => $item['tips'],
                    ],
                );

                $exercise->equipment()->sync($ids);
                $exercise->bodyRegions()->sync($this->regions($item, $regionIds));
            }
        });
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, int>  $regionIds
     * @return array<int, array{is_primary: bool, focus_weight: int}>
     */
    private function regions(array $item, array $regionIds): array
    {
        $slugs = self::REGION_OVERRIDES[$item['slug']] ?? self::REGIONS_BY_MUSCLE[$item['muscle']] ?? ['ganzkoerper'];

        // Karate-Techniken trainieren immer auch die Ganzkörper-Kette
        if ($item['category'] === 'karate_tech' && ! in_array('ganzkoerper', $slugs, true)) {
            $slugs[] = 'ganzkoerper';
        }

        $weights = [70, 40, 25];
        $sync = [];
        foreach ($slugs as $i => $slug) {
            $sync[$regionIds[$slug]] = ['is_primary' => $i === 0, 'focus_weight' => $weights[$i]];
        }

        return $sync;
    }
}
