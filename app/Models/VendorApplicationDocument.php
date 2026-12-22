<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class VendorApplicationDocument extends Model
{
    use HasFactory;

    /**
     * Document types currently supported by the application workflow.
     *
     * @var array<string, string>
     */
    public const DOCUMENT_TYPES = [
        'verification_document' => 'Verification Document',
    ];

    /**
     * Review states for a document version.
     *
     * @var array<string, string>
     */
    public const REVIEW_STATUSES = [
        'submitted' => 'Submitted',
        'accepted' => 'Accepted',
        'changes_requested' => 'Changes Requested',
        'superseded' => 'Superseded',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'vendor_application_id',
        'document_type',
        'version',
        'supersedes_id',
        'disk',
        'path',
        'original_name',
        'mime',
        'size',
        'uploaded_by',
        'review_status',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'size' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Application this document version belongs to.
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(VendorApplication::class, 'vendor_application_id');
    }

    /**
     * Previous version replaced by this document.
     */
    public function supersedes(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supersedes_id');
    }

    /**
     * Newer version that replaced this document.
     */
    public function supersededBy(): HasOne
    {
        return $this->hasOne(self::class, 'supersedes_id');
    }

    /**
     * Account that uploaded this document version.
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Administrator who reviewed this document version.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
