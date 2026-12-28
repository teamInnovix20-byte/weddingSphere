<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Central Admin Document Vault record.
 *
 * Represents either:
 *   - a standalone Admin-managed file (`source_type = 'vault_managed'`) stored
 *     privately on the `local` disk under `document-vault/items/{id}/`, or
 *   - an optional metadata overlay (`source_type = 'vendor_application_document'`
 *     or a future registered source) pointing at the owning module's record
 *     without duplicating its physical file or overriding source review status.
 */
class VaultDocument extends Model
{
    use HasFactory;

    public const SOURCE_VAULT_MANAGED = 'vault_managed';

    public const SOURCE_VENDOR_APPLICATION_DOCUMENT = 'vendor_application_document';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_FLAGGED = 'flagged';

    public const STATUS_SUPERSEDED = 'superseded';

    /**
     * Status options accepted for Vault-managed compliance metadata.
     *
     * @var array<string, string>
     */
    public const COMPLIANCE_STATUS_OPTIONS = [
        self::STATUS_ACTIVE => 'Compliant / Active',
        self::STATUS_FLAGGED => 'Flagged / Non-Compliant',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'source_type',
        'source_id',
        'vendor_id',
        'title',
        'description',
        'category',
        'regulatory_authority',
        'province',
        'district',
        'classification',
        'compliance_status',
        'compliance_note',
        'expiry_date',
        'disk',
        'path',
        'original_name',
        'mime',
        'size',
        'checksum_sha256',
        'version',
        'supersedes_id',
        'uploaded_by',
        'archived_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source_id' => 'integer',
            'expiry_date' => 'date',
            'size' => 'integer',
            'version' => 'integer',
            'archived_at' => 'datetime',
        ];
    }

    public function isStandalone(): bool
    {
        return $this->source_type === self::SOURCE_VAULT_MANAGED;
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function isSuperseded(): bool
    {
        return $this->compliance_status === self::STATUS_SUPERSEDED;
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function supersedes(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supersedes_id');
    }

    public function supersededBy(): HasOne
    {
        return $this->hasOne(self::class, 'supersedes_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(VaultDocumentEvent::class);
    }

    public function reminderLogs(): HasMany
    {
        return $this->hasMany(VaultReminderLog::class);
    }

    public function typedKey(): string
    {
        $sources = config('document_vault.sources', []);
        $prefix = $sources[$this->source_type]['prefix'] ?? 'vault';

        if ($this->isStandalone()) {
            return $prefix.'-'.$this->getKey();
        }

        return $prefix.'-'.$this->source_id;
    }
}
