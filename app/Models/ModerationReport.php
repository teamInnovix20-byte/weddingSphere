<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Trust, safety, review & booking dispute reports tracked by Admins.
 */
class ModerationReport extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';

    public const STATUS_INVESTIGATING = 'investigating';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_DISMISSED = 'dismissed';

    public const STATUSES = [
        self::STATUS_OPEN => 'Open',
        self::STATUS_INVESTIGATING => 'Investigating',
        self::STATUS_RESOLVED => 'Resolved',
        self::STATUS_DISMISSED => 'Dismissed',
    ];

    public const SEVERITY_HIGH = 'high';

    public const SEVERITY_MEDIUM = 'medium';

    public const SEVERITY_LOW = 'low';

    public const SEVERITIES = [
        self::SEVERITY_HIGH => 'High',
        self::SEVERITY_MEDIUM => 'Medium',
        self::SEVERITY_LOW => 'Low',
    ];

    public const TARGET_TYPES = [
        'vendor' => 'Vendor Storefront',
        'review' => 'Couple Review',
        'couple' => 'Couple Account',
        'booking' => 'Booking / Escrow Dispute',
    ];

    public const CATEGORIES = [
        'fake_review' => 'Fake or Unverified Review',
        'inappropriate_content' => 'Inappropriate Content / Photos',
        'misleading_pricing' => 'Misleading Package Pricing',
        'no_show_dispute' => 'Service / No-Show Dispute',
        'off_platform_solicitation' => 'Off-Platform Payment Solicitation',
        'harassment' => 'Harassment / Conduct Issue',
        'other' => 'Other Compliance Report',
    ];

    public const RESOLUTION_ACTIONS = [
        'no_action' => 'No Action Required',
        'review_hidden' => 'Review Hidden from Storefront',
        'review_restored' => 'Review Verified & Kept',
        'vendor_warned' => 'Vendor Issued Compliance Warning',
        'account_suspended' => 'Target Account Suspended',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'reference_code',
        'reporter_id',
        'target_type',
        'target_id',
        'vendor_id',
        'vendor_review_id',
        'category',
        'severity',
        'status',
        'title',
        'description',
        'resolution_action',
        'resolution_note',
        'resolved_by_id',
        'resolved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_id' => 'integer',
            'resolved_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function review(): BelongsTo
    {
        return $this->belongsTo(VendorReview::class, 'vendor_review_id');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function severityLabel(): string
    {
        return self::SEVERITIES[$this->severity] ?? ucfirst((string) $this->severity);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst(str_replace('_', ' ', (string) $this->category));
    }

    public function targetTypeLabel(): string
    {
        return self::TARGET_TYPES[$this->target_type] ?? ucfirst((string) $this->target_type);
    }

    public function resolutionActionLabel(): ?string
    {
        if (! $this->resolution_action) {
            return null;
        }

        return self::RESOLUTION_ACTIONS[$this->resolution_action] ?? ucfirst(str_replace('_', ' ', $this->resolution_action));
    }

    public function isActionable(): bool
    {
        return in_array($this->status, [self::STATUS_OPEN, self::STATUS_INVESTIGATING], true);
    }

    public static function nextReferenceCode(): string
    {
        $year = now()->format('Y');
        $prefix = 'RPT-'.$year.'-';
        $latest = self::query()
            ->where('reference_code', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('reference_code');

        $seq = 1;
        if (is_string($latest) && preg_match('/-(\d+)$/', $latest, $m)) {
            $seq = ((int) $m[1]) + 1;
        } else {
            $seq = self::query()->count() + 1;
        }

        return sprintf('%s%04d', $prefix, $seq);
    }
}
