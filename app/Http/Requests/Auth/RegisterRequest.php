<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'confirmed', Password::defaults()],
            'equipment' => ['nullable', 'array'],
            'equipment.*' => ['string', Rule::exists('equipment', 'slug')->where('is_bodyweight', 0)->whereNull('user_id')],
            'skip_equipment' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    /**
     * @return list<string>
     */
    public function equipmentSlugs(): array
    {
        if ($this->boolean('skip_equipment')) {
            return [];
        }

        /** @var list<string> */
        return array_values((array) $this->validated('equipment', []));
    }
}
