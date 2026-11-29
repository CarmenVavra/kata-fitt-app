<?php

namespace App\Actions;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Legt das Standard-Equipment als eigene, bearbeitbare Geräte der Nutzerin an.
 * „Ohne Gerät / Körpergewicht“ ist immer aktiv.
 */
class ProvisionEquipment
{
    /**
     * @param  list<string>|null  $activeSlugs  aktive Geräte (null = alle)
     */
    public function handle(User $user, ?array $activeSlugs = null): void
    {
        DB::transaction(function () use ($user, $activeSlugs): void {
            $existing = $user->devices()->pluck('slug')->all();

            foreach (Equipment::query()->system()->orderBy('sort_order')->get() as $template) {
                if (in_array($template->slug, $existing, true)) {
                    continue;
                }

                $user->devices()->create([
                    'slug' => $template->slug,
                    'name' => $template->name,
                    'short_name' => $template->short_name,
                    'description' => $template->description,
                    'glyph' => $template->glyph,
                    'is_bodyweight' => $template->is_bodyweight,
                    'is_active' => $template->is_bodyweight || $activeSlugs === null || in_array($template->slug, $activeSlugs, true),
                    'sort_order' => $template->sort_order,
                ]);
            }
        });
    }
}
