<?php

use App\Http\Controllers\GuestInvitationController;
use App\Http\Controllers\MyBookingsController;
use App\Http\Controllers\MyWeddingsController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Couple workspace + guest invitation routes
|--------------------------------------------------------------------------
| Included in routes/web.php via:
|
|     require __DIR__.'/workspace.php';
|
| Note: During frontend development / prototype mode, these routes are accessible
| directly (matching /dashboard and /profile). When authentication is merged,
| re-enable ->middleware(['auth']) on the workspace group.
|
| The sidebar (partials/userdashboardnav) and dashboard links use the route names below.
*/

// ---- Couple dashboard pages ----
Route::prefix('workspace')->name('workspace.')->group(function () {
    // Overview (Central Dashboard)
    Route::get('/overview', [WorkspaceController::class, 'overview'])->name('overview');
    Route::redirect('/', '/workspace/overview');

    // My Weddings
    Route::get('/weddings', [MyWeddingsController::class, 'index'])->name('weddings');
    Route::get('/my-weddings', [MyWeddingsController::class, 'index'])->name('my-weddings');

    // Guest Management (Main Dashboard)
    Route::get('/guests', [WorkspaceController::class, 'guests'])->name('guests');
    Route::redirect('/dashboard', '/workspace/guests');

    Route::get('/checklist', [WorkspaceController::class, 'checklist'])->name('checklist');

    Route::get('/budget', [WorkspaceController::class, 'budget'])->name('budget');
    Route::get('/budget/recommendations', [WorkspaceController::class, 'recommendations'])->name('budget.recommendations');

    Route::prefix('bookings')->name('bookings.')->group(function () {
        Route::get('/', [MyBookingsController::class, 'index'])->name('index');
        Route::get('/checkout', [WorkspaceController::class, 'checkout'])->name('checkout');
        Route::get('/payment-success', [WorkspaceController::class, 'paymentSuccess'])->name('payment-success');
        Route::get('/invoices', [WorkspaceController::class, 'invoices'])->name('invoices');
        Route::get('/review', [WorkspaceController::class, 'review'])->name('review');
    });

    Route::get('/messages', [WorkspaceController::class, 'messages'])->name('messages');
    Route::get('/notifications', [WorkspaceController::class, 'notifications'])->name('notifications');

    // Reports (frontend only)
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportsController::class, 'overview'])->name('index');
        Route::get('/wedding-summary', [ReportsController::class, 'weddingSummary'])->name('wedding-summary');
        Route::get('/bookings', [ReportsController::class, 'bookings'])->name('bookings');
        Route::get('/budget', [ReportsController::class, 'budget'])->name('budget');
        Route::get('/vendor-performance', [ReportsController::class, 'vendorPerformance'])->name('vendors');
        Route::get('/venue-search', [ReportsController::class, 'venueSearch'])->name('venues');
        Route::get('/guests-rsvp', [ReportsController::class, 'guests'])->name('guests');
    });

    Route::get('/guests/dispatch', [WorkspaceController::class, 'guestDispatch'])->name('guests.dispatch');
    Route::get('/guests/invitation-studio', [WorkspaceController::class, 'invitationStudio'])->name('guests.studio');
});

// ---- Public guest pages (no login) ----
Route::get('/invitation/expired', [GuestInvitationController::class, 'expired'])->name('guest.invitation.expired');
Route::get('/invitation/{token}', [GuestInvitationController::class, 'show'])->name('guest.invitation');
