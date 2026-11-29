<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Körperteilbereich (z. B. „Bauch & Core“).
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string $short_name
 * @property int $sort_order
 * @property-read object{is_primary: bool|int, focus_weight: int}|null $pivot
 */
class BodyRegion extends Model
{
    public const CORE = 'bauch-core';

    /**
     * @var list<string>
     */
    protected $fillable = ['slug', 'name', 'short_name', 'sort_order'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    /**
     * @return BelongsToMany<Exercise, $this>
     */
    public function exercises(): BelongsToMany
    {
        return $this->belongsToMany(Exercise::class, 'exercise_body_region')->withPivot(['is_primary', 'focus_weight']);
    }
}
