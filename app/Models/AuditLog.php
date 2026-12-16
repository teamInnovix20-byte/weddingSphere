<?php

namespace App\Models;

use App\Exceptions\ImmutableAuditLogException;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only administrative audit ledger.
 *
 * Records are written exclusively through App\Services\AuditLogger (which also
 * maintains the previous_hash/hash chain). Creating, updating or deleting a
 * record through Eloquent outside that writer fails with an
 * ImmutableAuditLogException.
 */
class AuditLog extends Model
{
    use HasFactory;

    /**
     * How many AuditLogger-guarded inserts are currently in progress.
     */
    private static int $loggerWriteDepth = 0;

    /**
     * Activity categories shown in the audit page filters and row badges.
     *
     * @var array<string, string>
     */
    public const DOMAINS = [
        'esc' => 'Payments & Finance',
        'int' => 'Compliance',
        'sec' => 'Security & Login',
        'ven' => 'Vendor Management',
        'usr' => 'User Management',
        'cfg' => 'Platform Settings',
    ];

    /**
     * Severity levels, highest first.
     *
     * @var array<string, string>
     */
    public const SEVERITIES = [
        'critical' => 'Critical',
        'high' => 'High',
        'medium' => 'Medium',
        'info' => 'Informational',
    ];

    /**
     * Who performed the action.
     *
     * @var array<string, string>
     */
    public const ACTOR_TYPES = [
        'human' => 'Human Administrators',
        'system' => 'Automated Services',
    ];

    /**
     * The ledger is append-only, so Eloquent must never write updated_at.
     */
    public const UPDATED_AT = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'event_id',
        'occurred_at',
        'actor_type',
        'actor_id',
        'actor_name',
        'actor_role',
        'actor_ref',
        'ip_address',
        'domain',
        'severity',
        'action',
        'title',
        'summary',
        'description',
        'subject_type',
        'subject_id',
        'subject_label',
        'context',
        'metadata',
        'previous_hash',
        'hash',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'created_at' => 'datetime',
            'actor_id' => 'integer',
            'metadata' => 'array',
        ];
    }

    /**
     * Enforce the append-only contract at the model level.
     */
    protected static function booted(): void
    {
        static::creating(function (): void {
            if (self::$loggerWriteDepth === 0) {
                throw new ImmutableAuditLogException(
                    'Audit records may only be created through App\Services\AuditLogger.'
                );
            }
        });

        static::updating(function (): void {
            throw new ImmutableAuditLogException('Audit records are append-only and cannot be updated.');
        });

        static::deleting(function (): void {
            throw new ImmutableAuditLogException('Audit records are append-only and cannot be deleted.');
        });
    }

    /**
     * Run an insert in the AuditLogger write context.
     *
     * @internal Used only by App\Services\AuditLogger.
     */
    public static function withLoggerWriter(callable $callback): mixed
    {
        self::$loggerWriteDepth++;

        try {
            return $callback();
        } finally {
            self::$loggerWriteDepth--;
        }
    }

    /**
     * Best-effort lookup of the administrator account. Returns null after the
     * account is deleted; use actor_name/actor_role/actor_ref for display.
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Newest events first — the ledger's natural order.
     */
    public function scopeNewestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('occurred_at')->orderByDesc('id');
    }

    /**
     * Case-insensitive free-text search across the fields shown on the audit page.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->where(function (Builder $query) use ($like): void {
            foreach ([
                'event_id',
                'actor_name',
                'actor_role',
                'actor_ref',
                'ip_address',
                'action',
                'title',
                'summary',
                'description',
                'subject_label',
                'context',
            ] as $column) {
                $query->orWhereLike($column, $like, caseSensitive: false);
            }
        });
    }

    /**
     * Limit results to a single activity category.
     */
    public function scopeInDomain(Builder $query, ?string $domain): Builder
    {
        if ($domain === null || ! array_key_exists($domain, self::DOMAINS)) {
            return $query;
        }

        return $query->where('domain', $domain);
    }

    /**
     * Limit results to a single severity level.
     */
    public function scopeOfSeverity(Builder $query, ?string $severity): Builder
    {
        if ($severity === null || ! array_key_exists($severity, self::SEVERITIES)) {
            return $query;
        }

        return $query->where('severity', $severity);
    }

    /**
     * Limit results to human administrators or automated services.
     */
    public function scopeByActorType(Builder $query, ?string $actorType): Builder
    {
        if ($actorType === null || ! array_key_exists($actorType, self::ACTOR_TYPES)) {
            return $query;
        }

        return $query->where('actor_type', $actorType);
    }

    /**
     * Limit results to events that occurred inside the given window.
     */
    public function scopeOccurredWithin(Builder $query, CarbonInterface $from, ?CarbonInterface $to = null): Builder
    {
        $query->where('occurred_at', '>=', $from);

        if ($to !== null) {
            $query->where('occurred_at', '<=', $to);
        }

        return $query;
    }
}
