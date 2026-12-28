<?php

use App\Http\Controllers\Auth\VendorRegistrationController;
use App\Http\Controllers\ExploreVendorsController;
use App\Http\Controllers\VendorBookingRequestController;
use App\Http\Controllers\VendorChatController;
use App\Http\Controllers\VendorDashboardController;
use App\Http\Controllers\VendorInvoicesController;
use App\Http\Controllers\VendorNotificationController;
use App\Http\Controllers\VendorPackageController;
use App\Http\Controllers\VendorRentalInventoryController;
use App\Http\Controllers\VendorServiceRosterController;
use Illuminate\Support\Facades\Route;

// Public vendor directory & interactive endpoints
Route::get('/vendors', [ExploreVendorsController::class, 'index'])->name('vendors.explore');
Route::get('/vendors/compare', [ExploreVendorsController::class, 'compare'])->name('vendors.compare');
Route::get('/vendors/{vendor:slug}', [ExploreVendorsController::class, 'show'])->name('vendors.show');
Route::post('/vendors/{vendor}/save', [ExploreVendorsController::class, 'toggleSave'])->name('vendors.save.toggle');
Route::post('/vendors/{vendor}/inquire', [ExploreVendorsController::class, 'inquire'])->name('vendors.inquire');

// Vendor onboarding & role-specific dashboard
Route::get('/vendor/register', [VendorRegistrationController::class, 'create'])->name('vendor.register');
Route::post('/vendor/register', [VendorRegistrationController::class, 'store'])->name('vendor.register.store');
Route::get('/vendor/dashboard', [VendorDashboardController::class, 'index'])
    ->middleware('auth')
    ->name('vendor.dashboard');
Route::get('/vendor/calendar', [VendorDashboardController::class, 'calendar'])
    ->middleware('auth')
    ->name('vendor.calendar');
Route::post('/vendor/calendar/block', [VendorDashboardController::class, 'blockDates'])
    ->middleware('auth')
    ->name('vendor.calendar.block');
Route::delete('/vendor/calendar/{unavailableDate}', [VendorDashboardController::class, 'unblockDate'])
    ->middleware('auth')
    ->name('vendor.calendar.unblock');
Route::get('/vendor/bookings', [VendorDashboardController::class, 'bookings'])
    ->middleware('auth')
    ->name('vendor.bookings');
Route::get('/vendor/inquiries', [VendorDashboardController::class, 'clientInquiries'])
    ->middleware('auth')
    ->name('vendor.inquiries');
Route::get('/vendor/reviews', [VendorDashboardController::class, 'reviews'])
    ->middleware('auth')
    ->name('vendor.reviews');
Route::get('/vendor/invoices', [VendorInvoicesController::class, 'index'])
    ->middleware('auth')
    ->name('vendor.invoices');
Route::get('/vendor/invoices/export', [VendorInvoicesController::class, 'exportLedger'])
    ->middleware('auth')
    ->name('vendor.invoices.export');
Route::put('/vendor/invoices/bank-account', [VendorInvoicesController::class, 'updateBankAccount'])
    ->middleware('auth')
    ->name('vendor.invoices.bank.update');
Route::get('/vendor/invoices/{inquiry}', [VendorInvoicesController::class, 'showInvoice'])
    ->middleware('auth')
    ->whereNumber('inquiry')
    ->name('vendor.invoices.show');
Route::get('/vendor/notifications', [VendorNotificationController::class, 'index'])
    ->middleware('auth')
    ->name('vendor.notifications');
Route::get('/vendor/messages', [VendorChatController::class, 'index'])
    ->middleware('auth')
    ->name('vendor.messages');
Route::get('/vendor/messages/live', [VendorChatController::class, 'live'])
    ->middleware('auth')
    ->name('vendor.messages.live');
Route::get('/vendor/messages/list', [VendorChatController::class, 'list'])
    ->middleware('auth')
    ->name('vendor.messages.list');
Route::get('/vendor/messages/thread/{conversation}', [VendorChatController::class, 'thread'])
    ->middleware('auth')
    ->whereNumber('conversation')
    ->name('vendor.messages.thread');
Route::get('/vendor/messages/draft', [VendorChatController::class, 'draft'])
    ->middleware('auth')
    ->name('vendor.messages.draft');
Route::post('/vendor/messages/start', [VendorChatController::class, 'start'])
    ->middleware('auth')
    ->name('vendor.messages.start');
