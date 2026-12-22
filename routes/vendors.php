<?php

use App\Http\Controllers\Auth\VendorRegistrationController;
use App\Http\Controllers\ExploreVendorsController;
use App\Http\Controllers\VendorDashboardController;
use Illuminate\Support\Facades\Route;

// Public vendor directory & interactive endpoints
Route::get('/vendors', [ExploreVendorsController::class, 'index'])->name('vendors.explore');
Route::get('/vendors/compare', [ExploreVendorsController::class, 'compare'])->name('vendors.compare');
Route::get('/vendors/{vendor:slug}', [ExploreVendorsController::class, 'show'])->name('vendors.show');
Route::post('/vendors/{vendor}/save', [ExploreVendorsController::class, 'toggleSave'])->name('vendors.save.toggle');
Route::post('/vendors/{vendor}/inquire', [ExploreVendorsController::class, 'inquire'])->name('vendors.inquire');

// Vendor onboarding & role-specific dashboard
Route::get('/vendor/register', [VendorRegistrationController::class, 'create'])->name('vendor.register');
Route::post('/vendor/register', [VendorRegistrationController::class, 'store'])->name('vendor.register.store');
Route::get('/vendor/dashboard', [VendorDashboardController::class, 'index'])
    ->middleware('auth')
    ->name('vendor.dashboard');
Route::post('/vendor/applications/{application}/documents', [VendorDashboardController::class, 'uploadVerificationDocument'])
    ->middleware('auth')
    ->name('vendor.application.documents.store');
Route::patch('/vendor/inquiries/{inquiry}', [VendorDashboardController::class, 'updateInquiry'])
    ->middleware('auth')
    ->name('vendor.inquiries.update');
