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
        'phone',
        'profile_photo_path',
        'notification_preferences',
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
     * Vendor profile owned by this user account.
     */
    public function vendor(): HasOne
    {
        return $this->hasOne(Vendor::class);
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
     * Quote/availability inquiries submitted by this user.
     */
    public function vendorInquiries(): HasMany
    {
        return $this->hasMany(VendorInquiry::class);
    }

    /**
     * Direct couple-to-vendor chat conversations started by this couple.
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'couple_id');
    }
}
