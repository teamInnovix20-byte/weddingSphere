<?php

namespace Tests\Feature;

use App\Exceptions\ImmutableAuditLogException;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AuditLogFactoryTest extends TestCase
{
    use RefreshDatabase;

    private const REQUIRED_KEYS = [
        'occurred_at',
        'actor_type',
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
    ];

    public function test_definition_produces_complete_event_attributes(): void
    {
        $attributes = AuditLog::factory()->eventAttributes();

        foreach (self::REQUIRED_KEYS as $key) {
            $this->assertArrayHasKey($key, $attributes, "Missing attribute [{$key}].");
        }

        $this->assertArrayHasKey($attributes['domain'], AuditLog::DOMAINS);
        $this->assertArrayHasKey($attributes['severity'], AuditLog::SEVERITIES);
        $this->assertArrayHasKey($attributes['actor_type'], AuditLog::ACTOR_TYPES);

        $this->assertNotSame('', $attributes['action']);
        $this->assertNotSame('', $attributes['title']);
        $this->assertIsArray($attributes['metadata']);
        $this->assertNotEmpty($attributes['metadata']);
    }

    public function test_factory_never_owns_the_chain_columns(): void
    {
        $attributes = AuditLog::factory()->eventAttributes();

        $this->assertArrayNotHasKey('id', $attributes);
        $this->assertArrayNotHasKey('event_id', $attributes);
        $this->assertArrayNotHasKey('previous_hash', $attributes);
        $this->assertArrayNotHasKey('hash', $attributes);
        $this->assertArrayNotHasKey('created_at', $attributes);
    }

    public function test_make_does_not_persist_records(): void
    {
        AuditLog::factory()->make();

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_factory_create_is_rejected(): void
    {
        $this->expectException(ImmutableAuditLogException::class);

        AuditLog::factory()->create();
    }

    public function test_states_override_the_default_event(): void
    {
        $attributes = AuditLog::factory()
            ->domain('cfg')
            ->severity('critical')
            ->forSystemActor('Policy Engine', 'SRV-POLICY')
            ->occurredAt('2026-01-02 03:04:05')
            ->eventAttributes();

        $this->assertSame('cfg', $attributes['domain']);
        $this->assertSame('critical', $attributes['severity']);
        $this->assertSame('system', $attributes['actor_type']);
        $this->assertSame('Policy Engine', $attributes['actor_name']);
        $this->assertSame('SRV-POLICY', $attributes['actor_ref']);
        $this->assertSame(
            '2026-01-02 03:04:05',
            Carbon::parse($attributes['occurred_at'])->utc()->format('Y-m-d H:i:s'),
        );
    }

    public function test_human_actor_state_snapshots_are_preserved(): void
    {
        $attributes = AuditLog::factory()
            ->forHumanActor('Nirmani Jayawardena', 'Verification Lead', 'ADM-006')
            ->eventAttributes();

        $this->assertSame('human', $attributes['actor_type']);
        $this->assertSame('Nirmani Jayawardena', $attributes['actor_name']);
        $this->assertSame('Verification Lead', $attributes['actor_role']);
        $this->assertSame('ADM-006', $attributes['actor_ref']);
    }

    public function test_repeated_definitions_stay_inside_the_catalogues(): void
    {
        for ($attempt = 0; $attempt < 50; $attempt++) {
            $attributes = AuditLog::factory()->eventAttributes();

            $this->assertArrayHasKey($attributes['domain'], AuditLog::DOMAINS);
            $this->assertArrayHasKey($attributes['severity'], AuditLog::SEVERITIES);
            $this->assertArrayHasKey($attributes['actor_type'], AuditLog::ACTOR_TYPES);
        }
    }

    public function test_factory_attributes_are_accepted_by_the_logger(): void
    {
        $logger = app(AuditLogger::class);

        $attributes = AuditLog::factory()
            ->forSystemActor('Automated Test Service', 'SRV-TEST')
            ->eventAttributes();

        $log = $logger->record($attributes);

        $this->assertSame($attributes['domain'], $log->domain);
        $this->assertSame($attributes['severity'], $log->severity);
        $this->assertSame($attributes['action'], $log->action);
        $this->assertSame($attributes['title'], $log->title);
        $this->assertSame('system', $log->actor_type);
        $this->assertNull($log->actor_id);
        $this->assertEquals($attributes['metadata'], $log->metadata);
        $this->assertSame(64, strlen($log->hash));
        $this->assertSame($log->hash, $logger->hashFor($log));
        $this->assertTrue($logger->verifyChain()['valid']);
    }

    public function test_factory_can_build_a_human_actor_record_for_the_logger(): void
    {
        $logger = app(AuditLogger::class);
        $admin = User::factory()->create([
            'name' => 'M. Fernando',
            'role' => 'admin',
        ]);

        $attributes = AuditLog::factory()
            ->forHumanActor('M. Fernando', 'Finance Controller', 'ADM-003')
            ->eventAttributes();

        $log = $logger->record($attributes, $admin);

        $this->assertSame('human', $log->actor_type);
        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame('M. Fernando', $log->actor_name);
        $this->assertSame('Finance Controller', $log->actor_role);
        $this->assertSame('ADM-003', $log->actor_ref);
    }
}
