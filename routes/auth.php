<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

// Page 1: unified sign-in & sign-out
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

// Two-factor authentication login challenge
Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'show'])
    ->name('two-factor.challenge');
Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('two-factor.challenge.store');

// Couple (Bride & Groom) registration
Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');

// Page 2: portal selection (Bride/Groom or Vendor)
Route::get('/portal', [PortalController::class, 'index'])->name('portal.index');
Route::get('/portal/{type}', [PortalController::class, 'choose'])
    ->whereIn('type', ['couple', 'vendor'])
    ->name('portal.choose');
