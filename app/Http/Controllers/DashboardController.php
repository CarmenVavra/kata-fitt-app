<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateTodayOptionsRequest;
use App\Models\Equipment;
use App\Models\User;
use App\Services\WorkoutGeneratorService;
use App\Support\Plans;
use App\Support\TodayOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, WorkoutGeneratorService $generator, TodayOptions $today): View
    {
        /** @var User $user */
        $user = $request->user();

        $options = $today->get();
        $plan = $generator->plan($user, $options);

        $owned = $user->equipment()->pluck('slug')->all();
        $equipment = Equipment::query()->toggleable()->get();
        $planSlugs = $plan->equipment->pluck('slug')->all();
        $planDefaults = Plans::defaultEquipment($owned);
        $plans = Plans::all();
        $trainedToday = $user->last_workout_on?->isToday() ?? false;
        $greeting = 'Hallo '.$user->first_name.' · '.now()->translatedFormat('D, j. F');

        return view('dashboard', compact(
            'plan', 'options', 'equipment', 'owned', 'planSlugs', 'planDefaults', 'plans', 'trainedToday', 'greeting'
        ));
    }

    public function updateOptions(UpdateTodayOptionsRequest $request, TodayOptions $today): RedirectResponse
    {
        $today->put($request->mergeInto($today->get()));

        return redirect()->route('home');
    }
}
