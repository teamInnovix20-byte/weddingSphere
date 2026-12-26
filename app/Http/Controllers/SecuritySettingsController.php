<?php

namespace App\Http\Controllers;

use App\Models\AccountActivityLog;
use App\Models\User;
use App\Support\SecuritySettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class SecuritySettingsController extends Controller
{
    /**
     * Validate current password and persist the user's new password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers(), 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'Your current password is incorrect.',
            'password.confirmed' => 'New password confirmation does not match.',
            'password.different' => 'Your new password must be different from your current password.',
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        SecuritySettings::recordPasswordChanged($user);

        AccountActivityLog::recordForRequest(
            $request,
            $user,
            'password_changed',
            'Password changed',
            'Success',
            'green',
        );

        return redirect()
            ->route('settings.show', 'security')
            ->with('status', 'Password updated successfully.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
