<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use Database\Seeders\AuditLogDemoSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class AuditLogDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_appends_a_four_hundred_record_chain(): void
    {
        $this->seed(AuditLogDemoSeeder::class);

        $this->assertDatabaseCount('audit_logs', AuditLogDemoSeeder::TOTAL_RECORDS);
        $this->assertSame(AuditLogDemoSeeder::TOTAL_RECORDS, $this->demoRecords()->count());

        $result = app(AuditLogger::class)->verifyChain();

        $this->assertTrue($result['valid']);
        $this->assertSame(AuditLogDemoSeeder::TOTAL_RECORDS, $result['checked']);
    }

    public function test_demo_records_span_every_domain_and_severity(): void
    {
        $this->seed(AuditLogDemoSeeder::class);

        $this->assertEqualsCanonicalizing(
            array_keys(AuditLog::DOMAINS),
            AuditLog::query()->distinct()->pluck('domain')->all(),
        );

        $this->assertEqualsCanonicalizing(
            array_keys(AuditLog::SEVERITIES),
            AuditLog::query()->distinct()->pluck('severity')->all(),
        );

        $this->assertGreaterThanOrEqual(10, AuditLog::query()->distinct()->count('action'));
    }

    public function test_demo_records_are_chronological_and_fully_snapshotted(): void
    {
        $this->seed(AuditLogDemoSeeder::class);

        $previous = null;
        $human = 0;
        $system = 0;

        foreach (AuditLog::query()->with('actor')->orderBy('id')->cursor() as $log) {
            $this->assertSame(AuditLogDemoSeeder::DEMO_BATCH, $log->metadata['demo_batch'] ?? null);
            $this->assertNotNull($log->occurred_at);
            $this->assertNotSame('', $log->actor_name);
            $this->assertNotSame('', $log->title);

            if ($previous !== null) {
                $this->assertTrue(
                    $log->occurred_at->greaterThanOrEqualTo($previous),
                    'Audit timestamps must not run backwards in insertion order.',
                );
            }

            if ($log->actor_type === 'human') {
                $human++;
                $this->assertNotNull($log->actor_id);
                $this->assertNotNull($log->actor);
                $this->assertSame('admin', $log->actor->role);
            } else {
                $system++;
                $this->assertNull($log->actor_id);
            }

            $previous = $log->occurred_at;
        }

        $this->assertGreaterThan(0, $human);
        $this->assertGreaterThan(0, $system);
    }

    public function test_seeder_creates_demo_administrators_and_keeps_existing_accounts(): void
    {
        $existing = User::factory()->create([
            'name' => 'WeddingSphere Admin',
            'email' => AuditLogDemoSeeder::EXISTING_ADMIN_EMAIL,
            'role' => 'admin',
            'password' => 'known-password',
        ]);

        $original = $existing->only(['name', 'email', 'role', 'password']);

        $this->seed(AuditLogDemoSeeder::class);

        $existing->refresh();
        $this->assertSame($original, $existing->only(['name', 'email', 'role', 'password']));

        foreach (AuditLogDemoSeeder::DEMO_ADMINS as $demo) {
            $user = User::query()->where('email', $demo['email'])->first();

            $this->assertNotNull($user, 'Missing demo administrator '.$demo['email'].'.');
            $this->assertSame('admin', $user->role);
            $this->assertSame($demo['name'], $user->name);
            $this->assertNotNull($user->email_verified_at);
            $this->assertTrue(Str::startsWith($user->password, '$2y$'));
            $this->assertFalse(Hash::check('password', $user->password));
        }

        $this->assertTrue(AuditLog::query()->where('actor_id', $existing->id)->exists());
    }

    public function test_resolve_demo_actors_handles_a_missing_existing_admin(): void
    {
        $actors = (new AuditLogDemoSeeder())->resolveDemoActors();

        $this->assertCount(count(AuditLogDemoSeeder::DEMO_ADMINS), $actors);
        $this->assertArrayNotHasKey('ADM-009', $actors);
        $this->assertDatabaseMissing('users', ['email' => AuditLogDemoSeeder::EXISTING_ADMIN_EMAIL]);

        foreach (AuditLogDemoSeeder::DEMO_ADMINS as $demo) {
            $this->assertSame('admin', $actors[$demo['ref']]['user']->role);
        }
    }

    public function test_second_run_is_idempotent(): void
    {
        $this->seed(AuditLogDemoSeeder::class);

        $firstHashes = AuditLog::query()->orderBy('id')->pluck('hash')->all();

        $this->seed(AuditLogDemoSeeder::class);

        $this->assertDatabaseCount('audit_logs', AuditLogDemoSeeder::TOTAL_RECORDS);
        $this->assertSame($firstHashes, AuditLog::query()->orderBy('id')->pluck('hash')->all());
        $this->assertDatabaseCount('users', count(AuditLogDemoSeeder::DEMO_ADMINS));
        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);
    }

    public function test_seeder_continues_an_existing_chain(): void
    {
        $logger = app(AuditLogger::class);

        $bootstrap = $logger->record(
            AuditLog::factory()->forSystemActor('Ledger Bootstrap', 'SRV-BOOT')->eventAttributes()
        );

        $this->seed(AuditLogDemoSeeder::class);

        $firstDemo = $this->demoRecords()->orderBy('id')->first();

        $this->assertNotNull($firstDemo);
        $this->assertSame($bootstrap->hash, $firstDemo->previous_hash);
        $this->assertSame(AuditLogDemoSeeder::TOTAL_RECORDS + 1, AuditLog::query()->count());

        $result = $logger->verifyChain();

        $this->assertTrue($result['valid']);
        $this->assertSame(AuditLogDemoSeeder::TOTAL_RECORDS + 1, $result['checked']);
    }

    public function test_production_guard_blocks_direct_execution(): void
    {
        $this->app['env'] = 'production';

        $seeder = new AuditLogDemoSeeder();
        $seeder->setContainer($this->app);
        $seeder->run();

        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_database_seeder_skips_the_demo_ledger_in_production(): void
    {
        $this->app['env'] = 'production';

        $seeder = new DatabaseSeeder();
        $seeder->setContainer($this->app);
        $seeder->run();

        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseHas('users', ['email' => AuditLogDemoSeeder::EXISTING_ADMIN_EMAIL]);
    }

    public function test_database_seeder_includes_the_demo_ledger_outside_production(): void
    {
        $this->seed();

        $this->assertDatabaseHas('users', ['email' => AuditLogDemoSeeder::EXISTING_ADMIN_EMAIL]);
        $this->assertDatabaseCount('audit_logs', AuditLogDemoSeeder::TOTAL_RECORDS);
        $this->assertSame(AuditLogDemoSeeder::TOTAL_RECORDS, $this->demoRecords()->count());
        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);
    }

    public function test_failure_midway_rolls_back_audit_records_and_demo_administrators(): void
    {
        $logger = app(AuditLogger::class);
        $baseline = DB::transactionLevel();

        $this->failAuditWritesAfter(150);

        $seeder = $this->seederWithLockProbe();
        $exception = $this->failingSeederRun($seeder);

        $this->assertStringContainsString('Simulated audit write failure', $exception->getMessage());

        // The lock is taken inside the seeding transaction, which closes cleanly.
        $this->assertSame($baseline + 1, $seeder->lockTransactionLevel);
        $this->assertSame($baseline, DB::transactionLevel());

        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('users', 0);

        foreach (AuditLogDemoSeeder::DEMO_ADMINS as $demo) {
            $this->assertDatabaseMissing('users', ['email' => $demo['email']]);
        }

        $this->assertTrue($logger->verifyChain()['valid']);
    }

    public function test_failure_midway_keeps_pre_existing_accounts_unchanged(): void
    {
        $existing = User::factory()->create([
            'name' => 'WeddingSphere Admin',
            'email' => AuditLogDemoSeeder::EXISTING_ADMIN_EMAIL,
            'role' => 'admin',
            'password' => 'known-password',
        ]);

        $original = $existing->only(['name', 'email', 'role', 'password']);

        $this->failAuditWritesAfter(20);

        $exception = $this->failingSeederRun();

        $this->assertStringContainsString('Simulated audit write failure', $exception->getMessage());
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('users', 1);

        $existing->refresh();
        $this->assertSame($original, $existing->only(['name', 'email', 'role', 'password']));
    }

    public function test_completion_check_happens_after_the_seeder_lock_is_acquired(): void
    {
        // A complete batch exists, so a check-first implementation would skip
        // without ever reaching the lock probe.
        $this->seed(AuditLogDemoSeeder::class);

        $seeder = new class extends AuditLogDemoSeeder
        {
            public bool $lockAttempted = false;

            protected function lockSeeder(): void
            {
                $this->lockAttempted = true;

                throw new RuntimeException('Seeder lock probe reached.');
            }
        };

        $exception = $this->failingSeederRun($seeder);

        $this->assertTrue($seeder->lockAttempted);
        $this->assertStringContainsString('Seeder lock probe reached', $exception->getMessage());

        // The completed batch is untouched and was never appended twice.
        $this->assertDatabaseCount('audit_logs', AuditLogDemoSeeder::TOTAL_RECORDS);
        $this->assertDatabaseCount('users', count(AuditLogDemoSeeder::DEMO_ADMINS));
        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);
    }

    public function test_incomplete_batch_is_detected_and_not_resumed(): void
    {
        $logger = app(AuditLogger::class);

        for ($index = 0; $index < 3; $index++) {
            $attributes = AuditLog::factory()->forSystemActor('Legacy Seeder', 'SRV-LEGACY')->eventAttributes();
            $attributes['metadata'] = array_merge($attributes['metadata'] ?? [], [
                'demo_batch' => AuditLogDemoSeeder::DEMO_BATCH,
            ]);

            $logger->record($attributes);
        }

        $exception = $this->failingSeederRun();

        $this->assertStringContainsString('Incomplete demo audit batch', $exception->getMessage());
        $this->assertStringContainsString('3 of '.AuditLogDemoSeeder::TOTAL_RECORDS, $exception->getMessage());
        $this->assertDatabaseCount('audit_logs', 3);
    }

    public function test_oversized_batch_is_rejected_as_unexpected(): void
    {
        $rows = [];

        for ($index = 0; $index < AuditLogDemoSeeder::TOTAL_RECORDS + 1; $index++) {
            $rows[] = [
                'event_id' => (string) Str::ulid(),
                'occurred_at' => now()->subSeconds(AuditLogDemoSeeder::TOTAL_RECORDS + 1 - $index)->format('Y-m-d H:i:s'),
                'actor_type' => 'system',
                'actor_name' => 'Legacy Seeder',
                'domain' => 'sec',
                'severity' => 'info',
                'action' => 'legacy.batch',
                'title' => 'Legacy demo record '.$index,
                'metadata' => json_encode(['demo_batch' => AuditLogDemoSeeder::DEMO_BATCH]),
                'hash' => str_repeat('a', 64),
                'created_at' => now()->format('Y-m-d H:i:s'),
            ];
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('audit_logs')->insert($chunk);
        }

        $exception = $this->failingSeederRun();

        $this->assertStringContainsString('Unexpected demo audit batch', $exception->getMessage());
        $this->assertDatabaseCount('audit_logs', AuditLogDemoSeeder::TOTAL_RECORDS + 1);
    }

    public function test_demo_email_collision_with_non_admin_fails_without_changes(): void
    {
        $demoEmail = AuditLogDemoSeeder::DEMO_ADMINS[1]['email'];

        $conflict = User::factory()->create([
            'name' => 'Existing Couple',
            'email' => $demoEmail,
            'role' => 'couple',
            'password' => 'known-password',
        ]);

        $original = $conflict->only(['name', 'email', 'role', 'password']);

        $exception = $this->failingSeederRun();

        $this->assertStringContainsString('already belongs to a couple account', $exception->getMessage());

        $conflict->refresh();
        $this->assertSame($original, $conflict->only(['name', 'email', 'role', 'password']));
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_existing_non_admin_default_account_is_skipped(): void
    {
        $notAdmin = User::factory()->create([
            'name' => 'Vendor Owner',
            'email' => AuditLogDemoSeeder::EXISTING_ADMIN_EMAIL,
            'role' => 'vendor',
            'password' => 'known-password',
        ]);

        $this->seed(AuditLogDemoSeeder::class);

        $this->assertDatabaseCount('audit_logs', AuditLogDemoSeeder::TOTAL_RECORDS);
        $this->assertSame(0, AuditLog::query()->where('actor_id', $notAdmin->id)->count());
        $this->assertSame(0, AuditLog::query()->where('actor_ref', 'ADM-009')->count());
        $this->assertSame('vendor', $notAdmin->fresh()->role);
        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);
    }

    public function test_corrupted_complete_batch_is_not_accepted(): void
    {
        $this->seed(AuditLogDemoSeeder::class);

        $first = $this->demoRecords()->orderBy('id')->firstOrFail();

        DB::table('audit_logs')->where('id', $first->id)->update(['title' => 'Tampered title']);

        $exception = $this->failingSeederRun();

        $this->assertStringContainsString('hash chain is invalid', $exception->getMessage());
        $this->assertDatabaseCount('audit_logs', AuditLogDemoSeeder::TOTAL_RECORDS);
        $this->assertSame('Tampered title', $first->fresh()->title);
    }

    private function demoRecords(): Builder
    {
        return AuditLog::query()
            ->where('metadata->demo_batch', AuditLogDemoSeeder::DEMO_BATCH);
    }

    /**
     * Abort the next seed once a number of records have been written.
     *
     * AuditLogger is final, so the failure is injected through the model's
     * `created` event: the 151st insert throws from inside the transaction.
     */
    private function failAuditWritesAfter(int $successfulRecords): void
    {
        $created = 0;

        AuditLog::created(function () use (&$created, $successfulRecords): void {
            if (++$created > $successfulRecords) {
                throw new RuntimeException('Simulated audit write failure.');
            }
        });
    }

    /**
     * Seeder subclass that records the transaction level at lock acquisition.
     */
    private function seederWithLockProbe(): AuditLogDemoSeeder
    {
        $seeder = new class extends AuditLogDemoSeeder
        {
            public ?int $lockTransactionLevel = null;

            protected function lockSeeder(): void
            {
                $this->lockTransactionLevel = DB::transactionLevel();

                parent::lockSeeder();
            }
        };

        $seeder->setContainer($this->app);

        return $seeder;
    }

    private function failingSeederRun(?AuditLogDemoSeeder $seeder = null): RuntimeException
    {
        $seeder ??= new AuditLogDemoSeeder();
        $seeder->setContainer($this->app);

        try {
            $seeder->run();
        } catch (RuntimeException $exception) {
            return $exception;
        }

        $this->fail('Expected AuditLogDemoSeeder::run() to throw a RuntimeException.');
    }
}
