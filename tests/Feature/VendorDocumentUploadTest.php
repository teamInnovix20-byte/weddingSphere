<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorApplication;
use App\Models\VendorApplicationDocument;
use App\Services\VendorApplicationDecisionService;
use App\Services\VendorApplicationDocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class VendorDocumentUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_authenticated_vendor_can_upload_replacement_and_return_documents_requested_to_pending(): void
    {
        [$application, $vendor, $owner] = $this->makeLive(['status' => 'documents_requested']);
        $v1Path = 'vendor-docs/applications/'.$application->id.'/initial-secret-uuid.pdf';
        Storage::disk('local')->put($v1Path, 'v1-body');

        $v1 = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 1,
            'disk' => 'local',
            'path' => $v1Path,
            'original_name' => 'old-private-cert.pdf',
            'uploaded_by' => $owner->id,
            'review_status' => 'changes_requested',
            'review_note' => 'Please upload a clearer full-page scan.',
        ]);
        $vendor->update(['verification_doc_path' => $v1Path]);

        $response = $this->actingAs($owner)
            ->from(route('vendor.dashboard'))
            ->post(route('vendor.application.documents.store', $application), [
                'verification_doc' => UploadedFile::fake()->create('new-private-cert.pdf', 200, 'application/pdf'),
                'note' => 'Uploaded a clearer scan.',
            ]);

        $response->assertRedirect(route('vendor.dashboard'));
        $response->assertSessionHas('status');
        $this->assertStringContainsString('version 2', (string) session('status'));
        $this->assertStringContainsString('Pending Review', (string) session('status'));

        $this->assertSame('pending', $application->fresh()->status);
        $this->assertSame('superseded', $v1->fresh()->review_status);

        $v2 = VendorApplicationDocument::query()
            ->where('vendor_application_id', $application->id)
            ->where('version', 2)
            ->sole();

        $this->assertSame($v1->id, $v2->supersedes_id);
        $this->assertSame('local', $v2->disk);
        $this->assertSame('submitted', $v2->review_status);
        $this->assertSame($owner->id, $v2->uploaded_by);
        $this->assertSame($v2->path, $vendor->fresh()->verification_doc_path);

        Storage::disk('local')->assertExists($v1Path);
        Storage::disk('local')->assertExists($v2->path);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $event = $application->events()->sole();
        $this->assertSame('documents_submitted', $event->type);
        $this->assertSame($owner->id, $event->actor_id);
        $this->assertSame('Uploaded a clearer scan.', $event->note);

        $log = AuditLog::query()->sole();
        $this->assertSame('vendor.application.document_uploaded', $log->action);
        $this->assertStringNotContainsString($v2->path, json_encode($log->metadata));
        $this->assertStringNotContainsString('new-private-cert.pdf', json_encode($log->metadata));
    }

    public function test_upload_while_pending_keeps_application_pending(): void
    {
        [$application, , $owner] = $this->makeLive(['status' => 'pending']);

        $this->actingAs($owner)
            ->from(route('vendor.dashboard'))
            ->post(route('vendor.application.documents.store', $application), [
                'verification_doc' => UploadedFile::fake()->create('first.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect(route('vendor.dashboard'))
            ->assertSessionHas('status');

        $this->assertSame('pending', $application->fresh()->status);
        $this->assertSame(1, $application->documents()->count());
        $this->assertSame(1, $application->documents()->sole()->version);
    }

    public function test_another_vendor_cannot_upload_to_someone_elses_application(): void
    {
        [$targetApplication, $targetVendor] = $this->makeLive(['status' => 'pending']);
        [, , $otherVendorUser] = $this->makeLive(['status' => 'pending']);

        $this->actingAs($otherVendorUser)
            ->post(route('vendor.application.documents.store', $targetApplication), [
                'verification_doc' => UploadedFile::fake()->create('intrusion.pdf', 100, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->assertSame(0, $targetApplication->documents()->count());
        $this->assertSame(0, $targetApplication->events()->count());
        $this->assertSame(0, AuditLog::count());
        $this->assertNull($targetVendor->fresh()->verification_doc_path);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_unauthenticated_user_cannot_access_vendor_upload_endpoint(): void
    {
        [$application] = $this->makeLive(['status' => 'pending']);

        $this->post(route('vendor.application.documents.store', $application), [
            'verification_doc' => UploadedFile::fake()->create('guest.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('login'));

        $this->assertSame(0, $application->documents()->count());
        $this->assertSame(0, AuditLog::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_unowned_demo_and_invalid_origin_application_uploads_are_rejected(): void
    {
        [, , $vendorUser] = $this->makeLive(['status' => 'pending']);
        $unownedDemo = VendorApplication::factory()->create(['status' => 'pending']);
        $invalidOrigin = VendorApplication::factory()->create([
            'record_origin' => 'unknown_origin',
            'status' => 'pending',
        ]);

        $this->actingAs($vendorUser)
            ->post(route('vendor.application.documents.store', $unownedDemo), [
                'verification_doc' => UploadedFile::fake()->create('demo.pdf', 100, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->actingAs($vendorUser)
            ->post(route('vendor.application.documents.store', $invalidOrigin), [
                'verification_doc' => UploadedFile::fake()->create('invalid.pdf', 100, 'application/pdf'),
            ])
            ->assertNotFound();

        $this->assertSame(0, $unownedDemo->documents()->count());
        $this->assertSame(0, $invalidOrigin->documents()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_upload_is_blocked_for_approved_and_rejected_applications(): void
    {
        [$approved, , $approvedOwner] = $this->makeLive(['status' => 'approved']);
        [$rejected, , $rejectedOwner] = $this->makeLive(['status' => 'rejected']);

        foreach ([[$approved, $approvedOwner, 'approved'], [$rejected, $rejectedOwner, 'rejected']] as [$application, $owner, $status]) {
            $this->actingAs($owner)
                ->from(route('vendor.dashboard'))
                ->post(route('vendor.application.documents.store', $application), [
                    'verification_doc' => UploadedFile::fake()->create('late.pdf', 100, 'application/pdf'),
                ])
                ->assertRedirect(route('vendor.dashboard'))
                ->assertSessionHasErrors('status');

            $this->assertSame($status, $application->fresh()->status);
            $this->assertSame(0, $application->documents()->count());
        }

        $this->assertSame(0, AuditLog::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_invalid_and_missing_files_are_rejected_without_side_effects(): void
    {
        [$application, , $owner] = $this->makeLive(['status' => 'pending']);

        $this->actingAs($owner)
            ->from(route('vendor.dashboard'))
            ->post(route('vendor.application.documents.store', $application), [])
            ->assertRedirect(route('vendor.dashboard'))
            ->assertSessionHasErrors('verification_doc');

        $this->actingAs($owner)
            ->from(route('vendor.dashboard'))
            ->post(route('vendor.application.documents.store', $application), [
                'verification_doc' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
            ])
            ->assertRedirect(route('vendor.dashboard'))
            ->assertSessionHasErrors('verification_doc');

        $this->actingAs($owner)
            ->from(route('vendor.dashboard'))
            ->post(route('vendor.application.documents.store', $application), [
                'verification_doc' => UploadedFile::fake()->create('huge.pdf', 5121, 'application/pdf'),
            ])
            ->assertRedirect(route('vendor.dashboard'))
            ->assertSessionHasErrors('verification_doc');

        $this->assertSame(0, $application->documents()->count());
        $this->assertSame(0, AuditLog::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_dashboard_displays_status_version_escaped_review_note_and_form_without_leaking_private_paths_or_download_links(): void
    {
        [$application, $vendor, $owner] = $this->makeLive(['status' => 'documents_requested']);
        $privatePath = 'vendor-docs/applications/'.$application->id.'/secret-uuid-9876.pdf';

        VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 2,
            'disk' => 'local',
            'path' => $privatePath,
            'original_name' => 'confidential-nic-scan.pdf',
            'uploaded_by' => $owner->id,
            'review_status' => 'changes_requested',
            'review_note' => '<script>alert("xss")</script> Please upload a clearer certificate.',
        ]);
        $vendor->update(['verification_doc_path' => $privatePath]);

        $response = $this->actingAs($owner)
            ->get(route('vendor.dashboard'))
            ->assertOk();

        $response->assertSee('Verification Document');
        $response->assertSee('Replacement Requested');
        $response->assertSee('Version 2');
        $response->assertSee('Administrator Review Note');
        $response->assertSee('Please upload a clearer certificate.');
        $response->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
        $response->assertDontSee('<script>alert("xss")</script>', false);
        $response->assertSee('enctype="multipart/form-data"', false);
        $response->assertSee('5 MB');
        $response->assertSee('PDF, JPG, JPEG, or PNG');
        $response->assertSee(route('vendor.application.documents.store', $application), false);

        // Private paths, internal filenames and download links must never be exposed.
        $response->assertDontSee('vendor-docs/applications/'.$application->id);
        $response->assertDontSee('secret-uuid-9876.pdf');
        $response->assertDontSee('confidential-nic-scan.pdf');
        $response->assertDontSee('/storage/vendor-docs');
        $response->assertDontSee('Download');
        $response->assertDontSee('download');
    }

    public function test_dashboard_hides_upload_form_when_application_is_approved_or_rejected(): void
    {
        [$approved, , $approvedOwner] = $this->makeLive(['status' => 'approved']);
        VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $approved->id,
            'version' => 1,
            'disk' => 'local',
            'uploaded_by' => $approvedOwner->id,
            'review_status' => 'accepted',
        ]);

        $approvedResponse = $this->actingAs($approvedOwner)
            ->get(route('vendor.dashboard'))
            ->assertOk();

        $approvedResponse->assertSee('Accepted');
        $approvedResponse->assertSee('Version 1');
        $approvedResponse->assertSee('Document uploads are closed');
        $approvedResponse->assertDontSee(route('vendor.application.documents.store', $approved), false);

        [$rejected, , $rejectedOwner] = $this->makeLive(['status' => 'rejected']);

        $rejectedResponse = $this->actingAs($rejectedOwner)
            ->get(route('vendor.dashboard'))
            ->assertOk();

        $rejectedResponse->assertSee('Not Uploaded');
        $rejectedResponse->assertSee('Document uploads are closed');
        $rejectedResponse->assertDontSee(route('vendor.application.documents.store', $rejected), false);
    }

    public function test_dashboard_displays_application_level_document_request_instructions_without_document(): void
    {
        [$application, , $owner] = $this->makeLive(['status' => 'pending']);

        app(VendorApplicationDecisionService::class)->requestDocuments(
            $application,
            null,
            'Please upload a clear scan of your Business Registration Certificate.',
        );

        $response = $this->actingAs($owner)
            ->get(route('vendor.dashboard'))
            ->assertOk();

        $response->assertSee('Documents Requested');
        $response->assertSee('Additional verification documents have been requested for your application.');
        $response->assertSee('Administrator Review Note');
        $response->assertSee('Please upload a clear scan of your Business Registration Certificate.');
        $response->assertSee(route('vendor.application.documents.store', $application), false);
        $response->assertDontSee('download');
        $response->assertDontSee('Download');
    }

    public function test_dashboard_displays_latest_application_level_request_even_when_existing_document_is_accepted(): void
    {
        [$application, $vendor, $owner] = $this->makeLive(['status' => 'pending']);
        $privatePath = 'vendor-docs/applications/'.$application->id.'/accepted-v2-secret.pdf';
        Storage::disk('local')->put($privatePath, 'accepted-pdf');

        VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 2,
            'disk' => 'local',
            'path' => $privatePath,
            'original_name' => 'old-accepted-br.pdf',
            'uploaded_by' => $owner->id,
            'review_status' => 'accepted',
            'review_note' => 'Previous document accepted.',
        ]);
        $vendor->update(['verification_doc_path' => $privatePath]);

        app(VendorApplicationDecisionService::class)->requestDocuments(
            $application,
            null,
            'Please provide the renewed 2026 business registration extract.',
        );

        $response = $this->actingAs($owner)
            ->get(route('vendor.dashboard'))
            ->assertOk();

        $response->assertSee('Documents Requested');
        $response->assertSee('Administrator Review Note');
        $response->assertSee('Please provide the renewed 2026 business registration extract.');
        $response->assertDontSee('Previous document accepted.');
        $response->assertDontSee('vendor-docs/applications/'.$application->id);
        $response->assertDontSee('accepted-v2-secret.pdf');
        $response->assertDontSee('old-accepted-br.pdf');
        $response->assertDontSee('download');
        $response->assertDontSee('Download');
    }

    public function test_repeated_document_requests_display_only_latest_note_and_preserve_history(): void
    {
        [$application, , $owner] = $this->makeLive(['status' => 'pending']);
        $decisionService = app(VendorApplicationDecisionService::class);

        $decisionService->requestDocuments(
            $application,
            null,
            'First request: upload your NIC front and back.',
        );

        $this->travel(5)->minutes();

        $decisionService->requestDocuments(
            $application,
            null,
            'Latest request: upload the certified business registration copy.',
        );

        $events = $application->events()
            ->where('type', 'documents_requested')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $events);
        $this->assertSame('First request: upload your NIC front and back.', $events[0]->note);
        $this->assertSame('Latest request: upload the certified business registration copy.', $events[1]->note);

        $response = $this->actingAs($owner)
            ->get(route('vendor.dashboard'))
            ->assertOk();

        $response->assertSee('Latest request: upload the certified business registration copy.');
        $section = $this->verificationDocumentSection($response);
        $this->assertStringContainsString('Latest request: upload the certified business registration copy.', $section);
        $this->assertStringNotContainsString('First request: upload your NIC front and back.', $section);
    }

    public function test_individual_document_replacement_note_displays_and_newer_application_request_takes_precedence(): void
    {
        [$application, $vendor, $owner] = $this->makeLive(['status' => 'pending']);
        $v1Path = 'vendor-docs/applications/'.$application->id.'/initial-doc.pdf';
        Storage::disk('local')->put($v1Path, 'v1-body');

        $v1 = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 1,
            'disk' => 'local',
            'path' => $v1Path,
            'original_name' => 'initial-doc.pdf',
            'uploaded_by' => $owner->id,
            'review_status' => 'submitted',
        ]);
        $vendor->update(['verification_doc_path' => $v1Path]);

        app(VendorApplicationDocumentService::class)->requestReplacement(
            $application,
            $v1,
            null,
            'Document replacement note: the corner stamp is cropped.',
        );

        $firstResponse = $this->actingAs($owner)
            ->get(route('vendor.dashboard'))
            ->assertOk();

        $firstResponse->assertSee('Replacement Requested');
        $firstResponse->assertSee('Administrator Review Note');
        $firstResponse->assertSee('Document replacement note: the corner stamp is cropped.');

        $this->travel(5)->minutes();

        app(VendorApplicationDecisionService::class)->requestDocuments(
            $application->fresh(),
            null,
            'Updated request: submit both the full stamp page and the schedule page.',
        );

        $secondResponse = $this->actingAs($owner)
            ->get(route('vendor.dashboard'))
            ->assertOk();

        $secondResponse->assertSee('Updated request: submit both the full stamp page and the schedule page.');
        $section = $this->verificationDocumentSection($secondResponse);
        $this->assertStringContainsString('Updated request: submit both the full stamp page and the schedule page.', $section);
        $this->assertStringNotContainsString('Document replacement note: the corner stamp is cropped.', $section);
    }

    public function test_after_replacement_upload_dashboard_clears_request_alert_and_shows_awaiting_review(): void
    {
        [$application, $vendor, $owner] = $this->makeLive(['status' => 'pending']);
        $v1Path = 'vendor-docs/applications/'.$application->id.'/v1-to-replace.pdf';
        Storage::disk('local')->put($v1Path, 'v1-body');

        $v1 = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 1,
            'disk' => 'local',
            'path' => $v1Path,
            'original_name' => 'old-br.pdf',
            'uploaded_by' => $owner->id,
            'review_status' => 'submitted',
        ]);
        $vendor->update(['verification_doc_path' => $v1Path]);

        app(VendorApplicationDecisionService::class)->requestDocuments(
            $application,
            null,
            'Please upload a readable high-resolution scan.',
        );

        $this->actingAs($owner)
            ->from(route('vendor.dashboard'))
            ->post(route('vendor.application.documents.store', $application), [
                'verification_doc' => UploadedFile::fake()->create('readable-br.pdf', 180, 'application/pdf'),
            ])
            ->assertRedirect(route('vendor.dashboard'));

        $this->assertSame('pending', $application->fresh()->status);
        $this->assertSame('superseded', $v1->fresh()->review_status);

        $v2 = $application->documents()->where('version', 2)->sole();
        $this->assertSame('submitted', $v2->review_status);
        $this->assertSame($v1->id, $v2->supersedes_id);

        $response = $this->actingAs($owner)
            ->get(route('vendor.dashboard'))
            ->assertOk();

        $response->assertSee('Submitted');
        $response->assertSee('Version 2');
        $response->assertSee('Awaiting Administrator Review');
        $response->assertSee('Your latest verification document (Version 2) has been submitted and is awaiting administrator review.');
        $section = $this->verificationDocumentSection($response);
        $this->assertStringNotContainsString('Please upload a readable high-resolution scan.', $section);
        $this->assertStringNotContainsString('Administrator Review Note', $section);
    }

    public function test_vendor_cannot_see_another_vendors_document_request_instructions(): void
    {
        [$otherApplication] = $this->makeLive(['status' => 'pending']);
        [, , $viewer] = $this->makeLive(['status' => 'pending']);

        app(VendorApplicationDecisionService::class)->requestDocuments(
            $otherApplication,
            null,
            'Confidential instruction exclusively for another vendor.',
        );

        $response = $this->actingAs($viewer)
            ->get(route('vendor.dashboard'))
            ->assertOk();

        $response->assertDontSee('Confidential instruction exclusively for another vendor.');
        $response->assertDontSee('Administrator Review Note');
    }

    public function test_dashboard_displays_document_request_instructions_for_owned_demo_application(): void
    {
        $owner = User::factory()->create([
            'name' => 'Demo Owner',
            'role' => 'vendor',
        ]);
        $vendor = Vendor::factory()->create([
            'user_id' => $owner->id,
            'verification_status' => 'pending',
            'activation_status' => 'not_ready',
        ]);
        $demoApplication = VendorApplication::factory()
            ->forVendor($vendor)
            ->create([
                'record_origin' => 'application_demo',
                'status' => 'documents_requested',
                'business_name' => $vendor->business_name,
                'owner_name' => $owner->name,
                'vendor_type' => $vendor->vendor_type,
                'category' => $vendor->category,
                'category_label' => $vendor->category_label,
                'location' => $vendor->location,
                'location_label' => $vendor->location_label,
            ]);

        $demoApplication->events()->create([
            'type' => 'documents_requested',
            'from_status' => 'pending',
            'to_status' => 'documents_requested',
            'actor_name' => 'System Administrator',
            'actor_role' => 'admin',
            'note' => 'Demo instruction: upload your updated trade licence.',
        ]);

        $response = $this->actingAs($owner)
            ->get(route('vendor.dashboard'))
            ->assertOk();

        $response->assertSee('Documents Requested');
        $response->assertSee('Administrator Review Note');
        $response->assertSee('Demo instruction: upload your updated trade licence.');
    }

    private function verificationDocumentSection(TestResponse $response): string
    {
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$response->getContent());

        $node = (new \DOMXPath($dom))
            ->query('//section[@aria-labelledby="verification-document-heading"]')
            ->item(0);

        $this->assertNotNull($node, 'The verification document section was not rendered.');

        return (string) $dom->saveHTML($node);
    }

    /**
     * @return array{0: VendorApplication, 1: Vendor, 2: User}
     */
    private function makeLive(array $snapshot = []): array
    {
        $owner = User::factory()->create([
            'name' => 'Owner '.Str::title(Str::random(6)),
            'role' => 'vendor',
        ]);

        $vendor = Vendor::factory()->create([
            'user_id' => $owner->id,
            'verification_status' => 'pending',
            'activation_status' => 'not_ready',
        ]);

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
            ], $snapshot));

        return [$application, $vendor, $owner];
    }
}
