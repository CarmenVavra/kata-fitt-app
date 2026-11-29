<?php

namespace App\Http\Controllers\Auth;

use App\Actions\RegisterUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Equipment;
use App\Models\Invitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(Request $request): View
    {
        $equipment = Equipment::query()->system()->toggleable()->get();
        $code = Invitation::normalize($request->string('code')->toString());

        return view('auth.register', compact('equipment', 'code'));
    }

    public function store(RegisterRequest $request, RegisterUser $registerUser): RedirectResponse
    {
        /** @var array{first_name: string, last_name: string, email: string, password: string, code: string} $data */
        $data = $request->safe()->only(['first_name', 'last_name', 'email', 'password', 'code']);

        $user = $registerUser->handle($data, $request->equipmentSlugs(), [
            'level' => $request->fitnessLevel(),
            'gentle' => $request->gentleMode(),
            'joints' => $request->jointLimits(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')->with('status', "Willkommen bei KataFit, {$user->first_name}! Deine erste Einheit ist bereit.");
    }
}
