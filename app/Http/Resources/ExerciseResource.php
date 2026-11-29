<?php

namespace App\Http\Resources;

use App\Enums\JointArea;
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

        $user = $request->user();

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'is_own' => $user !== null && $this->user_id === $user->id,
            'is_generated' => $this->is_generated,
            'name' => $this->name,
            'category' => $this->category->value,
            'category_label' => $this->category->label(),
            'tone' => $this->category->tone(),
            'tone_class' => $this->category->toneClasses(),
            'equipment_slugs' => $this->equipment->pluck('slug')->all(),
            'gear_slug' => $this->gearSlug(),
            'regions' => $this->bodyRegions->pluck('slug')->all(),
            'region_names' => $this->bodyRegions->pluck('short_name')->all(),
            'joints' => $this->joint_stress ?? [],
            'joint_names' => JointArea::labelsFor($this->joint_stress ?? []),
            'difficulty' => $this->difficulty_level,
            'load_level' => $this->load_level->value,
            'load' => $this->load_level->label(),
            'reps' => $this->reps,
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
