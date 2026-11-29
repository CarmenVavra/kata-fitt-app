<?php

namespace App\Services\ExerciseGeneration;

use RuntimeException;

class DuplicateExerciseException extends RuntimeException
{
    public function __construct(public readonly string $existingName)
    {
        parent::__construct('Diese Übung gibt es schon: „'.$existingName.'“.');
    }
}
