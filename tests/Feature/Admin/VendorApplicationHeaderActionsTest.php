<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorApplication;
use App\Models\VendorApplicationDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VendorApplicationHeaderActionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create([
            'name' => 'Header Actions Admin',
            'role' => 'admin',
        ]));
    }

    public function test_application_guidelines_button_opens_real_guidelines_dialog_reflecting_implemented_workflow(): void
    {
        $response = $this->get(route('admin.vendor-applications'))
            ->assertOk()
            ->assertViewIs('admin.vendor-applications');

        $response->assertSee('Application Guidelines');
        $response->assertSee('data-guidelines-open', false);
        $response->assertSee('id="applicationGuidelinesDialog"', false);
        $response->assertSee('data-dialog-close', false);
        $response->assertSee('Close Guidelines');
        $response->assertDontSee('Application Guidelines - demo only');
        $response->assertDontSee('Export Applications - demo only');

        // Workflow guidance accurately reflects Stage 4–6 behaviour.
        $response->assertSee('Pending Review');
        $response->assertSee('Documents Requested');
        $response->assertSee('Approved – Awaiting Activation');
        $response->assertSee('Activated');
        $response->assertSee('Rejected / Incomplete');
        $response->assertSee('Accept Document');
        $response->assertSee('Request Replacement');
        $response->assertSee('Vendor Account Readiness');
        $response->assertSee('Business Profile Completeness');
        $response->assertSee('Required Document Readiness');
        $response->assertSee('Public Profile Readiness');
        $response->assertSee('Activate Vendor');
        $response->assertSee('Approval and activation are separate steps');
        $response->assertSee(route('admin.vendor-applications.export'), false);
    }

    public function test_export_link_preserves_active_filters_on_the_queue_page(): void
    {
        $response = $this->get(route('admin.vendor-applications', [
            'status' => 'approved',
            'category' => 'photography',
            'location' => 'kandy',
            'q' => 'Royal',
            'sort' => 'oldest',
        ]))->assertOk();

        $expectedHref = route('admin.vendor-applications.export', [
            'status' => 'approved',
            'q' => 'Royal',
            'category' => 'photography',
            'location' => 'kandy',
            'sort' => 'oldest',
        ]);

        $response->assertSee('href="'.e($expectedHref).'"', false);
        $response->assertSee('data-export-link', false);
        $response->assertSee('data-export-base="'.e(route('admin.vendor-applications.export')).'"', false);
        $response->assertSee('data-export-has-status="1"', false);
        $response->assertSee('data-export-initial-q="Royal"', false);
        $response->assertSee('syncExportLink()', false);
        $response->assertSee("search.addEventListener('search', syncExportLink)", false);
        $response->assertSee("exportLink.addEventListener('click', syncExportLink)", false);

        // Without explicit query parameters, has-status stays 0 and initial-q is empty.
        $bareResponse = $this->get(route('admin.vendor-applications'))->assertOk();
        $bareResponse->assertSee('data-export-has-status="0"', false);
        $bareResponse->assertSee('data-export-initial-q=""', false);
        $bareResponse->assertSee('href="'.e(route('admin.vendor-applications.export')).'"', false);
    }

    public function test_export_includes_utf8_bom_and_respects_sorting_order(): void
    {
        [$older] = $this->makeApplication([
            'business_name' => 'Older Export Studio',
            'status' => 'pending',
            'created_at' => now()->subDays(10),
        ]);
        [$newer] = $this->makeApplication([
            'business_name' => 'Newer Export Studio',
            'status' => 'pending',
            'created_at' => now()->subDay(),
        ]);

        $newestCsv = $this->get(route('admin.vendor-applications.export', ['sort' => 'newest']))
            ->assertOk()
            ->streamedContent();
        $this->assertTrue(str_starts_with($newestCsv, "\xEF\xBB\xBF"), 'CSV export must start with UTF-8 BOM.');
        $newestRows = $this->parseCsv($newestCsv);
        $this->assertSame((string) $newer->id, $newestRows[1][0]);
        $this->assertSame((string) $older->id, $newestRows[2][0]);

        $oldestCsv = $this->get(route('admin.vendor-applications.export', ['sort' => 'oldest']))
            ->assertOk()
            ->streamedContent();
        $this->assertTrue(str_starts_with($oldestCsv, "\xEF\xBB\xBF"), 'CSV export must start with UTF-8 BOM.');
        $oldestRows = $this->parseCsv($oldestCsv);
        $this->assertSame((string) $older->id, $oldestRows[1][0]);
        $this->assertSame((string) $newer->id, $oldestRows[2][0]);
    }

    public function test_export_downloads_csv_including_live_and_demo_applications_and_excludes_invalid_origins(): void
    {
        [$liveApp, $liveVendor] = $this->makeApplication([
            'business_name' => 'Serendib, "Live" Studio',
            'owner_name' => "Nimal Perera\nLead",
            'contact_email' => 'live@example.lk',
            'category' => 'photography',
            'location' => 'colombo',
            'status' => 'pending',
        ], [
            'verification_status' => 'pending',
            'activation_status' => 'not_ready',
        ]);

        $privatePath = 'vendor-docs/applications/'.$liveApp->id.'/secret-uuid-file.pdf';
        VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $liveApp->id,
            'disk' => 'local',
            'path' => $privatePath,
            'original_name' => 'confidential-doc.pdf',
            'review_status' => 'changes_requested',
            'review_note' => 'PRIVATE_REVIEW_NOTE_DO_NOT_EXPORT',
        ]);
        $liveVendor->update(['verification_doc_path' => $privatePath]);

        $liveApp->events()->create([
            'type' => 'documents_requested',
            'from_status' => 'pending',
            'to_status' => 'documents_requested',
            'actor_name' => 'Admin',
            'actor_role' => 'admin',
            'note' => 'EVENT_NOTE_DO_NOT_EXPORT',
            'created_at' => now(),
        ]);

        [$demoApp] = $this->makeApplication([
            'record_origin' => 'application_demo',
            'demo_key' => 'export-demo-active',
            'business_name' => '=SUM(A1:A2)',
            'owner_name' => ' @FormulaOwner',
            'contact_email' => '+danger@example.lk',
            'category' => 'wedding-halls',
            'location' => 'kalutara',
            'status' => 'approved',
        ], [
            'verification_status' => 'approved',
            'activation_status' => 'active',
        ]);

        VendorApplication::factory()->create([
            'record_origin' => 'unknown_origin',
            'business_name' => 'Must Not Export',
        ]);

        $response = $this->get(route('admin.vendor-applications.export'));

        $response->assertOk();
        $this->assertStringStartsWith('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('weddingsphere-vendor-applications-', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.csv', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $rawCsv = $response->streamedContent();

        // Private paths, document names, and free-text review notes must never leak.
        foreach ([
            $privatePath,
            'secret-uuid-file.pdf',
            'confidential-doc.pdf',
            'PRIVATE_REVIEW_NOTE_DO_NOT_EXPORT',
            'EVENT_NOTE_DO_NOT_EXPORT',
            'Must Not Export',
        ] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $rawCsv);
        }

        $rows = $this->parseCsv($rawCsv);
        $this->assertSame([
            'Application ID',
            'Record Type',
            'Business Name',
            'Vendor Name',
            'Email',
            'Category',
            'District',
            'Application Status',
            'Verification Status',
            'Activation Status',
            'Submission Date',
            'Last Updated Date',
        ], $rows[0]);

        $this->assertCount(3, $rows); // header + live + demo

        $byId = collect(array_slice($rows, 1))->keyBy(0);

        $liveRow = $byId[(string) $liveApp->id];
        $this->assertSame('Live', $liveRow[1]);
        $this->assertSame('Serendib, "Live" Studio', $liveRow[2]);
        $this->assertSame("Nimal Perera\nLead", $liveRow[3]);
        $this->assertSame('live@example.lk', $liveRow[4]);
        $this->assertSame('Photography', $liveRow[5]);
        $this->assertSame('Colombo', $liveRow[6]);
        $this->assertSame('pending', $liveRow[7]);
        $this->assertSame('pending', $liveRow[8]);
        $this->assertSame('not_ready', $liveRow[9]);

        $demoRow = $byId[(string) $demoApp->id];
        $this->assertSame('Demo', $demoRow[1]);
        $this->assertSame("'=SUM(A1:A2)", $demoRow[2]);
        $this->assertSame("' @FormulaOwner", $demoRow[3]);
        $this->assertSame("'+danger@example.lk", $demoRow[4]);
        $this->assertSame('Wedding Halls', $demoRow[5]);
        $this->assertSame('Kalutara', $demoRow[6]);
        $this->assertSame('approved', $demoRow[7]);
        $this->assertSame('approved', $demoRow[8]);
        $this->assertSame('active', $demoRow[9]);
    }

    public function test_export_respects_status_category_district_and_search_filters(): void
    {
        [$awaiting] = $this->makeApplication([
            'business_name' => 'Kandy Awaiting Photography',
            'category' => 'photography',
            'location' => 'kandy',
            'status' => 'approved',
        ], [
            'verification_status' => 'approved',
            'activation_status' => 'not_ready',
        ]);

        $this->makeApplication([
            'business_name' => 'Kandy Active Photography',
            'category' => 'photography',
            'location' => 'kandy',
            'status' => 'approved',
        ], [
            'verification_status' => 'approved',
            'activation_status' => 'active',
        ]);

        $this->makeApplication([
            'business_name' => 'Colombo Pending Catering',
            'category' => 'catering',
            'location' => 'colombo',
            'status' => 'pending',
        ], [
            'verification_status' => 'pending',
            'activation_status' => 'not_ready',
        ]);

        // Status=approved excludes activated vendor, matching the queue tab.
        $approvedCsv = $this->get(route('admin.vendor-applications.export', [
            'status' => 'approved',
            'category' => 'photography',
            'location' => 'Kandy',
            'q' => 'Awaiting',
        ]))->assertOk()->streamedContent();

        $rows = $this->parseCsv($approvedCsv);
        $this->assertCount(2, $rows); // header + 1 row
        $this->assertSame((string) $awaiting->id, $rows[1][0]);

        // All status includes both active and awaiting.
        $allCsv = $this->get(route('admin.vendor-applications.export', ['status' => 'all']))
            ->assertOk()
            ->streamedContent();
        $this->assertCount(4, $this->parseCsv($allCsv));
    }

    /**
     * @return list<list<string>>
     */
    private function parseCsv(string $rawCsv): array
    {
        // Strip UTF-8 BOM before parsing.
        $csv = str_starts_with($rawCsv, "\xEF\xBB\xBF") ? substr($rawCsv, 3) : $rawCsv;
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $csv);
        rewind($stream);

        $rows = [];
        while (($row = fgetcsv($stream, 0, ',', '"', '')) !== false) {
            $rows[] = $row;
        }
        fclose($stream);

        return $rows;
    }

    /**
     * @return array{0: VendorApplication, 1: Vendor, 2: User}
     */
    private function makeApplication(array $applicationOverrides = [], array $vendorOverrides = []): array
    {
        $owner = User::factory()->create([
            'name' => 'Owner '.Str::title(Str::random(6)),
            'role' => 'vendor',
        ]);

        $vendor = Vendor::factory()->create(array_merge([
            'user_id' => $owner->id,
            'business_name' => 'Studio '.Str::title(Str::random(5)),
            'category' => 'photography',
            'location' => 'colombo',
            'verification_status' => 'pending',
            'activation_status' => 'not_ready',
        ], $vendorOverrides));

        $application = VendorApplication::factory()
            ->forVendor($vendor)
            ->create(array_merge([
                'status' => 'pending',
                'business_name' => $vendor->business_name,
                'owner_name' => $owner->name,
                'vendor_type' => $vendor->vendor_type,
                'category' => $vendor->category,
                'category_label' => $vendor->category_label,
                'location' => $vendor->location,
                'location_label' => $vendor->location_label,
            ], $applicationOverrides));

        return [$application, $vendor, $owner];
    }
}
