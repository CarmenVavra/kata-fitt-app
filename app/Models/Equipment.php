<?php

namespace App\Models;

use Database\Factories\EquipmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string $short_name
 * @property string $glyph
 * @property bool $is_bodyweight
 * @property int $sort_order
 */
class Equipment extends Model
{
    /** @use HasFactory<EquipmentFactory> */
    use HasFactory;

    public const BODYWEIGHT = 'koerpergewicht';

    protected $table = 'equipment';

    /**
     * @var list<string>
     */
    protected $fillable = ['slug', 'name', 'short_name', 'glyph', 'is_bodyweight', 'sort_order'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_bodyweight' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Nur echte, schaltbare Geräte (ohne „Körpergewicht“).
     *
     * @param  Builder<Equipment>  $query
     */
    public function scopeToggleable(Builder $query): void
    {
        $query->where('is_bodyweight', false)->orderBy('sort_order');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /**
     * @return BelongsToMany<Exercise, $this>
     */
    public function exercises(): BelongsToMany
    {
        return $this->belongsToMany(Exercise::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
