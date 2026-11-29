<?php

namespace App\Http\Requests;

use App\Data\WorkoutOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTodayOptionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'short' => ['sometimes', 'boolean'],
            'adjust' => ['sometimes', 'boolean'],
            'day_type' => ['nullable', Rule::in(['A', 'B', 'C'])],
            'equipment' => ['nullable', 'array'],
            'equipment.*' => ['string', Rule::exists('equipment', 'slug')->where('is_bodyweight', 0)->where('user_id', $this->user()?->id)],
            'regions' => ['nullable', 'array'],
            'regions.*' => ['string', Rule::exists('body_regions', 'slug')],
            'reset' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Führt die neuen Werte mit der bisherigen Tagesauswahl zusammen.
     */
    public function mergeInto(WorkoutOptions $current): WorkoutOptions
    {
        if ($this->boolean('reset')) {
            return new WorkoutOptions;
        }

        $dayType = $current->dayType;
        $equipment = $current->equipment;
        $regions = $current->regions;

        if ($this->boolean('adjust')) {
            $dayType = $this->validated('day_type');
            /** @var list<string> $equipment */
            $equipment = array_values((array) $this->validated('equipment', []));
            /** @var list<string> $regions */
            $regions = array_values((array) $this->validated('regions', []));
        }

        return new WorkoutOptions(
            dayType: $dayType,
            short: $this->has('short') ? $this->boolean('short') : $current->short,
            equipment: $equipment,
            regions: $regions,
        );
    }
}
