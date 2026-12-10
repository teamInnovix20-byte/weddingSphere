<?php

use Illuminate\Support\Facades\Route;

// Public vendor directory
Route::view('/vendors', 'vendors.explore')->name('vendors.explore');
