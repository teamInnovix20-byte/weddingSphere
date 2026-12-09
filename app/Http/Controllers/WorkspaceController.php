<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

/**
 * Couple workspace pages (frontend only for now — every view carries its own sample data).
 * When the database is ready, load real models here and pass them to the same views.
 */
class WorkspaceController extends Controller
{
    public function overview(): View                { return view('workspace.overview'); }
    public function guests(): View                  { return view('dashboard'); }
    public function checklist(): View               { return view('workspace.checklist'); }
    public function budget(): View                  { return view('workspace.budget.hub'); }
    public function recommendations(): View         { return view('workspace.budget.recommendations'); }

    public function checkout(): View                { return view('workspace.bookings.checkout'); }
    public function paymentSuccess(): View          { return view('workspace.bookings.payment-success'); }
    public function invoices(): View                { return view('workspace.bookings.invoices'); }
    public function review(): View                  { return view('workspace.bookings.review'); }

    public function messages(): View                { return view('workspace.messages.index'); }
    public function notifications(): View           { return view('workspace.notifications'); }

    public function guestDispatch(): View           { return view('workspace.guests.dispatch'); }
    public function invitationStudio(): View        { return view('workspace.guests.studio'); }
}
