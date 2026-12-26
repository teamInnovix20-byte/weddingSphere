<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\AccountActivity;
use App\Models\User;
use App\Services\AccountActivityLogger;
use App\Services\AccountSettingsService;
use App\Services\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TwoFactorController extends Controller
{
    public function __construct(
        private readonly AccountSettingsService $settings,
        private readonly AccountActivityLogger $activity,
        private readonly TotpService $totp,
    ) {}

    /**
     * Generate an unconfirmed TOTP secret and flash setup details once.
     */
    public function setup(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $settings = $this->settings->securitySettings($user);

        if ($settings->hasTwoFactorEnabled()) {
            return redirect()
                ->route('settings.show', 'security')
                ->withErrors(['two_factor' => 'Two-factor authentication is already enabled.']);
        }

        $secret = $this->totp->generateSecret();

        $settings->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => null,
            'recovery_codes' => null,
        ])->save();

        return redirect()
            ->route('settings.show', 'security')
            ->with('status', 'Enter the setup key into your authenticator app, then confirm with a 6-digit code.');
    }

    /**
     * Cancel an unconfirmed 2FA setup attempt.
     */
    public function cancelSetup(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $settings = $this->settings->securitySettings($user);

        if (! $settings->hasTwoFactorEnabled()) {
            $settings->forceFill([
                'two_factor_secret' => null,
                'two_factor_confirmed_at' => null,
                'recovery_codes' => null,
            ])->save();
        }

        return redirect()
            ->route('settings.show', 'security')
            ->with('status', 'Two-factor setup cancelled.');
    }

    /**
     * Confirm the pending TOTP secret with a valid 6-digit code and issue 10 recovery codes.
     */
    public function confirm(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $settings = $this->settings->securitySettings($user);

        if ($settings->hasTwoFactorEnabled()) {
            return redirect()
                ->route('settings.show', 'security')
                ->withErrors(['code' => 'Two-factor authentication is already enabled.']);
        }

        if (! is_string($settings->two_factor_secret) || $settings->two_factor_secret === '') {
            return redirect()
                ->route('settings.show', 'security')
                ->withErrors(['code' => 'Start authenticator setup before entering a verification code.']);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ], [
            'code.required' => 'Enter the 6-digit code from your authenticator app.',
        ]);

        if (! $this->totp->verify($settings->two_factor_secret, (string) $validated['code'])) {
            return redirect()
                ->route('settings.show', 'security')
                ->withErrors(['code' => 'That verification code is invalid or expired. Please try again.']);
        }

        $plainCodes = $this->totp->generateRecoveryCodes(10);

        $settings->forceFill([
            'two_factor_confirmed_at' => now(),
            'recovery_codes' => $this->totp->hashRecoveryCodes($plainCodes),
        ])->save();

        $this->activity->log(
            $user,
            AccountActivity::EVENT_TWO_FACTOR_ENABLED,
            ['method' => 'totp'],
            request: $request,
        );

        return redirect()
            ->route('settings.show', 'security')
            ->with('status', 'Two-factor authentication is enabled. Save your recovery codes now — they are only shown once.')
            ->with('two_factor_recovery_codes', $plainCodes);
    }

    /**
     * Regenerate all 10 single-use recovery codes after password confirmation.
     */
    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $settings = $this->settings->securitySettings($user);

        if (! $settings->hasTwoFactorEnabled()) {
            return redirect()
                ->route('settings.show', 'security')
                ->withErrors(['two_factor' => 'Enable two-factor authentication before regenerating recovery codes.']);
        }

        $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
        ], [
            'current_password.required' => 'Enter your current password to regenerate recovery codes.',
            'current_password.current_password' => 'Your current password is incorrect.',
        ]);

        $plainCodes = $this->totp->generateRecoveryCodes(10);

        $settings->forceFill([
            'recovery_codes' => $this->totp->hashRecoveryCodes($plainCodes),
        ])->save();

        $this->activity->log(
            $user,
            AccountActivity::EVENT_RECOVERY_CODES_REGENERATED,
            ['count' => count($plainCodes)],
            request: $request,
        );

        return redirect()
            ->route('settings.show', 'security')
            ->with('status', 'New recovery codes created. Your previous codes no longer work.')
            ->with('two_factor_recovery_codes', $plainCodes);
    }

    /**
     * Disable TOTP 2FA after verifying the user's current password.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $settings = $this->settings->securitySettings($user);

        if (! $settings->hasTwoFactorEnabled()) {
            return redirect()
                ->route('settings.show', 'security')
                ->withErrors(['two_factor' => 'Two-factor authentication is not enabled.']);
        }

        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'code' => ['nullable', 'string', 'max:20'],
        ], [
            'current_password.required' => 'Enter your current password to disable two-factor authentication.',
            'current_password.current_password' => 'Your current password is incorrect.',
        ]);

        $code = trim((string) ($validated['code'] ?? ''));

        if ($code !== '' && ! $this->totp->verify((string) $settings->two_factor_secret, $code)) {
            return redirect()
                ->route('settings.show', 'security')
                ->withErrors(['code' => 'That authenticator code is invalid.']);
        }

        $settings->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'recovery_codes' => null,
        ])->save();

        $this->activity->log(
            $user,
            AccountActivity::EVENT_TWO_FACTOR_DISABLED,
            ['method' => 'totp'],
            request: $request,
        );

        return redirect()
            ->route('settings.show', 'security')
            ->with('status', 'Two-factor authentication has been disabled.');
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
