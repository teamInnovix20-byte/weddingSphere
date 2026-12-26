<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AccountActivityLog;
use App\Models\User;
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
            // Log failed attempts against matching accounts so they surface in Recent Account Activity
            $matchedUser = User::where('email', $credentials['email'])->first();
            if ($matchedUser instanceof User) {
                AccountActivityLog::recordForRequest(
                    $request,
                    $matchedUser,
                    'failed_sign_in',
                    'Failed sign-in attempt',
                    'Blocked',
                    'red',
                    $credentials['email'],
                );
            }

            return back()
                ->withErrors(['email' => 'These credentials do not match our records.'])
                ->onlyInput('email');
        }

        $user = Auth::user();

        if (! $user instanceof User || ! $user->isActive()) {
            $status = $user instanceof User ? $user->account_status : null;

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = match ($status) {
                User::ACCOUNT_STATUS_SUSPENDED => 'This account is suspended. Please contact support.',
                User::ACCOUNT_STATUS_DEACTIVATED => 'This account is deactivated. Please contact support.',
                default => 'This account is not active. Please contact support.',
            };

            return back()
                ->withErrors(['email' => $message])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        AccountActivityLog::recordForRequest(
            $request,
            $user,
            'signed_in',
            'Signed in',
            'Success',
            'green',
        );

        $target = match ($user->role) {
            'admin' => route('admin.overview'),
            'vendor' => route('vendor.dashboard'),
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
