<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\PasswordResetController;
use Illuminate\Support\Facades\Route;

/*
 * Routes d'authentification, chargées depuis routes/web.php par :
 *     require __DIR__.'/auth.php';
 *
 * Middlewares :
 *   guest        => visiteurs NON connectés uniquement
 *   auth         => utilisateurs connectés
 *   role:ADMIN   => réservé au rôle indiqué (notre middleware EnsureUserHasRole)
 *   throttle:5,1 => 5 requêtes par minute maximum (anti force brute)
 *   signed       => l'URL doit porter une signature valide (impossible à falsifier)
 *
 * Les noms ->name('...') servent à générer les liens avec route('nom'). Certains
 * (password.reset, verification.verify...) sont imposés par Laravel : ne pas les renommer.
 *
 * Pas de route /dashboard ici : elle appartient à la tâche 9 et doit s'appeler "dashboard"
 * (mes redirections après connexion et après vérification de l'email l'utilisent).
 */

// ---------- Visiteurs non connectés ----------
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

// ---------- Utilisateurs connectés ----------
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Vérification de l'email
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed')->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')->name('verification.send');
});

// ---------- Zone réservée aux administrateurs ----------
// Appliquer la même politique de vérification que pour l'espace utilisateur.
$adminMiddleware = config('qrstudio.require_email_verification')
    ? ['auth', 'verified', 'role:ADMIN']
    : ['auth', 'role:ADMIN'];
Route::middleware($adminMiddleware)->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('admin.home');
});
