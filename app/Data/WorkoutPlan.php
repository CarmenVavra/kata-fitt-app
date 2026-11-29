<?php

namespace App\Data;

use App\Models\Equipment;
use Illuminate\Support\Collection;

/**
 * Vorschau einer Einheit (Dashboard), bevor Übungen ausgewählt werden.
 */
final readonly class WorkoutPlan
{
    /**
     * @param  list<array{name: string, description: string, minutes: int}>  $phases
     * @param  Collection<int, Equipment>  $equipment  Geräte, die heute zum Einsatz kommen
     * @param  list<string>  $availableSlugs  alle heute nutzbaren Geräte-Slugs (inkl. Körpergewicht)
     * @param  list<string>  $regions  gewählter Körperbereich-Fokus
     * @param  string|null  $gentleReason  'mode' (sanfter Modus) oder 'checkin' (letzter Check-in niedrig)
     */
    public function __construct(
        public string $dayType,
        public string $title,
        public string $subtitle,
        public int $minutes,
        public array $phases,
        public Collection $equipment,
        public array $availableSlugs,
        public bool $isShort,
        public bool $isGentle,
        public bool $isRotationDay,
        public array $regions = [],
        public ?string $gentleReason = null,
        public int $maxDifficulty = 5,
    ) {}
}
