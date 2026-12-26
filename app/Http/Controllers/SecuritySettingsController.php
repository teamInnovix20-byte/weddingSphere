<?php

namespace App\Http\Controllers;

use App\Models\AccountActivityLog;
use App\Models\User;
use App\Support\SecuritySettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    /**
     * Save the user's two-step verification channel preferences.
     */
    public function updateTwoFactor(Request $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        $authenticator = $request->boolean('two_factor_authenticator');
        $sms = $request->boolean('two_factor_sms');
        $email = $request->boolean('two_factor_email');

        if ($sms && blank($user->phone)) {
            return back()
                ->withErrors(['two_factor_sms' => 'Add a mobile phone number in your Profile before enabling Text Message verification.']);
        }

        $methods = [
            'authenticator' => $authenticator,
            'sms' => $sms,
            'email' => $email,
        ];

        SecuritySettings::saveTwoFactor($user, $methods);

        AccountActivityLog::recordForRequest(
            $request,
            $user,
            'two_factor_updated',
            'Two-step verification updated ('.SecuritySettings::twoFactorSummary($methods).')',
            'Success',
            'green',
        );

        return redirect()
            ->route('settings.show', 'security')
            ->with('status', 'Two-step verification settings saved.');
    }

    /**
     * Replace the user's recovery codes with 10 newly generated backup codes.
     */
    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        SecuritySettings::regenerateRecoveryCodes($user);

        AccountActivityLog::recordForRequest(
            $request,
            $user,
            'recovery_codes_regenerated',
            'Recovery codes regenerated',
            'Success',
            'green',
        );

        return redirect()
            ->route('settings.show', 'security')
            ->with('status', '10 new recovery codes created. Save them somewhere safe.');
    }

    /**
     * Download the user's active recovery codes as a plain-text backup file.
     */
    public function downloadRecoveryCodes(Request $request): Response
    {
        $user = $this->authenticatedUser($request);
        $settings = SecuritySettings::forUser($user);
        $codes = $settings['recovery_codes'] ?? [];

        if (count($codes) === 0) {
            $codes = SecuritySettings::regenerateRecoveryCodes($user);
        }

        $lines = [
            'WeddingSphere Recovery Codes',
            'Account: '.$user->email,
            'Generated: '.now()->timezone(SecuritySettings::TIMEZONE)->format('d M Y, g:i A').' (Colombo time)',
            str_repeat('-', 40),
        ];

        foreach ($codes as $entry) {
            $status = ! empty($entry['used']) ? ' (USED)' : '';
            $lines[] = $entry['code'].$status;
        }

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="weddingsphere-recovery-codes.txt"',
        ]);
    }

    /**
     * Download the user's recent security & sign-in activity history as CSV.
     */
    public function downloadActivityLog(Request $request): StreamedResponse
    {
        $user = $this->authenticatedUser($request);
        $logs = $user->accountActivityLogs()->limit(100)->get();

        return response()->streamDownload(function () use ($logs): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['Date (Colombo)', 'Activity', 'Device', 'IP Address', 'Status']);

            foreach ($logs as $log) {
                fputcsv($handle, [
                    $log->occurred_at
                        ? $log->occurred_at->copy()->timezone(SecuritySettings::TIMEZONE)->format('Y-m-d H:i:s')
                        : '',
                    $log->title,
                    $log->device,
                    $log->ip_address ?? '',
                    $log->status,
                ]);
            }

            fclose($handle);
        }, 'weddingsphere-activity-log.csv', [
            'Content-Type' => 'text/csv; charset=utf-8',
        ]);
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
