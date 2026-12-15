<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/*
|--------------------------------------------------------------------------
| Reports (frontend only)
|--------------------------------------------------------------------------
| Seven report pages built with sample data, matching the rest of the
| prototype workspace. No database or backend work is done here.
*/
class ReportsController extends Controller
{
    public function overview(): View
    {
        return view('reports.overview');
    }

    public function weddingSummary(): View
    {
        return view('reports.wedding-summary');
    }

    public function bookings(): View
    {
        return view('reports.bookings');
    }

    public function budget(): View
    {
        return view('reports.budget');
    }

    public function vendorPerformance(): View
    {
        return view('reports.vendor-performance');
    }

    public function venueSearch(): View
    {
        return view('reports.venue-search');
    }

    public function guests(): View
    {
        return view('reports.guests');
    }
}
