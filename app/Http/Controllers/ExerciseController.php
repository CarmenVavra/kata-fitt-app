<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateExercisesRequest;
use App\Http\Requests\SaveExerciseRequest;
use App\Models\Exercise;
use App\Models\User;
use App\Services\ExerciseGeneration\DuplicateExerciseException;
use App\Services\ExerciseGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Eigene Übungen (Anlegen, Bearbeiten, Archivieren) und Generator im Dojo.
 */
class ExerciseController extends Controller
{
    public function store(SaveExerciseRequest $request, ExerciseGeneratorService $generator): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $exercise = $generator->createOwn($user, $request->toDraft());
        } catch (DuplicateExerciseException $e) {
            return back()->withInput()->withErrors(['name' => $e->getMessage()], 'exercise');
        }

        return redirect()->route('library', ['uebung' => $exercise->slug])
            ->with('status', "„{$exercise->name}“ wurde angelegt.");
    }

    public function update(SaveExerciseRequest $request, Exercise $exercise, ExerciseGeneratorService $generator): RedirectResponse
    {
        try {
            $generator->updateOwn($exercise, $request->toDraft());
        } catch (DuplicateExerciseException $e) {
            return back()->withInput()->withErrors(['name' => $e->getMessage()], 'exercise');
        }

        return redirect()->route('library', ['uebung' => $exercise->slug])
            ->with('status', "„{$exercise->name}“ wurde gespeichert.");
    }

    public function destroy(Exercise $exercise): RedirectResponse
    {
        Gate::authorize('delete', $exercise);

        // Archivieren statt Löschen: vergangene Einheiten behalten ihre Übungen
        $exercise->update(['archived_at' => now()]);

        return redirect()->route('library')->with('status', "„{$exercise->name}“ wurde entfernt.");
    }

    public function generate(GenerateExercisesRequest $request, ExerciseGeneratorService $generator): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $result = $generator->generateForRegions(
            $user,
            $request->regions(),
            $request->count(),
            onlyActiveEquipment: $request->boolean('only_active', true),
        );

        return redirect()->route('library')->with('status', $result->message());
    }
}
