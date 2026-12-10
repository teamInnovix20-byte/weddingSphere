<?php

use App\Http\Controllers\Auth\VendorRegistrationController;
use App\Http\Controllers\VendorDashboardController;
use Illuminate\Support\Facades\Route;

// Public vendor directory
Route::view('/vendors', 'vendors.explore')->name('vendors.explore');

// Vendor onboarding & role-specific dashboard
Route::get('/vendor/register', [VendorRegistrationController::class, 'create'])->name('vendor.register');
Route::post('/vendor/register', [VendorRegistrationController::class, 'store'])->name('vendor.register.store');
Route::get('/vendor/dashboard', [VendorDashboardController::class, 'index'])
    ->middleware('auth')
    ->name('vendor.dashboard');
