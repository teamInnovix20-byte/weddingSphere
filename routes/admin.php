<?php

use App\Http\Controllers\Admin\AuditLogController;
use Illuminate\Support\Facades\Route;

// Admin console (frontend preview only - no controllers, no database)
Route::redirect('/admin', '/admin/overview');
Route::view('/admin/overview', 'admin.overview')->name('admin.overview');
Route::view('/admin/analytics', 'admin.analytics')->name('admin.analytics');
Route::view('/admin/vendor-applications', 'admin.vendor-applications')->name('admin.vendor-applications');
Route::view('/admin/categories', 'admin.categories')->name('admin.categories');

// Audit ledger: real records, hash-chain verification and CSV export.
Route::get('/admin/audit', [AuditLogController::class, 'index'])->name('admin.audit');
Route::get('/admin/audit/verify', [AuditLogController::class, 'verify'])->name('admin.audit.verify');
Route::get('/admin/audit/export', [AuditLogController::class, 'export'])->name('admin.audit.export');
