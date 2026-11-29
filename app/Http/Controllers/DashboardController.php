<?php

namespace App\Http\Controllers;

use App\Http\Requests\SuggestionRequest;
use App\Http\Requests\UpdateTodayOptionsRequest;
use App\Models\BodyRegion;
use App\Models\User;
use App\Services\FitnessProfileService;
use App\Services\WorkoutGeneratorService;
use App\Support\Plans;
use App\Support\TodayOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, WorkoutGeneratorService $generator, TodayOptions $today, FitnessProfileService $fitness): View
    {
        /** @var User $user */
        $user = $request->user();

        $options = $today->get();
        $plan = $generator->plan($user, $options);

        $owned = $user->equipment()->pluck('slug')->all();
        $equipment = $user->devices()->toggleable()->get();
        $regions = BodyRegion::query()->orderBy('sort_order')->get();
        $planSlugs = $plan->equipment->pluck('slug')->all();
        $planDefaults = Plans::defaultEquipment($owned);
        $plans = Plans::all();
        $trainedToday = $user->last_workout_on?->isToday() ?? false;
        $greeting = 'Hallo '.$user->first_name.' · '.now()->translatedFormat('D, j. F');
        $suggestion = $fitness->suggestionFor($user);

        return view('dashboard', compact(
            'plan', 'options', 'equipment', 'regions', 'owned', 'planSlugs', 'planDefaults', 'plans', 'trainedToday', 'greeting', 'suggestion'
        ));
    }

    public function suggestion(SuggestionRequest $request, FitnessProfileService $fitness): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $type = $request->type();

        if (! $request->accepted()) {
            $fitness->dismiss($user, $type);

            return redirect()->route('home');
        }

        if ($type === FitnessProfileService::CONFIRM) {
            $fitness->dismiss($user, $type);

            return redirect()->to(route('profile').'#training-title');
        }

        $message = match ($type) {
            FitnessProfileService::GENTLE_ON => 'Sanfter Modus ist an. Du kannst ihn jederzeit im Profil ausschalten.',
            FitnessProfileService::GENTLE_OFF => 'Sanfter Modus ist aus – weiter im normalen Modus.',
            default => 'Neue Fitness-Stufe gespeichert. Ab der nächsten Einheit wird es etwas fordernder.',
        };

        return $fitness->accept($user, $type)
            ? redirect()->route('home')->with('status', $message)
            : redirect()->route('home');
    }

    public function updateOptions(UpdateTodayOptionsRequest $request, TodayOptions $today): RedirectResponse
    {
        $today->put($request->mergeInto($today->get()));

        return redirect()->route('home');
    }
}
