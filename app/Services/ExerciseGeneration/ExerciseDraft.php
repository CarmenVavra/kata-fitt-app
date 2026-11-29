<?php

namespace App\Services\ExerciseGeneration;

use App\Enums\ExerciseCategory;
use App\Enums\LoadLevel;
use App\Support\CanonicalKey;

/**
 * Entwurf einer Übung (aus Vorlage, KI-Provider oder Formular), noch nicht gespeichert.
 */
final readonly class ExerciseDraft
{
    /**
     * @param  list<string>  $regions  Körperbereich-Slugs, primärer zuerst
     * @param  list<string>  $steps
     * @param  list<string>  $tips  genau 3 Haltungshinweise
     * @param  list<string>  $joints  besonders belastete Gelenke (JointArea-Werte)
     */
    public function __construct(
        public string $name,
        public ExerciseCategory $category,
        public string $gearSlug,
        public array $regions,
        public array $steps,
        public array $tips,
        public string $focus,
        public int $durationSeconds = 40,
        public ?string $reps = null,
        public int $difficulty = 2,
        public LoadLevel $load = LoadLevel::Moderate,
        public bool $isImpact = false,
        public ?int $beltLevel = null,
        public array $joints = [],
    ) {}

    public function canonicalKey(): string
    {
        return CanonicalKey::make($this->name);
    }

    public function primaryRegion(): ?string
    {
        return $this->regions[0] ?? null;
    }
}
