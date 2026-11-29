<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Übung im Player tauschen – optional nur gegen eine leichtere („Zu schwer“).
 */
class SwapExerciseRequest extends FormRequest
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
            'easier' => ['sometimes', 'boolean'],
        ];
    }

    public function easier(): bool
    {
        return $this->boolean('easier');
    }
}
