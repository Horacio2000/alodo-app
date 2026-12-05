<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerifyCodeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\GroupMutuelleController;
use App\Http\Controllers\MutuelleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicMutuelleController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

// Pages publiques d'une Mutuelle (RM-32) : accessibles sans compte.
Route::get('/m/{mutuelle:slug}', [PublicMutuelleController::class, 'show'])->name('mutuelles.public');
Route::get('/m/{mutuelle:slug}/reglement.pdf', [PublicMutuelleController::class, 'rulesPdf'])->name('mutuelles.public.rules');

// Inscription et connexion : réservées aux visiteurs non connectés ("guest").
// "throttle:10,1" = 10 envois de formulaire par minute au maximum (contre les robots).
Route::middleware('guest')->group(function () {
    Route::get('/inscription', [RegisterController::class, 'create'])->name('register');
    Route::post('/inscription', [RegisterController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/connexion', [LoginController::class, 'create'])->name('login');
    Route::post('/connexion', [LoginController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/verification', [VerifyCodeController::class, 'show'])->name('verify.show');
    Route::post('/verification', [VerifyCodeController::class, 'store'])->middleware('throttle:10,1')->name('verify.store');
    Route::post('/verification/renvoyer', [VerifyCodeController::class, 'resend'])->middleware('throttle:3,1')->name('verify.resend');
});

// Tout le reste demande d'être connecté ("auth").
Route::middleware('auth')->group(function () {
    Route::post('/deconnexion', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/tableau-de-bord', DashboardController::class)->name('dashboard');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');

    Route::resource('mutuelles', MutuelleController::class)->except('index');

    Route::get('/groupes/nouveau', [GroupController::class, 'create'])->name('groups.create');
    Route::post('/groupes', [GroupController::class, 'store'])->name('groups.store');
    Route::get('/groupes/{group}', [GroupController::class, 'show'])->name('groups.show');
    Route::put('/groupes/{group}/mutuelle', [GroupMutuelleController::class, 'update'])->name('groups.mutuelle.update');
});