Route::post('/vendor/messages/{conversation}/send', [VendorChatController::class, 'send'])
    ->middleware('auth')
    ->whereNumber('conversation')
    ->name('vendor.messages.send');
Route::post('/vendor/messages/{conversation}/read', [VendorChatController::class, 'read'])
    ->middleware('auth')
    ->whereNumber('conversation')
    ->name('vendor.messages.read');
Route::get('/vendor/messages/attachments/{attachment}', [VendorChatController::class, 'attachment'])
    ->middleware('auth')
    ->whereNumber('attachment')
    ->name('vendor.messages.attachments');
Route::get('/vendor/notifications/live', [VendorNotificationController::class, 'live'])
    ->middleware('auth')
    ->name('vendor.notifications.live');
Route::post('/vendor/notifications/read-all', [VendorNotificationController::class, 'readAll'])
    ->middleware('auth')
    ->name('vendor.notifications.read-all');
Route::patch('/vendor/notifications/{notification}/read', [VendorNotificationController::class, 'read'])
    ->middleware('auth')
    ->name('vendor.notifications.read');
Route::post('/vendor/notifications/{notification}/open', [VendorNotificationController::class, 'open'])
    ->middleware('auth')
    ->name('vendor.notifications.open');

// Equipment & Rental Inventory module — restricted server-side to rental.vendor@weddingsphere.lk
Route::middleware(['auth', 'rental.vendor'])->group(function (): void {
    Route::get('/vendor/rental', [VendorRentalInventoryController::class, 'index'])->name('vendor.rental');
    Route::get('/vendor/rental/export', [VendorRentalInventoryController::class, 'exportInventory'])->name('vendor.rental.export');

    Route::post('/vendor/rental/categories', [VendorRentalInventoryController::class, 'storeCategory'])->name('vendor.rental.categories.store');
    Route::put('/vendor/rental/categories/{category}', [VendorRentalInventoryController::class, 'updateCategory'])->name('vendor.rental.categories.update');
    Route::delete('/vendor/rental/categories/{category}', [VendorRentalInventoryController::class, 'destroyCategory'])->name('vendor.rental.categories.destroy');

    Route::post('/vendor/rental/equipment', [VendorRentalInventoryController::class, 'storeEquipment'])->name('vendor.rental.equipment.store');
    Route::get('/vendor/rental/equipment/{equipment}/calendar', [VendorRentalInventoryController::class, 'equipmentCalendar'])->name('vendor.rental.equipment.calendar');
    Route::put('/vendor/rental/equipment/{equipment}', [VendorRentalInventoryController::class, 'updateEquipment'])->name('vendor.rental.equipment.update');
    Route::patch('/vendor/rental/equipment/{equipment}/restore', [VendorRentalInventoryController::class, 'restoreEquipment'])->name('vendor.rental.equipment.restore');
    Route::delete('/vendor/rental/equipment/{equipment}', [VendorRentalInventoryController::class, 'destroyEquipment'])->name('vendor.rental.equipment.destroy');

    Route::post('/vendor/rental/maintenance', [VendorRentalInventoryController::class, 'storeMaintenance'])->name('vendor.rental.maintenance.store');
    Route::patch('/vendor/rental/maintenance/{log}', [VendorRentalInventoryController::class, 'updateMaintenance'])->name('vendor.rental.maintenance.update');

    Route::post('/vendor/rental/packages', [VendorRentalInventoryController::class, 'storePackage'])->name('vendor.rental.packages.store');
    Route::put('/vendor/rental/packages/{package}', [VendorRentalInventoryController::class, 'updatePackage'])->name('vendor.rental.packages.update');
    Route::delete('/vendor/rental/packages/{package}', [VendorRentalInventoryController::class, 'destroyPackage'])->name('vendor.rental.packages.destroy');

    Route::post('/vendor/rental/reservations', [VendorRentalInventoryController::class, 'storeReservation'])->name('vendor.rental.reservations.store');
    Route::put('/vendor/rental/reservations/{reservation}', [VendorRentalInventoryController::class, 'updateReservation'])->name('vendor.rental.reservations.update');
    Route::put('/vendor/rental/reservations/{reservation}/delivery', [VendorRentalInventoryController::class, 'updateReservationDelivery'])->name('vendor.rental.reservations.delivery.update');
    Route::patch('/vendor/rental/reservations/{reservation}/status', [VendorRentalInventoryController::class, 'updateReservationStatus'])->name('vendor.rental.reservations.status');
    Route::post('/vendor/rental/reservations/expire-holds', [VendorRentalInventoryController::class, 'expireOverdueHolds'])->name('vendor.rental.reservations.expire-holds');

    Route::patch('/vendor/rental/preparation/{item}', [VendorRentalInventoryController::class, 'updatePreparation'])->name('vendor.rental.preparation.update');

    Route::post('/vendor/rental/delivery-zones', [VendorRentalInventoryController::class, 'storeDeliveryZone'])->name('vendor.rental.delivery-zones.store');
    Route::put('/vendor/rental/delivery-zones/{zone}', [VendorRentalInventoryController::class, 'updateDeliveryZone'])->name('vendor.rental.delivery-zones.update');
    Route::patch('/vendor/rental/delivery-zones/{zone}/toggle', [VendorRentalInventoryController::class, 'toggleDeliveryZone'])->name('vendor.rental.delivery-zones.toggle');
    Route::delete('/vendor/rental/delivery-zones/{zone}', [VendorRentalInventoryController::class, 'destroyDeliveryZone'])->name('vendor.rental.delivery-zones.destroy');

    Route::put('/vendor/rental/delivery-settings', [VendorRentalInventoryController::class, 'updateDeliverySettings'])->name('vendor.rental.delivery-settings.update');
    Route::post('/vendor/rental/delivery-estimate', [VendorRentalInventoryController::class, 'estimateDelivery'])->name('vendor.rental.delivery-estimate');
});

