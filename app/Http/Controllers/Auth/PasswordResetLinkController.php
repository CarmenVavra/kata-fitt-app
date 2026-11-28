<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        $sentTo = session('reset_sent_to');
        $expires = (int) config('auth.passwords.users.expire');

        return view('auth.forgot-password', compact('sentTo', 'expires'));
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $email = (string) $request->validated('email');
        $status = Password::sendResetLink(['email' => $email]);

        if ($status === Password::RESET_THROTTLED) {
            return back()->withInput()->withErrors(['email' => __($status)]);
        }

        // Aus Datenschutzgründen immer denselben Bestätigungszustand zeigen
        // (verrät nicht, ob ein Konto zu dieser Adresse existiert).
        return redirect()->route('password.request')->with('reset_sent_to', $email);
    }
}
