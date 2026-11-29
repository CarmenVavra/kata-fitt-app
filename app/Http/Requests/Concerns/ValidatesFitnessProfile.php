<?php

namespace App\Http\Requests\Concerns;

use App\Enums\JointArea;
use App\Support\FitnessLevels;
use Illuminate\Validation\Rule;

/**
 * Gemeinsame Regeln für Fitness-Stufe, sanften Modus und Beschwerden (Registrierung & Profil).
 */
trait ValidatesFitnessProfile
{
    /**
     * @return array<string, mixed>
     */
    protected function fitnessRules(): array
    {
        return [
            'fitness_level' => ['required', 'integer', 'between:'.FitnessLevels::MIN.','.FitnessLevels::MAX],
            'gentle_mode' => ['nullable', 'boolean'],
            'joint_limits' => ['nullable', 'array'],
            'joint_limits.*' => ['string', Rule::in(JointArea::values())],
        ];
    }

    public function fitnessLevel(): int
    {
        return (int) $this->validated('fitness_level');
    }

    public function gentleMode(): bool
    {
        return $this->boolean('gentle_mode');
    }

    /**
     * @return list<string>
     */
    public function jointLimits(): array
    {
        /** @var list<string> */
        return array_values(array_unique((array) $this->validated('joint_limits', [])));
    }
}
