<?php

namespace App\Services\ExerciseGeneration;

use App\Models\Exercise;
use App\Models\User;
use App\Support\CanonicalKey;
use Illuminate\Support\Collection;

/**
 * Erkennt doppelte Übungen für eine Nutzerin (Standard-Katalog + eigene Übungen).
 *
 * Duplikat, wenn
 *  1. der normalisierte canonical_key identisch ist, oder
 *  2. Gerät und primärer Körperbereich übereinstimmen und die Namen sehr ähnlich sind.
 */
class ExerciseDeduplicator
{
    public const SIMILARITY_THRESHOLD = 85.0;

    /** @var Collection<int, array{id: int, name: string, key: string, gear: string, region: string|null}> */
    private Collection $known;

    public function __construct(private readonly User $user, ?int $ignoreId = null)
    {
        $this->known = Exercise::query()
            ->visibleTo($user)
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->with(['equipment', 'bodyRegions'])
            ->get()
            ->map(fn (Exercise $e): array => [
                'id' => $e->id,
                'name' => $e->name,
                'key' => $e->canonical_key !== '' ? $e->canonical_key : CanonicalKey::make($e->name),
                'gear' => $e->gearSlug(),
                'region' => $e->primaryRegion()?->slug,
            ]);
    }

    public static function for(User $user, ?int $ignoreId = null): self
    {
        return new self($user, $ignoreId);
    }

    /**
     * Name der bereits vorhandenen Übung oder null.
     */
    public function duplicateOf(string $name, string $gearSlug, ?string $primaryRegion): ?string
    {
        $key = CanonicalKey::make($name);

        $match = $this->known->first(fn (array $k): bool => $k['key'] === $key
            || ($k['gear'] === $gearSlug
                && $k['region'] === $primaryRegion
                && CanonicalKey::similarity($k['key'], $key) >= self::SIMILARITY_THRESHOLD));

        return $match['name'] ?? null;
    }

    public function isDuplicate(ExerciseDraft $draft): bool
    {
        return $this->duplicateOf($draft->name, $draft->gearSlug, $draft->primaryRegion()) !== null;
    }

    /**
     * Neu gespeicherte Übung für weitere Prüfungen derselben Runde merken.
     */
    public function remember(Exercise $exercise, string $gearSlug, ?string $primaryRegion): void
    {
        $this->known->push([
            'id' => $exercise->id,
            'name' => $exercise->name,
            'key' => $exercise->canonical_key,
            'gear' => $gearSlug,
            'region' => $primaryRegion,
        ]);
    }

    public function user(): User
    {
        return $this->user;
    }
}
