<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\ValidatesFitnessProfile;
use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class RegisterRequest extends FormRequest
{
    use ValidatesFitnessProfile;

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
            ...$this->fitnessRules(),
            'health_ack' => ['accepted'],
            'code' => ['required', 'string', 'max:30'],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'confirmed', Password::defaults()],
            'equipment' => ['nullable', 'array'],
            'equipment.*' => ['string', Rule::exists('equipment', 'slug')->where('is_bodyweight', 0)->whereNull('user_id')],
            'skip_equipment' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Bitte gib deinen Einladungscode ein.',
            'health_ack.accepted' => 'Bitte bestätige den Gesundheitshinweis.',
        ];
    }

    /**
     * Code früh prüfen, damit die Fehlermeldung direkt am Feld steht
     * (endgültig eingelöst wird er erst gesperrt in der Transaktion).
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('code')) {
                    return;
                }

                if (app(InvitationService::class)->findUsable((string) $this->input('code')) === null) {
                    $validator->errors()->add('code', InvitationService::invalidMessage());
                }
            },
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
