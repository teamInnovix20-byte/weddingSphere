<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorApplication;
use App\Models\VendorInquiry;
use App\Models\VendorPackage;
use App\Models\VendorReview;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class VendorManagementProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_profile_presents_all_five_tabs_with_real_business_activity_application_links_and_history_without_sensitive_data(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00', 'UTC'));

        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Status Admin']);
        $coupleOne = User::factory()->create(['role' => 'couple', 'name' => 'PRIVATE_COUPLE_ONE']);
        $coupleTwo = User::factory()->create(['role' => 'couple', 'name' => 'PRIVATE_COUPLE_TWO']);
        $otherVendorAccount = User::factory()->create(['role' => 'vendor', 'name' => 'Other Vendor Account']);

        $vendor = User::factory()->unverified()->suspended()->create([
            'role' => 'vendor',
            'name' => 'Nimali Perera',
            'email' => 'nimali.vendor@example.lk',
            'phone' => '+94 77 111 2222',
            'password' => bcrypt('KNOWN_SECRET_PASSWORD_123'),
            'remember_token' => 'REMEMBER_TOKEN_SECRET_123',
            'profile_photo_path' => 'profile-photos/private-vendor.jpg',
            'notification_preferences' => ['channels' => ['secret-vendor-preference']],
            'security_settings' => ['two_factor_secret' => 'VENDOR_TWO_FACTOR_SECRET'],
            'created_at' => Carbon::parse('2026-01-10 09:00:00'),
        ]);

        $primary = Vendor::factory()->create([
            'user_id' => $vendor->getKey(),
            'business_name' => 'Lotus Heritage Studio',
            'slug' => 'lotus-heritage-studio',
            'category' => 'photography',
            'vendor_type' => 'portfolio',
            'location' => 'kandy',
            'island_wide' => true,
            'description' => 'Elegant poruwa photography for heritage weddings.',
            'starting_price' => 185000,
            'price_note' => 'Full-day coverage',
            'highlights' => ['Drone Coverage'],
            'specialties' => ['Poruwa'],
            'business_registration_no' => 'BR-REG-123',
            'verification_doc_path' => 'vendor-documents/PRIVATE_DOC_PATH_123.pdf',
            'contact_email' => 'studio@lotus.example',
            'contact_phone' => '+94 81 222 3333',
            'website_url' => 'https://www.lotus.example',
            'verification_status' => 'pending',
            'activation_status' => 'not_ready',
            'created_at' => Carbon::parse('2026-04-01 10:00:00'),
        ]);

        $secondary = Vendor::factory()->create([
            'user_id' => $vendor->getKey(),
            'business_name' => 'Lotus Gala Cinema',
            'slug' => 'lotus-gala-cinema',
            'category' => 'videography',
            'vendor_type' => 'portfolio',
            'location' => 'colombo',
            'verification_status' => 'approved',
            'activation_status' => 'active',
            'activated_at' => Carbon::parse('2026-05-01 10:00:00'),
            'created_at' => Carbon::parse('2026-04-02 10:00:00'),
        ]);

        $primaryApplication = VendorApplication::factory()->forVendor($primary)->create([
            'status' => 'documents_requested',
            'business_name' => 'Lotus Heritage Studio',
        ]);

        $unlinkedApplication = VendorApplication::factory()->create([
            'vendor_id' => null,
            'user_id' => $vendor->getKey(),
            'record_origin' => 'live',
            'demo_key' => null,
            'status' => 'pending',
            'business_name' => 'Future Lotus Concept',
        ]);

        $otherVendor = Vendor::factory()->create([
            'user_id' => $otherVendorAccount->getKey(),
            'business_name' => 'Unrelated Vendor Studio',
            'verification_status' => 'pending',
        ]);
        $otherApplication = VendorApplication::factory()->forVendor($otherVendor)->create([
            'status' => 'rejected',
            'business_name' => 'Unrelated Application',
        ]);

        foreach (['new', 'new', 'confirmed', 'declined'] as $index => $status) {
            VendorInquiry::create([
                'reference_code' => sprintf('WS-INQ-VM-%04d', $index + 1),
                'vendor_id' => $index % 2 === 0 ? $primary->getKey() : $secondary->getKey(),
                'user_id' => $coupleOne->getKey(),
                'couple_name' => 'PRIVATE_COUPLE_NAME',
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

        VendorInquiry::create([
            'reference_code' => 'WS-INQ-VM-OTHER',
            'vendor_id' => $otherVendor->getKey(),
            'user_id' => $coupleOne->getKey(),
            'couple_name' => 'PRIVATE_COUPLE_NAME',
            'email' => 'private.inquiry@example.lk',
            'phone' => '+94 70 000 0000',
            'message' => 'PRIVATE_INQUIRY_MESSAGE_123',
            'status' => 'new',
        ]);

        foreach ([
            [$primary, 5, true],
            [$primary, 4, false],
            [$secondary, 3, false],
        ] as $index => [$listing, $rating, $verified]) {
            VendorReview::create([
                'vendor_id' => $listing->getKey(),
                'user_id' => $coupleOne->getKey(),
                'couple_name' => 'PRIVATE_REVIEWER_NAME',
                'event_meta' => 'PRIVATE_REVIEW_EVENT_META',
                'title' => 'PRIVATE_REVIEW_TITLE_'.$index,
                'body' => 'PRIVATE_REVIEW_BODY_123',
                'rating' => $rating,
                'is_verified' => $verified,
            ]);
        }

        VendorReview::create([
            'vendor_id' => $otherVendor->getKey(),
            'couple_name' => 'Other Reviewer',
            'title' => 'Other Review',
            'body' => 'Other Review Body',
            'rating' => 1,
            'is_verified' => true,
        ]);

        foreach ([
            [$primary, 'Signature Poruwa Package', true],
            [$primary, 'Legacy Gala Package', false],
            [$secondary, 'Cinema Highlight Package', true],
        ] as $index => [$listing, $name, $active]) {
            VendorPackage::create([
                'vendor_id' => $listing->getKey(),
                'name' => $name,
                'price' => 150000,
                'short_summary' => 'Package summary '.$index,
                'pricing_unit' => 'per_event',
                'advance_amount' => 25000,
                'deliverables' => ['Deliverable '.$index],
                'is_active' => $active,
                'sort_order' => $index,
            ]);
        }

        $coupleOne->savedVendors()->attach([$primary->getKey(), $secondary->getKey()]);
        $coupleTwo->savedVendors()->attach($primary->getKey());

        $vendor->accountStatusHistories()->create([
            'previous_status' => User::ACCOUNT_STATUS_ACTIVE,
            'new_status' => User::ACCOUNT_STATUS_SUSPENDED,
            'changed_by' => $admin->getKey(),
            'reason' => 'Repeated policy violations.',
            'created_at' => Carbon::parse('2026-12-20 09:30:00'),
        ]);

        $logger = app(AuditLogger::class);
        $logger->record([
            'domain' => 'usr',
            'severity' => 'info',
            'action' => 'user.account_status.suspended',
            'title' => 'User Account Suspended',
            'summary' => 'Vendor account for Nimali Perera moved from Active to Suspended.',
            'subject_type' => 'user',
            'subject_id' => (string) $vendor->getKey(),
            'subject_label' => $vendor->name,
        ], $admin);
        $logger->record([
            'domain' => 'ven',
            'severity' => 'info',
            'action' => 'vendor_application.documents_requested',
            'title' => 'Vendor Application Documents Requested',
            'summary' => 'Verification documents were requested from Lotus Heritage Studio.',
            'subject_type' => 'vendor_application',
            'subject_id' => (string) $primaryApplication->getKey(),
            'subject_label' => 'Lotus Heritage Studio',
        ], $admin);
        $logger->record([
            'domain' => 'ven',
            'severity' => 'info',
            'action' => 'vendor_application.rejected',
            'title' => 'Unrelated Vendor Event',
            'subject_type' => 'vendor_application',
            'subject_id' => (string) $otherApplication->getKey(),
            'subject_label' => 'Unrelated Application',
        ], $admin);

        $overview = $this->actingAs($admin)->get(route('admin.vendors.show', $vendor->getKey()));

        $overview->assertOk()
            ->assertViewIs('admin.vendors.show')
            ->assertSee('Nimali Perera')
            ->assertSee('nimali.vendor@example.lk')
            ->assertSee('+94 77 111 2222')
            ->assertSee('Vendor #'.$vendor->getKey())
            ->assertSee('Lotus Heritage Studio')
            ->assertSee('Suspended')
            ->assertSee('Verified')
            ->assertSee('Back to Vendor Directory')
            ->assertSee('role="group" aria-label="Account Controls"', false)
            ->assertDontSee('>Account Controls</span>', false)
            ->assertSee('Reactivate Account')
            ->assertSee('Deactivate Account')
            ->assertSee('Account Overview')
            ->assertSee('Business Snapshot')
            ->assertSee('2 listings')
            ->assertSee('Vendor Application')
            ->assertSee('Documents Requested')
            ->assertSee('Open Vendor Application Review')
            ->assertSee('href="'.route('admin.vendor-applications.show', $primaryApplication->getKey()).'"', false)
            ->assertSee('Activity Snapshot')
            ->assertSee('Inquiries')
            ->assertSee('Reviews')
            ->assertSee('Packages')
            ->assertSee('Saved by Couples')
            ->assertDontSee('Unrelated Vendor Event')
            ->assertDontSee('Unrelated Application')
            ->assertDontSee('Unrelated Vendor Studio');

        $overview->assertViewHas('tab', 'overview');
        $overview->assertViewHas('vendorListings', fn ($listings): bool => $listings->count() === 2
            && $listings->first()->is($primary)
            && $listings->last()->is($secondary));
        $overview->assertViewHas('primaryVendor', fn ($listing): bool => $listing?->is($primary));
        $overview->assertViewHas('primaryApplication', fn ($application): bool => $application?->is($primaryApplication));
        $overview->assertViewHas('applications', fn ($applications): bool => $applications->count() === 2
            && $applications->contains(fn ($application): bool => $application->is($primaryApplication))
            && $applications->contains(fn ($application): bool => $application->is($unlinkedApplication)));
        $overview->assertViewHas('isPrimaryPublic', false);
        $overview->assertViewHas('activity', function (array $activity): bool {
            return $activity['listings_total'] === 2
                && $activity['listings_public'] === 1
                && $activity['inquiries_total'] === 4
                && $activity['inquiries_new'] === 2
                && $activity['inquiries_confirmed'] === 1
                && $activity['inquiries_declined'] === 1
                && $activity['reviews_total'] === 3
                && $activity['reviews_verified'] === 1
                && (float) $activity['reviews_average'] === 4.0
                && $activity['packages_total'] === 3
                && $activity['packages_active'] === 2
                && $activity['saved_count'] === 3;
        });

        $account = $this->actingAs($admin)->get(route('admin.vendors.show', ['user' => $vendor->getKey(), 'tab' => 'account']));
        $account->assertOk()
            ->assertViewHas('tab', 'account')
            ->assertSee('Account Information')
            ->assertSee('Read only')
            ->assertSee('Nimali Perera')
            ->assertSee('nimali.vendor@example.lk')
            ->assertSee('+94 77 111 2222')
            ->assertSee('Vendor')
            ->assertSee('Not verified')
            ->assertSee('Administrators cannot edit vendor account details here');

        $business = $this->actingAs($admin)->get(route('admin.vendors.show', ['user' => $vendor->getKey(), 'tab' => 'business']));
        $business->assertOk()
            ->assertViewHas('tab', 'business')
            ->assertSee('Business Information')
            ->assertSee('Lotus Heritage Studio')
            ->assertSee('Lotus Gala Cinema')
            ->assertSee('Elegant poruwa photography for heritage weddings.')
            ->assertSee('Photography')
            ->assertSee('Videography')
            ->assertSee('Portfolio-Based')
            ->assertSee('Kandy')
            ->assertSee('Islandwide')
            ->assertSee('BR-REG-123')
            ->assertSee('studio@lotus.example')
            ->assertSee('+94 81 222 3333')
            ->assertSee('https://www.lotus.example')
            ->assertSee('185,000.00')
            ->assertSee('Poruwa')
            ->assertSee('Drone Coverage')
            ->assertSee('Publicly visible')
            ->assertSee('Not publicly visible')
            ->assertSee('Documents Requested')
            ->assertSee('Future Lotus Concept')
            ->assertSee('Related Vendor Applications Without a Listing')
            ->assertSee('href="'.route('admin.vendor-applications.show', $unlinkedApplication->getKey()).'"', false);

        $activityTab = $this->actingAs($admin)->get(route('admin.vendors.show', ['user' => $vendor->getKey(), 'tab' => 'activity']));
        $activityTab->assertOk()
            ->assertViewHas('tab', 'activity')
            ->assertSee('Business Activity')
            ->assertSee('Real data only')
            ->assertSee('Listings & Public Visibility')
            ->assertSee('Inquiry Activity (not bookings)')
            ->assertSee('Total Inquiries')
            ->assertSee('New Inquiries')
            ->assertSee('Confirmed Inquiries')
            ->assertSee('Declined Inquiries')
            ->assertSee('Reviews & Price Packages')
            ->assertSee('Total Reviews')
            ->assertSee('Verified Reviews')
            ->assertSee('Average Rating')
            ->assertSee('4.00')
            ->assertSee('Price Packages')
            ->assertSee('Active Packages')
            ->assertSee('not confirmed bookings, contracts, payments or revenue')
            ->assertSee('Couple names, emails, phone numbers and private messages are not exposed here.')
            ->assertDontSee('Total Revenue')
            ->assertDontSee('Total Bookings');

        $history = $this->actingAs($admin)->get(route('admin.vendors.show', ['user' => $vendor->getKey(), 'tab' => 'history']));
        $history->assertOk()
            ->assertViewHas('tab', 'history')
            ->assertViewHas('statusHistory', fn ($rows): bool => $rows->count() === 1
                && $rows->first()->reason === 'Repeated policy violations.'
                && $rows->first()->changedBy?->is($admin) === true)
            ->assertViewHas('activityLogs', fn ($logs): bool => $logs->count() === 2)
            ->assertSee('Account Status History')
            ->assertSee('1 change recorded')
            ->assertSee('Repeated policy violations.')
            ->assertSee('Status Admin')
            ->assertSee('Relevant System Activity')
            ->assertSee('User Account Suspended')
            ->assertSee('Vendor Application Documents Requested')
            ->assertSee('Lotus Heritage Studio')
            ->assertDontSee('Unrelated Vendor Event')
            ->assertDontSee('Unrelated Application');

        $fallback = $this->actingAs($admin)->get(route('admin.vendors.show', ['user' => $vendor->getKey(), 'tab' => 'not-a-tab']));
        $fallback->assertOk()->assertViewHas('tab', 'overview');

        $forbidden = [
            'PRIVATE_DOC_PATH_123.pdf',
            'vendor-documents/',
            'KNOWN_SECRET_PASSWORD_123',
            (string) $vendor->password,
            'REMEMBER_TOKEN_SECRET_123',
            'profile-photos/private-vendor.jpg',
            'secret-vendor-preference',
            'VENDOR_TWO_FACTOR_SECRET',
            'PRIVATE_INQUIRY_MESSAGE_123',
            'PRIVATE_COUPLE_NAME',
            'PRIVATE_COUPLE_ONE',
            'PRIVATE_COUPLE_TWO',
            'private.inquiry@example.lk',
            '+94 70 000 0000',
            'PRIVATE_REVIEWER_NAME',
            'PRIVATE_REVIEW_TITLE_0',
            'PRIVATE_REVIEW_BODY_123',
            'PRIVATE_REVIEW_EVENT_META',
        ];

        foreach (['overview', 'account', 'business', 'activity', 'history'] as $tab) {
            $response = $this->actingAs($admin)
                ->get(route('admin.vendors.show', ['user' => $vendor->getKey(), 'tab' => $tab]))
                ->assertOk();

            foreach ($forbidden as $secret) {
                $response->assertDontSee($secret, false);
            }
        }
    }

    public function test_profile_shows_empty_states_for_vendor_without_listings_and_rejects_non_vendor_ids(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $couple = User::factory()->create(['role' => 'couple', 'name' => 'Couple Account']);
        $bareVendor = User::factory()->create(['role' => 'vendor', 'name' => 'Bare Vendor']);

        $response = $this->actingAs($admin)->get(route('admin.vendors.show', $bareVendor->getKey()));

        $response->assertOk()
            ->assertViewIs('admin.vendors.show')
            ->assertSee('Bare Vendor')
            ->assertSee('No business profile')
            ->assertSee('No business profile linked')
            ->assertSee('No Business Profile')
            ->assertSee('data-status="suspended"', false)
            ->assertSee('data-status="deactivated"', false)
            ->assertDontSee('data-status="active"', false);

        $response->assertViewHas('vendorListings', fn ($listings): bool => $listings->count() === 0);
        $response->assertViewHas('primaryVendor', null);
        $response->assertViewHas('primaryApplication', null);
        $response->assertViewHas('isPrimaryPublic', false);
        $response->assertViewHas('activity', fn (array $activity): bool => $activity === [
            'listings_total' => 0,
            'listings_public' => 0,
            'inquiries_total' => 0,
            'inquiries_new' => 0,
            'inquiries_confirmed' => 0,
            'inquiries_declined' => 0,
            'reviews_total' => 0,
            'reviews_verified' => 0,
            'reviews_average' => null,
            'packages_total' => 0,
            'packages_active' => 0,
            'saved_count' => 0,
        ]);

        $history = $this->actingAs($admin)->get(route('admin.vendors.show', ['user' => $bareVendor->getKey(), 'tab' => 'history']));
        $history->assertOk()
            ->assertSee('No status changes recorded')
            ->assertSee('No related activity recorded')
            ->assertViewHas('statusHistory', fn ($rows): bool => $rows->count() === 0)
            ->assertViewHas('activityLogs', fn ($logs): bool => $logs->count() === 0);

        $this->actingAs($admin)
            ->get(route('admin.vendors.show', ['user' => $bareVendor->getKey(), 'tab' => 'business']))
            ->assertOk()
            ->assertSee('No business profile linked');

        foreach ([$admin->getKey(), $couple->getKey(), 999999] as $id) {
            $this->actingAs($admin)
                ->get(route('admin.vendors.show', $id))
                ->assertNotFound();
        }

        $this->actingAs($admin)
            ->get('/admin/vendors/not-a-number')
            ->assertNotFound();
    }

    public function test_status_update_uses_shared_service_allows_valid_transitions_and_never_modifies_listings_or_applications(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Status Admin']);
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Wave Vendor']);
        $listing = Vendor::factory()->create([
            'user_id' => $vendor->getKey(),
            'business_name' => 'Wave Events Studio',
            'verification_status' => 'approved',
            'activation_status' => 'active',
            'activated_at' => Carbon::parse('2026-06-01 10:00:00'),
            'is_featured' => true,
        ]);
        $application = VendorApplication::factory()->forVendor($listing)->create([
            'status' => 'approved',
            'business_name' => 'Wave Events Studio',
        ]);

        $listingKeys = ['business_name', 'verification_status', 'activation_status', 'activated_at', 'is_featured', 'updated_at'];
        $applicationKeys = ['status', 'business_name', 'updated_at'];
        $snapshot = fn ($model, array $keys): array => collect($model->fresh()->getAttributes())->only($keys)->all();
        $listingBefore = $snapshot($listing, $listingKeys);
        $applicationBefore = $snapshot($application, $applicationKeys);

        $first = $this->actingAs($admin)->post(route('admin.vendors.status.update', $vendor->getKey()), [
            'status' => User::ACCOUNT_STATUS_SUSPENDED,
            'reason' => '  Verified policy issue.  ',
        ]);

        $first->assertRedirect(route('admin.vendors.show', $vendor->getKey()));
        $first->assertSessionHas('status', 'Wave Vendor is now Suspended.');
        $this->assertAuthenticatedAs($admin);

        $vendor->refresh();
        $this->assertSame(User::ACCOUNT_STATUS_SUSPENDED, $vendor->account_status);

        $history = $vendor->accountStatusHistories()->sole();
        $this->assertSame(User::ACCOUNT_STATUS_ACTIVE, $history->previous_status);
        $this->assertSame(User::ACCOUNT_STATUS_SUSPENDED, $history->new_status);
        $this->assertSame($admin->getKey(), $history->changed_by);
        $this->assertSame('Verified policy issue.', $history->reason);

        $log = AuditLog::query()
            ->where('subject_type', 'user')
            ->where('subject_id', (string) $vendor->getKey())
            ->where('action', 'user.account_status.suspended')
            ->sole();
        $this->assertSame($admin->getKey(), $log->actor_id);
        $this->assertSame($history->getKey(), $log->metadata['history_id']);

        $this->actingAs($admin)
            ->get(route('admin.vendors.show', ['user' => $vendor->getKey(), 'tab' => 'history']))
            ->assertOk()
            ->assertSee('Verified policy issue.')
            ->assertSee('Status Admin')
            ->assertSee('User Account Suspended')
            ->assertSee('data-status="active"', false)
            ->assertSee('data-status="deactivated"', false)
            ->assertDontSee('data-status="suspended"', false);

        $transitions = [
            [User::ACCOUNT_STATUS_ACTIVE, 'Appeal accepted.', User::ACCOUNT_STATUS_ACTIVE],
            [User::ACCOUNT_STATUS_SUSPENDED, 'Repeat policy issue.', User::ACCOUNT_STATUS_SUSPENDED],
            [User::ACCOUNT_STATUS_DEACTIVATED, 'Business closed voluntarily.', User::ACCOUNT_STATUS_DEACTIVATED],
            [User::ACCOUNT_STATUS_ACTIVE, 'Vendor requested reopening.', User::ACCOUNT_STATUS_ACTIVE],
        ];

        foreach ($transitions as [$target, $reason, $expectedStatus]) {
            $this->actingAs($admin)->post(route('admin.vendors.status.update', $vendor->getKey()), [
                'status' => $target,
                'reason' => $reason,
            ])->assertRedirect(route('admin.vendors.show', $vendor->getKey()));

            $this->assertSame($expectedStatus, $vendor->fresh()->account_status);

            if ($target === User::ACCOUNT_STATUS_DEACTIVATED) {
                $this->actingAs($admin)
                    ->get(route('admin.vendors.show', $vendor->getKey()))
                    ->assertOk()
                    ->assertSee('data-status="active"', false)
                    ->assertDontSee('data-status="suspended"', false)
                    ->assertDontSee('data-status="deactivated"', false);
            }
        }

        $this->assertSame([
            [User::ACCOUNT_STATUS_ACTIVE, User::ACCOUNT_STATUS_SUSPENDED],
            [User::ACCOUNT_STATUS_SUSPENDED, User::ACCOUNT_STATUS_ACTIVE],
            [User::ACCOUNT_STATUS_ACTIVE, User::ACCOUNT_STATUS_SUSPENDED],
            [User::ACCOUNT_STATUS_SUSPENDED, User::ACCOUNT_STATUS_DEACTIVATED],
            [User::ACCOUNT_STATUS_DEACTIVATED, User::ACCOUNT_STATUS_ACTIVE],
        ], $vendor->accountStatusHistories()
            ->orderBy('id')
            ->get()
            ->map(fn ($entry): array => [$entry->previous_status, $entry->new_status])
            ->all());

        $this->assertSame(5, $vendor->accountStatusHistories()->count());
        $this->assertSame(
            5,
            AuditLog::query()
                ->where('subject_type', 'user')
                ->where('subject_id', (string) $vendor->getKey())
                ->count(),
        );

        $this->assertSame($listingBefore, $snapshot($listing, $listingKeys));
        $this->assertSame($applicationBefore, $snapshot($application, $applicationKeys));
        $this->assertSame('approved', $application->fresh()->status);

        $this->actingAs($admin)
            ->get(route('admin.vendors.show', $vendor->getKey()))
            ->assertOk()
            ->assertSee('data-status="suspended"', false)
            ->assertSee('data-status="deactivated"', false)
            ->assertDontSee('data-status="active"', false);

        $couple = User::factory()->create(['role' => 'couple', 'name' => 'Couple Target']);

        foreach ([$admin->getKey(), $couple->getKey(), 999999] as $id) {
            $this->actingAs($admin)->post(route('admin.vendors.status.update', $id), [
                'status' => User::ACCOUNT_STATUS_SUSPENDED,
                'reason' => 'Should never be accepted.',
            ])->assertNotFound();
        }

        $this->assertSame(User::ACCOUNT_STATUS_ACTIVE, $admin->fresh()->account_status);
        $this->assertSame(User::ACCOUNT_STATUS_ACTIVE, $couple->fresh()->account_status);
        $this->assertSame(0, $couple->accountStatusHistories()->count());
        $this->assertSame(
            5,
            AuditLog::query()
                ->where('subject_type', 'user')
                ->where('subject_id', (string) $vendor->getKey())
                ->count(),
        );
    }

    public function test_status_update_requires_reason_and_valid_transition(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $activeVendor = User::factory()->create(['role' => 'vendor']);
        $suspendedVendor = User::factory()->suspended()->create(['role' => 'vendor']);
        $deactivatedVendor = User::factory()->deactivated()->create(['role' => 'vendor']);

        foreach ([
            ['status' => User::ACCOUNT_STATUS_SUSPENDED, 'reason' => ''],
            ['status' => User::ACCOUNT_STATUS_SUSPENDED, 'reason' => '     '],
            ['status' => User::ACCOUNT_STATUS_SUSPENDED, 'reason' => str_repeat('a', 1001)],
        ] as $payload) {
            $this->actingAs($admin)
                ->from(route('admin.vendors.show', $activeVendor->getKey()))
                ->post(route('admin.vendors.status.update', $activeVendor->getKey()), $payload)
                ->assertRedirect(route('admin.vendors.show', $activeVendor->getKey()))
                ->assertSessionHasErrors('reason');
        }

        foreach ([
            ['status' => $activeVendor->account_status, 'reason' => 'No change.'],
            ['status' => 'archived', 'reason' => 'Invalid status.'],
            ['reason' => 'Missing status.'],
        ] as $payload) {
            $this->actingAs($admin)
                ->from(route('admin.vendors.show', $activeVendor->getKey()))
                ->post(route('admin.vendors.status.update', $activeVendor->getKey()), $payload)
                ->assertRedirect(route('admin.vendors.show', $activeVendor->getKey()))
                ->assertSessionHasErrors('status');
        }

        foreach ([
            [$suspendedVendor, User::ACCOUNT_STATUS_SUSPENDED],
            [$deactivatedVendor, User::ACCOUNT_STATUS_SUSPENDED],
        ] as [$target, $invalidStatus]) {
            $this->actingAs($admin)
                ->from(route('admin.vendors.show', $target->getKey()))
                ->post(route('admin.vendors.status.update', $target->getKey()), [
                    'status' => $invalidStatus,
                    'reason' => 'This transition is not allowed.',
                ])
                ->assertRedirect(route('admin.vendors.show', $target->getKey()))
                ->assertSessionHasErrors('status');
        }

        $this->assertSame(User::ACCOUNT_STATUS_ACTIVE, $activeVendor->fresh()->account_status);
        $this->assertSame(User::ACCOUNT_STATUS_SUSPENDED, $suspendedVendor->fresh()->account_status);
        $this->assertSame(User::ACCOUNT_STATUS_DEACTIVATED, $deactivatedVendor->fresh()->account_status);

        foreach ([$activeVendor, $suspendedVendor, $deactivatedVendor] as $target) {
            $this->assertSame(0, $target->accountStatusHistories()->count());
        }

        $this->assertSame(0, AuditLog::query()->count());
    }
}
