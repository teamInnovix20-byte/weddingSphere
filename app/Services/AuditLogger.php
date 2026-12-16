<?php

namespace App\Services;

use App\Exceptions\ImmutableAuditLogException;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use JsonException;

/**
 * The only application-level writer for the append-only audit ledger.
 *
 * Every record is inserted inside a transaction guarded by a database-level
 * chain lock, and stores a SHA-256 hash of its canonical payload plus the hash
 * of the record inserted immediately before it.
 */
final class AuditLogger
{
    /**
     * Included in every payload so a future format change can never be
     * verified against records produced by an older scheme.
     */
    public const CHAIN_VERSION = 'ws-audit-v1';

    /**
     * Fixed bigint key for pg_advisory_xact_lock(): "WS_AUDIT" in hex.
     * Fits inside a signed 64-bit integer.
     */
    private const CHAIN_LOCK_KEY = 0x57535F4155444954;

    /**
     * Append a single record to the ledger and return the persisted model.
     *
     * Supported keys: domain, severity, action, title, summary, description,
     * subject_type, subject_id, subject_label, context, metadata, occurred_at,
     * actor_name, actor_role, actor_ref, ip_address.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function record(array $attributes, ?User $actor = null): AuditLog
    {
        $domain = (string) ($attributes['domain'] ?? '');

        if (! array_key_exists($domain, AuditLog::DOMAINS)) {
            throw new InvalidArgumentException('Unknown audit domain: '.$domain);
        }

        $severity = (string) ($attributes['severity'] ?? '');

        if (! array_key_exists($severity, AuditLog::SEVERITIES)) {
            throw new InvalidArgumentException('Unknown audit severity: '.$severity);
        }

        $action = trim((string) ($attributes['action'] ?? ''));

        if ($action === '') {
            throw new InvalidArgumentException('An audit record requires an action key.');
        }

        $title = trim((string) ($attributes['title'] ?? ''));

        if ($title === '') {
            throw new InvalidArgumentException('An audit record requires a title.');
        }

        $occurredAt = isset($attributes['occurred_at'])
            ? Carbon::parse($attributes['occurred_at'])
            : Carbon::now();

        // The column stores whole seconds; hashing must match the persisted value.
        $occurredAt = $occurredAt->utc()->startOfSecond();

        [$actorType, $actorId, $actorName, $actorRole, $actorRef] = $this->resolveActor($attributes, $actor);

        $record = [
            'event_id' => (string) Str::ulid(),
            'occurred_at' => $occurredAt,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'actor_name' => $actorName,
            'actor_role' => $actorRole,
            'actor_ref' => $actorRef,
            'ip_address' => $attributes['ip_address'] ?? $this->requestIpAddress(),
            'domain' => $domain,
            'severity' => $severity,
            'action' => $action,
            'title' => $title,
            'summary' => $attributes['summary'] ?? null,
            'description' => $attributes['description'] ?? null,
            'subject_type' => $attributes['subject_type'] ?? null,
            'subject_id' => $attributes['subject_id'] ?? null,
            'subject_label' => $attributes['subject_label'] ?? null,
            'context' => $attributes['context'] ?? null,
            'metadata' => self::normalizeMetadata($attributes['metadata'] ?? null),
        ];

        return DB::transaction(function () use ($record): AuditLog {
            $this->lockChain();

            // Read after the lock: a row lock alone cannot protect an empty table.
            $previousHash = AuditLog::query()->orderByDesc('id')->value('hash');

            $record['previous_hash'] = $previousHash !== null ? (string) $previousHash : null;
            $record['hash'] = self::hashRecord($record);

            return AuditLog::withLoggerWriter(
                fn (): AuditLog => AuditLog::query()->create($record)
            );
        }, attempts: 3);
    }

    /**
     * Recompute every hash and verify every previous_hash link.
     *
     * Records are checked in insertion order (id), not display order, so
     * backdated records still verify correctly.
     *
     * @return array{valid: bool, checked: int, first_broken_id: int|null, reason: string|null}
     */
    public function verifyChain(): array
    {
        $expectedPrevious = null;
        $checked = 0;
        $firstBrokenId = null;
        $reason = null;

        AuditLog::query()
            ->orderBy('id')
            ->chunkById(500, function ($logs) use (&$expectedPrevious, &$checked, &$firstBrokenId, &$reason): bool {
                foreach ($logs as $log) {
                    $checked++;

                    if ($log->previous_hash !== $expectedPrevious) {
                        $firstBrokenId = $log->id;
                        $reason = 'broken_link';

                        return false;
                    }

                    if (! hash_equals(self::hashRecord($this->recordData($log)), (string) $log->hash)) {
                        $firstBrokenId = $log->id;
                        $reason = 'hash_mismatch';

                        return false;
                    }

                    $expectedPrevious = $log->hash;
                }

                return true;
            });

        return [
            'valid' => $firstBrokenId === null,
            'checked' => $checked,
            'first_broken_id' => $firstBrokenId,
            'reason' => $reason,
        ];
    }

    /**
     * Canonical JSON payload for a persisted record (public for verification).
     */
    public function canonicalPayload(AuditLog $log): string
    {
        return self::canonicalJson($this->recordData($log));
    }

    /**
     * Recompute the stored hash of a record.
     */
    public function hashFor(AuditLog $log): string
    {
        return self::hashRecord($this->recordData($log));
    }

