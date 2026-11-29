<?php

namespace App\Models;

use Database\Factories\EquipmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Fitnessgerät. user_id = null → System-Katalog (Vorlage für neue Konten und
 * Referenz der Standard-Übungen); sonst Gerät einer Nutzerin. Verknüpfung über den Slug.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $slug
 * @property string $name
 * @property string $short_name
 * @property string|null $description
 * @property string $glyph
 * @property bool $is_bodyweight
 * @property bool $is_active
 * @property int $sort_order
 */
class Equipment extends Model
{
    /** @use HasFactory<EquipmentFactory> */
    use HasFactory;

    public const BODYWEIGHT = 'koerpergewicht';

    /** Neutrales Geräte-Icon für eigene Geräte */
    public const CUSTOM_GLYPH = 'M4 9h16v9a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1zM9 9V6a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3M4 13h16';

    protected $table = 'equipment';

    /**
     * @var list<string>
     */
    protected $fillable = ['user_id', 'slug', 'name', 'short_name', 'description', 'glyph', 'is_bodyweight', 'is_active', 'sort_order'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_active' => true, 'is_bodyweight' => false, 'sort_order' => 0];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'is_bodyweight' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * System-Katalog (keiner Nutzerin zugeordnet).
     *
     * @param  Builder<Equipment>  $query
     */
    public function scopeSystem(Builder $query): void
    {
        $query->whereNull('user_id');
    }

    /**
     * Nur echte, schaltbare Geräte (ohne „Körpergewicht“).
     *
     * @param  Builder<Equipment>  $query
     */
    public function scopeToggleable(Builder $query): void
    {
        $query->where('is_bodyweight', false)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Standard-Übungen, die dieses (System-)Gerät benötigen.
     *
     * @return BelongsToMany<Exercise, $this>
     */
    public function exercises(): BelongsToMany
    {
        return $this->belongsToMany(Exercise::class);
    }

    /**
     * Übungen mit diesem Gerät als Hauptgerät (z. B. eigene Übungen).
     *
     * @return HasMany<Exercise, $this>
     */
    public function mainExercises(): HasMany
    {
        return $this->hasMany(Exercise::class, 'equipment_id');
    }
}
