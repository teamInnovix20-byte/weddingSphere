<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorApplication;
use App\Models\VendorApplicationDocument;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class VendorApplicationDocumentAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->admin = User::factory()->create([
            'name' => 'Document Review Admin',
            'role' => 'admin',
        ]);
        $this->actingAs($this->admin);
    }

    public function test_admin_can_accept_latest_document_without_approving_application(): void
    {
        [$application, $vendor, $owner] = $this->makeLive(['status' => 'pending']);
        $document = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 1,
            'disk' => 'local',
            'path' => 'vendor-docs/applications/'.$application->id.'/cert-v1.pdf',
            'original_name' => 'business-cert.pdf',
            'uploaded_by' => $owner->id,
            'review_status' => 'submitted',
        ]);

        $showUrl = route('admin.vendor-applications.show', $application->getKey());

        $this->from($showUrl)
            ->post(route('admin.vendor-applications.documents.accept', [$application->getKey(), $document->getKey()]), [
                'note' => '  Registration certificate verified.  ',
            ])
            ->assertRedirect($showUrl)
            ->assertSessionHas('status', 'Verification document version 1 accepted.');

        $document->refresh();
        $this->assertSame('accepted', $document->review_status);
        $this->assertSame($this->admin->getKey(), $document->reviewed_by);
        $this->assertNotNull($document->reviewed_at);
        $this->assertSame('Registration certificate verified.', $document->review_note);

        // Application approval remains a separate step.
        $this->assertSame('pending', $application->fresh()->status);
        $this->assertSame('pending', $vendor->fresh()->verification_status);
        $this->assertSame('not_ready', $vendor->fresh()->activation_status);
        $this->assertFalse($vendor->fresh()->isPubliclyVisible());

        $event = $application->events()->sole();
        $this->assertSame('document_accepted', $event->type);
        $this->assertSame($this->admin->getKey(), $event->actor_id);
        $this->assertSame($this->admin->name, $event->actor_name);
        $this->assertSame('admin', $event->actor_role);
        $this->assertSame('Registration certificate verified.', $event->note);

        $log = AuditLog::query()->sole();
        $this->assertSame('vendor.application.document_accepted', $log->action);
        $this->assertSame('human', $log->actor_type);
        $this->assertSame($this->admin->getKey(), $log->actor_id);
        $this->assertSame($this->admin->name, $log->actor_name);
        $this->assertSame('admin', $log->actor_role);
        $this->assertStringNotContainsString('Registration certificate verified.', json_encode($log->metadata));
        $this->assertStringNotContainsString('business-cert.pdf', json_encode($log->metadata));
        $this->assertStringNotContainsString($document->path, json_encode($log->metadata));
        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);
    }

    public function test_authenticated_admin_accept_preserves_actor_attribution(): void
    {
        $admin = User::factory()->create(['name' => 'Reviewer One', 'role' => 'admin']);
        [$application, , $owner] = $this->makeLive(['status' => 'pending']);
        $document = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 1,
            'disk' => 'local',
            'uploaded_by' => $owner->id,
            'review_status' => 'submitted',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.vendor-applications.documents.accept', [$application->getKey(), $document->getKey()]), [])
            ->assertRedirect(route('admin.vendor-applications.show', $application->getKey()))
            ->assertSessionHas('status');

        $this->assertSame($admin->id, $document->fresh()->reviewed_by);
        $event = $application->events()->sole();
        $this->assertSame($admin->id, $event->actor_id);
        $this->assertSame('Reviewer One', $event->actor_name);
        $this->assertSame('admin', $event->actor_role);
    }

    public function test_request_replacement_requires_note_and_transitions_pending_to_documents_requested(): void
    {
        [$application, $vendor, $owner] = $this->makeLive(['status' => 'pending']);
        $document = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 1,
            'disk' => 'local',
            'path' => 'vendor-docs/applications/'.$application->id.'/blurry.pdf',
            'original_name' => 'blurry-scan.pdf',
            'uploaded_by' => $owner->id,
            'review_status' => 'submitted',
        ]);

        $showUrl = route('admin.vendor-applications.show', $application->getKey());

        foreach ([[], ['note' => '     ']] as $payload) {
            $this->from($showUrl)
                ->post(route('admin.vendor-applications.documents.request-replacement', [$application->getKey(), $document->getKey()]), $payload)
                ->assertRedirect($showUrl)
                ->assertSessionHasErrors('note');
        }

        $this->assertSame('submitted', $document->fresh()->review_status);
        $this->assertSame('pending', $application->fresh()->status);
        $this->assertSame(0, AuditLog::count());

        $this->from($showUrl)
            ->post(route('admin.vendor-applications.documents.request-replacement', [$application->getKey(), $document->getKey()]), [
                'note' => '  Image is unreadable; upload a clearer PDF.  ',
            ])
            ->assertRedirect($showUrl)
            ->assertSessionHas('status', 'Replacement requested for verification document version 1.');

        $document->refresh();
        $this->assertSame('changes_requested', $document->review_status);
        $this->assertSame($this->admin->getKey(), $document->reviewed_by);
        $this->assertNotNull($document->reviewed_at);
        $this->assertSame('Image is unreadable; upload a clearer PDF.', $document->review_note);
        $this->assertSame('documents_requested', $application->fresh()->status);

        $event = $application->events()->sole();
        $this->assertSame('documents_requested', $event->type);
        $this->assertSame('pending', $event->from_status);
        $this->assertSame('documents_requested', $event->to_status);
        $this->assertSame($this->admin->getKey(), $event->actor_id);
        $this->assertSame($this->admin->name, $event->actor_name);
        $this->assertSame('admin', $event->actor_role);
        $this->assertSame('Image is unreadable; upload a clearer PDF.', $event->note);

        $log = AuditLog::query()->sole();
        $this->assertSame('vendor.application.document_replacement_requested', $log->action);
        $this->assertSame($vendor->id, $log->metadata['vendor_id']);
        $this->assertSame($document->id, $log->metadata['document_id']);
        $this->assertArrayNotHasKey('note', $log->metadata);
        $this->assertStringNotContainsString('Image is unreadable; upload a clearer PDF.', json_encode($log->metadata));
        $this->assertStringNotContainsString('blurry-scan.pdf', json_encode($log->metadata));
        $this->assertStringNotContainsString($document->path, json_encode($log->metadata));
    }

    public function test_superseded_documents_and_finalized_applications_cannot_be_reviewed(): void
    {
        [$application, , $owner] = $this->makeLive(['status' => 'pending']);
        $v1 = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 1,
            'disk' => 'local',
            'uploaded_by' => $owner->id,
            'review_status' => 'superseded',
        ]);
        VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 2,
            'supersedes_id' => $v1->id,
            'disk' => 'local',
            'uploaded_by' => $owner->id,
            'review_status' => 'submitted',
        ]);

        $showUrl = route('admin.vendor-applications.show', $application->getKey());

        $this->from($showUrl)
            ->post(route('admin.vendor-applications.documents.accept', [$application->getKey(), $v1->getKey()]), [])
            ->assertRedirect($showUrl)
            ->assertSessionHasErrors('document');

        $this->from($showUrl)
            ->post(route('admin.vendor-applications.documents.request-replacement', [$application->getKey(), $v1->getKey()]), [
                'note' => 'Replace old version.',
            ])
            ->assertRedirect($showUrl)
            ->assertSessionHasErrors('document');

        foreach (['approved', 'rejected'] as $status) {
            [$finalized, , $finalizedOwner] = $this->makeLive(['status' => $status]);
            $doc = VendorApplicationDocument::factory()->create([
                'vendor_application_id' => $finalized->id,
                'version' => 1,
                'disk' => 'local',
                'uploaded_by' => $finalizedOwner->id,
                'review_status' => 'submitted',
            ]);

            $this->from(route('admin.vendor-applications.show', $finalized->getKey()))
                ->post(route('admin.vendor-applications.documents.accept', [$finalized->getKey(), $doc->getKey()]), [])
                ->assertSessionHasErrors('status');

            $this->from(route('admin.vendor-applications.show', $finalized->getKey()))
                ->post(route('admin.vendor-applications.documents.request-replacement', [$finalized->getKey(), $doc->getKey()]), [
                    'note' => 'Try changing finalized.',
                ])
                ->assertSessionHasErrors('status');

            $this->assertSame($status, $finalized->fresh()->status);
            $this->assertSame('submitted', $doc->fresh()->review_status);
        }

        $this->assertSame('superseded', $v1->fresh()->review_status);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_cross_application_document_and_demo_application_routes_return_404(): void
    {
        [$firstApplication] = $this->makeLive(['status' => 'pending']);
        [$secondApplication] = $this->makeLive(['status' => 'pending']);
        $secondDoc = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $secondApplication->id,
            'version' => 1,
            'disk' => 'local',
            'path' => 'vendor-docs/applications/'.$secondApplication->id.'/second.pdf',
            'review_status' => 'submitted',
        ]);
        Storage::disk('local')->put($secondDoc->path, 'second-body');

        $invalidOrigin = VendorApplication::factory()->create([
            'record_origin' => 'unknown_origin',
            'status' => 'pending',
        ]);
        $invalidDoc = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $invalidOrigin->id,
            'version' => 1,
            'disk' => 'local',
            'path' => 'vendor-docs/applications/'.$invalidOrigin->id.'/invalid.pdf',
            'review_status' => 'submitted',
        ]);
        Storage::disk('local')->put($invalidDoc->path, 'invalid-body');

        // Cross-application mismatch.
        $this->get(route('admin.vendor-applications.documents.download', [$firstApplication->getKey(), $secondDoc->getKey()]))
            ->assertNotFound();
        $this->post(route('admin.vendor-applications.documents.accept', [$firstApplication->getKey(), $secondDoc->getKey()]), [])
            ->assertNotFound();
        $this->post(route('admin.vendor-applications.documents.request-replacement', [$firstApplication->getKey(), $secondDoc->getKey()]), [
            'note' => 'Mismatch.',
        ])->assertNotFound();

        // Invalid record_origin rejected.
        $this->get(route('admin.vendor-applications.documents.download', [$invalidOrigin->getKey(), $invalidDoc->getKey()]))
            ->assertNotFound();
        $this->post(route('admin.vendor-applications.documents.accept', [$invalidOrigin->getKey(), $invalidDoc->getKey()]), [])
            ->assertNotFound();
        $this->post(route('admin.vendor-applications.documents.request-replacement', [$invalidOrigin->getKey(), $invalidDoc->getKey()]), [
            'note' => 'Invalid.',
        ])->assertNotFound();

        // Non-numeric IDs rejected.
        $this->get('/admin/vendor-applications/not-a-number/documents/'.$secondDoc->getKey().'/download')
            ->assertNotFound();
        $this->get('/admin/vendor-applications/'.$secondApplication->getKey().'/documents/not-a-number/download')
            ->assertNotFound();

        $this->assertSame('submitted', $secondDoc->fresh()->review_status);
        $this->assertSame('submitted', $invalidDoc->fresh()->review_status);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_download_streams_private_file_as_attachment_with_safe_headers_and_no_audit_log(): void
    {
        [$application, , $owner] = $this->makeLive(['status' => 'pending']);
        $storedPath = 'vendor-docs/applications/'.$application->id.'/550e8400-e29b-41d4-a716-446655440000.pdf';
        Storage::disk('local')->put($storedPath, '%PDF-1.4 sample private document');

        $document = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 1,
            'disk' => 'local',
            'path' => $storedPath,
            'original_name' => '../../weird"name;copy.pdf',
            'mime' => 'application/pdf',
            'size' => strlen('%PDF-1.4 sample private document'),
            'uploaded_by' => $owner->id,
            'review_status' => 'submitted',
        ]);

        $response = $this->get(route('admin.vendor-applications.documents.download', [$application->getKey(), $document->getKey()]));

        $response->assertOk();
        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringStartsWith('attachment;', $disposition);
        $this->assertStringNotContainsString('550e8400-e29b-41d4-a716-446655440000', $disposition);
        $this->assertStringNotContainsString('vendor-docs/applications/', $disposition);
        $this->assertStringNotContainsString('..', $disposition);
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('%PDF-1.4 sample private document', $response->streamedContent());

        // Downloads must never create a central AuditLogger record.
        $this->assertSame(0, AuditLog::count());
    }

    public function test_download_rejects_missing_files_public_disk_documents_and_paths_outside_application_directory(): void
    {
        [$application, , $owner] = $this->makeLive(['status' => 'pending']);
        [$otherApplication] = $this->makeLive(['status' => 'pending']);

        // Missing file on local disk.
        $missingDoc = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 1,
            'disk' => 'local',
            'path' => 'vendor-docs/applications/'.$application->id.'/missing.pdf',
            'uploaded_by' => $owner->id,
        ]);
        $this->get(route('admin.vendor-applications.documents.download', [$application->getKey(), $missingDoc->getKey()]))
            ->assertNotFound();

        // Public-disk document rejected.
        $publicPath = 'vendor-docs/applications/'.$application->id.'/public-oops.pdf';
        Storage::disk('public')->put($publicPath, 'public-body');
        $publicDoc = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 2,
            'disk' => 'public',
            'path' => $publicPath,
            'uploaded_by' => $owner->id,
        ]);
        $this->get(route('admin.vendor-applications.documents.download', [$application->getKey(), $publicDoc->getKey()]))
            ->assertNotFound();

        // Path pointing to another application's directory rejected.
        $otherPath = 'vendor-docs/applications/'.$otherApplication->id.'/secret.pdf';
        Storage::disk('local')->put($otherPath, 'other-body');
        $otherPathDoc = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 3,
            'disk' => 'local',
            'path' => $otherPath,
            'uploaded_by' => $owner->id,
        ]);
        $this->get(route('admin.vendor-applications.documents.download', [$application->getKey(), $otherPathDoc->getKey()]))
            ->assertNotFound();

        // Traversal path rejected.
        $traversalDoc = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 4,
            'disk' => 'local',
            'path' => 'vendor-docs/applications/'.$application->id.'/../'.$otherApplication->id.'/secret.pdf',
            'uploaded_by' => $owner->id,
        ]);
        $this->get(route('admin.vendor-applications.documents.download', [$application->getKey(), $traversalDoc->getKey()]))
            ->assertNotFound();

        // Subdirectory or outside vendor-docs rejected.
        $outsidePath = 'other-folder/file.pdf';
        Storage::disk('local')->put($outsidePath, 'outside-body');
        $outsideDoc = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 5,
            'disk' => 'local',
            'path' => $outsidePath,
            'uploaded_by' => $owner->id,
        ]);
        $this->get(route('admin.vendor-applications.documents.download', [$application->getKey(), $outsideDoc->getKey()]))
            ->assertNotFound();

        $this->assertSame(0, AuditLog::count());
    }

    public function test_review_page_displays_current_document_history_download_links_and_eligible_actions_without_leaking_paths(): void
    {
        [$application, $vendor, $owner] = $this->makeLive(['status' => 'pending']);

        $v1Path = 'vendor-docs/applications/'.$application->id.'/11111111-1111-4111-8111-111111111111.pdf';
        $v2Path = 'vendor-docs/applications/'.$application->id.'/22222222-2222-4222-8222-222222222222.pdf';

        $v1 = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 1,
            'disk' => 'local',
            'path' => $v1Path,
            'original_name' => 'first-br-scan.pdf',
            'mime' => 'application/pdf',
            'size' => 102400,
            'uploaded_by' => $owner->id,
            'review_status' => 'superseded',
            'review_note' => 'Corners cut off.',
        ]);
        $v2 = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 2,
            'supersedes_id' => $v1->id,
            'disk' => 'local',
            'path' => $v2Path,
            'original_name' => 'second-br-scan.pdf',
            'mime' => 'application/pdf',
            'size' => 204800,
            'uploaded_by' => $owner->id,
            'review_status' => 'submitted',
        ]);
        $vendor->update(['verification_doc_path' => $v2Path]);

        $response = $this->get(route('admin.vendor-applications.show', $application->getKey()))
            ->assertOk()
            ->assertViewIs('admin.vendor-application-review');

        // Documents ordered version descending and path column omitted.
        $loadedDocs = $response->viewData('application')->documents;
        $this->assertSame([$v2->id, $v1->id], $loadedDocs->pluck('id')->all());
        $this->assertArrayNotHasKey('path', $loadedDocs->first()->getAttributes());
        $this->assertArrayNotHasKey('path', $loadedDocs->last()->getAttributes());

        // Current document details and actions.
        $response->assertSee('second-br-scan.pdf');
        $response->assertSee('Verification Document');
        $response->assertSee('Version 2');
        $response->assertSee('Current');
        $response->assertSee('Submitted');
        $response->assertSee(route('admin.vendor-applications.documents.download', [$application->getKey(), $v2->getKey()]), false);
        $response->assertSee(route('admin.vendor-applications.documents.accept', [$application->getKey(), $v2->getKey()]), false);
        $response->assertSee(route('admin.vendor-applications.documents.request-replacement', [$application->getKey(), $v2->getKey()]), false);
        $response->assertSee('Accept Document');
        $response->assertSee('Request Replacement');
        $response->assertSee('id="documentReplacementDialog"', false);
        $response->assertSee('required', false);
        $response->assertSee('recorded in the application history and shown to the vendor');
        $response->assertSee('it does not approve or activate the vendor application');

        // Previous version history.
        $response->assertSee('Document history');
        $response->assertSee('1 previous version');
        $response->assertSee('Version 1');
        $response->assertSee('Superseded');
        $response->assertSee('first-br-scan.pdf');
        $response->assertSee('Corners cut off.');
        $response->assertSee(route('admin.vendor-applications.documents.download', [$application->getKey(), $v1->getKey()]), false);
        $response->assertDontSee(route('admin.vendor-applications.documents.accept', [$application->getKey(), $v1->getKey()]), false);
        $response->assertDontSee(route('admin.vendor-applications.documents.request-replacement', [$application->getKey(), $v1->getKey()]), false);

        // No private paths, UUID filenames, or direct storage URLs leaked.
        foreach ([
            $v1Path,
            $v2Path,
            '11111111-1111-4111-8111-111111111111',
            '22222222-2222-4222-8222-222222222222',
            'vendor-docs/applications/',
            '/storage/vendor-docs/',
        ] as $secret) {
            $response->assertDontSee($secret, false);
        }
    }

    public function test_review_page_hides_document_review_actions_for_reviewed_and_finalized_applications(): void
    {
        // Accepted document on pending application.
        [$acceptedApp, , $acceptedOwner] = $this->makeLive(['status' => 'pending']);
        $acceptedDoc = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $acceptedApp->id,
            'version' => 1,
            'disk' => 'local',
            'original_name' => 'accepted-cert.pdf',
            'uploaded_by' => $acceptedOwner->id,
            'review_status' => 'accepted',
            'review_note' => 'Verified clearly.',
            'reviewed_at' => now(),
        ]);

        $acceptedResponse = $this->get(route('admin.vendor-applications.show', $acceptedApp->getKey()))
            ->assertOk();

        $acceptedResponse->assertSee('Accepted');
        $acceptedResponse->assertSee('Verified clearly.');
        $acceptedResponse->assertSee(route('admin.vendor-applications.documents.download', [$acceptedApp->getKey(), $acceptedDoc->getKey()]), false);
        $acceptedResponse->assertDontSee(route('admin.vendor-applications.documents.accept', [$acceptedApp->getKey(), $acceptedDoc->getKey()]), false);
        $acceptedResponse->assertDontSee(route('admin.vendor-applications.documents.request-replacement', [$acceptedApp->getKey(), $acceptedDoc->getKey()]), false);
        $acceptedResponse->assertDontSee('id="documentReplacementDialog"', false);

        // Changes requested document awaiting vendor upload.
        [$changesApp, , $changesOwner] = $this->makeLive(['status' => 'documents_requested']);
        $changesDoc = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $changesApp->id,
            'version' => 1,
            'disk' => 'local',
            'original_name' => 'blurry-cert.pdf',
            'uploaded_by' => $changesOwner->id,
            'review_status' => 'changes_requested',
            'review_note' => 'Please re-upload full page.',
            'reviewed_at' => now(),
        ]);

        $changesResponse = $this->get(route('admin.vendor-applications.show', $changesApp->getKey()))
            ->assertOk();

        $changesResponse->assertSee('Changes Requested');
        $changesResponse->assertSee('Please re-upload full page.');
        $changesResponse->assertDontSee(route('admin.vendor-applications.documents.accept', [$changesApp->getKey(), $changesDoc->getKey()]), false);
        $changesResponse->assertDontSee(route('admin.vendor-applications.documents.request-replacement', [$changesApp->getKey(), $changesDoc->getKey()]), false);

        // Submitted document on finalized approved application.
        [$finalizedApp, , $finalizedOwner] = $this->makeLive(['status' => 'approved']);
        $finalizedDoc = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $finalizedApp->id,
            'version' => 1,
            'disk' => 'local',
            'original_name' => 'final-cert.pdf',
            'uploaded_by' => $finalizedOwner->id,
            'review_status' => 'submitted',
        ]);

        $finalizedResponse = $this->get(route('admin.vendor-applications.show', $finalizedApp->getKey()))
            ->assertOk();

        $finalizedResponse->assertSee(route('admin.vendor-applications.documents.download', [$finalizedApp->getKey(), $finalizedDoc->getKey()]), false);
        $finalizedResponse->assertSee('Application finalized');
        $finalizedResponse->assertDontSee(route('admin.vendor-applications.documents.accept', [$finalizedApp->getKey(), $finalizedDoc->getKey()]), false);
        $finalizedResponse->assertDontSee(route('admin.vendor-applications.documents.request-replacement', [$finalizedApp->getKey(), $finalizedDoc->getKey()]), false);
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
