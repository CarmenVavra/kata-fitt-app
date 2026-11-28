<?php

namespace App\Http\Resources;

use App\Models\Equipment;
use App\Models\Exercise;
use App\Support\Belts;
use App\Support\ExerciseMedia;
use App\Support\Glyphs;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Übung für die Dojo-Bibliothek (Karte + Detailansicht).
 *
 * @mixin Exercise
 */
class ExerciseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $gear = $this->primaryEquipment();

        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'category' => $this->category->value,
            'category_label' => $this->category->label(),
            'tone' => $this->category->tone(),
            'equipment_slugs' => $this->equipment->pluck('slug')->all(),
            'gear_name' => $gear instanceof Equipment ? $gear->name : 'Ohne Gerät',
            'gear_glyph' => $gear instanceof Equipment ? $gear->glyph : Glyphs::path('person'),
            'belt' => $this->beltLabel(),
            'belt_color' => Belts::color($this->belt_level),
            'duration' => $this->duration_seconds,
            'focus' => $this->focus,
            'steps' => $this->steps,
            'tips' => $this->tips,
            'media' => ExerciseMedia::for($this->slug),
        ];
    }
}