// Service & Roster Management module — restricted server-side to service.vendor@weddingsphere.lk
Route::middleware(['auth', 'service.vendor'])->group(function (): void {
    Route::get('/vendor/services', [VendorServiceRosterController::class, 'index'])->name('vendor.services');
    Route::get('/vendor/services/export-rider', [VendorServiceRosterController::class, 'exportTechnicalRider'])->name('vendor.services.export-rider');

    Route::post('/vendor/services/packages', [VendorServiceRosterController::class, 'storePackage'])->name('vendor.services.packages.store');
    Route::put('/vendor/services/packages/{package}', [VendorServiceRosterController::class, 'updatePackage'])->name('vendor.services.packages.update');
    Route::patch('/vendor/services/packages/{package}/status', [VendorServiceRosterController::class, 'updatePackageStatus'])->name('vendor.services.packages.status');
    Route::patch('/vendor/services/packages/{package}/setlist', [VendorServiceRosterController::class, 'updatePackageSetlist'])->name('vendor.services.packages.setlist');
    Route::patch('/vendor/services/packages/{package}/restore', [VendorServiceRosterController::class, 'restorePackage'])->name('vendor.services.packages.restore');
    Route::delete('/vendor/services/packages/{package}', [VendorServiceRosterController::class, 'destroyPackage'])->name('vendor.services.packages.destroy');

    Route::post('/vendor/services/roster', [VendorServiceRosterController::class, 'storeRosterMember'])->name('vendor.services.roster.store');
    Route::put('/vendor/services/roster/{member}', [VendorServiceRosterController::class, 'updateRosterMember'])->name('vendor.services.roster.update');
    Route::patch('/vendor/services/roster/{member}/availability', [VendorServiceRosterController::class, 'updateRosterAvailability'])->name('vendor.services.roster.availability');
    Route::patch('/vendor/services/roster/{member}/restore', [VendorServiceRosterController::class, 'restoreRosterMember'])->name('vendor.services.roster.restore');
    Route::delete('/vendor/services/roster/{member}', [VendorServiceRosterController::class, 'destroyRosterMember'])->name('vendor.services.roster.destroy');

    Route::post('/vendor/services/assignments', [VendorServiceRosterController::class, 'storeEventAssignment'])->name('vendor.services.assignments.store');
    Route::put('/vendor/services/assignments/{assignment}', [VendorServiceRosterController::class, 'updateEventAssignment'])->name('vendor.services.assignments.update');
    Route::patch('/vendor/services/assignments/{assignment}/status', [VendorServiceRosterController::class, 'updateEventAssignmentStatus'])->name('vendor.services.assignments.status');
    Route::post('/vendor/services/performers/{eventPerformer}/replace', [VendorServiceRosterController::class, 'replaceEventPerformer'])->name('vendor.services.performers.replace');

    Route::put('/vendor/services/technical-requirements', [VendorServiceRosterController::class, 'saveTechnicalRequirement'])->name('vendor.services.technical.save');
    Route::post('/vendor/services/audio-channels', [VendorServiceRosterController::class, 'storeAudioChannel'])->name('vendor.services.audio.store');
    Route::put('/vendor/services/audio-channels/{channel}', [VendorServiceRosterController::class, 'updateAudioChannel'])->name('vendor.services.audio.update');
    Route::delete('/vendor/services/audio-channels/{channel}', [VendorServiceRosterController::class, 'destroyAudioChannel'])->name('vendor.services.audio.destroy');

    Route::post('/vendor/services/schedules', [VendorServiceRosterController::class, 'storeScheduleCue'])->name('vendor.services.schedules.store');
    Route::put('/vendor/services/schedules/{schedule}', [VendorServiceRosterController::class, 'updateScheduleCue'])->name('vendor.services.schedules.update');
    Route::delete('/vendor/services/schedules/{schedule}', [VendorServiceRosterController::class, 'destroyScheduleCue'])->name('vendor.services.schedules.destroy');
});
Route::get('/vendor/portfolio', [VendorDashboardController::class, 'portfolio'])
    ->middleware('auth')
    ->name('vendor.portfolio');
