<?php

namespace App\Http\Controllers\Auth;

use App\Actions\RegisterUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Equipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        $equipment = Equipment::query()->system()->toggleable()->get();

        return view('auth.register', compact('equipment'));
    }

    public function store(RegisterRequest $request, RegisterUser $registerUser): RedirectResponse
    {
        /** @var array{first_name: string, last_name: string, email: string, password: string} $data */
        $data = $request->safe()->only(['first_name', 'last_name', 'email', 'password']);

        $user = $registerUser->handle($data, $request->equipmentSlugs());

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')->with('status', "Willkommen bei KataFit, {$user->first_name}! Deine erste Einheit ist bereit.");
    }
}
