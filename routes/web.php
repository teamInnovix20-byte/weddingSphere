<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

// Landing & public informational pages
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::redirect('/home', '/');
Route::view('/real-weddings', 'real-weddings.show')->name('real-weddings.show');
Route::view('/real-weddings/customizer', 'real-weddings.customizer')->name('real-weddings.customizer');
Route::view('/how-it-works', 'how-it-works')->name('how-it-works');
Route::view('/about', 'about')->name('about');
Route::view('/faq', 'faq')->name('faq');
Route::redirect('/help', '/faq');

// Redirect legacy dashboard & guests routes to workspace
Route::redirect('/dashboard', '/workspace/guests')->name('dashboard');
Route::redirect('/guests', '/workspace/guests')->name('guests.index');

// Profile & Settings (route names and URLs live in routes/settings.php)
require __DIR__.'/settings.php';

// Old URLs keep working (bookmarks and links written by other pages)
Route::redirect('/profile', '/setting/profile');
Route::redirect('/setting', '/setting/profile');
Route::redirect('/settings', '/setting/security');
Route::get('/settings/{section}', fn (string $section) => redirect('/setting/'.$section))
    ->whereIn('section', ['security', 'notifications', 'connected', 'billing', 'sessions']);

// Modular route files
require __DIR__.'/auth.php';
require __DIR__.'/vendors.php';
require __DIR__.'/admin.php';
require __DIR__.'/workspace.php';