Route::post('/vendor/portfolio/upload', [VendorDashboardController::class, 'uploadPortfolioSample'])
    ->middleware('auth')
    ->name('vendor.portfolio.upload');
Route::patch('/vendor/portfolio/item', [VendorDashboardController::class, 'updatePortfolioItem'])
    ->middleware('auth')
    ->name('vendor.portfolio.item.update');
Route::patch('/vendor/portfolio/cover', [VendorDashboardController::class, 'setPortfolioCover'])
    ->middleware('auth')
    ->name('vendor.portfolio.cover');
Route::delete('/vendor/portfolio/cover', [VendorDashboardController::class, 'clearPortfolioCover'])
    ->middleware('auth')
    ->name('vendor.portfolio.cover.clear');
Route::patch('/vendor/portfolio/hero-slot', [VendorDashboardController::class, 'setPortfolioHeroSlot'])
    ->middleware('auth')
    ->name('vendor.portfolio.hero-slot.update');
Route::post('/vendor/portfolio/collections', [VendorDashboardController::class, 'storePortfolioCollection'])
    ->middleware('auth')
    ->name('vendor.portfolio.collections.store');
Route::delete('/vendor/portfolio/collections', [VendorDashboardController::class, 'destroyPortfolioCollection'])
    ->middleware('auth')
    ->name('vendor.portfolio.collections.destroy');
Route::patch('/vendor/portfolio/batch', [VendorDashboardController::class, 'batchPortfolioAction'])
    ->middleware('auth')
    ->name('vendor.portfolio.batch');
Route::delete('/vendor/portfolio/sample', [VendorDashboardController::class, 'deletePortfolioSample'])
    ->middleware('auth')
    ->name('vendor.portfolio.sample.destroy');
Route::get('/vendor/packages', [VendorPackageController::class, 'index'])
    ->middleware('auth')
    ->name('vendor.packages');
Route::post('/vendor/packages', [VendorPackageController::class, 'store'])
    ->middleware('auth')
    ->name('vendor.packages.store');
Route::patch('/vendor/packages/{package}', [VendorPackageController::class, 'update'])
    ->middleware('auth')
    ->name('vendor.packages.update');
Route::patch('/vendor/packages/{package}/toggle', [VendorPackageController::class, 'toggle'])
    ->middleware('auth')
    ->name('vendor.packages.toggle');
Route::delete('/vendor/packages/{package}', [VendorPackageController::class, 'destroy'])
    ->middleware('auth')
    ->name('vendor.packages.destroy');
Route::post('/vendor/applications/{application}/documents', [VendorDashboardController::class, 'uploadVerificationDocument'])
    ->middleware('auth')
    ->name('vendor.application.documents.store');
Route::patch('/vendor/inquiries/{inquiry}', [VendorDashboardController::class, 'updateInquiry'])
    ->middleware('auth')
    ->name('vendor.inquiries.update');

// Dedicated booking request approval & confirmation workflow
Route::patch('/vendor/booking-requests/{booking:reference_code}/accept', [VendorBookingRequestController::class, 'accept'])
    ->middleware('auth')
    ->name('vendor.booking-requests.accept');
Route::patch('/vendor/booking-requests/{booking:reference_code}/reject', [VendorBookingRequestController::class, 'reject'])
    ->middleware('auth')
    ->name('vendor.booking-requests.reject');
Route::patch('/vendor/booking-requests/{booking:reference_code}/confirm', [VendorBookingRequestController::class, 'confirm'])
    ->middleware('auth')
    ->name('vendor.booking-requests.confirm');
