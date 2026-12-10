<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

// Landing page
Route::view('/', 'home')->name('home');

// Page 1: unified sign-in
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');

// Page 2: portal selection (Bride/Groom or Vendor)
Route::get('/portal', [PortalController::class, 'index'])->name('portal.index');
Route::get('/portal/{type}', [PortalController::class, 'choose'])
    ->whereIn('type', ['couple', 'vendor'])
    ->name('portal.choose');

// Redirect legacy dashboard & guests routes to workspace
Route::redirect('/dashboard', '/workspace/guests')->name('dashboard');
Route::redirect('/guests', '/workspace/guests')->name('guests.index');

// Profile & Settings (frontend only) - one namespace: /setting/profile | /setting/{section}
Route::get('/setting/profile', [AccountController::class, 'profile'])->name('profile.show');
Route::get('/setting/{section}', [AccountController::class, 'settings'])
    ->whereIn('section', ['security', 'notifications', 'connected', 'billing', 'sessions'])
    ->name('settings.show');

// Old URLs keep working (bookmarks and links written by other pages)
Route::redirect('/profile', '/setting/profile');
Route::redirect('/setting', '/setting/profile');
Route::redirect('/settings', '/setting/security');
Route::get('/settings/{section}', fn (string $section) => redirect('/setting/'.$section))
    ->whereIn('section', ['security', 'notifications', 'connected', 'billing', 'sessions']);
// Admin console (frontend preview only - no controllers, no database)
Route::redirect('/admin', '/admin/overview');
Route::view('/admin/overview', 'admin.overview')->name('admin.overview');
Route::view('/admin/analytics', 'admin.analytics')->name('admin.analytics');
Route::view('/admin/vendor-applications', 'admin.vendor-applications')->name('admin.vendor-applications');
Route::view('/admin/categories', 'admin.categories')->name('admin.categories');
Route::redirect('/home', '/');
Route::view('/vendors', 'vendors.explore')->name('vendors.explore');
Route::view('/admin/audit', 'admin.audit')->name('admin.audit');


// Couple workspace + guest invitation routes (frontend user dashboard)
require __DIR__.'/workspace.php';
