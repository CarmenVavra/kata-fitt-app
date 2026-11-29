<?php

namespace App\Services\ExerciseGeneration;

use App\Enums\ExerciseCategory;
use App\Enums\LoadLevel;
use App\Models\Equipment;

/**
 * Lokaler, deterministischer Provider: kombiniert hochwertige Bewegungsvorlagen
 * mit Variationen (Tempo, Stand, Griff, Intensität) und passenden Haltungshinweisen.
 * Funktioniert ohne Netz und API-Key (Tests, Offline, Demo).
 */
class TemplateIdeaProvider implements ExerciseIdeaProvider
{
    /** @var array{gear: array<string, array{phrase: string, setup: string|null}>, aliases: array<string, list<string>>, movements: list<array<string, mixed>>, variations: list<array<string, mixed>>}|null */
    private ?array $data = null;

    public function ideas(GenerationRequest $request): array
    {
        $data = $this->data();
        $pairs = $request->device !== null
            ? $this->pairsForDevice($request->device, $data['movements'])
            : $this->pairsForRegions($request->regions, $request->availableGear, $data['movements']);

        if ($pairs === []) {
            return [];
        }

        // Runde 0 = Grundform, danach je eine Variation – so entsteht früh Abwechslung
        $rounds = count($data['variations']) + 1;
        $ideas = [];
        for ($round = 0; $round < $rounds; $round++) {
            foreach ($pairs as [$movement, $gearSlug, $deviceName, $templateKey]) {
                $variation = $round === 0 ? null : $this->variationFor($movement, $data['variations'], $round - 1);
                if ($round > 0 && $variation === null) {
                    continue;
                }
                $ideas[] = $this->draft($movement, $gearSlug, $deviceName, $templateKey, $variation);
            }
        }

        return $ideas;
    }

    /**
     * Vorlagen-Schlüssel für ein Gerät: Standard-Slug oder erkannter Gerätetyp
     * (z. B. eigenes Gerät „Blackroll“ → Faszienrolle). Null = keine eigenen Vorlagen.
     */
    public function templateKey(string $slug, ?string $name = null): ?string
    {
        $data = $this->data();
        if ($slug !== '*' && isset($data['gear'][$slug])) {
            return $slug;
        }

        $haystack = mb_strtolower($slug.' '.$name);
        foreach ($data['aliases'] as $key => $patterns) {
            foreach ($patterns as $pattern) {
                if (str_contains($haystack, $pattern)) {
                    return $key;
                }
            }
        }

        return null;
    }

    /**
     * @param  list<array<string, mixed>>  $movements
     * @return list<array{0: array<string, mixed>, 1: string, 2: string|null, 3: string}>
     */
    private function pairsForDevice(Equipment $device, array $movements): array
    {
        $key = $this->templateKey($device->slug, $device->name);
        $matching = $key === null ? [] : array_filter($movements, fn (array $m): bool => in_array($key, $m['gear'], true));

        if ($key !== null && $matching !== []) {
            return array_values(array_map(fn (array $m): array => [$m, $device->slug, null, $key], $matching));
        }

        // Eigenes Gerät ohne Vorlagen: allgemeine Bewegungsmuster mit Gerätename
        $generic = array_filter($movements, fn (array $m): bool => in_array('*', $m['gear'], true));

        return array_values(array_map(fn (array $m): array => [$m, $device->slug, $device->short_name, '*'], $generic));
    }

    /**
     * @param  list<string>  $regions
     * @param  list<string>  $available
     * @param  list<array<string, mixed>>  $movements
     * @return list<array{0: array<string, mixed>, 1: string, 2: string|null, 3: string}>
     */
    private function pairsForRegions(array $regions, array $available, array $movements): array
    {
        $matches = fn (array $m, bool $primaryOnly): bool => $regions === []
            || ($primaryOnly ? in_array($m['regions'][0], $regions, true) : array_intersect($m['regions'], $regions) !== []);

        // Erst primärer Bereich, dann sekundäre Treffer
        $primary = array_filter($movements, fn (array $m): bool => $matches($m, true));
        $secondary = array_filter($movements, fn (array $m): bool => ! $matches($m, true) && $matches($m, false));

        // Verfügbare Geräte-Slugs ihrem Vorlagen-Schlüssel zuordnen (auch eigene Geräte wie „blackroll“)
        $byKey = [];
        foreach ($available as $slug) {
            $key = $this->templateKey($slug);
            if ($key !== null) {
                $byKey[$key][] = $slug;
            }
        }

        $pairs = [];
        foreach ([...$primary, ...$secondary] as $movement) {
            foreach ($movement['gear'] as $gear) {
                foreach ($byKey[$gear] ?? [] as $slug) {
                    $pairs[] = [$movement, $slug, null, $gear];
                }
            }
        }

        return $pairs;
    }

    /**
     * n-te passende Variation einer Bewegung (oder null).
     *
     * @param  array<string, mixed>  $movement
     * @param  list<array<string, mixed>>  $variations
     * @return array<string, mixed>|null
     */
    private function variationFor(array $movement, array $variations, int $n): ?array
    {
        $fitting = array_values(array_filter(
            $variations,
            fn (array $v): bool => array_intersect($v['needs'], $movement['tags']) !== [],
        ));

        return $fitting[$n] ?? null;
    }

    /**
     * @param  array<string, mixed>  $movement
     * @param  array<string, mixed>|null  $variation
     */
    private function draft(array $movement, string $gearSlug, ?string $deviceName, string $templateKey, ?array $variation): ExerciseDraft
    {
        $gear = $this->data()['gear'][$templateKey] ?? $this->data()['gear']['*'];
        $phrase = str_replace('{device}', (string) $deviceName, $gear['phrase']);
        $setup = $gear['setup'] !== null ? str_replace('{device}', (string) $deviceName, $gear['setup']) : null;

        // Manche Vorlagen nennen das Gerät schon im Namen („… auf der Faszienrolle“)
        $name = trim($movement['name'].' '.(($movement['own_phrase'] ?? false) ? '' : $phrase));
        if ($variation !== null) {
            $name .= ' – '.$variation['suffix'];
        }

        /** @var list<string> $steps */
        $steps = $movement['steps'];
        if ($setup !== null) {
            array_unshift($steps, $setup);
        }
        if ($variation !== null) {
            $steps[] = $variation['step'];
        }

        /** @var list<string> $tips */
        $tips = $movement['tips'];
        if ($variation !== null) {
            $tips = [$tips[0], $tips[1], $variation['tip']];
        }

        $intensity = max(1, min(3, (int) $movement['intensity'] + (int) ($variation['intensity'] ?? 0)));
        $load = ($variation['gentle'] ?? false) ? LoadLevel::Gentle : LoadLevel::fromIntensity($intensity);

        return new ExerciseDraft(
            name: $name,
            category: ExerciseCategory::from($movement['category']),
            gearSlug: $gearSlug,
            regions: $movement['regions'],
            steps: $steps,
            tips: $tips,
            focus: $movement['focus'],
            durationSeconds: (int) $movement['dur'],
            reps: $movement['reps'],
            difficulty: max(1, min(5, $intensity + (int) ($variation['difficulty'] ?? 0))),
            load: $load,
            joints: array_values(array_unique([...($movement['joints'] ?? []), ...($variation['joints'] ?? [])])),
        );
    }

    /**
     * @return array{gear: array<string, array{phrase: string, setup: string|null}>, aliases: array<string, list<string>>, movements: list<array<string, mixed>>, variations: list<array<string, mixed>>}
     */
    private function data(): array
    {
        return $this->data ??= require database_path('data/exercise_templates.php');
    }
}
