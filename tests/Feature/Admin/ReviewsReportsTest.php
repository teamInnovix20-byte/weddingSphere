<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\ModerationReport;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewsReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_reviews_reports(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($vendor)
            ->get(route('admin.reviews-reports'))
            ->assertForbidden();
    }

    public function test_admin_can_moderate_reviews_recalculate_vendor_rating_and_resolve_reports(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $vendorUser = User::factory()->create(['role' => 'vendor']);
        $couple = User::factory()->create(['role' => 'couple']);

        $vendor = Vendor::factory()->create([
            'user_id' => $vendorUser->id,
            'business_name' => 'Lotus Blossom Florals',
            'category' => 'floral-decorations',
            'rating' => 3.00,
            'reviews_count' => 2,
            'verification_status' => 'approved',
            'activation_status' => 'active',
        ]);

        $goodReview = VendorReview::create([
            'vendor_id' => $vendor->id,
            'user_id' => $couple->id,
            'couple_name' => 'Amaya & Kasun',
            'title' => 'Stunning Poruwa floral styling',
            'body' => 'Every lotus garland arrived fresh on time.',
            'rating' => 5.00,
            'is_verified' => true,
        ]);

        $badReview = VendorReview::create([
            'vendor_id' => $vendor->id,
            'couple_name' => 'Unknown Reviewer',
            'title' => 'Spam promo link review',
            'body' => 'Suspicious off-platform promo text.',
            'rating' => 1.00,
            'is_verified' => false,
        ]);

        // Reviews moderation view
        $this->actingAs($admin)
            ->get(route('admin.reviews-reports', ['tab' => 'reviews']))
            ->assertOk()
            ->assertSee('Stunning Poruwa floral styling')
            ->assertSee('Spam promo link review');

        // Hide the bad review -> recalculates vendor rating to 5.00 (1 review)
        $this->actingAs($admin)
            ->post(route('admin.reviews-reports.reviews.moderate', $badReview), [
                'action' => 'hide',
                'moderation_note' => 'Confirmed promotional spam.',
            ])
            ->assertRedirect(route('admin.reviews-reports', ['tab' => 'reviews']));

        $this->assertSame('hidden', $badReview->fresh()->moderation_status);
        $this->assertSame('5.00', number_format((float) $vendor->fresh()->rating, 2));
        $this->assertSame(1, (int) $vendor->fresh()->reviews_count);

        // Public storefront hides hidden review while keeping published review
        $this->get(route('vendors.show', $vendor))
            ->assertOk()
            ->assertSee('Stunning Poruwa floral styling')
            ->assertDontSee('Spam promo link review');

        // Create and resolve a compliance report linked to the review
        $this->actingAs($admin)
            ->post(route('admin.reviews-reports.reports.store'), [
                'target_type' => 'review',
                'vendor_id' => $vendor->id,
                'vendor_review_id' => $goodReview->id,
                'category' => 'fake_review',
                'severity' => 'high',
                'title' => 'Verify couple booking ownership',
                'description' => 'Audit check requested for high-value booking review.',
            ])
            ->assertRedirect(route('admin.reviews-reports', ['tab' => 'reports']));

        $report = ModerationReport::query()->latest('id')->firstOrFail();
        $this->assertSame(ModerationReport::STATUS_OPEN, $report->status);

        // Transition to investigating, then resolve
        $this->actingAs($admin)
            ->patch(route('admin.reviews-reports.reports.update', $report), [
                'status' => ModerationReport::STATUS_INVESTIGATING,
            ])
            ->assertRedirect(route('admin.reviews-reports', ['tab' => 'reports']));

        $this->actingAs($admin)
            ->patch(route('admin.reviews-reports.reports.update', $report), [
                'status' => ModerationReport::STATUS_RESOLVED,
                'resolution_action' => 'review_restored',
                'resolution_note' => 'Booking verified against WS-INQ invoice.',
            ])
            ->assertRedirect(route('admin.reviews-reports', ['tab' => 'reports']));

        $this->assertSame(ModerationReport::STATUS_RESOLVED, $report->fresh()->status);
        $this->assertSame('published', $goodReview->fresh()->moderation_status);
        $this->assertGreaterThanOrEqual(3, AuditLog::query()->where('domain', 'int')->count());

        // Exports work cleanly
        $this->actingAs($admin)->get(route('admin.reviews-reports.reviews.export'))->assertOk();
        $this->actingAs($admin)->get(route('admin.reviews-reports.reports.export'))->assertOk();
    }
}
