<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateSettingsRequest;
use App\Http\Resources\UserSettingsResource;
use App\Models\User;

class ProfileSettingsController extends Controller
{
    public function update(UpdateSettingsRequest $request): UserSettingsResource
    {
        /** @var User $user */
        $user = $request->user();
        $user->update($request->validated());

        return new UserSettingsResource($user);
    }
}
