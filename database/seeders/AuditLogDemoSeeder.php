<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Console\Helper\ProgressBar;

/**
 * Seeds a believable administrative audit ledger for local development.
 *
 * Every record is written through App\Services\AuditLogger, so the SHA-256
 * previous_hash/hash chain stays valid and append-only guarantees are intact.
 * The seeder never truncates, deletes or updates existing audit records.
 *
 * Re-runs are safe: every demo record carries a metadata.demo_batch marker and
 * the seeder skips itself when that batch is already present.
 *
 * On PostgreSQL, the completion check, the demo administrators and the whole
 * batch are bound together by one transaction and one transaction-scoped
 * advisory lock, so concurrent seeder processes cannot append the batch twice.
 * Other database drivers do not share that cross-process guarantee; see
 * lockSeeder() for the driver-specific behaviour.
 */
class AuditLogDemoSeeder extends Seeder
{
    /**
     * Marker stored in each demo record's metadata.
     */
    public const DEMO_BATCH = 'audit-ledger-demo-v1';

    /**
     * Fixed bigint key for pg_advisory_xact_lock(): "WS_SEED1" in hex.
     *
     * Deliberately distinct from AuditLogger's chain lock so seeding and
     * record-level appends never share (or deadlock on) the same key.
     */
    private const SEEDER_LOCK_KEY = 0x57535F5345454431;

    /**
     * How many demo events to append on the first run.
     */
    public const TOTAL_RECORDS = 400;

    /**
     * How far back the generated timeline starts.
     */
    public const WINDOW_DAYS = 30;

    /**
     * Existing development administrator reused as the fifth identity.
     */
    public const EXISTING_ADMIN_EMAIL = 'admin@weddingsphere.lk';

    /**
     * Demo administrators created on first run.
     *
     * Emails are deliberately recognisable and never reuse a real account.
     * Passwords are generated per account and intentionally never exposed.
     *
     * @var list<array{ref: string, name: string, role: string, email: string, phone: string, domains: list<string>}>
     */
    public const DEMO_ADMINS = [
        [
            'ref' => 'ADM-001',
            'name' => 'Dr. Lasantha Alwis',
            'role' => 'Administrator',
            'email' => 'demo.admin.alwis@weddingsphere.lk',
            'phone' => '+94 11 750 2021',
            'domains' => ['esc', 'int', 'sec', 'ven', 'usr', 'cfg'],
        ],
        [
            'ref' => 'ADM-003',
            'name' => 'M. Fernando',
            'role' => 'Finance Controller',
            'email' => 'demo.admin.fernando@weddingsphere.lk',
            'phone' => '+94 11 750 2023',
            'domains' => ['esc', 'cfg', 'int'],
        ],
        [
            'ref' => 'ADM-004',
            'name' => 'S. Perera',
            'role' => 'Compliance Officer',
            'email' => 'demo.admin.perera@weddingsphere.lk',
            'phone' => '+94 11 750 2024',
            'domains' => ['int', 'usr'],
        ],
        [
            'ref' => 'ADM-006',
            'name' => 'Nirmani Jayawardena',
            'role' => 'Verification Lead',
            'email' => 'demo.admin.nirmani@weddingsphere.lk',
            'phone' => '+94 11 750 2026',
            'domains' => ['ven'],
        ],
    ];

