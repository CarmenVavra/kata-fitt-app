<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserSettingsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'theme' => $this->theme,
            'sound_gong' => $this->sound_gong,
            'sound_countdown' => $this->sound_countdown,
            'reminder_enabled' => $this->reminder_enabled,
            'volume' => $this->volume,
        ];
    }
}
