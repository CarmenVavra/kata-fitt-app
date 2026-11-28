<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateEquipmentRequest;
use App\Http\Resources\EquipmentStateResource;
use App\Models\Equipment;
use App\Models\User;

class ProfileEquipmentController extends Controller
{
    public function update(UpdateEquipmentRequest $request, Equipment $equipment): EquipmentStateResource
    {
        abort_if($equipment->is_bodyweight, 404);

        /** @var User $user */
        $user = $request->user();
        $active = $request->boolean('active');

        if ($active) {
            $user->equipment()->syncWithoutDetaching([$equipment->id]);
        } else {
            $user->equipment()->detach($equipment->id);
        }

        return new EquipmentStateResource($equipment, $active);
    }
}