    /**
     * Append the demo ledger unless this is production or the batch exists.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->comment('AuditLogDemoSeeder is disabled in production; no records were written.');

            return;
        }

        $logger = app(AuditLogger::class);
        $timeline = $this->timeline(self::TOTAL_RECORDS);
        $progress = null;

        try {
            // One outer transaction: the seeder lock, the completion check, the
            // demo administrators and every audit record commit or roll back
            // together, so no partial batch or orphaned demo account can survive.
            $result = DB::transaction(function () use ($logger, $timeline, &$progress): ?array {
                // Serialise concurrent seeder runs before inspecting the ledger.
                $this->lockSeeder();

                if ($this->batchAlreadyComplete($logger)) {
                    return null;
                }

                // Run inside the transaction so a failed seed leaves no demo accounts behind.
                $actors = $this->resolveDemoActors();

                $progress = $this->progressBar(self::TOTAL_RECORDS);
                $humanAttempt = 0;

                foreach ($timeline as $occurredAt) {
                    $attributes = AuditLog::factory()->occurredAt($occurredAt)->eventAttributes();

                    $attributes['metadata'] = array_merge(
                        $attributes['metadata'] ?? [],
                        ['demo_batch' => self::DEMO_BATCH],
                    );

                    if (($attributes['actor_type'] ?? 'system') === 'human') {
                        $actor = $this->humanActorFor($attributes['domain'], $actors, $humanAttempt++);

                        $attributes['actor_name'] = $actor['user']->name;
                        $attributes['actor_role'] = $actor['role'];
                        $attributes['actor_ref'] = $actor['ref'];

                        $logger->record($attributes, $actor['user']);
                    } else {
                        $logger->record($attributes);
                    }

                    $progress?->advance();
                }

                $result = $logger->verifyChain();

                if (! $result['valid']) {
                    throw new RuntimeException(sprintf(
                        'Demo audit ledger failed chain verification at record #%s (%s). The batch was rolled back.',
                        $result['first_broken_id'] ?? 'unknown',
                        $result['reason'] ?? 'unknown',
                    ));
                }

                return $result;
            });
        } finally {
            $this->finishProgress($progress);
        }

        if ($result === null) {
            return;
        }

        $this->comment(sprintf(
            'Seeded %d demo audit records; %d records verified across the hash chain.',
            self::TOTAL_RECORDS,
            $result['checked'],
        ));
    }

    /**
     * Serialise the batch check and the append loop across seeder processes.
     *
     * PostgreSQL: the explicit transaction-scoped advisory lock below provides
     * reliable seeder coordination. A second seeder blocks here until the
     * first commits or rolls back, then re-reads the completion count and
     * skips instead of appending a duplicate batch.
     *
     * SQLite: only one active writer is permitted at a time, but that alone
     * does not guarantee orderly coordination. Concurrent seeder transactions
     * may wait or encounter a busy/locked database error, depending on the
     * transaction and timeout behaviour. The current test suite uses a single
     * SQLite :memory: connection and does not prove multi-process concurrency
     * behaviour.
     *
     * Other drivers get no cross-process seeder lock.
     *
     * Protected (not private) so tests can observe where the lock is taken.
     */
    protected function lockSeeder(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            // Transaction-scoped: released automatically on commit or rollback.
            DB::select('SELECT pg_advisory_xact_lock(CAST(? AS bigint))', [self::SEEDER_LOCK_KEY]);
        }
    }

    /**
     * Handle existing demo batches: skip only a complete, verified batch.
     *
     * Returns true when a complete batch exists and nothing should be written.
     */
    private function batchAlreadyComplete(AuditLogger $logger): bool
    {
        $count = AuditLog::query()
            ->where('metadata->demo_batch', self::DEMO_BATCH)
            ->count();

        if ($count === 0) {
            return false;
        }

        if ($count < self::TOTAL_RECORDS) {
            throw new RuntimeException(sprintf(
                'Incomplete demo audit batch: %d of %d records are present. '
                .'The seeder will not resume, delete or rewrite a partial batch; inspect the ledger and reset the demo database if needed.',
                $count,
                self::TOTAL_RECORDS,
            ));
        }

        if ($count > self::TOTAL_RECORDS) {
            throw new RuntimeException(sprintf(
                'Unexpected demo audit batch: %d records found, expected exactly %d. '
                .'The seeder will not modify the ledger; inspect the demo database.',
                $count,
                self::TOTAL_RECORDS,
            ));
        }

        $result = $logger->verifyChain();

        if (! $result['valid']) {
            throw new RuntimeException(sprintf(
                'Demo audit batch has %d records but the hash chain is invalid at record #%s (%s). It is not treated as complete.',
                $count,
                $result['first_broken_id'] ?? 'unknown',
                $result['reason'] ?? 'unknown',
            ));
        }

        $this->comment('Demo audit ledger batch '.self::DEMO_BATCH.' is already complete and verified; nothing to do.');

        return true;
    }

    /**
     * Create (or reuse) the demo administrators without touching real accounts.
     *
     * Public so the actor mapping can be verified directly; it is idempotent
     * and only ever creates the four clearly-identified demo accounts.
     *
     * @return array<string, array{ref: string, role: string, domains: list<string>, user: User}>
     */
    public function resolveDemoActors(): array
    {
        // Validate before creating anything so a conflict leaves the database untouched.
        $this->assertDemoEmailsBelongToAdministrators();

        $actors = [];

        foreach (self::DEMO_ADMINS as $admin) {
            $user = User::query()->firstOrCreate(
                ['email' => $admin['email']],
                [
                    'name' => $admin['name'],
                    'password' => Str::password(40),
                    'role' => 'admin',
                    'phone' => $admin['phone'],
                ],
            );

            if ($user->wasRecentlyCreated && $user->email_verified_at === null) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            $actors[$admin['ref']] = [
                'ref' => $admin['ref'],
                'role' => $admin['role'],
                'domains' => $admin['domains'],
                'user' => $user,
            ];
        }

        $existing = User::query()->where('email', self::EXISTING_ADMIN_EMAIL)->first();

        if ($existing !== null && $existing->role === 'admin') {
            $actors['ADM-009'] = [
                'ref' => 'ADM-009',
                'role' => 'Administrator',
                'domains' => ['sec', 'usr'],
                'user' => $existing,
            ];
        } elseif ($existing !== null) {
            $this->comment(sprintf(
                'Existing account %s is not an administrator (role: %s); skipping the fifth identity without modifying it.',
                self::EXISTING_ADMIN_EMAIL,
                $existing->role,
            ));
        } else {
            $this->comment('Existing administrator '.self::EXISTING_ADMIN_EMAIL.' not found; the ledger uses the four demo administrators only.');
        }

        // Defence in depth: only administrator accounts may act as human actors.
        foreach ($actors as $actor) {
            if ($actor['user']->role !== 'admin') {
                throw new RuntimeException(sprintf(
                    'Actor %s (%s) is not an administrator; refusing to record human audit events.',
                    $actor['ref'],
                    $actor['user']->email,
                ));
            }
        }

        return $actors;
    }

    /**
     * Refuse to reuse a demo email that belongs to a non-administrator.
     *
     * Existing accounts are never modified; the operator must resolve the
     * collision in the development database.
     */
    private function assertDemoEmailsBelongToAdministrators(): void
    {
        foreach (self::DEMO_ADMINS as $admin) {
            $existing = User::query()->where('email', $admin['email'])->first();

            if ($existing !== null && $existing->role !== 'admin') {
                throw new RuntimeException(sprintf(
                    'Demo email %s already belongs to a %s account (user #%d). '
                    .'Refusing to use it as an administrator; the account was not modified.',
                    $admin['email'],
                    $existing->role,
                    $existing->getKey(),
                ));
            }
        }
    }

    /**
     * Pick an administrator for a human event, preferring domain specialists.
     *
     * @param  array<string, array{ref: string, role: string, domains: list<string>, user: User}>  $actors
     * @return array{ref: string, role: string, domains: list<string>, user: User}
     */
    private function humanActorFor(string $domain, array $actors, int $attempt): array
    {
        if ($actors === []) {
            throw new RuntimeException('No administrator identities are available for human audit events.');
        }

        $candidates = array_values(array_filter(
            $actors,
            fn (array $actor): bool => in_array($domain, $actor['domains'], true),
        ));

        if ($candidates === []) {
            $candidates = array_values($actors);
        }

        return $candidates[$attempt % count($candidates)];
    }

    /**
     * Build an ascending, jittered timeline ending now.
     *
     * @return list<Carbon>
     */
    private function timeline(int $count): array
    {
        $end = Carbon::now()->utc()->startOfMinute();
        $start = $end->copy()->subDays(self::WINDOW_DAYS);
        $span = $end->getTimestamp() - $start->getTimestamp();
        $step = intdiv($span, max(1, $count - 1));

        $timestamps = [];
        $previous = null;

        for ($index = 0; $index < $count; $index++) {
            $jitter = (int) round($step * random_int(-35, 35) / 100);
            $timestamp = $start->getTimestamp() + ($step * $index) + $jitter;

            if ($previous !== null && $timestamp <= $previous) {
                $timestamp = $previous + 1;
            }

            if ($timestamp > $end->getTimestamp()) {
                $timestamp = $end->getTimestamp();
            }

            if ($previous !== null && $timestamp <= $previous) {
                $timestamp = $previous + 1;
            }

            $timestamps[] = Carbon::createFromTimestamp($timestamp, 'UTC');
            $previous = $timestamp;
        }

        return $timestamps;
    }

    /**
     * Optional progress bar when running through artisan.
     */
    private function progressBar(int $total): ?ProgressBar
    {
        if (! isset($this->command)) {
            return null;
        }

        $bar = $this->command->getOutput()->createProgressBar($total);
        $bar->start();

        return $bar;
    }

    private function finishProgress(?ProgressBar $progress): void
    {
        if ($progress === null || ! isset($this->command)) {
            return;
        }

        $progress->finish();
        $this->command->getOutput()->newLine();
    }

    private function comment(string $message): void
    {
        if (! isset($this->command)) {
            return;
        }

        $this->command->getOutput()->writeln('<comment>'.$message.'</comment>');
    }
}
