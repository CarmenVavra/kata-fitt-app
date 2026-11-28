<?php

namespace App\Http\Resources;

use App\Models\Equipment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Gerät inkl. Aktiv-Status für die angemeldete Nutzerin.
 *
 * @mixin Equipment
 */
class EquipmentStateResource extends JsonResource
{
    public function __construct(Equipment $resource, private readonly bool $active)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'active' => $this->active,
        ];
    }
}
