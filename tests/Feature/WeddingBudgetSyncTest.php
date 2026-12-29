<?php

namespace Tests\Feature;

use App\Models\BudgetCategory;
use App\Models\BudgetExpense;
use App\Models\User;
use App\Models\Wedding;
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
}
