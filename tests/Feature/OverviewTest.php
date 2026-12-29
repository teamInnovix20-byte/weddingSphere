<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Guest;
use App\Models\GuestParty;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Models\Wedding;
use App\Models\WeddingTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OverviewTest extends TestCase
{
    use RefreshDatabase;

    private function createWedding(User $user, array $overrides = []): Wedding
    {
        return Wedding::create(array_merge([
            'user_id' => $user->id,
            'title' => 'Nimali & Kasun Wedding',
            'bride_name' => 'Nimali',
            'groom_name' => 'Kasun',
            'wedding_date' => now()->addDays(60)->toDateString(),
            'nekath_time' => '09:15 AM',
            'venue_name' => 'Cinnamon Grand',
            'location' => 'Colombo',
            'total_budget' => 2000000,
            'currency' => 'LKR',
            'status' => 'planning',
        ], $overrides));
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('workspace.overview'))->assertRedirect(route('login'));
        $this->post(route('workspace.overview.tasks.store'), ['title' => 'Test'])->assertRedirect(route('login'));
    }

    public function test_empty_overview_shows_honest_states_and_no_demo_data(): void
    {
        $couple = User::factory()->create(['role' => 'couple', 'name' => 'Amaya & Ruwan']);

        $this->actingAs($couple)
            ->get(route('workspace.overview'))
            ->assertOk()
            ->assertSee('Amaya &amp; Ruwan', false)
            ->assertSee('Set Up Wedding Profile')
            ->assertSee('Date Not Set')
            ->assertDontSee('Shenali &amp; Dinuka', false)
            ->assertDontSee('Kavindi Perera')
            ->assertDontSee('Dhanushke Photographers')
            ->assertDontSee('Heritance Tea Factory');
    }

    public function test_overview_aggregates_real_rsvp_budget_inquiries_and_tasks(): void
    {
        $couple = User::factory()->create(['role' => 'couple', 'name' => 'Nimali']);
        $wedding = $this->createWedding($couple, ['total_budget' => 2000000]);

        $party = GuestParty::create([
            'wedding_id' => $wedding->id,
            'display_name' => 'Perera Family',
            'side' => 'bride',
            'invitation_token' => 'tok-'.uniqid(),
        ]);

        Guest::create([
            'wedding_id' => $wedding->id,
            'guest_party_id' => $party->id,
            'name' => 'Sunil Perera',
            'rsvp_status' => 'attending',
            'dietary_requirements' => ['vegetarian'],
        ]);
        Guest::create([
            'wedding_id' => $wedding->id,
            'guest_party_id' => $party->id,
            'name' => 'Mala Perera',
            'rsvp_status' => 'pending',
        ]);
        Guest::create([
            'wedding_id' => $wedding->id,
            'guest_party_id' => $party->id,
            'name' => 'Rohan Perera',
            'rsvp_status' => 'declined',
        ]);

        $cat = $wedding->budgetCategories()->create([
            'name' => 'Photography',
            'slug' => 'photography',
            'allocated_amount' => 500000,
        ]);
        $wedding->budgetExpenses()->create([
            'budget_category_id' => $cat->id,
            'description' => 'Photo Advance',
            'amount' => 250000,
            'status' => 'paid',
        ]);

        $vendorOwner = User::factory()->create(['role' => 'vendor']);
        $vendor = Vendor::create([
            'user_id' => $vendorOwner->id,
            'business_name' => 'Kandy Lens Co',
            'slug' => 'kandy-lens-'.uniqid(),
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'kandy',
            'description' => 'Wedding photography.',
            'starting_price' => 150000,
            'verification_status' => 'approved',
        ]);
        VendorInquiry::create([
            'reference_code' => 'WS-INQ-2026-0001',
            'vendor_id' => $vendor->id,
            'user_id' => $couple->id,
            'couple_name' => 'Nimali & Kasun',
            'email' => 'nimali@example.lk',
            'phone' => '+94 77 123 4567',
            'wedding_date' => now()->addDays(60)->toDateString(),
            'package_tier' => 'Signature',
            'message' => 'Checking date.',
            'status' => 'new',
        ]);

        Booking::create([
            'reference_code' => 'WS-BK-2026-9001',
            'user_id' => $couple->id,
            'wedding_id' => $wedding->id,
            'vendor_id' => $vendor->id,
            'vendor_name_snapshot' => 'Kandy Lens Co',
            'vendor_category_snapshot' => 'Photography',
            'package_name_snapshot' => 'Signature Photography Package',
            'package_price_snapshot' => 150000,
            'event_date' => now()->addDays(60)->toDateString(),
            'event_name' => 'Nimali & Kasun Wedding',
            'venue_name' => 'Kandy Venue',
            'customer_name' => 'Nimali & Kasun',
            'customer_email' => 'nimali@example.lk',
            'customer_phone' => '+94 77 123 4567',
            'total_amount' => 150000,
            'deposit_amount' => 30000,
            'balance_amount' => 120000,
            'currency' => 'LKR',
            'status' => Booking::STATUS_ACCEPTED,
            'payment_status' => Booking::PAYMENT_UNPAID,
        ]);
        Booking::create([
            'reference_code' => 'WS-BK-2026-9002',
            'user_id' => $couple->id,
            'wedding_id' => $wedding->id,
            'vendor_id' => $vendor->id,
            'vendor_name_snapshot' => 'Kandy Lens Co',
            'vendor_category_snapshot' => 'Photography',
            'package_name_snapshot' => 'Essential Photography Package',
            'package_price_snapshot' => 100000,
            'event_date' => now()->addDays(75)->toDateString(),
            'event_name' => 'Nimali & Kasun Wedding',
            'venue_name' => 'Kandy Venue',
            'customer_name' => 'Nimali & Kasun',
            'customer_email' => 'nimali@example.lk',
            'customer_phone' => '+94 77 123 4567',
            'total_amount' => 100000,
            'deposit_amount' => 20000,
            'balance_amount' => 80000,
            'currency' => 'LKR',
            'status' => Booking::STATUS_PENDING_APPROVAL,
            'payment_status' => Booking::PAYMENT_UNPAID,
        ]);

        $response = $this->actingAs($couple)->get(route('workspace.overview'));
        $response->assertOk()
            ->assertSee('Nimali &amp; Kasun', false)
            ->assertSee('Pure Vegetarian')
            ->assertSee('Kandy Lens Co')
            ->assertSee('Photography')
            ->assertSee('09:15 AM')
            ->assertViewHas('rsvp', fn (array $r): bool => $r['total'] === 3 && $r['attending'] === 1 && $r['pending'] === 1 && $r['declined'] === 1)
            ->assertViewHas('budget', fn (array $b): bool => (float) $b['committed'] === 250000.0 && (float) $b['remaining'] === 1750000.0)
            ->assertSee('WS-BK-2026-9001')
            ->assertSee('WS-BK-2026-9002')
            ->assertSee('Pay Deposit')
            ->assertViewHas('vendorStats', fn (array $v): bool => $v['inquiries_open'] === 1
                && $v['bookings_total'] === 2
                && $v['bookings_active'] === 1
                && $v['bookings_pending'] === 1
                && $v['bookings_awaiting_deposit'] === 1);
    }

    public function test_overview_task_crud_and_cross_user_isolation(): void
    {
        $alice = User::factory()->create(['role' => 'couple']);
        $bob = User::factory()->create(['role' => 'couple']);
        $aliceWedding = $this->createWedding($alice, ['title' => 'Alice Wedding']);
        $this->createWedding($bob, ['title' => 'Bob Wedding']);

        // Create task
        $this->actingAs($alice)
            ->post(route('workspace.overview.tasks.store'), [
                'wedding_id' => $aliceWedding->id,
                'title' => 'Book Ashtaka Master',
                'priority' => 'high',
                'due_date' => now()->addDays(10)->toDateString(),
            ])
            ->assertRedirect();

        $task = WeddingTask::query()->firstOrFail();
        $this->assertSame('Book Ashtaka Master', $task->title);
        $this->assertFalse($task->is_completed);

        // Bob cannot toggle or delete Alice's task
        $this->actingAs($bob)->patchJson(route('workspace.overview.tasks.toggle', $task))->assertForbidden();
        $this->actingAs($bob)->deleteJson(route('workspace.overview.tasks.destroy', $task))->assertForbidden();

        // Alice toggles task done
        $this->actingAs($alice)
            ->patchJson(route('workspace.overview.tasks.toggle', $task))
            ->assertOk()
            ->assertJson([
                'id' => $task->id,
                'is_completed' => true,
                'done' => 1,
                'total' => 1,
                'pct' => 100,
            ]);

        // Alice deletes task
        $this->actingAs($alice)
            ->deleteJson(route('workspace.overview.tasks.destroy', $task))
            ->assertOk()
            ->assertJson(['deleted' => true]);

        $this->assertDatabaseMissing('wedding_tasks', ['id' => $task->id]);
    }
}
