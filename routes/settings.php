<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Settings\BillingController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\SessionController;
use Illuminate\Support\Facades\Route;

// Profile & Settings - one namespace: /setting/profile | /setting/{section}
Route::middleware('auth')->group(function () {
    // Profile & Identity
    Route::get('/setting/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::patch('/setting/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/setting/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo.update');
    Route::delete('/setting/profile/photo', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
    Route::get('/setting/profile/download', [ProfileController::class, 'download'])->name('profile.download');

    // Settings shell
    Route::get('/setting/{section}', [AccountController::class, 'settings'])
        ->whereIn('section', ['security', 'notifications', 'connected', 'billing', 'sessions'])
        ->name('settings.show');

    // Security & Activity Log
    Route::post('/setting/security/password', [SecurityController::class, 'updatePassword'])
        ->name('settings.security.password');
    Route::get('/setting/security/activity/download', [SecurityController::class, 'downloadActivityLog'])
        ->name('settings.security.activity.download');

    // Notification Preferences (persisted)
    Route::post('/setting/notifications/channels', [AccountController::class, 'updateNotificationChannels'])
        ->name('settings.notifications.channels');
    Route::post('/setting/notifications/quiet-hours', [AccountController::class, 'updateQuietHours'])
        ->name('settings.notifications.quiet-hours');
    Route::post('/setting/notifications/contact', [AccountController::class, 'updateNotificationContact'])
        ->name('settings.notifications.contact');
    Route::post('/setting/notifications/test', [AccountController::class, 'sendTestNotification'])
        ->name('settings.notifications.test');

    // Session Management
    Route::post('/setting/sessions/preferences', [SessionController::class, 'updatePreferences'])
        ->name('settings.sessions.preferences');
    Route::post('/setting/sessions/others', [SessionController::class, 'destroyOthers'])
        ->name('settings.sessions.others.destroy');
    Route::delete('/setting/sessions/{sessionId}', [SessionController::class, 'destroy'])
        ->where('sessionId', '[A-Za-z0-9_-]+')
        ->name('settings.sessions.destroy');
    Route::get('/setting/sessions/history/download', [SessionController::class, 'downloadHistory'])
        ->name('settings.sessions.history.download');

    // Local Billing & VAT Details
    Route::post('/setting/billing', [BillingController::class, 'update'])
        ->name('settings.billing.update');
    Route::get('/setting/billing/download', [BillingController::class, 'downloadSummary'])
        ->name('settings.billing.download');
});
