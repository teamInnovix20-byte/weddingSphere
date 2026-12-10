<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    /**
     * Show login page 2 (portal selection: two types of users).
     */
    public function index(): View
    {
        return view('auth.portal');
    }

    /**
     * Remember which portal the visitor picked (couple or vendor).
     */
    public function choose(Request $request, string $type): RedirectResponse
    {
        $request->session()->put('portal_type', $type);

        if ($type === 'couple') {
            return redirect()->route('register');
        }

        return redirect()
            ->route('portal.index')
            ->with('status', 'You selected: Vendor. Vendor onboarding will be built soon.');
    }
}
