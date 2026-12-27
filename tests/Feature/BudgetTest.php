<?php

namespace Tests\Feature;

use App\Models\BudgetCategory;
use App\Models\BudgetExpense;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BudgetTest extends TestCase
{
    use RefreshDatabase;

    private function createWedding(User $user, array $overrides = []): Wedding
    {
        return Wedding::create(array_merge([
            'user_id' => $user->id,
            'title' => 'Nimali & Kasun Wedding',
            'bride_name' => 'Nimali',
            'groom_name' => 'Kasun',
            'wedding_date' => '2027-05-15',
            'ceremony_type' => 'poruwa',
            'venue_name' => 'Cinnamon Grand',
            'location' => 'Colombo',
            'total_budget' => 3000000,
            'currency' => 'LKR',
            'status' => 'planning',
        ], $overrides));
    }

    private function createVendor(array $overrides = []): Vendor
    {
        $owner = User::factory()->create(['role' => 'vendor']);

        return Vendor::create(array_merge([
            'user_id' => $owner->id,
            'business_name' => 'Approved Studio '.uniqid(),
            'slug' => 'approved-studio-'.uniqid(),
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'colombo',
            'island_wide' => false,
            'description' => 'Wedding photography and storytelling.',
            'starting_price' => 150000,
            'price_note' => 'Full day',
            'contact_phone' => '+94 77 123 4567',
            'contact_email' => 'studio@example.lk',
            'rating' => 4.90,
            'reviews_count' => 25,
            'verification_status' => 'approved',
        ], $overrides));
    }

    public function test_guests_are_redirected_to_login_for_budget_routes(): void
    {
        $couple = User::factory()->create(['role' => 'couple']);
        $wedding = $this->createWedding($couple);
        $expense = $wedding->budgetExpenses()->create([
            'description' => 'Venue deposit',
            'amount' => 250000,
            'status' => BudgetExpense::STATUS_PENDING,
        ]);

        $this->get(route('workspace.budget'))->assertRedirect(route('login'));
        $this->get(route('workspace.budget.recommendations'))->assertRedirect(route('login'));
        $this->get(route('workspace.budget.export'))->assertRedirect(route('login'));
        $this->put(route('workspace.budget.allocations.update'), ['total_budget' => 1000])->assertRedirect(route('login'));
        $this->post(route('workspace.budget.categories.defaults'))->assertRedirect(route('login'));
        $this->post(route('workspace.budget.expenses.store'), ['description' => 'Test', 'amount' => 100, 'status' => 'pending'])->assertRedirect(route('login'));
        $this->put(route('workspace.budget.expenses.update', $expense), ['description' => 'Test', 'amount' => 100, 'status' => 'pending'])->assertRedirect(route('login'));
        $this->patch(route('workspace.budget.expenses.mark-paid', $expense))->assertRedirect(route('login'));
        $this->delete(route('workspace.budget.expenses.destroy', $expense))->assertRedirect(route('login'));
        $this->get(route('workspace.budget.expenses.receipt', $expense))->assertRedirect(route('login'));
    }

    public function test_empty_budget_hub_renders_honest_state_without_demo_data(): void
    {
        $couple = User::factory()->create(['role' => 'couple']);
        $this->createWedding($couple, ['total_budget' => 0]);

        $response = $this->actingAs($couple)->get(route('workspace.budget'));

        $response->assertOk();
        $response->assertSee('No budget categories yet');
        $response->assertSee('No expenses recorded yet');
        $response->assertDontSee('Heritance Tea Factory');
        $response->assertDontSee('Golden Moments Wedding Filmography');
        $response->assertDontSee('Commercial Bank of Ceylon');
    }

    public function test_user_without_wedding_sees_setup_prompt(): void
    {
        $couple = User::factory()->create(['role' => 'couple']);

        $this->actingAs($couple)
            ->get(route('workspace.budget'))
            ->assertOk()
            ->assertSee('No Wedding Profile Found')
            ->assertSee('Set Up Wedding Profile');
    }

    public function test_seed_default_categories_and_update_allocations(): void
    {
        $couple = User::factory()->create(['role' => 'couple']);
        $wedding = $this->createWedding($couple, ['total_budget' => 2000000]);

        $this->actingAs($couple)
            ->post(route('workspace.budget.categories.defaults'))
            ->assertRedirect(route('workspace.budget'));

        $this->assertSame(5, $wedding->budgetCategories()->count());

        $venue = $wedding->budgetCategories()->where('slug', 'venue-catering')->firstOrFail();
        $this->assertSame('900000.00', number_format((float) $venue->allocated_amount, 2, '.', ''));

        // Calling defaults again should not duplicate categories
        $this->actingAs($couple)
            ->post(route('workspace.budget.categories.defaults'))
            ->assertRedirect(route('workspace.budget'));

        $this->assertSame(5, $wedding->budgetCategories()->count());

        // Update total budget and categories
        $this->actingAs($couple)
            ->put(route('workspace.budget.allocations.update'), [
                'total_budget' => 3500000,
                'categories' => [
                    [
                        'id' => $venue->id,
                        'name' => 'Grand Venue & Catering',
                        'allocated_amount' => 1500000,
                        'icon' => 'building',
                        'color' => 'bg-wine',
                    ],
                    [
                        'name' => 'Bridal Cars & Transport',
                        'allocated_amount' => 200000,
                        'icon' => 'car',
                        'color' => 'bg-[#8a5a1d]',
                    ],
                ],
            ])
            ->assertRedirect(route('workspace.budget'));

        $wedding->refresh();
        $this->assertSame('3500000.00', number_format((float) $wedding->total_budget, 2, '.', ''));
        $this->assertSame(2, $wedding->budgetCategories()->count());
        $this->assertDatabaseHas('budget_categories', [
            'wedding_id' => $wedding->id,
            'name' => 'Bridal Cars & Transport',
        ]);
    }

    public function test_expense_crud_receipt_upload_mark_paid_and_kpi_totals(): void
    {
        Storage::fake('local');

        $couple = User::factory()->create(['role' => 'couple']);
        $wedding = $this->createWedding($couple, ['total_budget' => 1000000]);
        $category = $wedding->budgetCategories()->create([
            'name' => 'Photography',
            'slug' => 'photography',
            'allocated_amount' => 300000,
            'icon' => 'camera',
            'color' => 'bg-wine',
        ]);
        $vendor = $this->createVendor(['business_name' => 'Colombo Lens Co']);

        // Create expense with private receipt
        $receipt = UploadedFile::fake()->create('deposit-receipt.pdf', 120, 'application/pdf');
        $this->actingAs($couple)
            ->post(route('workspace.budget.expenses.store'), [
                'description' => 'Photography Advance',
                'budget_category_id' => $category->id,
                'vendor_id' => $vendor->id,
                'reference' => 'INV-101',
                'amount' => 100000,
                'status' => 'pending',
                'due_date' => now()->addDays(5)->toDateString(),
                'receipt' => $receipt,
            ])
            ->assertRedirect(route('workspace.budget'));

        $expense = $wedding->budgetExpenses()->firstOrFail();
        $this->assertSame('Colombo Lens Co', $expense->vendor_name);
        $this->assertNotNull($expense->receipt_path);
        Storage::disk('local')->assertExists($expense->receipt_path);

        // Receipt download works for owner
        $this->actingAs($couple)
            ->get(route('workspace.budget.expenses.receipt', $expense))
            ->assertOk();

        // Update expense
        $this->actingAs($couple)
            ->put(route('workspace.budget.expenses.update', $expense), [
                'description' => 'Photography Full Advance',
                'budget_category_id' => $category->id,
                'amount' => 125000,
                'status' => 'pending',
                'due_date' => now()->addDays(3)->toDateString(),
            ])
            ->assertRedirect(route('workspace.budget'));

        $expense->refresh();
        $this->assertSame('Photography Full Advance', $expense->description);
        $this->assertSame('125000.00', number_format((float) $expense->amount, 2, '.', ''));

        // Mark paid
        $this->actingAs($couple)
            ->patch(route('workspace.budget.expenses.mark-paid', $expense))
            ->assertRedirect(route('workspace.budget'));

        $expense->refresh();
        $this->assertSame(BudgetExpense::STATUS_PAID, $expense->status);
        $this->assertNotNull($expense->paid_at);

        // Verify KPI calculations on hub page
        $this->actingAs($couple)
            ->get(route('workspace.budget'))
            ->assertOk()
            ->assertSee('Photography Full Advance')
            ->assertViewHas('stats', function (array $stats): bool {
                return (float) $stats['total_budget'] === 1000000.0
                    && (float) $stats['committed_total'] === 125000.0
                    && (float) $stats['paid_total'] === 125000.0
                    && (float) $stats['remaining_budget'] === 875000.0;
            });

        // Delete removes DB record and stored receipt file
        $oldPath = $expense->receipt_path;
        $this->actingAs($couple)
            ->delete(route('workspace.budget.expenses.destroy', $expense))
            ->assertRedirect(route('workspace.budget'));

        $this->assertDatabaseMissing('budget_expenses', ['id' => $expense->id]);
        Storage::disk('local')->assertMissing($oldPath);
    }

    public function test_cross_user_isolation_and_category_scoping(): void
    {
        $alice = User::factory()->create(['role' => 'couple']);
        $bob = User::factory()->create(['role' => 'couple']);
        $this->createWedding($alice);
        $bobWedding = $this->createWedding($bob, ['title' => 'Bob Wedding']);

        $bobCategory = $bobWedding->budgetCategories()->create([
            'name' => 'Bob Private Category',
            'slug' => 'bob-private-category',
            'allocated_amount' => 500000,
        ]);
        $bobExpense = $bobWedding->budgetExpenses()->create([
            'budget_category_id' => $bobCategory->id,
            'description' => 'Bob Secret Expense',
            'amount' => 150000,
            'status' => 'pending',
        ]);

        // Alice cannot attach her expense to Bob's category
        $this->actingAs($alice)
            ->postJson(route('workspace.budget.expenses.store'), [
                'description' => 'Hijack Category',
                'budget_category_id' => $bobCategory->id,
                'amount' => 50000,
                'status' => 'pending',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['budget_category_id']);

        // Alice cannot view, update, mark paid, download receipt, or delete Bob's expense
        $this->actingAs($alice)->get(route('workspace.budget'))->assertOk()->assertDontSee('Bob Secret Expense');
        $this->actingAs($alice)->putJson(route('workspace.budget.expenses.update', $bobExpense), [
            'description' => 'Hacked',
            'amount' => 1,
            'status' => 'paid',
        ])->assertForbidden();
        $this->actingAs($alice)->patchJson(route('workspace.budget.expenses.mark-paid', $bobExpense))->assertForbidden();
        $this->actingAs($alice)->deleteJson(route('workspace.budget.expenses.destroy', $bobExpense))->assertForbidden();
        $this->actingAs($alice)->get(route('workspace.budget.expenses.receipt', $bobExpense))->assertForbidden();
    }

    public function test_csv_export_and_live_recommendations(): void
    {
        $alice = User::factory()->create(['role' => 'couple']);
        $bob = User::factory()->create(['role' => 'couple']);
        $aliceWedding = $this->createWedding($alice, ['total_budget' => 3000000]);
        $bobWedding = $this->createWedding($bob, ['title' => 'Bob Wedding']);

        $aliceWedding->budgetExpenses()->create([
            'description' => 'Alice Florals Deposit',
            'vendor_name' => 'Lotus Blooms',
            'amount' => 95000,
            'status' => 'paid',
        ]);
        $bobWedding->budgetExpenses()->create([
            'description' => 'Bob Hidden Deposit',
            'amount' => 300000,
            'status' => 'paid',
        ]);

        // CSV Export strictly scoped to Alice
        $export = $this->actingAs($alice)->get(route('workspace.budget.export'));
        $export->assertOk();
        $this->assertStringContainsString('text/csv', (string) $export->headers->get('Content-Type'));
        $csv = $export->streamedContent();
        $this->assertStringContainsString('Alice Florals Deposit', $csv);
        $this->assertStringNotContainsString('Bob Hidden Deposit', $csv);

        // Recommendations show real approved vendors, never pending or hardcoded demo names
        $this->createVendor([
            'business_name' => 'Real Approved Cinema',
            'category' => 'photography',
            'starting_price' => 250000,
            'verification_status' => 'approved',
        ]);
        $this->createVendor([
            'business_name' => 'Hidden Pending Cinema',
            'category' => 'photography',
            'starting_price' => 100000,
            'verification_status' => 'pending',
        ]);

        $this->actingAs($alice)
            ->get(route('workspace.budget.recommendations'))
            ->assertOk()
            ->assertSee('Real Approved Cinema')
            ->assertDontSee('Hidden Pending Cinema')
            ->assertDontSee('Shenali &amp; Dinuka', false)
            ->assertDontSee('Heritance Tea Factory');
    }
}
