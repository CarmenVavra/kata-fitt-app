<?php

namespace App\Http\Requests;

use App\Enums\ExerciseCategory;
use App\Enums\JointArea;
use App\Enums\LoadLevel;
use App\Models\Exercise;
use App\Services\ExerciseGeneration\ExerciseDraft;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Eigene Übung anlegen oder bearbeiten.
 */
class SaveExerciseRequest extends FormRequest
{
    /**
     * @var string
     */
    protected $errorBag = 'exercise';

    public function authorize(): bool
    {
        $exercise = $this->route('exercise');

        return $this->user() !== null
            && (! $exercise instanceof Exercise || $this->user()->can('update', $exercise));
    }

    protected function prepareForValidation(): void
    {
        // Schritte kommen als Textfeld (eine Zeile pro Schritt)
        $steps = preg_split('/\R/', (string) $this->input('steps_text')) ?: [];

        $this->merge([
            'steps' => array_values(array_filter(array_map('trim', $steps), fn (string $s): bool => $s !== '')),
            'tips' => array_values(array_map(fn ($t): string => trim((string) $t), (array) $this->input('tips', []))),
            'regions' => array_values(array_diff((array) $this->input('regions', []), [$this->input('region')])),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:80'],
            'category' => ['required', Rule::enum(ExerciseCategory::class)],
            'equipment_slug' => ['required', 'string', Rule::exists('equipment', 'slug')->where('user_id', $this->user()?->id)],
            'region' => ['required', 'string', Rule::exists('body_regions', 'slug')],
            'regions' => ['array', 'max:3'],
            'regions.*' => ['string', Rule::exists('body_regions', 'slug')],
            'joints' => ['array'],
            'joints.*' => ['string', Rule::in(JointArea::values())],
            'difficulty_level' => ['required', 'integer', 'between:1,5'],
            'load_level' => ['required', Rule::enum(LoadLevel::class)],
            'duration_seconds' => ['required', 'integer', 'between:10,600'],
            'reps' => ['nullable', 'string', 'max:40'],
            'focus' => ['required', 'string', 'max:160'],
            'steps' => ['required', 'array', 'min:2', 'max:8'],
            'steps.*' => ['string', 'max:200'],
            'tips' => ['required', 'array', 'size:3'],
            'tips.*' => ['required', 'string', 'max:60'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'steps.min' => 'Bitte beschreibe mindestens 2 Schritte (eine Zeile pro Schritt).',
            'tips.*.required' => 'Bitte gib alle 3 Haltungshinweise an.',
        ];
    }

    public function toDraft(): ExerciseDraft
    {
        $load = LoadLevel::from((string) $this->validated('load_level'));

        /** @var list<string> $steps */
        $steps = $this->validated('steps');
        /** @var list<string> $tips */
        $tips = $this->validated('tips');
        /** @var list<string> $secondary */
        $secondary = $this->validated('regions', []);
        /** @var list<string> $joints */
        $joints = array_values(array_unique($this->validated('joints', [])));

        return new ExerciseDraft(
            name: (string) $this->validated('name'),
            category: ExerciseCategory::from((string) $this->validated('category')),
            gearSlug: (string) $this->validated('equipment_slug'),
            regions: array_values(array_unique([(string) $this->validated('region'), ...$secondary])),
            steps: $steps,
            tips: $tips,
            focus: (string) $this->validated('focus'),
            durationSeconds: (int) $this->validated('duration_seconds'),
            reps: $this->validated('reps'),
            difficulty: (int) $this->validated('difficulty_level'),
            load: $load,
            joints: $joints,
        );
    }
}
