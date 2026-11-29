<?php

namespace App\Services\ExerciseGeneration;

use App\Models\Equipment;
use App\Models\User;

/**
 * Was soll generiert werden? Entweder für ein Gerät oder für Körperbereiche.
 */
final readonly class GenerationRequest
{
    /**
     * @param  list<string>  $regions  Körperbereich-Slugs (leer = alle)
     * @param  list<string>  $availableGear  erlaubte Geräte-Slugs (inkl. Körpergewicht)
     */
    public function __construct(
        public User $user,
        public ?Equipment $device,
        public array $regions,
        public array $availableGear,
        public int $count,
    ) {}
}
