<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Services\InvitationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvitationRequest extends FormRequest
{
    /**
     * @var string
     */
    protected $errorBag = 'invitation';

    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::enum(UserRole::class)],
            'note' => ['nullable', 'string', 'max:120'],
            'days' => ['required', 'integer', Rule::in(InvitationService::DAY_OPTIONS)],
        ];
    }

    public function role(): UserRole
    {
        return UserRole::from((string) $this->validated('role'));
    }
}
