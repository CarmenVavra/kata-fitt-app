<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateExercisesRequest;
use App\Http\Requests\Profile\SaveEquipmentRequest;
use App\Http\Requests\Profile\ToggleEquipmentRequest;
use App\Http\Resources\EquipmentStateResource;
use App\Models\Equipment;
use App\Models\User;
use App\Services\EquipmentService;
use App\Services\ExerciseGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Geräte-Verwaltung im Profil: Anlegen, Bearbeiten, Aktiv-Schalter, Löschen, Übungen generieren.
 */
class ProfileEquipmentController extends Controller
{
    public function store(SaveEquipmentRequest $request, EquipmentService $service): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{name: string, slug: string, description?: string|null, is_active?: bool} $data */
        $data = $request->validated();

        $device = $service->create($user, $data);

        return redirect()->route('profile')->with('status', "„{$device->name}“ wurde hinzugefügt.");
    }

    public function update(SaveEquipmentRequest $request, Equipment $equipment, EquipmentService $service): RedirectResponse
    {
        /** @var array{name: string, slug: string, description?: string|null, is_active?: bool} $data */
        $data = $request->validated();

        $service->update($equipment, $data);

        return redirect()->route('profile')->with('status', "„{$equipment->name}“ wurde gespeichert.");
    }

    public function toggle(ToggleEquipmentRequest $request, Equipment $equipment): EquipmentStateResource
    {
        Gate::authorize('update', $equipment);

        $equipment->update(['is_active' => $request->boolean('active')]);

        return new EquipmentStateResource($equipment, $equipment->is_active);
    }

    public function destroy(Equipment $equipment, EquipmentService $service): RedirectResponse
    {
        Gate::authorize('delete', $equipment);

        $name = $equipment->name;
        $archived = $service->delete($equipment);

        $message = "„{$name}“ wurde gelöscht.";
        if ($archived > 0) {
            $message .= ' '.($archived === 1 ? '1 eigene Übung' : "{$archived} eigene Übungen").' mit diesem Gerät wurde archiviert.';
        }

        return redirect()->route('profile')->with('status', $message);
    }

    public function generate(GenerateExercisesRequest $request, Equipment $equipment, ExerciseGeneratorService $generator): RedirectResponse
    {
        Gate::authorize('view', $equipment);

        /** @var User $user */
        $user = $request->user();
        $result = $generator->generateForEquipment($user, $equipment, $request->count());

        return redirect()->route('profile')->with('status', "{$equipment->short_name}: ".$result->message());
    }
}
