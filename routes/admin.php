<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BookingOversightController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CoupleManagementController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\VendorActivationController;
use App\Http\Controllers\Admin\VendorApplicationController;
use App\Http\Controllers\Admin\VendorApplicationDocumentController;
use App\Http\Controllers\Admin\VendorManagementController;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

// Every Admin route lives inside this group so new pages automatically inherit
// authentication, active-account enforcement and Admin-role authorization.
Route::middleware(['auth', EnsureUserIsAdmin::class])->group(function () {
    // Admin console
    Route::redirect('/admin', '/admin/overview');
    Route::view('/admin/overview', 'admin.overview')->name('admin.overview');
    Route::view('/admin/analytics', 'admin.analytics')->name('admin.analytics');

    // Categories registry: database-backed taxonomy management, status actions and CSV export.
    Route::get('/admin/categories', [CategoryController::class, 'index'])
        ->name('admin.categories');
    Route::get('/admin/categories/export', [CategoryController::class, 'export'])
        ->name('admin.categories.export');
    Route::post('/admin/categories', [CategoryController::class, 'store'])
        ->name('admin.categories.store');
    Route::get('/admin/categories/{category}', [CategoryController::class, 'show'])
        ->whereNumber('category')
        ->name('admin.categories.show');
    Route::put('/admin/categories/{category}', [CategoryController::class, 'update'])
        ->whereNumber('category')
        ->name('admin.categories.update');
    Route::post('/admin/categories/{category}/status', [CategoryController::class, 'updateStatus'])
        ->whereNumber('category')
        ->name('admin.categories.status.update');
    Route::post('/admin/categories/{category}/order', [CategoryController::class, 'updateOrder'])
        ->whereNumber('category')
        ->name('admin.categories.order.update');

    // Admin notifications: scoped to the signed-in administrator's database notifications.
    Route::get('/admin/notifications', [NotificationController::class, 'index'])
        ->name('admin.notifications');
    Route::get('/admin/notifications/live', [NotificationController::class, 'live'])
        ->name('admin.notifications.live');
    Route::post('/admin/notifications/read-all', [NotificationController::class, 'readAll'])
        ->name('admin.notifications.read-all');
    Route::patch('/admin/notifications/{notification}/read', [NotificationController::class, 'read'])
        ->name('admin.notifications.read');
    Route::post('/admin/notifications/{notification}/open', [NotificationController::class, 'open'])
        ->name('admin.notifications.open');

    // Vendor applications: live queue, review page and transactional decisions.
    Route::get('/admin/vendor-applications', [VendorApplicationController::class, 'index'])
        ->name('admin.vendor-applications');
    Route::get('/admin/vendor-applications/export', [VendorApplicationController::class, 'export'])
        ->name('admin.vendor-applications.export');
    Route::get('/admin/vendor-applications/{application}', [VendorApplicationController::class, 'show'])
        ->name('admin.vendor-applications.show');
    Route::post('/admin/vendor-applications/{application}/approve', [VendorApplicationController::class, 'approve'])
        ->name('admin.vendor-applications.approve');
    Route::post('/admin/vendor-applications/{application}/reject', [VendorApplicationController::class, 'reject'])
        ->name('admin.vendor-applications.reject');
    Route::post('/admin/vendor-applications/{application}/documents/request', [VendorApplicationController::class, 'requestDocuments'])
        ->name('admin.vendor-applications.documents.request');
    Route::get('/admin/vendor-applications/{application}/documents/{document}/download', [VendorApplicationDocumentController::class, 'download'])
        ->name('admin.vendor-applications.documents.download');
    Route::post('/admin/vendor-applications/{application}/documents/{document}/accept', [VendorApplicationDocumentController::class, 'accept'])
        ->name('admin.vendor-applications.documents.accept');
    Route::post('/admin/vendor-applications/{application}/documents/{document}/request-replacement', [VendorApplicationDocumentController::class, 'requestReplacement'])
        ->name('admin.vendor-applications.documents.request-replacement');
    Route::post('/admin/vendor-applications/{application}/activation-checks/{area}', [VendorActivationController::class, 'updateCheck'])
        ->name('admin.vendor-applications.activation-checks.update');
    Route::post('/admin/vendor-applications/{application}/activate', [VendorActivationController::class, 'activate'])
        ->name('admin.vendor-applications.activate');

    // Couple management: couple-only directory, read-only profiles and account status actions.
    Route::get('/admin/couples', [CoupleManagementController::class, 'index'])
        ->name('admin.couples');
    Route::get('/admin/couples/export', [CoupleManagementController::class, 'export'])
        ->name('admin.couples.export');
    Route::get('/admin/couples/{user}', [CoupleManagementController::class, 'show'])
        ->whereNumber('user')
        ->name('admin.couples.show');
    Route::post('/admin/couples/{user}/status', [CoupleManagementController::class, 'updateStatus'])
        ->whereNumber('user')
        ->name('admin.couples.status.update');

    // Vendor management: account-scoped vendor directory, read-only profiles, CSV export and account status actions.
    Route::get('/admin/vendors', [VendorManagementController::class, 'index'])
        ->name('admin.vendors');
    Route::get('/admin/vendors/export', [VendorManagementController::class, 'export'])
        ->name('admin.vendors.export');
    Route::get('/admin/vendors/{user}', [VendorManagementController::class, 'show'])
        ->whereNumber('user')
        ->name('admin.vendors.show');
    Route::post('/admin/vendors/{user}/status', [VendorManagementController::class, 'updateStatus'])
        ->whereNumber('user')
        ->name('admin.vendors.status.update');

    // User management: live directory, monitoring profiles, CSV export and account status actions.
    Route::get('/admin/users', [UserManagementController::class, 'index'])
        ->name('admin.users');
    Route::get('/admin/users/export', [UserManagementController::class, 'export'])
        ->name('admin.users.export');
    Route::get('/admin/users/{user}', [UserManagementController::class, 'show'])
        ->whereNumber('user')
        ->name('admin.users.show');
    Route::post('/admin/users/{user}/status', [UserManagementController::class, 'updateStatus'])
        ->whereNumber('user')
        ->name('admin.users.status.update');

    // Bookings oversight: authoritative PR #61 bookings directory, dossier, invoice print, CSV export and private oversight controls.
    Route::get('/admin/bookings', [BookingOversightController::class, 'index'])
        ->name('admin.bookings');
    Route::get('/admin/bookings/export', [BookingOversightController::class, 'export'])
        ->name('admin.bookings.export');
    Route::get('/admin/bookings/{booking:reference_code}', [BookingOversightController::class, 'show'])
        ->name('admin.bookings.show');
    Route::get('/admin/bookings/{booking:reference_code}/invoice', [BookingOversightController::class, 'printInvoice'])
        ->name('admin.bookings.invoice');
    Route::post('/admin/bookings/{booking:reference_code}/notes', [BookingOversightController::class, 'storeNote'])
        ->name('admin.bookings.notes.store');
    Route::post('/admin/bookings/{booking:reference_code}/flag', [BookingOversightController::class, 'flag'])
        ->name('admin.bookings.flag');
    Route::post('/admin/bookings/{booking:reference_code}/flag/resolve', [BookingOversightController::class, 'resolveFlag'])
        ->name('admin.bookings.flag.resolve');
    Route::post('/admin/bookings/{booking:reference_code}/cancel', [BookingOversightController::class, 'cancel'])
        ->name('admin.bookings.cancel');

    // Audit ledger: real records, hash-chain verification and CSV export.
    Route::get('/admin/audit', [AuditLogController::class, 'index'])->name('admin.audit');
    Route::get('/admin/audit/verify', [AuditLogController::class, 'verify'])->name('admin.audit.verify');
    Route::get('/admin/audit/export', [AuditLogController::class, 'export'])->name('admin.audit.export');
});
