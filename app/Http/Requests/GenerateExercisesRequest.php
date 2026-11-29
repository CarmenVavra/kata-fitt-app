<?php

namespace App\Http\Requests;

use App\Services\ExerciseGeneratorService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Übungen generieren – für Körperbereiche (Dojo) oder ein Gerät (Profil).
 */
class GenerateExercisesRequest extends FormRequest
{
    /**
     * @var string
     */
    protected $errorBag = 'generate';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $forRegions = $this->route('equipment') === null;

        return [
            'count' => ['nullable', 'integer', 'between:1,'.ExerciseGeneratorService::MAX_COUNT],
            'regions' => [$forRegions ? 'required' : 'nullable', 'array', 'min:1'],
            'regions.*' => ['string', Rule::exists('body_regions', 'slug')],
            'only_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['regions.required' => 'Bitte wähle mindestens einen Körperbereich.'];
    }

    public function count(): int
    {
        return (int) ($this->validated('count') ?? 5);
    }

    /**
     * @return list<string>
     */
    public function regions(): array
    {
        return array_values((array) $this->validated('regions', []));
    }
}
