<?php

namespace App\View\Composers;

use App\Models\User;
use App\Support\Belts;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Stellt Kopfzeilen-/Sidebar-Daten (Name, Gürtel, Serie) für das App-Layout bereit.
 */
class AppLayoutComposer
{
    public function compose(View $view): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        $view->with('layoutUser', [
            'name' => $user->full_name,
            'initials' => $user->initials,
            'belt' => Belts::get(Belts::levelForXp($user->xp)),
            'streak' => $user->activeStreak(),
            'is_admin' => $user->isAdmin(),
        ]);
    }
}
