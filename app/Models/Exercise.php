<?php

namespace App\Models;

use App\Enums\ExerciseCategory;
use App\Enums\LoadLevel;
use App\Support\Belts;
use Database\Factories\ExerciseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Übung. user_id = null → Standard-Katalog für alle; sonst eigene/generierte Übung.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $slug
 * @property string $name
 * @property string $canonical_key
 * @property ExerciseCategory $category
 * @property int|null $equipment_id
 * @property string $muscle_group
 * @property int $duration_seconds
 * @property string|null $reps
 * @property int|null $belt_level
 * @property int $difficulty_level
 * @property int $intensity
 * @property LoadLevel $load_level
 * @property bool $is_impact
 * @property list<string>|null $joint_stress
 * @property string $focus
 * @property list<string> $steps
 * @property list<string> $tips
 * @property string|null $media_path
 * @property bool $is_generated
 * @property Carbon|null $archived_at
 * @property-read Collection<int, Equipment> $equipment
 * @property-read Collection<int, BodyRegion> $bodyRegions
 */
class Exercise extends Model
{
    /** @use HasFactory<ExerciseFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id', 'slug', 'name', 'canonical_key', 'category', 'equipment_id', 'muscle_group', 'duration_seconds', 'reps',
        'belt_level', 'difficulty_level', 'intensity', 'load_level', 'is_impact', 'joint_stress', 'focus', 'steps', 'tips',
        'media_path', 'is_generated', 'archived_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['difficulty_level' => 2, 'load_level' => 'moderate', 'is_generated' => false, 'muscle_group' => 'full'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'equipment_id' => 'integer',
            'category' => ExerciseCategory::class,
            'load_level' => LoadLevel::class,
            'duration_seconds' => 'integer',
            'belt_level' => 'integer',
            'difficulty_level' => 'integer',
            'intensity' => 'integer',
            'is_impact' => 'boolean',
            'joint_stress' => 'array',
            'is_generated' => 'boolean',
            'steps' => 'array',
            'tips' => 'array',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * Belastet die Übung eines der zu schonenden Gelenke?
     *
     * @param  list<string>  $limits
     */
    public function stressesAny(array $limits): bool
    {
        return $limits !== [] && array_intersect($this->joint_stress ?? [], $limits) !== [];
    }

    /**
     * Standard-Katalog + eigene, nicht archivierte Übungen der Nutzerin.
     *
     * @param  Builder<Exercise>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereNull('archived_at')
            ->where(fn (Builder $q) => $q->whereNull('user_id')->orWhere('user_id', $user->id));
    }

    /**
     * Benötigte Geräte (inkl. „Ohne Gerät“).
     *
     * @return BelongsToMany<Equipment, $this>
     */
    public function equipment(): BelongsToMany
    {
        return $this->belongsToMany(Equipment::class);
    }

    /**
     * @return BelongsTo<Equipment, $this>
     */
    public function mainEquipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsToMany<BodyRegion, $this>
     */
    public function bodyRegions(): BelongsToMany
    {
        return $this->belongsToMany(BodyRegion::class, 'exercise_body_region')
            ->withPivot(['is_primary', 'focus_weight'])
            ->orderByPivot('is_primary', 'desc')
            ->orderByPivot('focus_weight', 'desc');
    }

    public function primaryRegion(): ?BodyRegion
    {
        return $this->bodyRegions->first();
    }

    /**
     * @return list<string>
     */
    public function regionSlugs(): array
    {
        return $this->bodyRegions->pluck('slug')->values()->all();
    }

    /**
     * Hauptgerät für Anzeige (erstes Nicht-Körpergewicht-Gerät).
     */
    public function primaryEquipment(): ?Equipment
    {
        return $this->equipment->first(fn (Equipment $e): bool => ! $e->is_bodyweight);
    }

    /**
     * Slug des Hauptgeräts (Körpergewicht, falls keins nötig).
     */
    public function gearSlug(): string
    {
        return $this->primaryEquipment()->slug ?? Equipment::BODYWEIGHT;
    }

    public function beltLabel(): string
    {
        return Belts::exerciseLabel($this->belt_level);
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    /**
     * Prüft, ob alle benötigten Geräte verfügbar sind.
     *
     * @param  list<string>  $availableSlugs
     */
    public function isPossibleWith(array $availableSlugs): bool
    {
        return $this->equipment
            ->reject(fn (Equipment $e): bool => $e->is_bodyweight)
            ->every(fn (Equipment $e): bool => in_array($e->slug, $availableSlugs, true));
    }
}