    /**
     * Resolve and snapshot the actor performing the action.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{0: string, 1: int|null, 2: string, 3: string|null, 4: string|null}
     */
    private function resolveActor(array $attributes, ?User $actor): array
    {
        $actor ??= auth()->user() instanceof User ? auth()->user() : null;

        if ($actor instanceof User) {
            return [
                'human',
                $actor->getKey(),
                (string) ($attributes['actor_name'] ?? $actor->name),
                $attributes['actor_role'] ?? $actor->role,
                $attributes['actor_ref'] ?? null,
            ];
        }

        $name = trim((string) ($attributes['actor_name'] ?? ''));

        if ($name === '') {
            throw new InvalidArgumentException(
                'An audit record requires an authenticated user or an explicit actor_name for system events.'
            );
        }

        return [
            'system',
            null,
            $name,
            $attributes['actor_role'] ?? null,
            $attributes['actor_ref'] ?? null,
        ];
    }

    /**
     * Serialize the chain for appenders while the surrounding transaction is open.
     */
    private function lockChain(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'pgsql') {
            // Transaction-scoped: released automatically on commit or rollback.
            DB::select('SELECT pg_advisory_xact_lock(CAST(? AS bigint))', [self::CHAIN_LOCK_KEY]);

            return;
        }

        if ($driver === 'sqlite') {
            // SQLite allows one writer at a time; the surrounding transaction
            // already serializes appends. Tests run sequentially on :memory:.
            return;
        }

        // Unsupported driver: no cross-process chain lock is applied.
    }

    /**
     * Capture the caller address for HTTP-driven events only.
     */
    private function requestIpAddress(): ?string
    {
        return app()->runningInConsole() ? null : request()->ip();
    }

    /**
     * @return array<string, mixed>
     */
    private function recordData(AuditLog $log): array
    {
        return [
            'event_id' => $log->event_id,
            'occurred_at' => $log->occurred_at,
            'actor_type' => $log->actor_type,
            'actor_id' => $log->actor_id,
            'actor_name' => $log->actor_name,
            'actor_role' => $log->actor_role,
            'actor_ref' => $log->actor_ref,
            'ip_address' => $log->ip_address,
            'domain' => $log->domain,
            'severity' => $log->severity,
            'action' => $log->action,
            'title' => $log->title,
            'summary' => $log->summary,
            'description' => $log->description,
            'subject_type' => $log->subject_type,
            'subject_id' => $log->subject_id,
            'subject_label' => $log->subject_label,
            'context' => $log->context,
            'metadata' => $log->metadata,
            'previous_hash' => $log->previous_hash,
        ];
    }

    /**
     * Build the fixed, ordered payload that gets hashed.
     *
     * @param  array<string, mixed>  $record
     * @return array<string, mixed>
     */
    private static function canonicalData(array $record): array
    {
        return [
            'event_id' => (string) $record['event_id'],
            'occurred_at' => self::formatOccurredAt($record['occurred_at']),
            'actor_type' => (string) $record['actor_type'],
            'actor_id' => $record['actor_id'] === null ? null : (int) $record['actor_id'],
            'actor_name' => (string) $record['actor_name'],
            'actor_role' => self::stringOrNull($record['actor_role'] ?? null),
            'actor_ref' => self::stringOrNull($record['actor_ref'] ?? null),
            'ip_address' => self::stringOrNull($record['ip_address'] ?? null),
            'domain' => (string) $record['domain'],
            'severity' => (string) $record['severity'],
            'action' => (string) $record['action'],
            'title' => (string) $record['title'],
            'summary' => self::stringOrNull($record['summary'] ?? null),
            'description' => self::stringOrNull($record['description'] ?? null),
            'subject_type' => self::stringOrNull($record['subject_type'] ?? null),
            'subject_id' => self::stringOrNull($record['subject_id'] ?? null),
            'subject_label' => self::stringOrNull($record['subject_label'] ?? null),
            'context' => self::stringOrNull($record['context'] ?? null),
            'metadata' => self::normalizeMetadata($record['metadata'] ?? null),
            'previous_hash' => self::stringOrNull($record['previous_hash'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private static function canonicalJson(array $record): string
    {
        try {
            return json_encode(
                self::canonicalData($record),
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw new InvalidArgumentException('Audit payload could not be encoded: '.$exception->getMessage(), 0, $exception);
        }
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private static function hashRecord(array $record): string
    {
        return hash('sha256', self::CHAIN_VERSION.'|'.self::canonicalJson($record));
    }

    private static function formatOccurredAt(CarbonInterface|string $value): string
    {
        return Carbon::parse($value)->utc()->format('Y-m-d\TH:i:s\Z');
    }

    private static function stringOrNull(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }

    /**
     * Recursively sort metadata keys so equal payloads serialize identically.
     * Lists keep their order; DateTimeInterface values are normalised to UTC.
     */
    private static function normalizeMetadata(mixed $value): mixed
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->utc()->toIso8601ZuluString();
        }

        if (! is_array($value)) {
            return $value;
        }

        $normalized = [];

        foreach ($value as $key => $item) {
            $normalized[$key] = self::normalizeMetadata($item);
        }

        if (! array_is_list($normalized)) {
            ksort($normalized);
        }

        return $normalized;
    }
}
