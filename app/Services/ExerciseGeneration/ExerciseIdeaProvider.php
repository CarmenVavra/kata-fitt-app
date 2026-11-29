<?php

namespace App\Services\ExerciseGeneration;

/**
 * Liefert Übungsideen in Prioritätsreihenfolge. Der Generator übernimmt
 * Deduplizierung und Speicherung – ein Provider darf also gern mehr Ideen liefern.
 *
 * Eigene (z. B. KI-gestützte) Provider implementieren dieses Interface und werden
 * in config/katafit.php unter generator.providers registriert. Fällt ein Provider
 * aus, nutzt der Generator automatisch den lokalen TemplateIdeaProvider.
 */
interface ExerciseIdeaProvider
{
    /**
     * @return list<ExerciseDraft>
     */
    public function ideas(GenerationRequest $request): array;
}
