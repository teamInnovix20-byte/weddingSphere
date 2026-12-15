<?php

namespace Tests\Feature;

use App\Exceptions\ImmutableAuditLogException;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuditLoggerTest extends TestCase
{
    use RefreshDatabase;

    private AuditLogger $logger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logger = app(AuditLogger::class);

        Carbon::setTestNow(Carbon::parse('2026-12-14 09:00:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_record_persists_a_complete_audit_entry(): void
    {
        $log = $this->record();

        $this->assertTrue(Str::isUlid($log->event_id));
        $this->assertSame('sec', $log->domain);
        $this->assertSame('info', $log->severity);
        $this->assertSame('auth.login.succeeded', $log->action);
        $this->assertSame('system', $log->actor_type);
        $this->assertNull($log->actor_id);
        $this->assertSame('Automated Test Service', $log->actor_name);
        $this->assertSame('2026-12-14 09:00:00', $log->occurred_at->format('Y-m-d H:i:s'));
        $this->assertNull($log->previous_hash);
        $this->assertSame(64, strlen($log->hash));
        $this->assertSame(['a' => ['c' => 3, 'd' => 4], 'b' => 2], $log->metadata);
        $this->assertDatabaseHas('audit_logs', [
            'id' => $log->id,
            'hash' => $log->hash,
        ]);
    }

    public function test_record_snapshots_the_authenticated_administrator(): void
    {
        $admin = User::factory()->create([
            'name' => 'Nirmani Jayawardena',
            'role' => 'admin',
        ]);

        $this->actingAs($admin);

        $log = $this->logger->record($this->attributes());

        $this->assertSame('human', $log->actor_type);
        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame('Nirmani Jayawardena', $log->actor_name);
        $this->assertSame('admin', $log->actor_role);
    }

    public function test_deleting_the_actor_does_not_rewrite_audit_records_or_break_the_chain(): void
    {
        $admin = User::factory()->create([
            'name' => 'Nirmani Jayawardena',
            'role' => 'admin',
        ]);

        $first = $this->logger->record($this->attributes(), $admin);
        $second = $this->logger->record($this->attributes(['title' => 'Second audit event']), $admin);

        $admin->delete();

        $this->assertDatabaseHas('audit_logs', [
            'id' => $first->id,
            'actor_id' => $admin->id,
            'actor_name' => 'Nirmani Jayawardena',
            'actor_role' => 'admin',
            'hash' => $first->hash,
            'previous_hash' => $first->previous_hash,
        ]);

        $freshFirst = $first->fresh();

        $this->assertSame($admin->id, $freshFirst->actor_id);
        $this->assertSame($first->hash, $freshFirst->hash);
        $this->assertSame($first->hash, $second->fresh()->previous_hash);
        $this->assertNull($freshFirst->actor);

        $result = $this->logger->verifyChain();

        $this->assertTrue($result['valid']);
        $this->assertSame(2, $result['checked']);
        $this->assertNull($result['first_broken_id']);
        $this->assertNull($result['reason']);
    }

    public function test_previous_hash_links_each_record_to_the_previous_one(): void
    {
        $first = $this->record();
        $second = $this->record(['title' => 'Second audit event']);
        $third = $this->record(['title' => 'Third audit event']);

        $this->assertSame($first->hash, $second->fresh()->previous_hash);
        $this->assertSame($second->hash, $third->fresh()->previous_hash);
    }

    public function test_verify_chain_accepts_a_valid_chain(): void
    {
        $this->record();
        $this->record(['title' => 'Second audit event']);
        $this->record(['title' => 'Third audit event']);

        $result = $this->logger->verifyChain();

        $this->assertTrue($result['valid']);
        $this->assertSame(3, $result['checked']);
        $this->assertNull($result['first_broken_id']);
        $this->assertNull($result['reason']);
    }

    public function test_verify_chain_detects_a_modified_record(): void
    {
        $this->record();
        $second = $this->record(['title' => 'Second audit event']);
        $this->record(['title' => 'Third audit event']);

        DB::table('audit_logs')->where('id', $second->id)->update(['title' => 'Tampered title']);

        $result = $this->logger->verifyChain();

        $this->assertFalse($result['valid']);
        $this->assertSame(2, $result['checked']);
        $this->assertSame($second->id, $result['first_broken_id']);
        $this->assertSame('hash_mismatch', $result['reason']);
    }

    public function test_verify_chain_detects_a_broken_link(): void
    {
        $this->record();
        $this->record(['title' => 'Second audit event']);
        $third = $this->record(['title' => 'Third audit event']);

        DB::table('audit_logs')
            ->where('id', $third->id)
            ->update(['previous_hash' => str_repeat('0', 64)]);

        $result = $this->logger->verifyChain();

        $this->assertFalse($result['valid']);
        $this->assertSame(3, $result['checked']);
        $this->assertSame($third->id, $result['first_broken_id']);
        $this->assertSame('broken_link', $result['reason']);
    }

    public function test_model_rejects_updates(): void
    {
        $log = $this->record();

        $this->assertThrowsImmutable(fn () => $log->update(['title' => 'Changed by bypass']));

        $this->assertSame('Administrator signed in', $log->fresh()->title);
    }

    public function test_model_rejects_deletes(): void
    {
        $log = $this->record();

        $this->assertThrowsImmutable(fn () => $log->delete());

        $this->assertTrue(AuditLog::query()->whereKey($log->id)->exists());
    }

    public function test_direct_model_creation_is_rejected(): void
    {
        $this->assertThrowsImmutable(fn () => AuditLog::query()->create([
            'event_id' => (string) Str::ulid(),
            'occurred_at' => now(),
            'actor_type' => 'system',
            'actor_name' => 'Bypass Attempt',
            'domain' => 'sec',
            'severity' => 'info',
            'action' => 'test.bypass',
            'title' => 'Bypass attempt',
            'hash' => str_repeat('a', 64),
        ]));

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_hash_is_deterministic_for_the_canonical_payload(): void
    {
        $log = $this->record();

        $this->assertSame($log->hash, $this->logger->hashFor($log));
        $this->assertSame(
            hash('sha256', AuditLogger::CHAIN_VERSION.'|'.$this->logger->canonicalPayload($log)),
            $log->hash
        );
    }

    private function assertThrowsImmutable(callable $callback): void
    {
        try {
            $callback();
        } catch (ImmutableAuditLogException $exception) {
            $this->assertNotSame('', $exception->getMessage());

            return;
        }

        $this->fail('Expected an ImmutableAuditLogException to be thrown.');
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(array $overrides = []): array
    {
        return array_merge([
            'domain' => 'sec',
            'severity' => 'info',
            'action' => 'auth.login.succeeded',
            'title' => 'Administrator signed in',
            'summary' => 'Signed in from a recognised device.',
            'description' => 'The administrator completed two-step verification.',
            'subject_type' => 'admin',
            'subject_id' => 'ADM-001',
            'subject_label' => 'Admin #ADM-001',
            'context' => 'Colombo node',
            'metadata' => ['b' => 2, 'a' => ['d' => 4, 'c' => 3]],
            'ip_address' => '192.168.10.5',
        ], $overrides);
    }

    private function record(array $overrides = [], ?User $actor = null): AuditLog
    {
        if ($actor === null && ! array_key_exists('actor_name', $overrides)) {
            $overrides['actor_name'] = 'Automated Test Service';
            $overrides['actor_ref'] = 'SRV-TEST';
        }

        return $this->logger->record($this->attributes($overrides), $actor);
    }
}
