<?php

use Illuminate\Support\Facades\Route;

// Admin console (frontend preview only - no controllers, no database)
Route::redirect('/admin', '/admin/overview');
Route::view('/admin/overview', 'admin.overview')->name('admin.overview');
Route::view('/admin/analytics', 'admin.analytics')->name('admin.analytics');
Route::view('/admin/vendor-applications', 'admin.vendor-applications')->name('admin.vendor-applications');
Route::view('/admin/categories', 'admin.categories')->name('admin.categories');
Route::view('/admin/audit', 'admin.audit')->name('admin.audit');
