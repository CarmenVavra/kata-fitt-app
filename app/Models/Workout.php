<?php

namespace App\Models;

use App\Enums\WorkoutStatus;
use Database\Factories\WorkoutFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * @property int $id
 * @property int $user_id
 * @property string $day_type
 * @property bool $is_short
 * @property bool $is_gentle
 * @property WorkoutStatus $status
 * @property int $planned_minutes
 * @property list<array{name: string, description: string, minutes: int}> $phases
 * @property list<string> $equipment
 * @property int|null $duration_seconds
 * @property int $xp_earned
 * @property bool $streak_increased
 * @property int|null $joint_rating
 * @property int|null $energy_rating
 * @property Carbon $started_at
 * @property Carbon|null $completed_at
 * @property-read User $user
 * @property-read Collection<int, WorkoutItem> $items
 */
class Workout extends Model
{
    /** @use HasFactory<WorkoutFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'day_type', 'is_short', 'is_gentle', 'status', 'planned_minutes', 'phases', 'equipment',
        'duration_seconds', 'xp_earned', 'streak_increased', 'joint_rating', 'energy_rating',
        'started_at', 'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_short' => 'boolean',
            'is_gentle' => 'boolean',
            'status' => WorkoutStatus::class,
            'planned_minutes' => 'integer',
            'phases' => 'array',
            'equipment' => 'array',
            'duration_seconds' => 'integer',
            'xp_earned' => 'integer',
            'streak_increased' => 'boolean',
            'joint_rating' => 'integer',
            'energy_rating' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<WorkoutItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(WorkoutItem::class)->orderBy('position');
    }

    /**
     * @param  Builder<Workout>  $query
     */
    public function scopeCompleted(Builder $query): void
    {
        $query->where('status', WorkoutStatus::Completed->value);
    }

    public function title(): string
    {
        return (string) config("katafit.plans.{$this->day_type}.title");
    }

    public function needsGentleFollowUp(): bool
    {
        $threshold = (int) config('katafit.gentle_threshold');

        return ($this->joint_rating !== null && $this->joint_rating <= $threshold)
            || ($this->energy_rating !== null && $this->energy_rating <= $threshold);
    }
}
