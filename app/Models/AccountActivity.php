<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable security and account activity entry shown in the activity log.
 */
class AccountActivity extends Model
{
    public const UPDATED_AT = null;

    public const STATUS_SUCCESS = 'success';

    public const STATUS_FAILED = 'failed';

    public const STATUS_BLOCKED = 'blocked';

    public const EVENT_LOGIN_SUCCESS = 'login_success';

    public const EVENT_LOGIN_FAILED = 'login_failed';

    public const EVENT_LOGOUT = 'logout';

    public const EVENT_PASSWORD_CHANGED = 'password_changed';

    public const EVENT_TWO_FACTOR_ENABLED = 'two_factor_enabled';

    public const EVENT_TWO_FACTOR_DISABLED = 'two_factor_disabled';

    public const EVENT_RECOVERY_CODES_REGENERATED = 'recovery_codes_regenerated';

    public const EVENT_SESSION_REVOKED = 'session_revoked';

    public const EVENT_SESSIONS_REVOKED = 'sessions_revoked';

    public const EVENT_PROFILE_UPDATED = 'profile_updated';

    public const EVENT_PROFILE_PHOTO_UPDATED = 'profile_photo_updated';

    public const EVENT_PROFILE_PHOTO_REMOVED = 'profile_photo_removed';

    public const EVENT_EMAIL_CHANGED = 'email_changed';

    public const EVENT_SECURITY_SETTINGS_UPDATED = 'security_settings_updated';

    public const EVENT_SESSION_PREFERENCES_UPDATED = 'session_preferences_updated';

    public const EVENT_BILLING_UPDATED = 'billing_updated';

    /**
     * Human-readable labels for logged activity events.
     *
     * @var array<string, string>
     */
    public const EVENT_LABELS = [
        self::EVENT_LOGIN_SUCCESS => 'Signed in',
        self::EVENT_LOGIN_FAILED => 'Failed sign-in',
        self::EVENT_LOGOUT => 'Signed out',
        self::EVENT_PASSWORD_CHANGED => 'Password changed',
        self::EVENT_TWO_FACTOR_ENABLED => 'Two-factor authentication enabled',
        self::EVENT_TWO_FACTOR_DISABLED => 'Two-factor authentication disabled',
        self::EVENT_RECOVERY_CODES_REGENERATED => 'Recovery codes regenerated',
        self::EVENT_SESSION_REVOKED => 'Device signed out',
        self::EVENT_SESSIONS_REVOKED => 'Other devices signed out',
        self::EVENT_PROFILE_UPDATED => 'Profile updated',
        self::EVENT_PROFILE_PHOTO_UPDATED => 'Profile photo updated',
        self::EVENT_PROFILE_PHOTO_REMOVED => 'Profile photo removed',
        self::EVENT_EMAIL_CHANGED => 'Email address changed',
        self::EVENT_SECURITY_SETTINGS_UPDATED => 'Security settings updated',
        self::EVENT_SESSION_PREFERENCES_UPDATED => 'Session settings updated',
        self::EVENT_BILLING_UPDATED => 'Billing details updated',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'email',
        'event',
        'status',
        'ip_address',
        'user_agent',
        'device_label',
        'meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function eventLabel(): string
    {
        return self::EVENT_LABELS[$this->event] ?? ucfirst(str_replace('_', ' ', (string) $this->event));
    }
}
