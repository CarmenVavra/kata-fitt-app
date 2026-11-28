<?php

namespace App\Models;

use App\Enums\ExerciseCategory;
use App\Support\Belts;
use Database\Factories\ExerciseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property ExerciseCategory $category
 * @property string $muscle_group
 * @property int $duration_seconds
 * @property int|null $belt_level
 * @property int $intensity
 * @property bool $is_impact
 * @property string $focus
 * @property list<string> $steps
 * @property list<string> $tips
 * @property-read Collection<int, Equipment> $equipment
 */
class Exercise extends Model
{
    /** @use HasFactory<ExerciseFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug', 'name', 'category', 'muscle_group', 'duration_seconds', 'belt_level',
        'intensity', 'is_impact', 'focus', 'steps', 'tips',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ExerciseCategory::class,
            'duration_seconds' => 'integer',
            'belt_level' => 'integer',
            'intensity' => 'integer',
            'is_impact' => 'boolean',
            'steps' => 'array',
            'tips' => 'array',
        ];
    }

    /**
     * @return BelongsToMany<Equipment, $this>
     */
    public function equipment(): BelongsToMany
    {
        return $this->belongsToMany(Equipment::class);
    }

    /**
     * Hauptgerät für Anzeige (erstes Nicht-Körpergewicht-Gerät).
     */
    public function primaryEquipment(): ?Equipment
    {
        return $this->equipment->first(fn (Equipment $e): bool => ! $e->is_bodyweight);
    }

    public function beltLabel(): string
    {
        return Belts::exerciseLabel($this->belt_level);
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
