<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorActivationCheck;
use App\Models\VendorApplication;
use App\Models\VendorApplicationDocument;
use App\Models\VendorApplicationEvent;
use Database\Seeders\VendorApplicationDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VendorApplicationDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_seeder_replaces_old_incomplete_demos_with_15_complete_linked_records_and_is_idempotent(): void
    {
        // Create legacy directory vendor that must stay untouched.
        $legacyOwner = User::factory()->create(['email' => 'vendor@weddingsphere.lk', 'role' => 'vendor']);
        $legacyVendor = Vendor::factory()->create([
            'user_id' => $legacyOwner->id,
            'business_name' => 'Silver Frame Studios',
            'slug' => 'silver-frame-studios',
            'verification_status' => 'approved',
            'activation_status' => 'active',
        ]);
        $legacyBefore = $legacyVendor->fresh()->getAttributes();

        // Create an old incomplete demo row with null vendor_id/user_id.
        VendorApplication::factory()->create([
            'demo_key' => 'old-incomplete-demo',
            'vendor_id' => null,
            'user_id' => null,
            'category' => null,
            'status' => 'pending',
        ]);

        // Run seeder twice to prove clean replacement AND idempotency.
        $this->seed(VendorApplicationDemoSeeder::class);
        $this->seed(VendorApplicationDemoSeeder::class);

        $demoApps = VendorApplication::query()
            ->where('record_origin', 'application_demo')
            ->with(['vendor.activationChecks', 'user', 'documents', 'events'])
            ->get();

        $this->assertCount(15, $demoApps);
        $this->assertSame(0, VendorApplication::where('demo_key', 'old-incomplete-demo')->count());
        $this->assertSame(0, VendorApplication::where('record_origin', 'live')->count());

        // Legacy directory vendor is completely untouched.
        $this->assertSame($legacyBefore, $legacyVendor->fresh()->getAttributes());

        // Exactly 15 demo vendors and 15 demo vendor users exist (no duplicates).
        $this->assertSame(
            15,
            Vendor::where('contact_email', 'like', VendorApplicationDemoSeeder::DEMO_EMAIL_PREFIX.'%')->count(),
        );
        $this->assertSame(
            15,
            User::where('email', 'like', VendorApplicationDemoSeeder::DEMO_EMAIL_PREFIX.'%')->count(),
        );

        // 20 versioned documents (15 base + 5 replacement versions), all on local disk.
        $this->assertSame(20, VendorApplicationDocument::count());
        $this->assertSame(0, VendorApplicationDocument::where('disk', '!=', 'local')->count());
        $this->assertSame([], Storage::disk('public')->allFiles());

        // Status distribution matches blueprint scenarios.
        $statusCounts = $demoApps->groupBy('status')->map->count()->all();
        $this->assertSame(7, $statusCounts['pending']);
        $this->assertSame(3, $statusCounts['documents_requested']);
        $this->assertSame(3, $statusCounts['approved']);
        $this->assertSame(2, $statusCounts['rejected']);

        foreach ($demoApps as $app) {
            $this->assertNotNull($app->vendor);
            $this->assertNotNull($app->user);
            $this->assertSame('vendor', $app->user->role);
            $this->assertSame('not_ready', $app->vendor->activation_status);
            $this->assertNull($app->vendor->activated_at);
            $this->assertNull($app->vendor->activated_by);
            $this->assertFalse($app->vendor->isPubliclyVisible());
            $this->assertSame(
                $app->category,
                Vendor::normalizeCategory($app->category),
                "Non-canonical category on {$app->demo_key}",
            );

            $docs = $app->documents->sortBy('version')->values();
            $this->assertGreaterThanOrEqual(1, $docs->count());

            foreach ($docs as $doc) {
                $this->assertSame('local', $doc->disk);
                $this->assertStringStartsWith('vendor-docs/applications/'.$app->id.'/', $doc->path);
                $this->assertStringEndsWith('.pdf', $doc->path);
                Storage::disk('local')->assertExists($doc->path);
            }

            $latestDoc = $docs->last();
            $this->assertSame($latestDoc->path, $app->vendor->verification_doc_path);

            if ($app->status === 'approved') {
                $this->assertSame('approved', $app->vendor->verification_status);
                $this->assertSame('accepted', $latestDoc->review_status);
                $this->assertSame(4, $app->vendor->activationChecks->count());
            } else {
                $this->assertSame('pending', $app->vendor->verification_status);
            }

            // No fabricated activation events for inactive demo applications.
            $this->assertSame(0, $app->events->where('type', 'activated')->count());
            $this->assertGreaterThanOrEqual(1, $app->events->count());
        }

        // Exact activation check counts across the 3 approved demo apps: 0/4, 2/4, 4/4.
        $checkedCounts = $demoApps
            ->where('status', 'approved')
            ->map(fn (VendorApplication $app): int => $app->vendor->activationChecks->where('is_checked', true)->count())
            ->sort()
            ->values()
            ->all();
        $this->assertSame([0, 2, 4], $checkedCounts);
        $this->assertSame(12, VendorActivationCheck::count());

        // Zero fabricated central AuditLog rows.
        $this->assertSame(0, AuditLog::count());

        // Normal Admin queue displays all 15 demo applications alongside genuine applications with Demo badges.
        $admin = User::factory()->create([
            'name' => 'Demo Seeder Admin',
            'role' => 'admin',
        ]);

        $allQueueResponse = $this->actingAs($admin)
            ->get(route('admin.vendor-applications', ['status' => 'all']))
            ->assertOk();
        $this->assertSame(15, $allQueueResponse->viewData('applications')->total());
        $this->assertSame(7, $allQueueResponse->viewData('counts')['pending']);
        $this->assertSame(3, $allQueueResponse->viewData('counts')['documents_requested']);
        $this->assertSame(3, $allQueueResponse->viewData('counts')['approved']);
        $this->assertSame(2, $allQueueResponse->viewData('counts')['rejected']);
        $this->assertSame(15, $allQueueResponse->viewData('counts')['all']);
        $allQueueResponse->assertSee('data-demo-badge', false);
        $allQueueResponse->assertSee('data-demo-row', false);

        // Demo applications can open in the normal review workflow and download their private documents.
        $sampleApproved = $demoApps->firstWhere('status', 'approved');
        $this->actingAs($admin)
            ->get(route('admin.vendor-applications.show', $sampleApproved->id))
            ->assertOk()
            ->assertSee('data-demo-badge', false)
            ->assertSee('Activation Readiness');
        $this->actingAs($admin)
            ->get(route('admin.vendor-applications.documents.download', [
                $sampleApproved->id,
                $sampleApproved->documents->first()->id,
            ]))->assertOk();

        $this->assertSame(0, VendorApplicationEvent::where('type', 'activated')->count());
    }
}
