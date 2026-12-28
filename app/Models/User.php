<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ACCOUNT_STATUS_ACTIVE = 'active';

    public const ACCOUNT_STATUS_SUSPENDED = 'suspended';

    public const ACCOUNT_STATUS_DEACTIVATED = 'deactivated';

    /**
     * Human-readable account statuses.
     *
     * @var array<string, string>
     */
    public const ACCOUNT_STATUSES = [
        self::ACCOUNT_STATUS_ACTIVE => 'Active',
        self::ACCOUNT_STATUS_SUSPENDED => 'Suspended',
        self::ACCOUNT_STATUS_DEACTIVATED => 'Deactivated',
    ];

    /**
     * Allowed account-status transitions.
     *
     * @var array<string, list<string>>
     */
    public const ACCOUNT_STATUS_TRANSITIONS = [
        self::ACCOUNT_STATUS_ACTIVE => [
            self::ACCOUNT_STATUS_SUSPENDED,
            self::ACCOUNT_STATUS_DEACTIVATED,
        ],
        self::ACCOUNT_STATUS_SUSPENDED => [
            self::ACCOUNT_STATUS_ACTIVE,
            self::ACCOUNT_STATUS_DEACTIVATED,
        ],
        self::ACCOUNT_STATUS_DEACTIVATED => [
            self::ACCOUNT_STATUS_ACTIVE,
        ],
    ];

    /**
     * Human-readable account types.
     *
     * @var array<string, string>
     */
    public const ROLE_LABELS = [
        'couple' => 'Couple',
        'vendor' => 'Vendor',
        'admin' => 'Admin',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'account_status',
        'phone',
        'profile_photo_path',
        'notification_preferences',
        'security_settings',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notification_preferences' => 'array',
            'security_settings' => 'array',
        ];
    }

    /**
     * Public URL of the profile picture uploaded in "Edit Profile".
     * Returns null when the user has no photo (the header then shows the default icon).
     *
     * Your upload code should store the picture on the "public" disk, e.g.
     *   $user->update(['profile_photo_path' => $request->file('photo')->store('profile-photos', 'public')]);
     * and `php artisan storage:link` must have been run once.
     */
    protected function profilePhotoUrl(): Attribute
    {
        return Attribute::get(function () {
            $path = $this->profile_photo_path;

            return $path ? Storage::disk('public')->url($path) : null;
        });
    }

    /**
     * Weddings created and managed by this couple account.
     */
    public function weddings(): HasMany
    {
        return $this->hasMany(Wedding::class);
    }

    /**
     * Couple member rows linked to this account's weddings.
     */
    public function weddingMembers(): HasMany
    {
        return $this->hasMany(WeddingMember::class);
    }

    /**
     * Two-factor state, idle timeout and login-alert preferences.
     */
    public function securitySetting(): HasOne
    {
        return $this->hasOne(UserSecuritySetting::class, 'user_id');
    }

    /**
     * Security and account activity entries for this user.
     */
    public function accountActivities(): HasMany
    {
        return $this->hasMany(AccountActivity::class);
    }

    /**
     * Saved billing and VAT details for invoices.
     */
    public function billingProfile(): HasOne
    {
        return $this->hasOne(UserBillingProfile::class, 'user_id');
    }

    /**
     * Local platform plan subscriptions for this account.
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * Real invoices issued to this account.
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Vendor profile owned by this user account.
     */
    public function vendor(): HasOne
    {
        return $this->hasOne(Vendor::class);
    }

    /**
     * All business listings linked to this user account.
     *
     * Normal accounts own one listing; legacy demo accounts may own several.
     * Used by admin reporting to keep counts account-scoped.
     */
    public function vendors(): HasMany
    {
        return $this->hasMany(Vendor::class);
    }

    /**
     * Vendor applications submitted by this account.
     */
    public function vendorApplications(): HasMany
    {
        return $this->hasMany(VendorApplication::class);
    }

    /**
     * Vendors saved/shortlisted by this user.
     */
    public function savedVendors(): BelongsToMany
    {
        return $this->belongsToMany(Vendor::class, 'saved_vendors')->withTimestamps();
    }

    /**
     * Wishlist rows (with optional package bookmark and private notes) owned by this user.
     */
    public function savedWishlistItems(): HasMany
    {
        return $this->hasMany(SavedVendor::class);
    }

    /**
     * Vendor profile views recorded for this account (Reports > Venue Search).
     */
    public function vendorViews(): HasMany
    {
        return $this->hasMany(VendorView::class);
    }

    /**
     * Vendor directory searches recorded for this account (Reports > Venue Search).
     */
    public function vendorSearches(): HasMany
    {
        return $this->hasMany(VendorSearch::class);
    }

    /**
     * Vendor comparisons recorded for this account (Reports > Venue Search).
     */
    public function vendorCompares(): HasMany
    {
        return $this->hasMany(VendorCompare::class);
    }

    /**
     * Quote/availability inquiries submitted by this user.
     */
    public function vendorInquiries(): HasMany
    {
        return $this->hasMany(VendorInquiry::class);
    }

    /**
     * Account status change history recorded by administrators.
     */
    public function accountStatusHistories(): HasMany
    {
        return $this->hasMany(UserAccountStatusHistory::class);
    }

    /**
     * Security & sign-in activity logs recorded for this user.
     */
    public function accountActivityLogs(): HasMany
    {
        return $this->hasMany(AccountActivityLog::class)->latest('occurred_at');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isActive(): bool
    {
        return ($this->account_status ?: self::ACCOUNT_STATUS_ACTIVE) === self::ACCOUNT_STATUS_ACTIVE;
    }

    public function isSuspended(): bool
    {
        return $this->account_status === self::ACCOUNT_STATUS_SUSPENDED;
    }

    public function isDeactivated(): bool
    {
        return $this->account_status === self::ACCOUNT_STATUS_DEACTIVATED;
    }

    public function accountStatusLabel(): string
    {
        $status = $this->account_status ?: self::ACCOUNT_STATUS_ACTIVE;

        return self::ACCOUNT_STATUSES[$status] ?? ucfirst(str_replace(['_', '-'], ' ', (string) $status));
    }

    public static function accountStatusLabelFor(?string $status): string
    {
        $status = $status ?: self::ACCOUNT_STATUS_ACTIVE;

        return self::ACCOUNT_STATUSES[$status] ?? ucfirst(str_replace(['_', '-'], ' ', $status));
    }

    public function accountTypeLabel(): string
    {
        $role = (string) ($this->role ?? '');

        return self::ROLE_LABELS[$role] ?? (ucfirst(str_replace(['_', '-'], ' ', $role)) ?: 'Unknown');
    }

    public static function accountTypeLabelFor(?string $role): string
    {
        $role = (string) ($role ?? '');

        return self::ROLE_LABELS[$role] ?? (ucfirst(str_replace(['_', '-'], ' ', $role)) ?: 'Unknown');
    }

    /**
     * Statuses this account may be moved to through ordinary User Management.
     * Admin accounts are always monitoring-only.
     *
     * @return list<string>
     */
    public function availableStatusTransitions(): array
    {
        if ($this->isAdmin()) {
            return [];
        }

        $status = $this->account_status ?: self::ACCOUNT_STATUS_ACTIVE;

        return self::ACCOUNT_STATUS_TRANSITIONS[$status] ?? [];
    }

    /**
     * Direct couple-to-vendor chat conversations started by this couple.
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'couple_id');
    }

    /**
     * Booking requests and confirmed reservations created by this couple.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
