<?php

namespace App\Support;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Per-user security state stored in users.security_settings.
 */
final class SecuritySettings
{
    public const TIMEZONE = 'Asia/Colombo';

    public const TOTAL_RECOVERY_CODES = 10;

    /**
     * Default structure for a newly registered or unconfigured user.
     *
     * @return array<string, mixed>
     */
    public static function defaults(?User $user = null): array
    {
        return [
            'two_factor' => [
                'authenticator' => false,
                'sms' => false,
                'email' => true,
            ],
            'recovery_codes' => [],
            'recovery_codes_generated_at' => null,
            'password_changed_at' => $user?->created_at?->toIso8601String(),
            'updated_at' => $user?->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Return merged security settings for the user.
     *
     * @return array<string, mixed>
     */
    public static function forUser(User $user): array
    {
        $saved = is_array($user->security_settings) ? $user->security_settings : [];
        $defaults = self::defaults($user);

        $twoFactor = array_replace(
            $defaults['two_factor'],
            is_array($saved['two_factor'] ?? null) ? $saved['two_factor'] : []
        );

        foreach ($twoFactor as $method => $enabled) {
            $twoFactor[$method] = (bool) $enabled;
        }

        $codes = [];
        if (is_array($saved['recovery_codes'] ?? null)) {
            foreach ($saved['recovery_codes'] as $entry) {
                if (is_array($entry) && ! empty($entry['code'])) {
                    $codes[] = [
                        'code' => (string) $entry['code'],
                        'used' => (bool) ($entry['used'] ?? false),
                    ];
                }
            }
        }

        return [
            'two_factor' => $twoFactor,
            'recovery_codes' => $codes,
            'recovery_codes_generated_at' => $saved['recovery_codes_generated_at'] ?? null,
            'password_changed_at' => $saved['password_changed_at'] ?? $defaults['password_changed_at'],
            'updated_at' => $saved['updated_at'] ?? $defaults['updated_at'],
        ];
    }

    /**
     * Stamp password_changed_at when the user updates their password.
     */
    public static function recordPasswordChanged(User $user): void
    {
        $settings = self::forUser($user);
        $now = now()->toIso8601String();
        $settings['password_changed_at'] = $now;
        $settings['updated_at'] = $now;

        $user->forceFill(['security_settings' => $settings])->save();
    }

    /**
     * Persist two-step verification channel toggles.
     *
     * @param  array<string, bool>  $twoFactor
     */
    public static function saveTwoFactor(User $user, array $twoFactor): void
    {
        $settings = self::forUser($user);
        $settings['two_factor'] = [
            'authenticator' => (bool) ($twoFactor['authenticator'] ?? false),
            'sms' => (bool) ($twoFactor['sms'] ?? false),
            'email' => (bool) ($twoFactor['email'] ?? false),
        ];
        $settings['updated_at'] = now()->toIso8601String();

        $user->forceFill(['security_settings' => $settings])->save();
    }

    /**
     * Generate a fresh set of 10 unique recovery codes (XXXX-XXXX format) and persist them.
     *
     * @return list<array{code: string, used: bool}>
     */
    public static function regenerateRecoveryCodes(User $user): array
    {
        $codes = [];
        $usedStrings = [];

        while (count($codes) < self::TOTAL_RECOVERY_CODES) {
            $partA = strtoupper(bin2hex(random_bytes(2)));
            $partB = strtoupper(bin2hex(random_bytes(2)));
            $code = $partA.'-'.$partB;

            if (isset($usedStrings[$code])) {
                continue;
            }

            $usedStrings[$code] = true;
            $codes[] = ['code' => $code, 'used' => false];
        }

        $settings = self::forUser($user);
        $now = now()->toIso8601String();
        $settings['recovery_codes'] = $codes;
        $settings['recovery_codes_generated_at'] = $now;
        $settings['updated_at'] = $now;

        $user->forceFill(['security_settings' => $settings])->save();

        return $codes;
    }

    /**
     * Format an ISO timestamp in Colombo time for display.
     */
    public static function formatColomboDate(?string $iso, string $fallback = 'Not recorded yet'): string
    {
        if (! $iso) {
            return $fallback;
        }

        return Carbon::parse($iso)->timezone(self::TIMEZONE)->format('d M Y');
    }

    /**
     * Count active session rows for the user in the sessions table when database driver is present.
     */
    public static function activeSessionCount(User $user): int
    {
        if (! Schema::hasTable('sessions')) {
            return 1;
        }

        $count = DB::table('sessions')->where('user_id', $user->id)->count();

        return max($count, 1);
    }

    /**
     * Summarize active 2FA methods in a short label.
     *
     * @param  array<string, bool>  $twoFactor
     */
    public static function twoFactorSummary(array $twoFactor): string
    {
        $labels = [];
        if (! empty($twoFactor['authenticator'])) {
            $labels[] = 'Authenticator';
        }
        if (! empty($twoFactor['sms'])) {
            $labels[] = 'SMS';
        }
        if (! empty($twoFactor['email'])) {
            $labels[] = 'Email';
        }

        return count($labels) > 0 ? implode(' + ', $labels) : 'Disabled';
    }
}
