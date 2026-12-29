<?php

namespace Tests\Feature;

use App\Models\BudgetCategory;
use App\Models\BudgetExpense;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Models\VendorPackage;
use App\Models\Wedding;
use App\Notifications\BudgetLimitExceeded;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeddingBudgetSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_my_weddings_displays_real_wedding_and_allows_setting_budget_limit(): void
    {
        $couple = User::factory()->create([
            'name' => 'Amaya & Kasun',
            'role' => 'couple',
        ]);

        $wedding = Wedding::create([
            'user_id' => $couple->id,
            'title' => 'Amaya & Kasun Highland Poruwa',
            'bride_name' => 'Amaya Fernando',
            'groom_name' => 'Kasun Silva',
            'wedding_date' => now()->addDays(90)->toDateString(),
            'ceremony_type' => 'poruwa',
            'location' => 'kandy',
            'venue_name' => 'Earl’s Regency',
            'guest_count_target' => 220,
            'total_budget' => 1000000,
            'status' => 'active',
        ]);

        $category = BudgetCategory::create([
            'wedding_id' => $wedding->id,
            'name' => 'Photography & Videography',
            'slug' => 'photography-videography',
            'icon' => 'camera',
            'color' => 'bg-[#8a5a1d]',
            'allocated_amount' => 300000,
            'sort_order' => 1,
        ]);

        BudgetExpense::create([
            'wedding_id' => $wedding->id,
            'budget_category_id' => $category->id,
            'description' => 'Venue Deposit',
            'amount' => 250000,
            'status' => BudgetExpense::STATUS_ESCROW,
        ]);

        $this->actingAs($couple)
            ->get(route('workspace.weddings'))
            ->assertOk()
            ->assertSee('Amaya &amp; Kasun Highland Poruwa', false)
            ->assertSee('750,000')
            ->assertDontSee('Shenali &amp; Dinuka’s Wedding Journey', false);

        // Lower budget limit below committed amount -> triggers over-budget warning
        $this->actingAs($couple)
            ->patch(route('workspace.weddings.budget.update', $wedding), [
                'total_budget' => 200000,
            ])
            ->assertRedirect(route('workspace.weddings'))
            ->assertSessionHas('budget_warning');

        $this->assertSame('200000.00', (string) $wedding->fresh()->total_budget);

        $this->actingAs($couple)
            ->get(route('workspace.weddings'))
            ->assertOk()
            ->assertSee('Budget Limit Exceeded')
            ->assertSee('50,000');
    }

    public function test_couple_can_create_new_event_with_budget_limit(): void
    {
        $couple = User::factory()->create(['role' => 'couple']);

        $this->actingAs($couple)
            ->post(route('workspace.weddings.store'), [
                'title' => 'Colombo Beach Reception',
                'ceremony_type' => 'western',
                'location' => 'colombo',
                'venue_name' => 'Galle Face Hotel',
                'guest_count_target' => 180,
                'total_budget' => 2400000,
                'status' => 'planning',
            ])
            ->assertRedirect(route('workspace.weddings'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('weddings', [
            'user_id' => $couple->id,
            'title' => 'Colombo Beach Reception',
            'total_budget' => 2400000.00,
        ]);
    }

    public function test_vendor_confirming_inquiry_deducts_budget_notifies_overrun_and_decline_restores_budget(): void
    {
        $couple = User::factory()->create(['role' => 'couple']);
        $vendorUser = User::factory()->create(['role' => 'vendor']);

        $wedding = Wedding::create([
            'user_id' => $couple->id,
            'title' => 'Kandy Garden Wedding',
            'bride_name' => 'Nethmi',
            'groom_name' => 'Ravindu',
            'wedding_date' => now()->addDays(120)->toDateString(),
            'ceremony_type' => 'poruwa',
            'location' => 'kandy',
            'guest_count_target' => 200,
            'total_budget' => 300000,
            'status' => 'active',
        ]);

        $vendor = Vendor::factory()->create([
            'user_id' => $vendorUser->id,
            'business_name' => 'Lanka Royal Photography',
            'category' => 'photography',
            'verification_status' => 'approved',
            'activation_status' => 'active',
        ]);

        $inquiry = VendorInquiry::create([
            'reference_code' => 'WS-INQ-2026-9001',
            'vendor_id' => $vendor->id,
            'user_id' => $couple->id,
            'wedding_id' => $wedding->id,
            'couple_name' => 'Nethmi & Ravindu',
            'email' => $couple->email,
            'phone' => '+94771234567',
            'wedding_date' => now()->addDays(120)->toDateString(),
            'event_venue' => 'Kandy',
            'package_tier' => 'Signature',
            'package_name' => 'Full Poruwa Story',
            'package_price' => 350000,
            'deposit_amount' => 70000,
            'message' => 'Full ceremony coverage request.',
            'status' => 'new',
        ]);

        // Confirm inquiry -> adds LKR 350,000 expense and exceeds LKR 300,000 limit
        $this->actingAs($vendorUser)
            ->patch(route('vendor.inquiries.update', $inquiry), ['status' => 'confirmed'])
            ->assertRedirect();

        $this->assertDatabaseHas('budget_expenses', [
            'wedding_id' => $wedding->id,
            'reference' => 'WS-INQ-2026-9001',
            'amount' => 350000.00,
        ]);

        // Over-budget notification created for the couple
        $this->assertTrue(
            $couple->notifications()
                ->where('type', BudgetLimitExceeded::class)
                ->where('data->reference', 'WS-INQ-2026-9001')
                ->exists()
        );

        // /workspace/weddings now shows over budget by LKR 50,000
        $this->actingAs($couple)
            ->get(route('workspace.weddings'))
            ->assertOk()
            ->assertSee('Budget Limit Exceeded')
            ->assertSee('50,000');

        // Declining releases the budget expense back
        $this->actingAs($vendorUser)
            ->patch(route('vendor.inquiries.update', $inquiry), ['status' => 'declined'])
            ->assertRedirect();

        $this->assertDatabaseMissing('budget_expenses', [
            'wedding_id' => $wedding->id,
            'reference' => 'WS-INQ-2026-9001',
        ]);
    }

    public function test_booking_accept_deposit_confirm_stays_idempotent_and_reject_restores_budget(): void
    {
        $couple = User::factory()->create(['role' => 'couple']);
        $vendorUser = User::factory()->create(['role' => 'vendor']);

        $wedding = Wedding::create([
            'user_id' => $couple->id,
            'title' => 'Galle Coastal Wedding',
            'bride_name' => 'Devini',
            'groom_name' => 'Tharindu',
            'wedding_date' => now()->addDays(150)->toDateString(),
            'ceremony_type' => 'western',
            'location' => 'galle',
            'guest_count_target' => 150,
            'total_budget' => 500000,
            'status' => 'active',
        ]);

        $vendor = Vendor::factory()->create([
            'user_id' => $vendorUser->id,
            'business_name' => 'Southern Strings Ensemble',
            'category' => 'music-bands',
            'verification_status' => 'approved',
            'activation_status' => 'active',
        ]);

        $package = VendorPackage::create([
            'vendor_id' => $vendor->id,
            'name' => 'Twilight Brass',
            'price' => 180000,
            'pricing_unit' => 'per_event',
            'advance_amount' => 36000,
            'short_summary' => '4-piece live wedding band',
            'deliverables' => ['4 musicians', 'Sound setup'],
            'is_active' => true,
        ]);

        /** @var BookingService $bookings */
        $bookings = app(BookingService::class);

        $booking = $bookings->createRequest($couple, $vendor, $package, $wedding, [
            'event_date' => now()->addDays(150)->toDateString(),
            'event_name' => 'Galle Coastal Wedding',
            'venue_name' => 'Jetwing Lighthouse',
            'customer_name' => 'Devini & Tharindu',
            'customer_email' => $couple->email,
            'customer_phone' => '+94771112233',
        ]);

        // Pending booking does not deduct yet
        $this->assertSame(0.0, (float) $wedding->budgetExpenses()->sum('amount'));

        // Vendor accepts -> deducts once
        $accepted = $bookings->accept($booking, $vendorUser);
        $this->assertSame(180000.0, (float) $wedding->budgetExpenses()->sum('amount'));

        // Couple pays deposit & vendor confirms -> still single BudgetExpense row (idempotent)
        $bookings->recordDepositPayment($accepted, $couple, [
            'method' => 'card',
            'card_last_four' => '4242',
            'payer_name' => 'Devini',
            'payer_email' => $couple->email,
            'payer_phone' => '+94771112233',
        ]);
        $bookings->confirm($accepted->fresh(), $vendorUser);

        $this->assertSame(1, $wedding->budgetExpenses()->where('reference', $booking->reference_code)->count());
        $this->assertSame(180000.0, (float) $wedding->budgetExpenses()->sum('amount'));

        // Second booking that gets rejected frees its budget cleanly
        $secondBooking = $bookings->createRequest($couple, $vendor, $package, $wedding, [
            'event_date' => now()->addDays(160)->toDateString(),
            'event_name' => 'Homecoming',
            'venue_name' => 'Colombo',
            'customer_name' => 'Devini & Tharindu',
            'customer_email' => $couple->email,
            'customer_phone' => '+94771112233',
        ]);
        $bookings->reject($secondBooking, $vendorUser, 'Already booked for destination trip');

        $this->assertDatabaseMissing('budget_expenses', [
            'wedding_id' => $wedding->id,
            'reference' => $secondBooking->reference_code,
        ]);
        $this->assertSame(180000.0, (float) $wedding->budgetExpenses()->sum('amount'));
    }

    public function test_vendor_profile_and_bookings_pages_show_remaining_budget_and_overrun_warning(): void
    {
        $couple = User::factory()->create(['role' => 'couple']);
        $vendorUser = User::factory()->create(['role' => 'vendor']);

        $wedding = Wedding::create([
            'user_id' => $couple->id,
            'title' => 'Nuwara Eliya Tea Garden',
            'bride_name' => 'Sanduni',
            'groom_name' => 'Kavinda',
            'wedding_date' => now()->addDays(100)->toDateString(),
            'ceremony_type' => 'poruwa',
            'location' => 'nuwara-eliya',
            'guest_count_target' => 160,
            'total_budget' => 300000,
            'status' => 'active',
        ]);

        $category = BudgetCategory::create([
            'wedding_id' => $wedding->id,
            'name' => 'Venue, Ballroom & Catering',
            'slug' => 'venue-catering',
            'icon' => 'building',
            'color' => 'bg-wine',
            'allocated_amount' => 300000,
            'sort_order' => 1,
        ]);

        BudgetExpense::create([
            'wedding_id' => $wedding->id,
            'budget_category_id' => $category->id,
            'description' => 'Existing Venue Hold',
            'amount' => 200000,
            'status' => BudgetExpense::STATUS_ESCROW,
        ]);

        $vendor = Vendor::factory()->create([
            'user_id' => $vendorUser->id,
            'business_name' => 'Highland Lens Studio',
            'slug' => 'highland-lens-studio',
            'category' => 'photography',
            'starting_price' => 250000,
            'verification_status' => 'approved',
            'activation_status' => 'active',
        ]);

        $package = VendorPackage::create([
            'vendor_id' => $vendor->id,
            'name' => 'Royal Highlands',
            'price' => 250000,
            'pricing_unit' => 'per_event',
            'advance_amount' => 50000,
            'short_summary' => 'Full photography suite',
            'deliverables' => ['2 photographers', 'Album'],
            'is_active' => true,
        ]);

        // Remaining budget is LKR 100,000; package is LKR 250,000 -> shows pre-booking warning
        $this->actingAs($couple)
            ->get(route('vendors.show', $vendor))
            ->assertOk()
            ->assertSee('Remaining Wedding Budget')
            ->assertSee('100,000')
            ->assertSee('Exceeds Remaining Wedding Budget')
            ->assertSee('by LKR 150,000');

        // Booking request page & index page both show remaining budget
        $this->actingAs($couple)
            ->get(route('workspace.bookings.request'))
            ->assertOk()
            ->assertSee('Remaining wedding budget')
            ->assertSee('LKR 100,000');

        $this->actingAs($couple)
            ->get(route('workspace.bookings.index'))
            ->assertOk()
            ->assertSee('Nuwara Eliya Tea Garden')
            ->assertSee('LKR 100,000');
    }
}
