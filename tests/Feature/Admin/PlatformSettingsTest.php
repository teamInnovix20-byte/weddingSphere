<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorPayout;
use App\Models\VendorPayoutAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_platform_settings(): void
    {
        $couple = User::factory()->create(['role' => 'couple']);

        $this->actingAs($couple)
            ->get(route('admin.platform-settings'))
            ->assertForbidden();
    }

    public function test_admin_can_view_update_global_category_and_vendor_fee_rules_with_audit_logs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $vendorUser = User::factory()->create(['role' => 'vendor']);

        $category = VendorCategory::create([
            'name' => 'Photography',
            'slug' => 'photography',
            'classification' => 'portfolio',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $vendor = Vendor::factory()->create([
            'user_id' => $vendorUser->id,
            'business_name' => 'Serendib Cinema',
            'category' => 'photography',
            'verification_status' => 'approved',
            'activation_status' => 'active',
        ]);

        VendorPayoutAccount::create([
            'vendor_id' => $vendor->id,
            'bank_name' => 'Commercial Bank',
            'account_holder_name' => 'Serendib Cinema',
            'account_number' => '1234567890',
            'commission_rate' => 5.00,
        ]);

        VendorPayout::create([
            'vendor_id' => $vendor->id,
            'payout_reference' => 'WS-PAY-2026-0001',
            'couple_name' => 'Amaya & Kasun',
            'gross_amount' => 200000,
            'platform_fee' => 10000,
            'net_amount' => 190000,
            'bank_name' => 'Commercial Bank',
            'account_mask' => '•••• •••• 7890',
            'status' => VendorPayout::STATUS_SETTLED,
            'transferred_at' => now(),
        ]);

        // View page
        $this->actingAs($admin)
            ->get(route('admin.platform-settings'))
            ->assertOk()
            ->assertSee('Platform Settings')
            ->assertSee('Serendib Cinema')
            ->assertSee('10,000');

        // Update global rules + sync matching vendor accounts
        $this->actingAs($admin)
            ->put(route('admin.platform-settings.global.update'), [
                'default_commission_rate' => 6.50,
                'deposit_percentage' => 25.00,
                'vat_rate' => 8.00,
                'min_payout_amount' => 10000,
                'escrow_release_schedule' => '50% upfront, 50% post-ceremony',
                'sync_matching_accounts' => '1',
            ])
            ->assertRedirect(route('admin.platform-settings'));

        $this->assertSame('6.50', (string) PlatformSetting::current()->default_commission_rate);
        $this->assertSame('6.50', (string) $vendor->payoutAccount()->first()->commission_rate);

        // Set category override
        $this->actingAs($admin)
            ->patch(route('admin.platform-settings.categories.update', $category), [
                'commission_rate' => 4.25,
            ])
            ->assertRedirect(route('admin.platform-settings'));

        $this->assertSame('4.25', (string) $category->fresh()->commission_rate);

        // Set individual vendor override, then reset to default
        $this->actingAs($admin)
            ->patch(route('admin.platform-settings.vendors.update', $vendor), [
                'mode' => 'custom',
                'commission_rate' => 3.50,
                'release_schedule' => '70% on confirm, 30% on delivery',
            ])
            ->assertRedirect(route('admin.platform-settings'));

        $this->assertSame('3.50', (string) $vendor->payoutAccount()->first()->commission_rate);

        $this->actingAs($admin)
            ->patch(route('admin.platform-settings.vendors.update', $vendor), [
                'mode' => 'reset',
            ])
            ->assertRedirect(route('admin.platform-settings'));

        $this->assertSame('6.50', (string) $vendor->payoutAccount()->first()->commission_rate);

        // Audit logs recorded for all fee mutations
        $this->assertGreaterThanOrEqual(4, AuditLog::query()->where('domain', 'cfg')->count());

        // CSV Export succeeds
        $this->actingAs($admin)
            ->get(route('admin.platform-settings.export'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
