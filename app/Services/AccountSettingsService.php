<?php

namespace App\Services;

use App\Models\AccountActivity;
use App\Models\User;
use App\Models\UserBillingProfile;
use App\Models\UserSecuritySetting;
use App\Models\Wedding;
use App\Models\WeddingMember;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Shared defaults, queries and lazily-created rows behind Profile & Settings.
 */
final class AccountSettingsService
{
    /**
     * Activity events shown in the Sign-in History table on Sessions.
     *
     * @var list<string>
     */
    public const SIGN_IN_EVENTS = [
        AccountActivity::EVENT_LOGIN_SUCCESS,
        AccountActivity::EVENT_LOGIN_FAILED,
        AccountActivity::EVENT_LOGOUT,
        AccountActivity::EVENT_SESSION_REVOKED,
        AccountActivity::EVENT_SESSIONS_REVOKED,
    ];

    /**
     * The user's primary wedding, matching the workspace convention.
     */
    public function activeWeddingFor(User $user): ?Wedding
    {
        return $user->weddings()->latest('wedding_date')->first();
    }

    /**
     * Default security settings for a user who has never opened this screen.
     *
     * @return array<string, mixed>
     */
    public function defaultSecuritySettings(): array
    {
        return [
            'idle_timeout_minutes' => UserSecuritySetting::DEFAULT_IDLE_TIMEOUT_MINUTES,
            'require_password_for_payments' => true,
            'login_alerts_email' => true,
            'login_alerts_whatsapp' => false,
            'login_alerts_failed' => true,
        ];
    }

    /**
     * Return the user's security settings, creating the row on first use.
     */
    public function securitySettings(User $user): UserSecuritySetting
    {
        /** @var UserSecuritySetting $settings */
        $settings = UserSecuritySetting::query()->firstOrCreate(
            ['user_id' => $user->getKey()],
            $this->defaultSecuritySettings(),
        );

        return $settings;
    }

    /**
     * Return the user's billing profile, creating an empty row on first use.
     */
    public function billingProfile(User $user): UserBillingProfile
    {
        /** @var UserBillingProfile $profile */
        $profile = UserBillingProfile::query()->firstOrCreate(
            ['user_id' => $user->getKey()],
            [
                'billing_name' => $user->name,
                'invoice_email' => $user->email,
            ],
        );

        return $profile;
    }

    /**
     * Ensure the wedding has member rows for the stored bride and groom names.
     *
     * @return Collection<int, WeddingMember>
     */
    public function ensureWeddingMembers(Wedding $wedding): Collection
    {
        $seed = [
            WeddingMember::ROLE_BRIDE => $wedding->bride_name,
            WeddingMember::ROLE_GROOM => $wedding->groom_name,
        ];

        foreach ($seed as $role => $name) {
            $name = trim((string) $name);

            if ($name === '') {
                continue;
            }

            WeddingMember::query()->firstOrCreate(
                ['wedding_id' => $wedding->getKey(), 'role' => $role],
                ['full_name' => $name],
            );
        }

        return $wedding->members()->orderBy('id')->get();
    }

    /**
     * Recent activity entries for the Security page.
     *
     * @return Collection<int, AccountActivity>
     */
    public function recentActivitiesFor(User $user, int $limit = 20): Collection
    {
        return $user->accountActivities()
            ->latest('created_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Sign-in and session activity entries for the Sessions page.
     *
     * @return Collection<int, AccountActivity>
     */
    public function signInHistoryFor(User $user, int $limit = 25): Collection
    {
        return $user->accountActivities()
            ->whereIn('event', self::SIGN_IN_EVENTS)
            ->latest('created_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function lastActivityFor(User $user): ?AccountActivity
    {
        return $user->accountActivities()
            ->latest('created_at')
            ->latest('id')
            ->first();
    }

    public function lastEventFor(User $user, string $event): ?AccountActivity
    {
        return $user->accountActivities()
            ->where('event', $event)
            ->where('status', AccountActivity::STATUS_SUCCESS)
            ->latest('created_at')
            ->latest('id')
            ->first();
    }

    /**
     * Active database-backed sessions for the signed-in user.
     *
     * @return list<array<string, mixed>>
     */
    public function activeSessionsFor(User $user, ?string $currentSessionId = null): array
    {
        $table = (string) config('session.table', 'sessions');

        if (! Schema::hasTable($table)) {
            return [];
        }

        $rows = DB::table($table)
            ->where('user_id', $user->getKey())
            ->orderByDesc('last_activity')
            ->get();

        return $rows->map(function (object $row) use ($currentSessionId): array {
            $userAgent = isset($row->user_agent) ? (string) $row->user_agent : null;
            $label = AccountActivityLogger::deviceLabel($userAgent) ?? 'Unknown browser';
            $isMobile = is_string($userAgent) && (
                str_contains($userAgent, 'iPhone')
                || str_contains($userAgent, 'Android')
                || str_contains($userAgent, 'Mobile')
            );
            $lastActivity = isset($row->last_activity)
                ? Carbon::createFromTimestamp((int) $row->last_activity)
                : null;
            $id = (string) $row->id;

            return [
                'id' => $id,
                'label' => $label,
                'icon' => $isMobile ? 'smartphone' : 'laptop',
                'ip_address' => isset($row->ip_address) && $row->ip_address !== ''
                    ? (string) $row->ip_address
                    : 'IP unavailable',
                'last_activity' => $lastActivity,
                'is_current' => $currentSessionId !== null && hash_equals($currentSessionId, $id),
            ];
        })->values()->all();
    }
}
