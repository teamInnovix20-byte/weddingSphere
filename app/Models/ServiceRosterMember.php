<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class ServiceRosterMember extends Model
{
    use HasFactory;

    public const MEMBER_TYPES = [
        'artiste' => 'Lead Artiste / Performer',
        'crew' => 'Technical / Stage Crew',
    ];

    public const AVAILABILITY_STATUSES = [
        'available' => 'Available',
        'assigned' => 'Assigned',
        'confirmed' => 'Confirmed',
        'on_standby' => 'On Standby',
        'unavailable' => 'Unavailable',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'name',
        'primary_discipline',
        'member_type',
        'experience_years',
        'credentials',
        'email',
        'phone',
        'photo_path',
        'availability_status',
        'default_backup_member_id',
        'notes',
        'is_archived',
        'archived_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'experience_years' => 'integer',
            'is_archived' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_archived', false);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function defaultBackup(): BelongsTo
    {
        return $this->belongsTo(self::class, 'default_backup_member_id');
    }

    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(VendorPackage::class, 'service_package_roster_member', 'service_roster_member_id', 'vendor_package_id')
            ->withPivot(['role_in_package', 'is_lead'])
            ->withTimestamps();
    }

    public function eventPerformances(): HasMany
    {
        return $this->hasMany(ServiceEventPerformer::class, 'service_roster_member_id');
    }

    public function availabilityLabel(): string
    {
        return self::AVAILABILITY_STATUSES[$this->availability_status] ?? ucfirst((string) $this->availability_status);
    }

    public function memberTypeLabel(): string
    {
        return self::MEMBER_TYPES[$this->member_type] ?? 'Artiste';
    }

    public function getPhotoUrlAttribute(): string
    {
        if ($this->photo_path) {
            if (str_starts_with($this->photo_path, 'http://') || str_starts_with($this->photo_path, 'https://')) {
                return $this->photo_path;
            }
            if (str_starts_with($this->photo_path, 'images/')) {
                return asset($this->photo_path);
            }
            if (Storage::disk('public')->exists($this->photo_path)) {
                return asset('storage/'.ltrim($this->photo_path, '/'));
            }
        }

        if ($this->member_type === 'crew') {
            return asset('images/services/crew-sound-engineer.webp');
        }

        $discipline = mb_strtolower((string) $this->primary_discipline);
        if (str_contains($discipline, 'vocal') || str_contains($discipline, 'soprano') || str_contains($discipline, 'gatha')) {
            return asset('images/services/artiste-vocalist.webp');
        }

        return asset('images/services/artiste-kandyan-master.webp');
    }
}
