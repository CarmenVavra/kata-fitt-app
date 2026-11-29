<?php

namespace App\Http\Resources;

use App\Models\WorkoutItem;
use App\Support\ExerciseMedia;
use App\Support\Glyphs;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Daten einer Übung für den Workout-Player.
 *
 * @mixin WorkoutItem
 */
class WorkoutItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $exercise = $this->exercise;
        $gear = $exercise->primaryEquipment();

        return [
            'id' => $this->id,
            'name' => $exercise->name,
            'slug' => $exercise->slug,
            'phase' => $this->phase_name,
            'category' => $exercise->category->label(),
            'tone' => $exercise->category->tone(),
            'tone_class' => $exercise->category->toneClasses(),
            'gear_name' => $gear !== null ? $gear->name : 'Ohne Gerät',
            'gear_glyph' => $gear !== null ? $gear->glyph : Glyphs::path('person'),
            'tips' => $exercise->tips,
            'duration' => $this->duration_seconds,
            'rest' => $this->rest_seconds,
            'regions' => $exercise->bodyRegions->pluck('short_name')->all(),
            'load' => $exercise->load_level->label(),
            'reps' => $exercise->reps,
            'media' => ExerciseMedia::for($exercise->slug),
        ];
    }
}
