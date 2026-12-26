<?php

namespace App\Services;

use App\Models\AccountActivity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Writes security and account activity entries for the signed-in user's log.
 */
final class AccountActivityLogger
{
    /**
     * Record an activity entry, filling IP address and device details from the request.
     *
     * @param  array<string, mixed>  $meta
     */
    public function log(
        ?User $user,
        string $event,
        array $meta = [],
        ?string $status = null,
        ?string $email = null,
        ?Request $request = null,
    ): AccountActivity {
        $request ??= $this->currentRequest();
        $userAgent = $request?->userAgent();

        return AccountActivity::query()->create([
            'user_id' => $user?->getKey(),
            'email' => $email ?? $user?->email,
            'event' => $event,
            'status' => $status ?? AccountActivity::STATUS_SUCCESS,
            'ip_address' => $request?->ip(),
            'user_agent' => $userAgent,
            'device_label' => self::deviceLabel($userAgent),
            'meta' => $meta === [] ? null : $meta,
        ]);
    }

    /**
     * Build a short "Windows • Chrome" style label from a user-agent string.
     */
    public static function deviceLabel(?string $userAgent): ?string
    {
        if (! is_string($userAgent) || trim($userAgent) === '') {
            return null;
        }

        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'OPR/'), str_contains($userAgent, 'Opera') => 'Opera',
            str_contains($userAgent, 'Chrome/'), str_contains($userAgent, 'Chromium/') => 'Chrome',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => null,
        };

        $platform = match (true) {
            str_contains($userAgent, 'iPhone') => 'iPhone',
            str_contains($userAgent, 'iPad') => 'iPad',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Mac OS X'), str_contains($userAgent, 'Macintosh') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => null,
        };

        $parts = array_values(array_filter([$platform, $browser]));

        if ($parts === []) {
            return Str::limit(trim($userAgent), 120);
        }

        return implode(' • ', $parts);
    }

    private function currentRequest(): ?Request
    {
        if (! app()->bound('request')) {
            return null;
        }

        $request = request();

        return $request instanceof Request ? $request : null;
    }
}
