<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\SecuritySettingsController;
use Illuminate\Support\Facades\Route;

// Landing & public informational pages
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::redirect('/home', '/');
Route::view('/about', 'about')->name('about');
Route::view('/faq', 'faq')->name('faq');
Route::redirect('/help', '/faq');

// Redirect legacy dashboard & guests routes to workspace
Route::redirect('/dashboard', '/workspace/guests')->name('dashboard');
Route::redirect('/guests', '/workspace/guests')->name('guests.index');

// Profile & Settings (route names and URLs unchanged)
require __DIR__.'/settings.php';
// Profile & Settings - one namespace: /setting/profile | /setting/{section}
Route::middleware('auth')->group(function () {
    Route::get('/setting/profile', [AccountController::class, 'profile'])->name('profile.show');
    Route::put('/setting/profile', [AccountController::class, 'updateProfile'])->name('profile.update');
    Route::get('/setting/{section}', [AccountController::class, 'settings'])
        ->whereIn('section', ['security', 'notifications', 'connected', 'billing', 'sessions'])
        ->name('settings.show');

    Route::post('/setting/notifications/channels', [AccountController::class, 'updateNotificationChannels'])
        ->name('settings.notifications.channels');
    Route::post('/setting/notifications/quiet-hours', [AccountController::class, 'updateQuietHours'])
        ->name('settings.notifications.quiet-hours');
    Route::post('/setting/notifications/contact', [AccountController::class, 'updateNotificationContact'])
        ->name('settings.notifications.contact');
    Route::post('/setting/notifications/test', [AccountController::class, 'sendTestNotification'])
        ->name('settings.notifications.test');

    // Security & Credentials endpoints
    Route::post('/setting/security/password', [SecuritySettingsController::class, 'updatePassword'])
        ->name('settings.security.password');
    Route::post('/setting/security/two-factor', [SecuritySettingsController::class, 'updateTwoFactor'])
        ->name('settings.security.two-factor');
    Route::post('/setting/security/recovery-codes/regenerate', [SecuritySettingsController::class, 'regenerateRecoveryCodes'])
        ->name('settings.security.recovery-codes.regenerate');
    Route::get('/setting/security/recovery-codes/download', [SecuritySettingsController::class, 'downloadRecoveryCodes'])
        ->name('settings.security.recovery-codes.download');
    Route::get('/setting/security/activity-log/download', [SecuritySettingsController::class, 'downloadActivityLog'])
        ->name('settings.security.activity-log.download');
});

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
