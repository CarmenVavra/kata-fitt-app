<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\DeleteAccountRequest;
use App\Http\Requests\Profile\UpdateAccountRequest;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateTrainingRequest;
use App\Models\Equipment;
use App\Models\User;
use App\Services\FitnessProfileService;
use App\Services\WorkoutGeneratorService;
use App\Support\Belts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request, WorkoutGeneratorService $generator): View
    {
        /** @var User $user */
        $user = $request->user();

        $equipment = $user->devices()->toggleable()->get();
        $systemSlugs = Equipment::query()->system()->pluck('slug');
        $owned = $user->equipment()->pluck('slug')->all();
        $belt = Belts::get(Belts::levelForXp($user->xp));
        $maxDifficulty = $generator->maxDifficulty($user, $user->gentle_mode);

        return view('profile.show', compact('user', 'equipment', 'owned', 'belt', 'systemSlugs', 'maxDifficulty'));
    }

    public function updateAccount(UpdateAccountRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->update($request->validated());

        return redirect()->route('profile')->with('status', 'Deine Kontodaten wurden gespeichert.');
    }

    public function updateTraining(UpdateTrainingRequest $request, FitnessProfileService $fitness): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $fitness->update($user, $request->fitnessLevel(), $request->gentleMode(), $request->jointLimits());

        return redirect()->to(route('profile').'#training-title')->with('status', 'Deine Trainingseinstellungen wurden gespeichert.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->update(['password' => $request->validated('password')]);

        return redirect()->route('profile')->with('status', 'Dein Passwort wurde geändert.');
    }

    public function destroy(DeleteAccountRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        Auth::logout();

        // Löscht Konto inkl. aller Einheiten & Geräte-Zuordnungen (DSGVO Art. 17)
        DB::transaction(fn () => $user->delete());

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Dein Konto und alle Trainingsdaten wurden gelöscht.');
    }
}
