<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\VendorActivationController;
use App\Http\Controllers\Admin\VendorApplicationController;
use App\Http\Controllers\Admin\VendorApplicationDocumentController;
use Illuminate\Support\Facades\Route;

// Admin console (frontend preview only - no controllers, no database)
Route::redirect('/admin', '/admin/overview');
Route::view('/admin/overview', 'admin.overview')->name('admin.overview');
Route::view('/admin/analytics', 'admin.analytics')->name('admin.analytics');
Route::view('/admin/categories', 'admin.categories')->name('admin.categories');

// Admin notifications: scoped to the signed-in administrator's database notifications.
Route::get('/admin/notifications', [NotificationController::class, 'index'])
    ->middleware('auth')
    ->name('admin.notifications');
Route::get('/admin/notifications/live', [NotificationController::class, 'live'])
    ->middleware('auth')
    ->name('admin.notifications.live');
Route::post('/admin/notifications/read-all', [NotificationController::class, 'readAll'])
    ->middleware('auth')
    ->name('admin.notifications.read-all');
Route::patch('/admin/notifications/{notification}/read', [NotificationController::class, 'read'])
    ->middleware('auth')
    ->name('admin.notifications.read');
Route::post('/admin/notifications/{notification}/open', [NotificationController::class, 'open'])
    ->middleware('auth')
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
    ->middleware('auth')
    ->name('admin.users.status.update');

// Audit ledger: real records, hash-chain verification and CSV export.
Route::get('/admin/audit', [AuditLogController::class, 'index'])->name('admin.audit');
Route::get('/admin/audit/verify', [AuditLogController::class, 'verify'])->name('admin.audit.verify');
Route::get('/admin/audit/export', [AuditLogController::class, 'export'])->name('admin.audit.export');
