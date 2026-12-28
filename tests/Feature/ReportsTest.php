<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BudgetCategory;
use App\Models\BudgetExpense;
use App\Models\Guest;
use App\Models\GuestParty;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorCompare;
use App\Models\VendorSearch;
use App\Models\VendorView;
use App\Models\Wedding;
use App\Models\WeddingTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private function approvedVendor(array $overrides = []): Vendor
    {
        $name = $overrides['business_name'] ?? ('Vendor '.Str::random(6));

        return Vendor::factory()->create(array_merge([
            'business_name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'verification_status' => 'approved',
            'activation_status' => 'active',
            'rating' => 4.8,
            'reviews_count' => 12,
            'starting_price' => 250000,
        ], $overrides));
    }

    private function coupleWithWedding(array $weddingOverrides = []): array
    {
        $user = User::factory()->create([
            'name' => 'Ama & Nimal',
            'role' => 'couple',
        ]);

        $wedding = Wedding::create(array_merge([
            'user_id' => $user->id,
            'title' => 'Ama & Nimal Poruwa Celebration',
            'bride_name' => 'Ama Fernando',
            'groom_name' => 'Nimal Perera',
            'wedding_date' => now()->addMonths(3)->toDateString(),
            'nekath_time' => '09:42 AM',
            'ceremony_type' => 'poruwa',
            'venue_name' => 'Amalfi Garden Hall',
            'location' => 'Colombo',
            'theme' => 'Kandyan heritage',
            'total_budget' => 1000000,
            'currency' => 'LKR',
            'status' => 'active',
        ], $weddingOverrides));

        return [$user, $wedding];
    }

    private function makeBooking(User $user, Wedding $wedding, Vendor $vendor, array $overrides = []): Booking
    {
        $reference = $overrides['reference_code'] ?? ('WS-BKG-'.Str::upper(Str::random(6)));

        return Booking::create(array_merge([
            'reference_code' => $reference,
            'user_id' => $user->id,
            'wedding_id' => $wedding->id,
            'vendor_id' => $vendor->id,
            'vendor_name_snapshot' => $vendor->business_name,
            'vendor_category_snapshot' => $vendor->category,
            'package_name_snapshot' => 'Signature Package',
            'package_price_snapshot' => 300000,
            'event_date' => $wedding->wedding_date,
            'event_name' => 'Wedding Day',
            'venue_name' => 'Amalfi Garden Hall',
            'customer_name' => 'Ama Fernando',
            'customer_email' => $user->email,
            'customer_phone' => '+94 77 123 4567',
            'addons_total' => 0,
            'total_amount' => 300000,
            'deposit_amount' => 100000,
            'balance_amount' => 200000,
            'currency' => 'LKR',
            'status' => Booking::STATUS_CONFIRMED,
            'payment_status' => Booking::PAYMENT_DEPOSIT_PAID,
        ], $overrides));
    }

    public function test_guests_are_redirected_from_all_report_pages_and_export(): void
    {
        foreach ([
            route('workspace.reports.index'),
            route('workspace.reports.wedding-summary'),
            route('workspace.reports.bookings'),
            route('workspace.reports.budget'),
            route('workspace.reports.vendors'),
            route('workspace.reports.venues'),
            route('workspace.reports.guests'),
            route('workspace.reports.export', 'budget'),
        ] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_report_pages_load_with_honest_empty_states_and_no_sample_data(): void
    {
        $user = User::factory()->create(['name' => 'Empty Couple', 'role' => 'couple']);

        $this->actingAs($user)->get(route('workspace.reports.index'))
            ->assertOk()
            ->assertSee('No wedding yet')
            ->assertDontSee('Claire')
            ->assertDontSee('EVT-4912');

        $this->actingAs($user)->get(route('workspace.reports.bookings'))
            ->assertOk()
            ->assertSee('No booking requests yet');

        $this->actingAs($user)->get(route('workspace.reports.budget'))
            ->assertOk()
            ->assertSee('No budget categories yet');

        $this->actingAs($user)->get(route('workspace.reports.wedding-summary'))
            ->assertOk()
            ->assertSee('No weddings yet');

        $this->actingAs($user)->get(route('workspace.reports.vendors'))
            ->assertOk()
            ->assertSee('Not tracked');

        $this->actingAs($user)->get(route('workspace.reports.venues'))
            ->assertOk()
            ->assertSee('No venues viewed or shortlisted yet');

        $this->actingAs($user)->get(route('workspace.reports.guests'))
            ->assertOk()
            ->assertSee('No RSVP replies recorded yet');
    }

    public function test_overview_and_budget_use_real_wedding_money(): void
    {
        [$user, $wedding] = $this->coupleWithWedding();

        $category = BudgetCategory::create([
            'wedding_id' => $wedding->id,
            'name' => 'Real Venue Category',
            'slug' => 'real-venue',
            'allocated_amount' => 400000,
        ]);

        BudgetExpense::create([
            'wedding_id' => $wedding->id,
            'budget_category_id' => $category->id,
            'description' => 'Real paid deposit',
            'amount' => 100000,
            'status' => BudgetExpense::STATUS_PAID,
            'paid_at' => now()->subMonth(),
        ]);
        BudgetExpense::create([
            'wedding_id' => $wedding->id,
            'budget_category_id' => $category->id,
            'description' => 'Real escrow hold',
            'amount' => 50000,
            'status' => BudgetExpense::STATUS_ESCROW,
            'due_date' => now()->addWeek()->toDateString(),
        ]);
        BudgetExpense::create([
            'wedding_id' => $wedding->id,
            'budget_category_id' => $category->id,
            'description' => '=2+5 formula expense',
            'amount' => 200000,
            'status' => BudgetExpense::STATUS_PENDING,
            'due_date' => now()->addMonth()->toDateString(),
        ]);

        $this->actingAs($user)->get(route('workspace.reports.index'))
            ->assertOk()
            ->assertSee('Ama Fernando &amp; Nimal Perera', false)
            ->assertSee('Real Venue Category')
            ->assertSee('350,000')
            ->assertSee('100,000')
            ->assertSee('50,000')
            ->assertSee('LKR 50,000 under');

        $this->actingAs($user)->get(route('workspace.reports.budget'))
            ->assertOk()
            ->assertSee('Real paid deposit')
            ->assertSee('Real escrow hold');

        // CSV export: owned rows only, formula cells neutralised.
        $other = User::factory()->create(['role' => 'couple']);
        $otherWedding = Wedding::create([
            'user_id' => $other->id,
            'title' => 'Other Secret Wedding',
            'total_budget' => 500000,
            'currency' => 'LKR',
            'status' => 'active',
        ]);
        BudgetCategory::create([
            'wedding_id' => $otherWedding->id,
            'name' => 'OtherSecretCategory',
            'slug' => 'other-secret',
            'allocated_amount' => 100000,
        ]);

        $export = $this->actingAs($user)->get(route('workspace.reports.export', 'budget'));
        $export->assertOk();
        $csv = $export->streamedContent();
        $this->assertStringContainsString('Real Venue Category', $csv);
        $this->assertStringContainsString("'=2+5 formula expense", $csv);
        $this->assertStringNotContainsString('OtherSecretCategory', $csv);

        $this->actingAs($user)->get('/workspace/reports/unknown/export')->assertNotFound();
    }

    public function test_bookings_report_and_vendor_performance_use_real_bookings(): void
    {
        [$user, $wedding] = $this->coupleWithWedding();
        $photoVendor = $this->approvedVendor(['business_name' => 'Real Moments Studio']);
        $venueVendor = $this->approvedVendor(['business_name' => 'Real Waiting Venue']);

        $confirmed = $this->makeBooking($user, $wedding, $photoVendor);
        $confirmed->forceFill([
            'created_at' => now()->subHours(3),
            'responded_at' => now(),
        ])->save();

        $this->makeBooking($user, $wedding, $venueVendor, [
            'status' => Booking::STATUS_PENDING_APPROVAL,
            'payment_status' => Booking::PAYMENT_UNPAID,
            'total_amount' => 200000,
        ]);

        $this->actingAs($user)->get(route('workspace.reports.bookings'))
            ->assertOk()
            ->assertSee('Real Moments Studio')
            ->assertSee('Real Waiting Venue')
            ->assertSee('Confirmed')
            ->assertSee('300,000');

        $this->actingAs($user)->get(route('workspace.reports.vendors'))
            ->assertOk()
            ->assertSee('Real Moments Studio')
            ->assertSee('3.0 hrs')
            ->assertSee('Not tracked')
            ->assertSee('Real Moments Studio');
    }

    public function test_venue_search_tracks_sign_in_views_searches_and_compares(): void
    {
        [$user, $wedding] = $this->coupleWithWedding();
        $venue = $this->approvedVendor([
            'business_name' => 'Tracked Heritage Venue',
            'category' => 'wedding-halls',
            'starting_price' => 400000,
        ]);
        $secondVenue = $this->approvedVendor([
            'business_name' => 'Second Heritage Venue',
            'category' => 'wedding-halls',
            'starting_price' => 600000,
        ]);

        // Directory search (signed-in) is recorded once.
        $this->actingAs($user)->get(route('vendors.explore', [
            'category' => 'wedding-halls',
            'location' => 'all',
        ]))->assertOk();
        $this->actingAs($user)->get(route('vendors.explore', [
            'category' => 'wedding-halls',
            'location' => 'all',
        ]))->assertOk();

        $this->assertSame(1, VendorSearch::query()->where('user_id', $user->id)->count());

        // Profile views increment an aggregated counter.
        $this->actingAs($user)->get(route('vendors.show', $venue))->assertOk();
        $this->actingAs($user)->get(route('vendors.show', $venue))->assertOk();
        $this->assertSame(2, (int) VendorView::query()
            ->where('user_id', $user->id)
            ->where('vendor_id', $venue->id)
            ->value('view_count'));

        // Comparisons are recorded.
        $this->actingAs($user)->getJson(route('vendors.compare', ['ids' => $venue->id.','.$secondVenue->id]))
            ->assertOk();
        $this->assertSame(1, VendorCompare::query()->where('user_id', $user->id)->count());

        // Shortlist marks the second venue.
        $user->savedVendors()->attach($secondVenue->id);

        $this->actingAs($user)->get(route('workspace.reports.venues'))
            ->assertOk()
            ->assertSee('Tracked Heritage Venue')
            ->assertSee('Second Heritage Venue')
            ->assertSee('Shortlisted')
            ->assertSee('Wedding Halls');
    }

    public function test_guest_report_and_wedding_summary_use_real_guests_and_tasks(): void
    {
        [$user, $wedding] = $this->coupleWithWedding();

        $party = GuestParty::create([
            'wedding_id' => $wedding->id,
            'display_name' => 'Real Family Party',
            'side' => 'bride',
            'invitation_token' => Str::random(32),
        ]);

        Guest::create([
            'wedding_id' => $wedding->id,
            'guest_party_id' => $party->id,
            'name' => 'Real Guest One',
            'rsvp_status' => 'attending',
            'age_group' => 'adult',
            'responded_at' => now()->subHour(),
            'dietary_requirements' => ['vegetarian'],
        ]);
        Guest::create([
            'wedding_id' => $wedding->id,
            'guest_party_id' => $party->id,
            'name' => 'Real Guest Child',
            'rsvp_status' => 'attending',
            'age_group' => 'child',
            'responded_at' => now()->subHour(),
        ]);
        Guest::create([
            'wedding_id' => $wedding->id,
            'guest_party_id' => $party->id,
            'name' => 'Real Guest Declined',
            'rsvp_status' => 'declined',
            'responded_at' => now()->subDays(2),
        ]);
        Guest::create([
            'wedding_id' => $wedding->id,
            'guest_party_id' => $party->id,
            'name' => 'Real Guest Pending',
            'rsvp_status' => 'pending',
        ]);

        WeddingTask::create([
            'wedding_id' => $wedding->id,
            'title' => 'Real task done',
            'is_completed' => true,
            'completed_at' => now(),
        ]);
        WeddingTask::create([
            'wedding_id' => $wedding->id,
            'title' => 'Real task open',
            'is_completed' => false,
        ]);

        $this->actingAs($user)->get(route('workspace.reports.guests'))
            ->assertOk()
            ->assertSee('Real Family Party')
            ->assertSee('Pure Vegetarian')
            ->assertSee('Attending');

        $this->actingAs($user)->get(route('workspace.reports.wedding-summary'))
            ->assertOk()
            ->assertSee('Ama &amp; Nimal Poruwa Celebration', false)
            ->assertSee('50% planned');
    }

    public function test_reports_are_scoped_to_the_signed_in_user(): void
    {
        [$user, $wedding] = $this->coupleWithWedding();
        $other = User::factory()->create(['role' => 'couple']);
        $otherWedding = Wedding::create([
            'user_id' => $other->id,
            'title' => 'Other Couple Secret Wedding',
            'bride_name' => 'Secret Bride',
            'groom_name' => 'Secret Groom',
            'wedding_date' => now()->addMonths(2)->toDateString(),
            'total_budget' => 900000,
            'currency' => 'LKR',
            'status' => 'active',
        ]);
        BudgetCategory::create([
            'wedding_id' => $otherWedding->id,
            'name' => 'OtherCoupleSecretCategory',
            'slug' => 'other-couple-secret',
            'allocated_amount' => 100000,
        ]);

        $this->actingAs($user)->get(route('workspace.reports.budget'))
            ->assertOk()
            ->assertDontSee('OtherCoupleSecretCategory');

        $this->actingAs($user)->get(route('workspace.reports.wedding-summary'))
            ->assertOk()
            ->assertDontSee('Secret Bride');
    }
}
