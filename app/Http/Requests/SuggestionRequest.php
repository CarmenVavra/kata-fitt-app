<?php

namespace App\Http\Requests;

use App\Services\FitnessProfileService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Vorschlag auf „Heute“ annehmen oder ablehnen.
 */
class SuggestionRequest extends FormRequest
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
            'type' => ['required', Rule::in(FitnessProfileService::TYPES)],
            'action' => ['required', Rule::in(['accept', 'dismiss'])],
        ];
    }

    public function type(): string
    {
        return (string) $this->validated('type');
    }

    public function accepted(): bool
    {
        return $this->validated('action') === 'accept';
    }
}
