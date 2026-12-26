<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A couple member (bride, groom or partner) attached to a wedding.
 */
class WeddingMember extends Model
{
    public const ROLE_BRIDE = 'bride';

    public const ROLE_GROOM = 'groom';

    public const ROLE_PARTNER = 'partner';

    /**
     * @var array<string, string>
     */
    public const ROLES = [
        self::ROLE_BRIDE => 'Bride',
        self::ROLE_GROOM => 'Groom',
        self::ROLE_PARTNER => 'Partner',
    ];

    public const AUTHORITY_MAIN = 'main';

    public const AUTHORITY_JOINT = 'joint';

    public const AUTHORITY_NONE = 'none';

    /**
     * @var array<string, string>
     */
    public const PAYMENT_AUTHORITIES = [
        self::AUTHORITY_MAIN => 'Main Approver',
        self::AUTHORITY_JOINT => 'Joint Approver',
        self::AUTHORITY_NONE => 'No Approval Rights',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'wedding_id',
        'user_id',
        'role',
        'full_name',
        'preferred_name',
        'email',
        'phone',
        'nic_number',
        'nic_verified_at',
        'province',
        'address',
        'dress_preferences',
        'dietary_preferences',
        'payment_authority',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nic_number' => 'encrypted',
            'nic_verified_at' => 'datetime',
            'dress_preferences' => 'array',
            'dietary_preferences' => 'array',
        ];
    }

    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? ucfirst((string) $this->role);
    }

    public function authorityLabel(): string
    {
        return self::PAYMENT_AUTHORITIES[$this->payment_authority]
            ?? self::PAYMENT_AUTHORITIES[self::AUTHORITY_NONE];
    }

    public function hasVerifiedNic(): bool
    {
        return $this->nic_verified_at !== null;
    }
}
