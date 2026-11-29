<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $workout_id
 * @property int $exercise_id
 * @property int $position
 * @property int $phase_index
 * @property string $phase_name
 * @property int $duration_seconds
 * @property int $rest_seconds
 * @property list<int>|null $swapped_exercise_ids
 * @property-read Exercise $exercise
 */
class WorkoutItem extends Model
{
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = ['exercise_id', 'position', 'phase_index', 'phase_name', 'duration_seconds', 'rest_seconds', 'swapped_exercise_ids'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'phase_index' => 'integer',
            'duration_seconds' => 'integer',
            'rest_seconds' => 'integer',
            'swapped_exercise_ids' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Workout, $this>
     */
    public function workout(): BelongsTo
    {
        return $this->belongsTo(Workout::class);
    }

    /**
     * @return BelongsTo<Exercise, $this>
     */
    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }
}
