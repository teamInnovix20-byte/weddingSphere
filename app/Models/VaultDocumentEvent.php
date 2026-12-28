<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Append-only event history for Document Vault records.
 *
 * Updates and deletions are rejected at the model layer to preserve the
 * compliance history trail.
 */
class VaultDocumentEvent extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_UPLOADED = 'uploaded';

    public const TYPE_VERSION_UPLOADED = 'version_uploaded';

    public const TYPE_METADATA_UPDATED = 'metadata_updated';

    public const TYPE_FLAGGED = 'flagged';

    public const TYPE_FLAG_CLEARED = 'flag_cleared';

    public const TYPE_ARCHIVED = 'archived';

    public const TYPE_EXPORTED_ZIP = 'exported_zip';

    public const TYPE_REMINDER_DISPATCHED = 'reminder_dispatched';

    /**
     * @var array<string, string>
     */
    public const TYPE_LABELS = [
        self::TYPE_UPLOADED => 'Document Uploaded',
        self::TYPE_VERSION_UPLOADED => 'New Version Uploaded',
        self::TYPE_METADATA_UPDATED => 'Metadata Updated',
        self::TYPE_FLAGGED => 'Compliance Flag Raised',
        self::TYPE_FLAG_CLEARED => 'Compliance Flag Cleared',
        self::TYPE_ARCHIVED => 'Document Archived',
        self::TYPE_EXPORTED_ZIP => 'Included in ZIP Export',
        self::TYPE_REMINDER_DISPATCHED => 'Expiry Reminder Dispatched',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vault_document_id',
        'event_type',
        'actor_id',
        'actor_name',
        'actor_role',
        'note',
        'metadata',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Vault document events are append-only and cannot be modified.');
        });

        static::deleting(function (): void {
            throw new LogicException('Vault document events are append-only and cannot be deleted.');
        });
    }

    public function label(): string
    {
        return self::TYPE_LABELS[$this->event_type]
            ?? ucfirst(str_replace('_', ' ', (string) $this->event_type));
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(VaultDocument::class, 'vault_document_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
