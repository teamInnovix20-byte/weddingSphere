<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

/** "My Bookings & Reservations" – list of vendor bookings (sample data lives in the view for now). */
class MyBookingsController extends Controller
{
    public function index(): View
    {
        return view('workspace.bookings.index');
    }
}
