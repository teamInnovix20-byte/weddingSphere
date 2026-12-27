<?php

namespace Tests\Feature\Admin;

use App\Models\AccountActivity;
use App\Models\AccountActivityLog;
use App\Models\AuditLog;
use App\Models\Guest;
use App\Models\GuestParty;
use App\Models\GuestTable;
use App\Models\InvitationDesign;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Models\Wedding;
use App\Models\WeddingMember;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CoupleManagementProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_profile_summarises_multi_wedding_details_vendor_activity_and_history_without_sensitive_data(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00', 'UTC'));

        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Profile Admin']);
        $couple = User::factory()->unverified()->suspended()->create([
            'role' => 'couple',
            'name' => 'Amaya Perera',
            'email' => 'amaya@example.lk',
            'phone' => '+94 77 111 2222',
            'password' => bcrypt('KNOWN_SECRET_PASSWORD_123'),
            'remember_token' => 'REMEMBER_TOKEN_SECRET_123',
            'profile_photo_path' => 'profile-photos/private-couple.jpg',
            'notification_preferences' => ['channels' => ['secret-preference-value']],
            'security_settings' => ['two_factor_secret' => 'SECRET_TWO_FACTOR_VALUE'],
        ]);

        AccountActivityLog::create([
            'user_id' => $couple->getKey(),
            'email' => $couple->email,
            'event' => 'login.success',
            'title' => 'Signed in',
            'device' => 'PRIVATE_ACTIVITY_DEVICE',
            'ip_address' => '203.0.113.55',
            'status' => 'Success',
            'tone' => 'green',
            'occurred_at' => now(),
        ]);

        $latestWedding = Wedding::factory()->create([
            'user_id' => $couple->getKey(),
            'title' => 'Amaya & Kavinda Poruwa',
            'bride_name' => 'Amaya',
            'groom_name' => 'Kavinda',
            'wedding_date' => '2027-02-10',
            'nekath_time' => '09:24 AM',
            'ceremony_type' => 'poruwa',
            'venue_name' => 'Heritage Pavilion',
            'location' => 'kandy',
            'guest_count_target' => 280,
            'total_budget' => 9876543,
            'status' => 'active',
            'notes' => 'PRIVATE_WEDDING_NOTE_123',
        ]);

        $olderWedding = Wedding::factory()->create([
            'user_id' => $couple->getKey(),
            'title' => 'Amaya & Kavinda Gala',
            'wedding_date' => '2026-12-01',
            'ceremony_type' => 'western',
            'venue_name' => 'Colombo Grand Ballroom',
            'location' => 'colombo',
            'status' => 'planning',
        ]);

        InvitationDesign::create([
            'wedding_id' => $latestWedding->getKey(),
            'status' => InvitationDesign::STATUS_PUBLISHED,
            'preset_key' => 'kandyan',
            'schema' => ['theme' => ['name' => 'PRIVATE_INVITATION_SCHEMA']],
            'published_at' => Carbon::parse('2027-01-05 10:00:00'),
        ]);

        InvitationDesign::create([
            'wedding_id' => $olderWedding->getKey(),
            'status' => InvitationDesign::STATUS_DRAFT,
            'preset_key' => 'ivory',
            'schema' => ['theme' => ['name' => 'PRIVATE_INVITATION_SCHEMA']],
        ]);

        $latestPartyOne = GuestParty::factory()->create([
            'wedding_id' => $latestWedding->getKey(),
            'display_name' => 'PRIVATE_HOUSEHOLD_NAME',
            'invitation_token' => 'TOKEN_SECRET_123456',
        ]);
        $latestPartyTwo = GuestParty::factory()->create([
            'wedding_id' => $latestWedding->getKey(),
            'display_name' => 'Second Household',
            'invitation_token' => 'TOKEN_SECRET_SECOND',
        ]);

        Guest::factory()->create([
            'wedding_id' => $latestWedding->getKey(),
            'guest_party_id' => $latestPartyOne->getKey(),
            'name' => 'PRIVATE_GUEST_NAME_123',
            'rsvp_status' => 'attending',
            'dietary_notes' => 'PRIVATE_DIETARY_NOTE',
            'wishes' => 'PRIVATE_WISH',
        ]);
        Guest::factory()->create([
            'wedding_id' => $latestWedding->getKey(),
            'guest_party_id' => $latestPartyOne->getKey(),
            'name' => 'Second Private Guest',
            'rsvp_status' => 'declined',
        ]);
        Guest::factory()->create([
            'wedding_id' => $latestWedding->getKey(),
            'guest_party_id' => $latestPartyTwo->getKey(),
            'name' => 'Third Private Guest',
            'rsvp_status' => 'pending',
        ]);

        GuestTable::factory()->create([
            'wedding_id' => $latestWedding->getKey(),
            'number' => 1,
            'name' => 'Table One',
        ]);
        GuestTable::factory()->create([
            'wedding_id' => $latestWedding->getKey(),
            'number' => 2,
            'name' => 'Table Two',
        ]);

        $olderParty = GuestParty::factory()->create([
            'wedding_id' => $olderWedding->getKey(),
            'invitation_token' => 'TOKEN_SECRET_OLDER',
        ]);
        Guest::factory()->create([
            'wedding_id' => $olderWedding->getKey(),
            'guest_party_id' => $olderParty->getKey(),
            'name' => 'Older Private Guest',
            'rsvp_status' => 'attending',
        ]);
        GuestTable::factory()->create([
            'wedding_id' => $olderWedding->getKey(),
            'number' => 3,
            'name' => 'Older Table',
        ]);

        $savedVendorA = Vendor::factory()->create(['business_name' => 'Saved Studio A']);
        $savedVendorB = Vendor::factory()->create(['business_name' => 'Saved Studio B']);
        $couple->savedVendors()->attach([$savedVendorA->getKey(), $savedVendorB->getKey()]);

        foreach (['new', 'confirmed', 'new', 'declined'] as $index => $status) {
            VendorInquiry::create([
                'reference_code' => sprintf('WS-INQ-TEST-%04d', $index + 1),
                'vendor_id' => $index % 2 === 0 ? $savedVendorA->getKey() : $savedVendorB->getKey(),
                'user_id' => $couple->getKey(),
                'couple_name' => $couple->name,
                'email' => 'private.inquiry@example.lk',
                'phone' => '+94 70 000 0000',
                'wedding_date' => '2027-02-10',
                'package_tier' => 'gold',
                'package_name' => 'Gold Package',
                'package_price' => 987654,
                'deposit_amount' => 12345,
                'message' => 'PRIVATE_INQUIRY_MESSAGE_123',
                'status' => $status,
            ]);
        }

        $couple->accountStatusHistories()->create([
            'previous_status' => User::ACCOUNT_STATUS_ACTIVE,
            'new_status' => User::ACCOUNT_STATUS_SUSPENDED,
            'changed_by' => $admin->getKey(),
            'reason' => 'Payment verification pending.',
            'created_at' => Carbon::parse('2026-12-20 09:30:00'),
        ]);

        $logger = app(AuditLogger::class);
        $logger->record([
            'domain' => 'usr',
            'severity' => 'info',
            'action' => 'user.account_status.suspended',
            'title' => 'User Account Suspended',
            'summary' => 'Couple account for Amaya Perera moved from Active to Suspended.',
            'subject_type' => 'user',
            'subject_id' => (string) $couple->getKey(),
            'subject_label' => $couple->name,
        ], $admin);
        $logger->record([
            'domain' => 'usr',
            'severity' => 'info',
            'action' => 'user.unrelated.event',
            'title' => 'Unrelated Account Event',
            'subject_type' => 'user',
            'subject_id' => '999999',
            'subject_label' => 'Someone Else',
        ], $admin);

        $response = $this->actingAs($admin)->get(route('admin.couples.show', $couple->getKey()));

        $response->assertOk()
            ->assertViewIs('admin.couples.show')
            ->assertSee('Amaya Perera')
            ->assertSee('amaya@example.lk')
            ->assertSee('+94 77 111 2222')
            ->assertSee('Couple')
            ->assertSee('Suspended')
            ->assertSee('Unverified')
            ->assertSee('Account Overview')
            ->assertSee('Linked Wedding Information')
            ->assertSee('2 wedding profiles')
            ->assertSee('Amaya & Kavinda Poruwa')
            ->assertSee('Heritage Pavilion')
            ->assertSee('Traditional Poruwa Ceremony')
            ->assertSee('Kandy')
            ->assertSee('Amaya & Kavinda Gala')
            ->assertSee('Western Ceremony & Gala')
            ->assertSee('Invitation: Published')
            ->assertSee('Invitation: Draft only')
            ->assertSee('Not published yet')
            ->assertSee('Guests Invited')
            ->assertSee('Households')
            ->assertSee('Seating Tables')
            ->assertSee('Vendor Activity Summary')
            ->assertSee('Saved Vendors')
            ->assertSee('Total Inquiries')
            ->assertSee('New Inquiries')
            ->assertSee('Confirmed Inquiries')
            ->assertSee('Declined Inquiries')
            ->assertSee('Account Status History')
            ->assertSee('Payment verification pending.')
            ->assertSee('Relevant System Activity')
            ->assertSee('User Account Suspended')
            ->assertSee('Profile Admin')
            ->assertDontSee('Unrelated Account Event')
            ->assertDontSee('PRIVATE_GUEST_NAME_123')
            ->assertDontSee('PRIVATE_HOUSEHOLD_NAME')
            ->assertDontSee('PRIVATE_DIETARY_NOTE')
            ->assertDontSee('PRIVATE_WISH')
            ->assertDontSee('TOKEN_SECRET_123456')
            ->assertDontSee('PRIVATE_WEDDING_NOTE_123')
            ->assertDontSee('PRIVATE_INVITATION_SCHEMA')
            ->assertDontSee('PRIVATE_INQUIRY_MESSAGE_123')
            ->assertDontSee('private.inquiry@example.lk')
            ->assertDontSee('Saved Studio A')
            ->assertDontSee('Total Budget')
            ->assertDontSee('9,876,543')
            ->assertDontSee('9876543')
            ->assertDontSee('203.0.113.55')
            ->assertDontSee('PRIVATE_ACTIVITY_DEVICE')
            ->assertDontSee('KNOWN_SECRET_PASSWORD_123')
            ->assertDontSee((string) $couple->password)
            ->assertDontSee('REMEMBER_TOKEN_SECRET_123')
            ->assertDontSee('profile-photos/private-couple.jpg')
            ->assertDontSee('secret-preference-value')
            ->assertDontSee('SECRET_TWO_FACTOR_VALUE');

        $response->assertViewHas('weddings', function ($weddings) use ($latestWedding, $olderWedding): bool {
            if ($weddings->count() !== 2) {
                return false;
            }

            [$first, $second] = $weddings->all();

            return $first->is($latestWedding)
                && $second->is($olderWedding)
                && (int) $first->guests_count === 3
                && (int) $first->attending_guests_count === 1
                && (int) $first->declined_guests_count === 1
                && (int) $first->pending_guests_count === 1
                && (int) $first->guest_parties_count === 2
                && (int) $first->guest_tables_count === 2
                && (int) $second->guests_count === 1
                && (int) $second->attending_guests_count === 1
                && (int) $second->declined_guests_count === 0
                && (int) $second->pending_guests_count === 0
                && (int) $second->guest_parties_count === 1
                && (int) $second->guest_tables_count === 1;
        });
        $response->assertViewHas('savedVendorsCount', 2);
        $response->assertViewHas('inquiryCounts', [
            'total' => 4,
            'new' => 2,
            'confirmed' => 1,
            'declined' => 1,
        ]);
        $response->assertViewHas('statusHistory', fn ($history): bool => $history->count() === 1);
        $response->assertViewHas('activityLogs', fn ($logs): bool => $logs->count() === 1);
    }

    public function test_profile_never_exposes_merged_security_activity_or_wedding_member_details(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $couple = User::factory()->create([
            'role' => 'couple',
            'name' => 'Privacy Couple',
            'email' => 'privacy.couple@example.lk',
            'phone' => '+94 77 222 3333',
        ]);
        $wedding = Wedding::factory()->create([
            'user_id' => $couple->getKey(),
            'title' => 'Privacy Wedding Profile',
        ]);

        $couple->securitySetting()->create([
            'two_factor_secret' => 'PROFILE_TOTP_SECRET_VALUE_123',
            'two_factor_confirmed_at' => now(),
            'recovery_codes' => ['PROFILE_RECOVERY_CODE_HASH_A', 'PROFILE_RECOVERY_CODE_HASH_B'],
            'idle_timeout_minutes' => 15,
        ]);

        $couple->accountActivities()->create([
            'email' => $couple->email,
            'event' => AccountActivity::EVENT_LOGIN_SUCCESS,
            'status' => AccountActivity::STATUS_SUCCESS,
            'ip_address' => '198.51.100.42',
            'user_agent' => 'PRIVATE_PROFILE_USER_AGENT_123',
            'device_label' => 'PRIVATE_PROFILE_DEVICE_123',
            'meta' => ['detail' => 'PRIVATE_PROFILE_ACTIVITY_META_123'],
        ]);

        $wedding->members()->create([
            'role' => WeddingMember::ROLE_BRIDE,
            'full_name' => 'Privacy Bride',
            'nic_number' => 'PROFILE_NIC_199012345678',
            'address' => 'PRIVATE_PROFILE_ADDRESS_42',
            'dietary_preferences' => ['PRIVATE_PROFILE_DIETARY_REQUIREMENT'],
            'payment_authority' => WeddingMember::AUTHORITY_JOINT,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.couples.show', $couple->getKey()));

        $response->assertOk()
            ->assertSee('Privacy Couple')
            ->assertDontSee('PROFILE_TOTP_SECRET_VALUE_123')
            ->assertDontSee('PROFILE_RECOVERY_CODE_HASH_A')
            ->assertDontSee('PROFILE_RECOVERY_CODE_HASH_B')
            ->assertDontSee('198.51.100.42')
            ->assertDontSee('PRIVATE_PROFILE_USER_AGENT_123')
            ->assertDontSee('PRIVATE_PROFILE_DEVICE_123')
            ->assertDontSee('PRIVATE_PROFILE_ACTIVITY_META_123')
            ->assertDontSee('PROFILE_NIC_199012345678')
            ->assertDontSee('PRIVATE_PROFILE_ADDRESS_42')
            ->assertDontSee('PRIVATE_PROFILE_DIETARY_REQUIREMENT')
            ->assertDontSee('Joint Approver');
    }

    public function test_profile_shows_empty_states_and_non_couple_ids_are_not_found(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $bareCouple = User::factory()->create(['role' => 'couple', 'name' => 'Bare Couple']);
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Vendor Account']);

        $response = $this->actingAs($admin)->get(route('admin.couples.show', $bareCouple->getKey()));

        $response->assertOk()
            ->assertViewIs('admin.couples.show')
            ->assertSee('Bare Couple')
            ->assertSee('No wedding profile linked')
            ->assertSee('No status changes recorded')
            ->assertSee('No related activity recorded')
            ->assertSee('Suspend Account')
            ->assertSee('Deactivate Account');

        $response->assertViewHas('weddings', fn ($weddings): bool => $weddings->count() === 0);
        $response->assertViewHas('savedVendorsCount', 0);
        $response->assertViewHas('inquiryCounts', [
            'total' => 0,
            'new' => 0,
            'confirmed' => 0,
            'declined' => 0,
        ]);
        $response->assertViewHas('statusHistory', fn ($history): bool => $history->count() === 0);
        $response->assertViewHas('activityLogs', fn ($logs): bool => $logs->count() === 0);

        foreach ([$admin->getKey(), $vendor->getKey(), 999999] as $id) {
            $this->actingAs($admin)
                ->get(route('admin.couples.show', $id))
                ->assertNotFound();
        }

        $this->actingAs($admin)
            ->get('/admin/couples/not-a-number')
            ->assertNotFound();
    }

    public function test_status_update_uses_shared_service_records_history_and_audit_and_rejects_non_couples(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Status Admin']);
        $couple = User::factory()->create(['role' => 'couple', 'name' => 'Anne & John']);
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Vendor Target']);

        $response = $this->actingAs($admin)->post(route('admin.couples.status.update', $couple->getKey()), [
            'status' => User::ACCOUNT_STATUS_SUSPENDED,
            'reason' => '  Verified policy issue.  ',
        ]);

        $response->assertRedirect(route('admin.couples.show', $couple->getKey()));
        $response->assertSessionHas('status', 'Anne & John is now Suspended.');
        $this->assertAuthenticatedAs($admin);

        $couple->refresh();
        $this->assertSame(User::ACCOUNT_STATUS_SUSPENDED, $couple->account_status);

        $history = $couple->accountStatusHistories()->sole();
        $this->assertSame(User::ACCOUNT_STATUS_ACTIVE, $history->previous_status);
        $this->assertSame(User::ACCOUNT_STATUS_SUSPENDED, $history->new_status);
        $this->assertSame($admin->getKey(), $history->changed_by);
        $this->assertSame('Verified policy issue.', $history->reason);

        $log = AuditLog::query()
            ->where('subject_type', 'user')
            ->where('subject_id', (string) $couple->getKey())
            ->where('action', 'user.account_status.suspended')
            ->sole();
        $this->assertSame($admin->getKey(), $log->actor_id);
        $this->assertSame($history->getKey(), $log->metadata['history_id']);

        $this->actingAs($admin)
            ->get(route('admin.couples.show', $couple->getKey()))
            ->assertOk()
            ->assertSee('Verified policy issue.')
            ->assertSee('Reactivate Account')
            ->assertSee('Deactivate Account')
            ->assertSee('Status Admin')
            ->assertSee('User Account Suspended');

        $this->actingAs($admin)->post(route('admin.couples.status.update', $couple->getKey()), [
            'status' => User::ACCOUNT_STATUS_ACTIVE,
            'reason' => 'Appeal accepted.',
        ])->assertRedirect(route('admin.couples.show', $couple->getKey()));

        $this->assertSame(User::ACCOUNT_STATUS_ACTIVE, $couple->fresh()->account_status);
        $this->assertSame(2, $couple->accountStatusHistories()->count());
        $this->assertSame(
            2,
            AuditLog::query()
                ->where('subject_type', 'user')
                ->where('subject_id', (string) $couple->getKey())
                ->count(),
        );

        $adminBefore = $admin->fresh()->only(['account_status', 'remember_token']);

        foreach ([$admin->getKey(), $vendor->getKey(), 999999] as $id) {
            $this->actingAs($admin)->post(route('admin.couples.status.update', $id), [
                'status' => User::ACCOUNT_STATUS_SUSPENDED,
                'reason' => 'Should never be accepted.',
            ])->assertNotFound();
        }

        $this->assertSame($adminBefore, $admin->fresh()->only(['account_status', 'remember_token']));
        $this->assertSame(User::ACCOUNT_STATUS_ACTIVE, $vendor->fresh()->account_status);
        $this->assertSame(0, $vendor->accountStatusHistories()->count());
        $this->assertSame(2, AuditLog::query()->count());
    }

    public function test_status_update_requires_reason_and_valid_transition(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $couple = User::factory()->create(['role' => 'couple']);

        foreach ([
            ['status' => User::ACCOUNT_STATUS_SUSPENDED, 'reason' => ''],
            ['status' => User::ACCOUNT_STATUS_SUSPENDED, 'reason' => '     '],
            ['status' => User::ACCOUNT_STATUS_SUSPENDED, 'reason' => str_repeat('a', 1001)],
        ] as $payload) {
            $this->actingAs($admin)
                ->from(route('admin.couples.show', $couple->getKey()))
                ->post(route('admin.couples.status.update', $couple->getKey()), $payload)
                ->assertRedirect(route('admin.couples.show', $couple->getKey()))
                ->assertSessionHasErrors('reason');
        }

        foreach ([
            ['status' => 'archived', 'reason' => 'Invalid status.'],
            ['status' => User::ACCOUNT_STATUS_ACTIVE, 'reason' => 'No change.'],
        ] as $payload) {
            $this->actingAs($admin)
                ->from(route('admin.couples.show', $couple->getKey()))
                ->post(route('admin.couples.status.update', $couple->getKey()), $payload)
                ->assertRedirect(route('admin.couples.show', $couple->getKey()))
                ->assertSessionHasErrors('status');
        }

        $this->assertSame(User::ACCOUNT_STATUS_ACTIVE, $couple->fresh()->account_status);
        $this->assertSame(0, $couple->accountStatusHistories()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }
}
