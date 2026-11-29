<?php

namespace App\Http\Requests\Profile;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class DeleteAccountRequest extends FormRequest
{
    /**
     * @var string
     */
    protected $errorBag = 'deletion';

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
            'password' => ['required', 'current_password'],
        ];
    }

    /**
     * Die letzte Admin-Person darf sich nicht selbst löschen – sonst kann niemand mehr einladen.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->user();
                if ($user instanceof User && $user->isLastAdmin()) {
                    $validator->errors()->add('password', 'Du bist die einzige Admin-Person. Mache zuerst jemand anderen in der Verwaltung zur Admin.');
                }
            },
        ];
    }
}
