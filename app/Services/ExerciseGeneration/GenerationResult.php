<?php

namespace App\Services\ExerciseGeneration;

use App\Models\Exercise;

final readonly class GenerationResult
{
    /**
     * @param  list<Exercise>  $created
     */
    public function __construct(
        public array $created,
        public int $skippedDuplicates,
        public string $provider,
    ) {}

    public function createdCount(): int
    {
        return count($this->created);
    }

    /**
     * Rückmeldung für die Nutzerin.
     */
    public function message(): string
    {
        $created = $this->createdCount();
        $text = match ($created) {
            0 => 'Keine neuen Übungen angelegt',
            1 => '1 neue Übung angelegt',
            default => $created.' neue Übungen angelegt',
        };

        $skipped = $this->skippedDuplicates;
        $text .= match ($skipped) {
            0 => '.',
            1 => ', 1 Duplikat übersprungen.',
            default => ', '.$skipped.' Duplikate übersprungen.',
        };

        if ($created === 0) {
            $text .= ' Für diese Auswahl gibt es schon alle passenden Varianten.';
        }

        return $text;
    }
}
