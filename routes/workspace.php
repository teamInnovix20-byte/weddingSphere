<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ChecklistController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\GuestInvitationController;
use App\Http\Controllers\GuestTableController;
use App\Http\Controllers\InvitationStudioController;
use App\Http\Controllers\MyBookingsController;
use App\Http\Controllers\MyWeddingsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OverviewController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\WishlistController;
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
| The workspace is protected by the `auth` middleware; the public guest
| invitation pages at the bottom stay open because the token in the URL is
| the only credential a guest has.
|
| The sidebar (partials/userdashboardnav) and dashboard links use the route
| names below.
*/

// ---- Couple dashboard pages ----
Route::prefix('workspace')->middleware('auth')->name('workspace.')->group(function () {
    // Overview (Central Dashboard — database-backed)
    Route::get('/overview', [OverviewController::class, 'index'])->name('overview');
    Route::post('/overview/tasks', [OverviewController::class, 'storeTask'])->name('overview.tasks.store');
    Route::patch('/overview/tasks/{task}/toggle', [OverviewController::class, 'toggleTask'])
        ->whereNumber('task')
        ->name('overview.tasks.toggle');
    Route::delete('/overview/tasks/{task}', [OverviewController::class, 'destroyTask'])
        ->whereNumber('task')
        ->name('overview.tasks.destroy');
    Route::redirect('/', '/workspace/overview');

    // My Weddings
    Route::get('/weddings', [MyWeddingsController::class, 'index'])->name('weddings');
    Route::get('/my-weddings', [MyWeddingsController::class, 'index'])->name('my-weddings');
    Route::post('/weddings', [MyWeddingsController::class, 'store'])->name('weddings.store');
    Route::patch('/weddings/{wedding}/budget-limit', [MyWeddingsController::class, 'updateBudgetLimit'])
        ->whereNumber('wedding')
        ->name('weddings.budget.update');
    Route::delete('/weddings/{wedding}', [MyWeddingsController::class, 'destroy'])
        ->whereNumber('wedding')
        ->name('weddings.destroy');

    // Guest Management (Main Dashboard)
    Route::get('/guests', [GuestController::class, 'index'])->name('guests');
    Route::post('/guests', [GuestController::class, 'store'])->name('guests.store');
    Route::redirect('/dashboard', '/workspace/guests');

    Route::patch('/guests/bulk/attending', [GuestController::class, 'bulkAttending'])->name('guests.bulk.attending');
    Route::patch('/guests/bulk/table', [GuestController::class, 'bulkAssignTable'])->name('guests.bulk.table');
    Route::patch('/guests/bulk/resend', [GuestController::class, 'bulkResend'])->name('guests.bulk.resend');

    Route::post('/guests/import', [GuestController::class, 'import'])->name('guests.import');
    Route::get('/guests/export', [GuestController::class, 'export'])->name('guests.export');

    Route::put('/guests/{party}', [GuestController::class, 'update'])->name('guests.update');
    Route::delete('/guests/{party}', [GuestController::class, 'destroy'])->name('guests.destroy');
    Route::post('/guests/{party}/resend', [GuestController::class, 'resend'])->name('guests.resend');

    Route::post('/guest-tables', [GuestTableController::class, 'store'])->name('guest-tables.store');
    Route::put('/guest-tables/{table}', [GuestTableController::class, 'update'])->name('guest-tables.update');
    Route::delete('/guest-tables/{table}', [GuestTableController::class, 'destroy'])->name('guest-tables.destroy');

    // Wedding Planning Checklist (database-backed per wedding)
    Route::get('/checklist', [ChecklistController::class, 'index'])->name('checklist');
    Route::post('/checklist/tasks', [ChecklistController::class, 'store'])->name('checklist.tasks.store');
    Route::put('/checklist/tasks/{task}', [ChecklistController::class, 'update'])
        ->whereNumber('task')
        ->name('checklist.tasks.update');
    Route::patch('/checklist/tasks/{task}/toggle', [ChecklistController::class, 'toggle'])
        ->whereNumber('task')
        ->name('checklist.tasks.toggle');
    Route::delete('/checklist/tasks/{task}', [ChecklistController::class, 'destroy'])
        ->whereNumber('task')
        ->name('checklist.tasks.destroy');
    Route::post('/checklist/defaults', [ChecklistController::class, 'seedDefaults'])->name('checklist.defaults');

    // Budget & Expenses (database-backed per wedding)
    Route::prefix('budget')->name('budget')->group(function () {
        Route::get('/', [BudgetController::class, 'index']);
        Route::get('/recommendations', [BudgetController::class, 'recommendations'])->name('.recommendations');
        Route::get('/export', [BudgetController::class, 'export'])->name('.export');
        Route::put('/allocations', [BudgetController::class, 'updateAllocations'])->name('.allocations.update');
        Route::post('/categories/defaults', [BudgetController::class, 'seedDefaultCategories'])->name('.categories.defaults');
        Route::post('/expenses', [BudgetController::class, 'storeExpense'])->name('.expenses.store');
        Route::put('/expenses/{expense}', [BudgetController::class, 'updateExpense'])
            ->whereNumber('expense')
            ->name('.expenses.update');
        Route::patch('/expenses/{expense}/mark-paid', [BudgetController::class, 'markPaid'])
            ->whereNumber('expense')
            ->name('.expenses.mark-paid');
        Route::delete('/expenses/{expense}', [BudgetController::class, 'destroyExpense'])
            ->whereNumber('expense')
            ->name('.expenses.destroy');
        Route::get('/expenses/{expense}/receipt', [BudgetController::class, 'receipt'])
            ->whereNumber('expense')
            ->name('.expenses.receipt');
    });

    // Wishlist (database-backed saved vendors & venues)
    Route::prefix('wishlist')->name('wishlist')->group(function () {
        Route::get('/', [WishlistController::class, 'index']);
        Route::post('/', [WishlistController::class, 'store'])->name('.store');
        Route::get('/export', [WishlistController::class, 'export'])->name('.export');
        Route::patch('/{savedVendor}/note', [WishlistController::class, 'updateNote'])
            ->whereNumber('savedVendor')
            ->name('.note');
        Route::delete('/{savedVendor}', [WishlistController::class, 'destroy'])
            ->whereNumber('savedVendor')
            ->name('.destroy');
    });

    Route::prefix('bookings')->name('bookings.')->group(function () {
        Route::get('/', [BookingController::class, 'index'])->name('index');
        Route::get('/checkout', [BookingController::class, 'checkout'])->name('checkout');
        Route::get('/payment-success', [BookingController::class, 'paymentSuccess'])->name('payment-success');
        Route::get('/invoices', [BookingController::class, 'invoices'])->name('invoices');
        Route::get('/invoices/export', [BookingController::class, 'exportInvoices'])->name('invoices.export');
        Route::get('/invoices/{payment:invoice_number}/print', [BookingController::class, 'printInvoice'])->name('invoices.print');
        Route::get('/review', [BookingController::class, 'review'])->name('review');
        Route::post('/review', [BookingController::class, 'storeReview'])->name('review.store');
        Route::get('/{booking:reference_code}', [BookingController::class, 'show'])->name('show');
        Route::post('/{booking:reference_code}/deposit', [BookingController::class, 'payDeposit'])->name('deposit.store');
        Route::post('/{booking:reference_code}/dismiss-notice', [BookingController::class, 'dismissNotice'])->name('dismiss-notice');
        Route::delete('/{booking:reference_code}', [BookingController::class, 'cancel'])->name('cancel');
    });

    Route::get('/messages', [ChatController::class, 'index'])->name('messages');
    Route::get('/messages/live', [ChatController::class, 'live'])->name('messages.live');
    Route::get('/messages/list', [ChatController::class, 'list'])->name('messages.list');
    Route::get('/messages/thread/{conversation}', [ChatController::class, 'thread'])
        ->whereNumber('conversation')
        ->name('messages.thread');
    Route::get('/messages/draft', [ChatController::class, 'draft'])->name('messages.draft');
    Route::post('/messages/start', [ChatController::class, 'start'])->name('messages.start');
    Route::post('/messages/{conversation}/send', [ChatController::class, 'send'])
        ->whereNumber('conversation')
        ->name('messages.send');
    Route::post('/messages/{conversation}/read', [ChatController::class, 'read'])
        ->whereNumber('conversation')
        ->name('messages.read');
    Route::get('/messages/attachments/{attachment}', [ChatController::class, 'attachment'])
        ->whereNumber('attachment')
        ->name('messages.attachments');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::get('/notifications/live', [NotificationController::class, 'live'])->name('notifications.live');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');

    // Reports (database-backed, read-only aggregates + CSV export)
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportsController::class, 'overview'])->name('index');
        Route::get('/wedding-summary', [ReportsController::class, 'weddingSummary'])->name('wedding-summary');
        Route::get('/bookings', [ReportsController::class, 'bookings'])->name('bookings');
        Route::get('/budget', [ReportsController::class, 'budget'])->name('budget');
        Route::get('/vendor-performance', [ReportsController::class, 'vendorPerformance'])->name('vendors');
        Route::get('/venue-search', [ReportsController::class, 'venueSearch'])->name('venues');
        Route::get('/guests-rsvp', [ReportsController::class, 'guests'])->name('guests');
        Route::get('/{report}/export', [ReportsController::class, 'export'])
            ->whereIn('report', ['overview', 'wedding-summary', 'bookings', 'budget', 'vendors', 'venues', 'guests'])
            ->name('export');
    });

    Route::get('/guests/dispatch', [WorkspaceController::class, 'guestDispatch'])->name('guests.dispatch');
    Route::get('/guests/invitation-studio', [WorkspaceController::class, 'invitationStudio'])->name('guests.studio');
    Route::get('/guests/dispatch', [GuestController::class, 'dispatch'])->name('guests.dispatch');

    // Digital Invitation Studio (no-code design editor)
    Route::prefix('guests/invitation-studio')->name('guests.studio')->group(function () {
        Route::get('/', [InvitationStudioController::class, 'index']);
        Route::get('/preview', [InvitationStudioController::class, 'preview'])->name('.preview');
        Route::patch('/draft', [InvitationStudioController::class, 'saveDraft'])->name('.draft');
        Route::post('/publish', [InvitationStudioController::class, 'publish'])->name('.publish');
        Route::post('/unpublish', [InvitationStudioController::class, 'unpublish'])->name('.unpublish');
        Route::post('/preset', [InvitationStudioController::class, 'applyPreset'])->name('.preset');
        Route::post('/blocks', [InvitationStudioController::class, 'addBlock'])->name('.blocks.store');
        Route::delete('/blocks/{block}', [InvitationStudioController::class, 'removeBlock'])->name('.blocks.destroy');
        Route::post('/blocks/{block}/move', [InvitationStudioController::class, 'moveBlock'])->name('.blocks.move');
        Route::post('/assets', [InvitationStudioController::class, 'uploadAsset'])->name('.assets');
    });
});

// ---- Public guest pages (no login; the token is the credential) ----
Route::get('/invitation/expired', [GuestInvitationController::class, 'expired'])->name('guest.invitation.expired');
Route::post('/invitation/{token}/rsvp', [GuestInvitationController::class, 'submit'])
    ->middleware('throttle:20,1')
    ->name('guest.invitation.rsvp');
Route::get('/invitation/{token}', [GuestInvitationController::class, 'show'])->name('guest.invitation');
