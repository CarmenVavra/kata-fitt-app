<?php

namespace App\Http\Controllers;

use App\Enums\WorkoutStatus;
use App\Http\Requests\CheckInRequest;
use App\Http\Requests\CompleteWorkoutRequest;
use App\Http\Requests\SwapExerciseRequest;
use App\Http\Resources\WorkoutItemResource;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutItem;
use App\Services\WorkoutCompletionService;
use App\Services\WorkoutGeneratorService;
use App\Support\Belts;
use App\Support\TodayOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WorkoutController extends Controller
{
    public function store(Request $request, WorkoutGeneratorService $generator, TodayOptions $today): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $workout = $generator->generate($user, $today->get());

        return redirect()->route('workouts.show', $workout);
    }

    public function show(Request $request, Workout $workout): View|RedirectResponse
    {
        Gate::authorize('view', $workout);

        if ($workout->status === WorkoutStatus::Completed) {
            return redirect()->route('workouts.done', $workout);
        }
        if ($workout->status === WorkoutStatus::Aborted) {
            return redirect()->route('home');
        }

        $workout->load(['items.exercise.equipment', 'items.exercise.bodyRegions']);
        $items = WorkoutItemResource::collection($workout->items)->resolve($request);
        /** @var User $user */
        $user = $request->user();

        return view('workouts.player', compact('workout', 'items', 'user'));
    }

    public function complete(
        CompleteWorkoutRequest $request,
        Workout $workout,
        WorkoutCompletionService $completion,
        TodayOptions $today,
    ): RedirectResponse {
        if ($workout->status === WorkoutStatus::Aborted) {
            return redirect()->route('home');
        }

        $completion->complete($workout, (int) $request->validated('duration_seconds'));
        $today->clear();

        return redirect()->route('workouts.done', $workout);
    }

    public function done(Request $request, Workout $workout): View|RedirectResponse
    {
        Gate::authorize('view', $workout);

        if ($workout->status !== WorkoutStatus::Completed) {
            return redirect()->route('workouts.show', $workout);
        }

        /** @var User $user */
        $user = $request->user();
        $belt = Belts::progress($user->xp);
        $beltBefore = Belts::levelForXp(max(0, $user->xp - $workout->xp_earned));
        $newBelt = $belt['level'] > $beltBefore;
        $streak = $user->activeStreak();

        return view('workouts.done', compact('workout', 'user', 'belt', 'newBelt', 'streak'));
    }

    public function checkIn(CheckInRequest $request, Workout $workout, WorkoutCompletionService $completion): RedirectResponse
    {
        $completion->checkIn($workout, (int) $request->validated('joint_rating'), (int) $request->validated('energy_rating'));

        $message = $workout->needsGentleFollowUp()
            ? 'Gespeichert. Die nächste Einheit wird etwas sanfter.'
            : 'Gespeichert. Bis zur nächsten Einheit!';

        return redirect()->route('home')->with('status', $message);
    }

    /**
     * „Alternative für diesen Bereich“: tauscht die Übung gegen eine nicht doppelte
     * Übung für denselben Körperbereich mit dem Equipment dieser Einheit.
     */
    public function alternative(SwapExerciseRequest $request, Workout $workout, WorkoutItem $item, WorkoutGeneratorService $generator): WorkoutItemResource|JsonResponse
    {
        Gate::authorize('update', $workout);
        abort_unless($workout->status === WorkoutStatus::InProgress, 409);

        /** @var User $user */
        $user = $request->user();
        $easier = $request->easier();
        $swapped = $generator->swapForAlternative($item, $user, $easier);

        if ($swapped === null) {
            $message = $easier
                ? 'Für diesen Bereich gibt es gerade keine leichtere Übung. Überspringen ist völlig okay.'
                : 'Für diesen Bereich gibt es gerade keine weitere passende Übung.';

            return response()->json(['message' => $message], 422);
        }

        $swapped->load(['exercise.equipment', 'exercise.bodyRegions']);

        return new WorkoutItemResource($swapped);
    }

    public function abort(Workout $workout, WorkoutCompletionService $completion): RedirectResponse
    {
        Gate::authorize('update', $workout);

        $completion->abort($workout);

        return redirect()->route('home')->with('status', 'Training beendet. Kein Problem – morgen ist ein neuer Tag.');
    }
}
