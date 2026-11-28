<?php

namespace App\Http\Requests;

use App\Models\Workout;
use Illuminate\Foundation\Http\FormRequest;

class CompleteWorkoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        $workout = $this->route('workout');

        return $workout instanceof Workout && $this->user()?->can('update', $workout) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'duration_seconds' => ['required', 'integer', 'min:0', 'max:14400'],
        ];
    }
}
