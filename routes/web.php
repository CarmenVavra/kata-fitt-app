<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\InvitationController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExerciseController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfileEquipmentController;
use App\Http\Controllers\ProfileSettingsController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\WorkoutController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'home' : 'login'));

// Öffentlich: Rechtstexte & Offline-Seite
Route::get('/impressum', [LegalController::class, 'imprint'])->name('legal.imprint');
Route::get('/datenschutz', [LegalController::class, 'privacy'])->name('legal.privacy');
Route::view('/offline', 'offline')->name('offline');

// Gäste: Anmeldung, Registrierung, Passwort vergessen
Route::middleware('guest')->group(function () {
    Route::get('/anmelden', [LoginController::class, 'create'])->name('login');
    Route::post('/anmelden', [LoginController::class, 'store'])->name('login.store');

    Route::get('/registrieren', [RegisterController::class, 'create'])->name('register');
    Route::post('/registrieren', [RegisterController::class, 'store'])
        ->middleware('throttle:10,1')->name('register.store');

    Route::get('/passwort-vergessen', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/passwort-vergessen', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')->name('password.email');

    Route::get('/passwort-zuruecksetzen/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/passwort-zuruecksetzen', [NewPasswordController::class, 'store'])->name('password.store');
});

// Angemeldet
Route::middleware('auth')->group(function () {
    Route::post('/abmelden', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/heute', [DashboardController::class, 'index'])->name('home');
    Route::patch('/heute/optionen', [DashboardController::class, 'updateOptions'])->name('today.options');
    Route::post('/heute/vorschlag', [DashboardController::class, 'suggestion'])->name('today.suggestion');

    Route::post('/training', [WorkoutController::class, 'store'])->name('workouts.store');
    Route::get('/training/{workout}', [WorkoutController::class, 'show'])->name('workouts.show');
    Route::post('/training/{workout}/abschliessen', [WorkoutController::class, 'complete'])->name('workouts.complete');
    Route::get('/training/{workout}/geschafft', [WorkoutController::class, 'done'])->name('workouts.done');
    Route::post('/training/{workout}/check-in', [WorkoutController::class, 'checkIn'])->name('workouts.check-in');
    Route::post('/training/{workout}/abbrechen', [WorkoutController::class, 'abort'])->name('workouts.abort');
    Route::post('/training/{workout}/uebungen/{item}/alternative', [WorkoutController::class, 'alternative'])
        ->scopeBindings()->name('workouts.alternative');

    Route::get('/dojo', [LibraryController::class, 'index'])->name('library');
    Route::post('/dojo/uebungen', [ExerciseController::class, 'store'])->name('exercises.store');
    Route::put('/dojo/uebungen/{exercise}', [ExerciseController::class, 'update'])->name('exercises.update');
    Route::delete('/dojo/uebungen/{exercise}', [ExerciseController::class, 'destroy'])->name('exercises.destroy');
    Route::post('/dojo/generieren', [ExerciseController::class, 'generate'])
        ->middleware('throttle:20,1')->name('exercises.generate');
    Route::get('/fortschritt', [ProgressController::class, 'index'])->name('progress');

    Route::get('/profil', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profil/konto', [ProfileController::class, 'updateAccount'])->name('profile.account');
    Route::put('/profil/passwort', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::put('/profil/training', [ProfileController::class, 'updateTraining'])->name('profile.training');
    Route::delete('/profil', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profil/geraete', [ProfileEquipmentController::class, 'store'])->name('profile.equipment.store');
    Route::put('/profil/geraete/{equipment}', [ProfileEquipmentController::class, 'update'])->name('profile.equipment.update');
    Route::patch('/profil/geraete/{equipment}/aktiv', [ProfileEquipmentController::class, 'toggle'])->name('profile.equipment.toggle');
    Route::delete('/profil/geraete/{equipment}', [ProfileEquipmentController::class, 'destroy'])->name('profile.equipment.destroy');
    Route::post('/profil/geraete/{equipment}/uebungen', [ProfileEquipmentController::class, 'generate'])
        ->middleware('throttle:20,1')->name('profile.equipment.generate');
    Route::patch('/profil/einstellungen', [ProfileSettingsController::class, 'update'])->name('profile.settings');

    // Nur Admins: Einladungen & Nutzerverwaltung
    Route::middleware('can:admin')->prefix('verwaltung')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::post('/einladungen', [InvitationController::class, 'store'])->name('invitations.store');
        Route::patch('/einladungen/{invitation}/widerrufen', [InvitationController::class, 'revoke'])->name('invitations.revoke');
        Route::delete('/einladungen/{invitation}', [InvitationController::class, 'destroy'])->name('invitations.destroy');
        Route::patch('/nutzer/{user}/rolle', [UserController::class, 'updateRole'])->name('users.role');
        Route::delete('/nutzer/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});
