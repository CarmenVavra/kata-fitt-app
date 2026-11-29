<?php

namespace App\Http\Requests\Profile;

use App\Models\Equipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Gerät anlegen oder bearbeiten (Name, Slug, 50+-Hinweis, Aktiv-Status).
 */
class SaveEquipmentRequest extends FormRequest
{
    /**
     * Eigener Fehler-Bag, damit das Geräte-Formular wieder geöffnet wird.
     *
     * @var string
     */
    protected $errorBag = 'device';

    public function authorize(): bool
    {
        $device = $this->route('equipment');

        return $this->user() !== null
            && (! $device instanceof Equipment || $this->user()->can('update', $device));
    }

    protected function prepareForValidation(): void
    {
        $slug = trim((string) $this->input('slug'));

        // Standard-Geräte behalten ihren Slug – darüber hängen die Katalog-Übungen dran
        $device = $this->route('equipment');
        if ($device instanceof Equipment && Equipment::query()->system()->where('slug', $device->slug)->exists()) {
            $slug = $device->slug;
        }

        $this->merge([
            'slug' => Str::slug($slug !== '' ? $slug : (string) $this->input('name')),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $device = $this->route('equipment');
        $unique = Rule::unique('equipment', 'slug')->where('user_id', $this->user()?->id);
        if ($device instanceof Equipment) {
            $unique->ignore($device->id);
        }

        return [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'slug' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9-]+$/', Rule::notIn([Equipment::BODYWEIGHT]), $unique],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.unique' => 'Ein Gerät mit diesem Kurznamen hast du schon.',
            'slug.not_in' => 'Dieser Kurzname ist für „Ohne Gerät“ reserviert.',
        ];
    }
}
