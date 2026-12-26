<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-user security controls: two-factor state, recovery codes and session prefs.
 */
class UserSecuritySetting extends Model
{
    public const DEFAULT_IDLE_TIMEOUT_MINUTES = 30;

    /**
     * Idle timeout choices offered in Session Security.
     *
     * @var array<int, string>
     */
    public const IDLE_TIMEOUT_OPTIONS = [
        15 => '15 minutes',
        30 => '30 minutes',
        60 => '1 hour',
        240 => '4 hours',
    ];

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'int';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'two_factor_secret',
        'two_factor_confirmed_at',
        'recovery_codes',
        'idle_timeout_minutes',
        'require_password_for_payments',
        'login_alerts_email',
        'login_alerts_whatsapp',
        'login_alerts_failed',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'two_factor_secret',
        'recovery_codes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'two_factor_secret' => 'encrypted',
            'two_factor_confirmed_at' => 'datetime',
            'recovery_codes' => 'array',
            'idle_timeout_minutes' => 'integer',
            'require_password_for_payments' => 'boolean',
            'login_alerts_email' => 'boolean',
            'login_alerts_whatsapp' => 'boolean',
            'login_alerts_failed' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null
            && is_string($this->two_factor_secret)
            && $this->two_factor_secret !== '';
    }

    /**
     * How many unused hashed recovery codes remain.
     */
    public function unusedRecoveryCodeCount(): int
    {
        $codes = is_array($this->recovery_codes) ? $this->recovery_codes : [];

        return count(array_filter($codes, fn ($code) => is_string($code) && $code !== ''));
    }
}
