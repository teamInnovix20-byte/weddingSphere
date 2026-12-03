<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

/**
 * Public pages a wedding GUEST opens from their personal invitation link (no sign-in).
 */
class GuestInvitationController extends Controller
{
    public function show(string $token): View
    {
        // TODO: look the token up; if missing/expired -> return $this->expired($token)
        return view('workspace.guest.rsvp');
    }

    public function expired(?string $token = null): View
    {
        return view('workspace.guest.expired');
    }
}
