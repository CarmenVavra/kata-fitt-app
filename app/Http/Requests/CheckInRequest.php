<?php

namespace App\Http\Requests;

use App\Enums\WorkoutStatus;
use App\Models\Workout;
use Illuminate\Foundation\Http\FormRequest;

class CheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        $workout = $this->route('workout');

        return $workout instanceof Workout
            && $workout->status === WorkoutStatus::Completed
            && $this->user()?->can('update', $workout) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'joint_rating' => ['required', 'integer', 'between:1,5'],
            'energy_rating' => ['required', 'integer', 'between:1,5'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'joint_rating' => 'Gelenke',
            'energy_rating' => 'Energie',
        ];
    }
}
