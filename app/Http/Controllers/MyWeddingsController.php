<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

/** "My Weddings" – list of the couple's ceremonies (sample data lives in the view for now). */
class MyWeddingsController extends Controller
{
    public function index(): View
    {
        return view('workspace.my-weddings');
    }
}
