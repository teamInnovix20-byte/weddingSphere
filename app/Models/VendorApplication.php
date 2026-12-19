<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorApplication extends Model
{
    use HasFactory;

    /**
     * Review states for a vendor application.
     *
     * Approval is deliberately separate from public activation.
     *
     * @var array<string, string>
     */
    public const STATUSES = [
        'pending' => 'Pending',
        'documents_requested' => 'Documents Requested',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ];

    /**
     * Where an application record came from.
     *
     * @var array<string, string>
     */
    public const ORIGINS = [
        'live' => 'Live Application',
        'application_demo' => 'Demo Application',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'user_id',
        'record_origin',
        'demo_key',
        'status',
        'business_name',
        'owner_name',
        'headline',
        'vendor_type',
        'category',
        'category_label',
        'location',
        'location_label',
        'contact_email',
        'contact_phone',
        'description',
        'starting_price',
        'price_note',
        'highlights',
        'specialties',
        'service_specs',
        'delivery_setup',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starting_price' => 'decimal:2',
            'highlights' => 'array',
            'specialties' => 'array',
            'delivery_setup' => 'array',
        ];
    }

    /**
     * Whether this record is part of the legacy demo preview cohort.
     */
    public function isDemo(): bool
    {
        return $this->record_origin === 'application_demo';
    }

    /**
     * Human-readable label for the current status.
     */
    public function statusLabel(): string
    {
        return self::STATUSES[(string) $this->status]
            ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    /**
     * Real vendor profile linked to this application, when it exists.
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * Account that submitted the application, when it exists.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Versioned verification documents attached to this application.
     */
    public function documents(): HasMany
    {
        return $this->hasMany(VendorApplicationDocument::class);
    }

    /**
     * Append-only application history.
     */
    public function events(): HasMany
    {
        return $this->hasMany(VendorApplicationEvent::class);
    }
}
