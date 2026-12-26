<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserAccountStatusHistory;
use App\Services\AuditLogger;
use App\Services\UserAccountStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

class UserAccountStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_valid_transitions_record_history_and_audit_logs(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Status Admin']);

        $cases = [
            [User::ACCOUNT_STATUS_ACTIVE, User::ACCOUNT_STATUS_SUSPENDED],
            [User::ACCOUNT_STATUS_ACTIVE, User::ACCOUNT_STATUS_DEACTIVATED],
            [User::ACCOUNT_STATUS_SUSPENDED, User::ACCOUNT_STATUS_ACTIVE],
            [User::ACCOUNT_STATUS_SUSPENDED, User::ACCOUNT_STATUS_DEACTIVATED],
            [User::ACCOUNT_STATUS_DEACTIVATED, User::ACCOUNT_STATUS_ACTIVE],
        ];

        foreach ($cases as $index => [$from, $to]) {
            $target = User::factory()->create([
                'role' => 'couple',
                'name' => "Target {$index}",
                'account_status' => $from,
            ]);

            $reason = "Reason for transition {$index}.";

            $response = $this->actingAs($admin)
                ->from(route('admin.users.show', $target->getKey()))
                ->post(route('admin.users.status.update', $target->getKey()), [
                    'status' => $to,
                    'reason' => '  '.$reason.'  ',
                ]);

            $response->assertRedirect(route('admin.users.show', $target->getKey()));
            $response->assertSessionHas('status');
            $this->assertAuthenticatedAs($admin);

            $target->refresh();
            $this->assertSame($to, $target->account_status);

            $history = UserAccountStatusHistory::query()
                ->where('user_id', $target->getKey())
                ->sole();

            $this->assertSame($from, $history->previous_status);
            $this->assertSame($to, $history->new_status);
            $this->assertSame($admin->getKey(), $history->changed_by);
            $this->assertSame($reason, $history->reason);

            $log = AuditLog::query()
                ->where('subject_type', 'user')
                ->where('subject_id', (string) $target->getKey())
                ->where('action', 'user.account_status.'.$to)
                ->sole();

            $this->assertSame('usr', $log->domain);
            $this->assertSame($admin->getKey(), $log->actor_id);
            $this->assertSame($admin->name, $log->actor_name);
            $this->assertSame($from, $log->metadata['previous_status']);
            $this->assertSame($to, $log->metadata['new_status']);
            $this->assertSame($history->getKey(), $log->metadata['history_id']);
            $this->assertStringNotContainsString($reason, json_encode($log->metadata));
        }

        $this->assertSame(5, UserAccountStatusHistory::query()->count());
        $this->assertSame(5, AuditLog::query()->count());
        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);
    }

    public function test_admin_status_update_redirects_with_success_and_keeps_admin_signed_in(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Status Admin']);
        $couple = User::factory()->create(['role' => 'couple', 'name' => 'Anne & John']);

        $response = $this->actingAs($admin)
            ->post(route('admin.users.status.update', $couple->getKey()), [
                'status' => User::ACCOUNT_STATUS_SUSPENDED,
                'reason' => 'Verified issue.',
            ]);

        $response->assertRedirect(route('admin.users.show', $couple->getKey()));
        $response->assertSessionHas('status', 'Anne & John is now Suspended.');
        $this->assertAuthenticatedAs($admin);

        $this->get(route('admin.users.show', $couple->getKey()))
            ->assertOk()
            ->assertSee('Anne &amp; John is now Suspended.', false)
            ->assertSee('Anne &amp; John', false)
            ->assertDontSee('Anne &amp;amp; John', false)
            ->assertSee('Reactivate Account')
            ->assertSee('Deactivate Account');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_reason_is_required_and_length_limited(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['role' => 'vendor']);

        foreach ([
            [],
            ['reason' => ''],
            ['reason' => '     '],
            ['reason' => str_repeat('a', 1001)],
        ] as $payload) {
            $this->actingAs($admin)
                ->from(route('admin.users.show', $target->getKey()))
                ->post(route('admin.users.status.update', $target->getKey()), array_merge([
                    'status' => User::ACCOUNT_STATUS_SUSPENDED,
                ], $payload))
                ->assertRedirect(route('admin.users.show', $target->getKey()))
                ->assertSessionHasErrors('reason');
        }

        $this->assertSame(User::ACCOUNT_STATUS_ACTIVE, $target->fresh()->account_status);
        $this->assertSame(0, UserAccountStatusHistory::query()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_invalid_duplicate_and_unknown_transitions_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $cases = [
            [User::ACCOUNT_STATUS_ACTIVE, User::ACCOUNT_STATUS_ACTIVE],
            [User::ACCOUNT_STATUS_SUSPENDED, User::ACCOUNT_STATUS_SUSPENDED],
            [User::ACCOUNT_STATUS_DEACTIVATED, User::ACCOUNT_STATUS_SUSPENDED],
            [User::ACCOUNT_STATUS_DEACTIVATED, User::ACCOUNT_STATUS_DEACTIVATED],
            [User::ACCOUNT_STATUS_ACTIVE, 'archived'],
        ];

        foreach ($cases as [$from, $to]) {
            $target = User::factory()->create([
                'role' => 'couple',
                'account_status' => $from,
            ]);

            $this->actingAs($admin)
                ->from(route('admin.users.show', $target->getKey()))
                ->post(route('admin.users.status.update', $target->getKey()), [
                    'status' => $to,
                    'reason' => 'Attempted status change.',
                ])
                ->assertRedirect(route('admin.users.show', $target->getKey()))
                ->assertSessionHasErrors('status');

            $this->assertSame($from, $target->fresh()->account_status);
        }

        $this->assertSame(0, UserAccountStatusHistory::query()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_admin_accounts_cannot_be_changed_by_any_transition(): void
    {
        $actor = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['role' => 'admin']);

        foreach ([User::ACCOUNT_STATUS_SUSPENDED, User::ACCOUNT_STATUS_DEACTIVATED] as $status) {
            $this->actingAs($actor)
                ->from(route('admin.users.show', $target->getKey()))
                ->post(route('admin.users.status.update', $target->getKey()), [
                    'status' => $status,
                    'reason' => 'Should never be accepted.',
                ])
                ->assertRedirect(route('admin.users.show', $target->getKey()))
                ->assertSessionHasErrors('status');
        }

        $this->assertSame(User::ACCOUNT_STATUS_ACTIVE, $target->fresh()->account_status);
        $this->assertSame(0, UserAccountStatusHistory::query()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_non_admin_users_are_forbidden_and_guests_are_redirected(): void
    {
        $target = User::factory()->create(['role' => 'couple']);
        $otherUser = User::factory()->create(['role' => 'couple']);

        $this->actingAs($otherUser)
            ->post(route('admin.users.status.update', $target->getKey()), [
                'status' => User::ACCOUNT_STATUS_SUSPENDED,
                'reason' => 'Not an admin.',
            ])
            ->assertForbidden();

        $this->assertSame(User::ACCOUNT_STATUS_ACTIVE, $target->fresh()->account_status);
        $this->assertSame(0, UserAccountStatusHistory::query()->count());
        $this->assertSame(0, AuditLog::query()->count());

        auth()->logout();

        $this->post(route('admin.users.status.update', $target->getKey()), [
            'status' => User::ACCOUNT_STATUS_SUSPENDED,
            'reason' => 'Guest attempt.',
        ])->assertRedirect(route('login'));

        $this->assertSame(User::ACCOUNT_STATUS_ACTIVE, $target->fresh()->account_status);
        $this->assertSame(0, UserAccountStatusHistory::query()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_blocking_an_account_invalidates_stored_sessions_and_remember_token(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create([
            'role' => 'couple',
            'remember_token' => 'old-remember-token',
        ]);

        DB::table('sessions')->insert([
            'id' => 'target-session-id',
            'user_id' => $target->getKey(),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test Agent',
            'payload' => 'private-session-payload',
            'last_activity' => time(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.users.status.update', $target->getKey()), [
                'status' => User::ACCOUNT_STATUS_SUSPENDED,
                'reason' => 'Immediate session termination.',
            ])
            ->assertRedirect(route('admin.users.show', $target->getKey()));

        $target->refresh();
        $this->assertSame(User::ACCOUNT_STATUS_SUSPENDED, $target->account_status);
        $this->assertNotSame('old-remember-token', $target->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'target-session-id']);

        // Reactivation allows future sign-ins without restoring old sessions.
        $this->actingAs($admin)
            ->post(route('admin.users.status.update', $target->getKey()), [
                'status' => User::ACCOUNT_STATUS_ACTIVE,
                'reason' => 'Issue resolved.',
            ])
            ->assertRedirect(route('admin.users.show', $target->getKey()));

        $this->assertSame(User::ACCOUNT_STATUS_ACTIVE, $target->fresh()->account_status);
        $this->assertDatabaseMissing('sessions', ['id' => 'target-session-id']);
        $this->assertSame(2, $target->accountStatusHistories()->count());
    }

    public function test_unknown_status_in_database_cannot_be_changed_and_model_helpers_are_safe(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create([
            'role' => 'couple',
            'account_status' => 'legacy_pending',
        ]);

        $this->assertSame([], $target->availableStatusTransitions());

        $this->actingAs($admin)
            ->from(route('admin.users.show', $target->getKey()))
            ->post(route('admin.users.status.update', $target->getKey()), [
                'status' => User::ACCOUNT_STATUS_SUSPENDED,
                'reason' => 'Legacy status attempt.',
            ])
            ->assertRedirect(route('admin.users.show', $target->getKey()))
            ->assertSessionHasErrors('status');

        $this->assertSame('legacy_pending', $target->fresh()->account_status);
        $this->assertSame(0, UserAccountStatusHistory::query()->count());

        $this->assertSame('Unknown role', User::accountTypeLabelFor('unknown_role'));
        $this->assertSame('Future status', User::accountStatusLabelFor('future_status'));
        $this->assertTrue(User::factory()->make()->isActive());
    }

    public function test_normal_account_creation_defaults_to_active_without_invented_history(): void
    {
        $user = User::query()->create([
            'name' => 'Default Active User',
            'email' => 'default-active@example.lk',
            'password' => bcrypt('Password123!'),
            'role' => 'couple',
        ]);

        $fresh = $user->fresh();

        $this->assertSame(User::ACCOUNT_STATUS_ACTIVE, $fresh->account_status);
        $this->assertTrue($fresh->isActive());
        $this->assertSame(0, $fresh->accountStatusHistories()->count());
    }

    public function test_status_update_returns_not_found_for_unknown_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.users.status.update', 999999), [
                'status' => User::ACCOUNT_STATUS_SUSPENDED,
                'reason' => 'No such user.',
            ])
            ->assertNotFound();
    }

    public function test_audit_failure_rolls_back_status_history_session_and_token_changes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create([
            'role' => 'couple',
            'remember_token' => 'kept-remember-token',
        ]);

        DB::table('sessions')->insert([
            'id' => 'kept-session-id',
            'user_id' => $target->getKey(),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test Agent',
            'payload' => 'private-session-payload',
            'last_activity' => time(),
        ]);

        $failAudit = true;
        Event::listen('eloquent.creating: '.AuditLog::class, function () use (&$failAudit): void {
            if ($failAudit) {
                throw new RuntimeException('audit ledger unavailable');
            }
        });

        try {
            app(UserAccountStatusService::class)->transition(
                $target,
                $admin,
                User::ACCOUNT_STATUS_SUSPENDED,
                'Attempted suspension.',
            );
            $this->fail('Expected the audit failure to abort the status change.');
        } catch (RuntimeException $exception) {
            $this->assertSame('audit ledger unavailable', $exception->getMessage());
        } finally {
            $failAudit = false;
        }

        $fresh = $target->fresh();
        $this->assertSame(User::ACCOUNT_STATUS_ACTIVE, $fresh->account_status);
        $this->assertSame('kept-remember-token', $fresh->remember_token);
        $this->assertDatabaseHas('sessions', ['id' => 'kept-session-id']);
        $this->assertSame(0, UserAccountStatusHistory::query()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }
}
