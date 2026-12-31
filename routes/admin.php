<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BookingOversightController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CoupleManagementController;
use App\Http\Controllers\Admin\DocumentVaultController;
use App\Http\Controllers\Admin\InvoicesPayoutsController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OverviewController;
use App\Http\Controllers\Admin\PaymentManagementController;
use App\Http\Controllers\Admin\PlatformSettingsController;
use App\Http\Controllers\Admin\ReviewsReportsController;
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
    Route::get('/admin/overview', [OverviewController::class, 'index'])->name('admin.overview');
    Route::get('/admin/analytics', [AnalyticsController::class, 'index'])->name('admin.analytics');
    Route::get('/admin/analytics/export', [AnalyticsController::class, 'export'])->name('admin.analytics.export');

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

    // Payment Management: read-only ledger of recorded PR #61 booking deposit payments.
    Route::get('/admin/payments', [PaymentManagementController::class, 'index'])
        ->name('admin.payments');
    Route::get('/admin/payments/export', [PaymentManagementController::class, 'exportCsv'])
        ->name('admin.payments.export');
    Route::get('/admin/payments/{payment:transaction_reference}', [PaymentManagementController::class, 'show'])
        ->name('admin.payments.show');

    // Tax Invoices & Payouts: separate Admin destination for account VAT invoices and vendor payout records.
    Route::get('/admin/invoices-payouts', [InvoicesPayoutsController::class, 'index'])
        ->name('admin.invoices-payouts');
    Route::get('/admin/invoices-payouts/invoices/export', [InvoicesPayoutsController::class, 'exportInvoices'])
        ->name('admin.invoices-payouts.invoices.export');
    Route::get('/admin/invoices-payouts/invoices/{invoice:number}', [InvoicesPayoutsController::class, 'showInvoice'])
        ->name('admin.invoices-payouts.invoices.show');
    Route::get('/admin/invoices-payouts/invoices/{invoice:number}/download', [InvoicesPayoutsController::class, 'downloadInvoice'])
        ->name('admin.invoices-payouts.invoices.download');
    Route::post('/admin/invoices-payouts/billing-profiles/{user}/vat-verify', [InvoicesPayoutsController::class, 'updateVatVerification'])
        ->whereNumber('user')
        ->name('admin.invoices-payouts.vat-verify');
    Route::get('/admin/invoices-payouts/payouts/export', [InvoicesPayoutsController::class, 'exportPayouts'])
        ->name('admin.invoices-payouts.payouts.export');
    Route::get('/admin/invoices-payouts/payouts/{payout:payout_reference}', [InvoicesPayoutsController::class, 'showPayout'])
        ->name('admin.invoices-payouts.payouts.show');
    Route::post('/admin/invoices-payouts/payouts/{payout:payout_reference}/settle', [InvoicesPayoutsController::class, 'recordSettlement'])
        ->name('admin.invoices-payouts.payouts.settle');

    // Document Vault: hybrid compliance repository reusing existing private files alongside Admin-managed uploads.
    Route::get('/admin/document-vault', [DocumentVaultController::class, 'index'])
        ->name('admin.document-vault');
    Route::get('/admin/document-vault/export', [DocumentVaultController::class, 'exportCsv'])
        ->name('admin.document-vault.export');
    Route::post('/admin/document-vault/export-zip', [DocumentVaultController::class, 'exportZip'])
        ->name('admin.document-vault.export-zip');
    Route::post('/admin/document-vault', [DocumentVaultController::class, 'store'])
        ->name('admin.document-vault.store');
    Route::post('/admin/document-vault/reminders/run', [DocumentVaultController::class, 'runReminders'])
        ->name('admin.document-vault.reminders.run');
    Route::get('/admin/document-vault/{key}', [DocumentVaultController::class, 'show'])
        ->where('key', '[a-z][a-z0-9_]*-[1-9][0-9]*')
        ->name('admin.document-vault.show');
    Route::get('/admin/document-vault/{key}/preview', [DocumentVaultController::class, 'preview'])
        ->where('key', '[a-z][a-z0-9_]*-[1-9][0-9]*')
        ->name('admin.document-vault.preview');
    Route::get('/admin/document-vault/{key}/download', [DocumentVaultController::class, 'download'])
        ->where('key', '[a-z][a-z0-9_]*-[1-9][0-9]*')
        ->name('admin.document-vault.download');
    Route::put('/admin/document-vault/{key}/metadata', [DocumentVaultController::class, 'updateMetadata'])
        ->where('key', '[a-z][a-z0-9_]*-[1-9][0-9]*')
        ->name('admin.document-vault.metadata.update');
    Route::post('/admin/document-vault/{key}/versions', [DocumentVaultController::class, 'uploadVersion'])
        ->where('key', '[a-z][a-z0-9_]*-[1-9][0-9]*')
        ->name('admin.document-vault.versions.store');
    Route::post('/admin/document-vault/{key}/archive', [DocumentVaultController::class, 'archive'])
        ->where('key', '[a-z][a-z0-9_]*-[1-9][0-9]*')
        ->name('admin.document-vault.archive');

    // Audit ledger: real records, hash-chain verification and CSV export.
    Route::get('/admin/audit', [AuditLogController::class, 'index'])->name('admin.audit');
    Route::get('/admin/audit/verify', [AuditLogController::class, 'verify'])->name('admin.audit.verify');
    Route::get('/admin/audit/export', [AuditLogController::class, 'export'])->name('admin.audit.export');

    // Reviews & Compliance Reports: review verification/moderation + dispute queue.
    Route::get('/admin/reviews-reports', [ReviewsReportsController::class, 'index'])
        ->name('admin.reviews-reports');
    Route::post('/admin/reviews-reports/reviews/{review}/moderate', [ReviewsReportsController::class, 'moderateReview'])
        ->whereNumber('review')
        ->name('admin.reviews-reports.reviews.moderate');
    Route::get('/admin/reviews-reports/reviews/export', [ReviewsReportsController::class, 'exportReviews'])
        ->name('admin.reviews-reports.reviews.export');
    Route::post('/admin/reviews-reports/reports', [ReviewsReportsController::class, 'storeReport'])
        ->name('admin.reviews-reports.reports.store');
    Route::patch('/admin/reviews-reports/reports/{report}', [ReviewsReportsController::class, 'updateReport'])
        ->whereNumber('report')
        ->name('admin.reviews-reports.reports.update');
    Route::get('/admin/reviews-reports/reports/export', [ReviewsReportsController::class, 'exportReports'])
        ->name('admin.reviews-reports.reports.export');

    // Platform Settings & Fee Rules: global commission, deposit rule, category & vendor overrides.
    Route::get('/admin/platform-settings', [PlatformSettingsController::class, 'index'])
        ->name('admin.platform-settings');
    Route::put('/admin/platform-settings/global', [PlatformSettingsController::class, 'updateGlobal'])
        ->name('admin.platform-settings.global.update');
    Route::patch('/admin/platform-settings/categories/{category}', [PlatformSettingsController::class, 'updateCategory'])
        ->whereNumber('category')
        ->name('admin.platform-settings.categories.update');
    Route::patch('/admin/platform-settings/vendors/{vendor}', [PlatformSettingsController::class, 'updateVendor'])
        ->whereNumber('vendor')
        ->name('admin.platform-settings.vendors.update');
    Route::get('/admin/platform-settings/export', [PlatformSettingsController::class, 'export'])
        ->name('admin.platform-settings.export');
});
