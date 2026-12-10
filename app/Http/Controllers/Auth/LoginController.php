<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Show login page 1 (Unified Sign-In).
     */
    public function show(): View
    {
        return view('auth.login');
    }

    /**
     * Authenticate the user and route them to their role-specific workspace.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Please enter your account email.',
            'email.email' => 'Please enter a valid email address.',
            'password.required' => 'Please enter your master password.',
        ]);

        $credentials = [
            'email' => Str::lower(trim($validated['email'])),
            'password' => $validated['password'],
        ];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'These credentials do not match our records.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = Auth::user();

        if ($user?->role === 'vendor') {
            return redirect()
                ->route('portal.index')
                ->with('status', 'Signed in as Vendor. The Vendor dashboard is coming soon.');
        }

        $target = match ($user?->role) {
            'admin' => route('admin.overview'),
            default => route('workspace.overview'),
        };

        return redirect()->intended($target);
    }

    /**
     * Log the authenticated user out and invalidate their session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
