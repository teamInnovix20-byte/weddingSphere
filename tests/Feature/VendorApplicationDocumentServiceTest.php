<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorApplication;
use App\Models\VendorApplicationDocument;
use App\Services\AuditLogger;
use App\Services\VendorApplicationDocumentService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class VendorApplicationDocumentServiceTest extends TestCase
{
    use RefreshDatabase;

    private const PNG_BYTES = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_upload_replacement_versions_supersedes_preserves_previous_file_and_returns_documents_requested_to_pending(): void
    {
        [$application, $vendor, $owner] = $this->makeLive([
            'status' => 'documents_requested',
        ]);

        $v1Path = 'vendor-docs/applications/'.$application->id.'/original-v1.pdf';
        Storage::disk('local')->put($v1Path, 'original-v1-content');

        $v1 = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 1,
            'disk' => 'local',
            'path' => $v1Path,
            'original_name' => 'old-br-certificate.pdf',
            'mime' => 'application/pdf',
            'size' => strlen('original-v1-content'),
            'uploaded_by' => $owner->id,
            'review_status' => 'changes_requested',
        ]);
        $vendor->update(['verification_doc_path' => $v1Path]);

        $file = UploadedFile::fake()->create('updated-business-registration.pdf', 250, 'application/pdf');
        $service = app(VendorApplicationDocumentService::class);

        $v2 = $service->uploadReplacement($application, $file, $owner, '  Re-uploaded clearer scan.  ');

        $this->assertSame(2, $v2->version);
        $this->assertSame($v1->id, $v2->supersedes_id);
        $this->assertSame('local', $v2->disk);
        $this->assertSame('verification_document', $v2->document_type);
        $this->assertSame('submitted', $v2->review_status);
        $this->assertSame('updated-business-registration.pdf', $v2->original_name);
        $this->assertSame('application/pdf', $v2->mime);
        $this->assertGreaterThan(0, $v2->size);
        $this->assertSame($owner->id, $v2->uploaded_by);
        $this->assertStringStartsWith('vendor-docs/applications/'.$application->id.'/', $v2->path);
        $this->assertStringEndsWith('.pdf', $v2->path);
        $this->assertStringNotContainsString('updated-business-registration', $v2->path);
        $this->assertNotSame($v1Path, $v2->path);

        Storage::disk('local')->assertExists($v1Path);
        Storage::disk('local')->assertExists($v2->path);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $v1->refresh();
        $this->assertSame('superseded', $v1->review_status);
        $this->assertSame($v2->id, $v1->supersededBy->id);

        $vendor->refresh();
        $this->assertSame($v2->path, $vendor->verification_doc_path);

        $application->refresh();
        $this->assertSame('pending', $application->status);

        $event = $application->events()->sole();
        $this->assertSame('documents_submitted', $event->type);
        $this->assertSame('documents_requested', $event->from_status);
        $this->assertSame('pending', $event->to_status);
        $this->assertSame($owner->id, $event->actor_id);
        $this->assertSame($owner->name, $event->actor_name);
        $this->assertSame('vendor', $event->actor_role);
        $this->assertSame('Re-uploaded clearer scan.', $event->note);

        $log = AuditLog::query()->sole();
        $this->assertSame('ven', $log->domain);
        $this->assertSame('vendor.application.document_uploaded', $log->action);
        $this->assertSame('human', $log->actor_type);
        $this->assertSame($owner->id, $log->actor_id);
        $this->assertSame($application->id, $log->metadata['application_id']);
        $this->assertSame($vendor->id, $log->metadata['vendor_id']);
        $this->assertSame($v2->id, $log->metadata['document_id']);
        $this->assertSame('verification_document', $log->metadata['document_type']);
        $this->assertSame(2, $log->metadata['version']);
        $this->assertSame($v1->id, $log->metadata['supersedes_id']);
        $this->assertSame('documents_requested', $log->metadata['from_status']);
        $this->assertSame('pending', $log->metadata['to_status']);

        $encodedMetadata = json_encode($log->metadata);
        foreach (['updated-business-registration.pdf', $v2->path, $v1Path, 'Re-uploaded clearer scan.'] as $sensitive) {
            $this->assertStringNotContainsString($sensitive, $encodedMetadata);
        }
        $this->assertArrayNotHasKey('note', $log->metadata);
        $this->assertArrayNotHasKey('path', $log->metadata);
        $this->assertArrayNotHasKey('original_name', $log->metadata);

        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);
    }

    public function test_first_upload_and_pending_replacement_keep_status_pending_and_derive_extension_from_mime(): void
    {
        [$application, , $owner] = $this->makeLive([
            'status' => 'pending',
        ]);
        $service = app(VendorApplicationDocumentService::class);

        $tmpPath = tempnam(sys_get_temp_dir(), 'ws-doc-');
        file_put_contents($tmpPath, base64_decode(self::PNG_BYTES));

        try {
            $pngFile = new UploadedFile($tmpPath, 'scan.JPEG', 'image/jpeg', null, true);
            $v1 = $service->uploadReplacement($application, $pngFile, $owner);
        } finally {
            @unlink($tmpPath);
        }

        $this->assertSame(1, $v1->version);
        $this->assertNull($v1->supersedes_id);
        $this->assertSame('image/png', $v1->mime);
        $this->assertStringEndsWith('.png', $v1->path);
        $this->assertSame('local', $v1->disk);
        $this->assertSame('pending', $application->fresh()->status);

        $v2File = UploadedFile::fake()->create('second-version.pdf', 120, 'application/pdf');
        $v2 = $service->uploadReplacement($application, $v2File, $owner);

        $this->assertSame(2, $v2->version);
        $this->assertSame($v1->id, $v2->supersedes_id);
        $this->assertSame('superseded', $v1->fresh()->review_status);
        $this->assertSame('pending', $application->fresh()->status);
        Storage::disk('local')->assertExists($v1->path);
        Storage::disk('local')->assertExists($v2->path);
    }

    public function test_upload_rejects_invalid_extension_mime_and_oversized_files(): void
    {
        [$application, , $owner] = $this->makeLive(['status' => 'pending']);
        $service = app(VendorApplicationDocumentService::class);

        $cases = [
            'invalid extension' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
            'spoofed extension' => UploadedFile::fake()->createWithContent('notes.txt', base64_decode(self::PNG_BYTES)),
            'unsupported mime' => UploadedFile::fake()->create('vector.svg', 10, 'image/svg+xml'),
            'oversized file' => UploadedFile::fake()->create('huge.pdf', 5121, 'application/pdf'),
        ];

        foreach ($cases as $label => $file) {
            try {
                $service->uploadReplacement($application, $file, $owner);
                $this->fail("Expected {$label} to be rejected.");
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('verification_doc', $exception->errors(), "Failed case: {$label}");
            }
        }

        $this->assertSame(0, VendorApplicationDocument::count());
        $this->assertSame(0, $application->events()->count());
        $this->assertSame(0, AuditLog::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_upload_is_blocked_for_approved_rejected_and_demo_applications(): void
    {
        [$approved, , $approvedOwner] = $this->makeLive(['status' => 'approved']);
        [$rejected, , $rejectedOwner] = $this->makeLive(['status' => 'rejected']);
        $invalidOrigin = VendorApplication::factory()->create([
            'record_origin' => 'unknown_origin',
            'status' => 'pending',
        ]);
        $invalidOwner = User::factory()->create(['role' => 'vendor']);
        $service = app(VendorApplicationDocumentService::class);

        foreach ([[$approved, $approvedOwner], [$rejected, $rejectedOwner]] as [$application, $owner]) {
            try {
                $service->uploadReplacement(
                    $application,
                    UploadedFile::fake()->create('br.pdf', 50, 'application/pdf'),
                    $owner,
                );
                $this->fail('Expected finalized application upload to be rejected.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('status', $exception->errors());
            }
        }

        try {
            $service->uploadReplacement(
                $invalidOrigin,
                UploadedFile::fake()->create('br.pdf', 50, 'application/pdf'),
                $invalidOwner,
            );
            $this->fail('Expected invalid-origin application upload to be rejected.');
        } catch (ModelNotFoundException) {
            // Expected.
        }

        $this->assertSame(0, VendorApplicationDocument::count());
        $this->assertSame(0, AuditLog::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_upload_cleans_up_only_the_newly_stored_file_when_transaction_fails(): void
    {
        [$application, $vendor, $owner] = $this->makeLive(['status' => 'documents_requested']);

        $v1Path = 'vendor-docs/applications/'.$application->id.'/keep-me.pdf';
        Storage::disk('local')->put($v1Path, 'keep-v1');
        $v1 = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 1,
            'disk' => 'local',
            'path' => $v1Path,
            'review_status' => 'changes_requested',
        ]);
        $vendor->update(['verification_doc_path' => $v1Path]);

        $failAudit = true;
        Event::listen('eloquent.creating: '.AuditLog::class, function () use (&$failAudit): void {
            if ($failAudit) {
                throw new RuntimeException('audit ledger unavailable');
            }
        });

        try {
            app(VendorApplicationDocumentService::class)->uploadReplacement(
                $application,
                UploadedFile::fake()->create('new-br.pdf', 100, 'application/pdf'),
                $owner,
            );
            $this->fail('Expected transaction failure to abort upload.');
        } catch (RuntimeException $exception) {
            $this->assertSame('audit ledger unavailable', $exception->getMessage());
        } finally {
            $failAudit = false;
        }

        $this->assertSame([$v1Path], Storage::disk('local')->allFiles());
        $this->assertSame(1, VendorApplicationDocument::count());
        $this->assertSame('changes_requested', $v1->fresh()->review_status);
        $this->assertSame($v1Path, $vendor->fresh()->verification_doc_path);
        $this->assertSame('documents_requested', $application->fresh()->status);
        $this->assertSame(0, $application->events()->count());
        $this->assertSame(0, AuditLog::count());
    }

    public function test_accept_only_reviews_latest_submitted_document_and_does_not_approve_application(): void
    {
        $admin = User::factory()->create(['name' => 'Admin Reviewer', 'role' => 'admin']);
        [$application, $vendor, $owner] = $this->makeLive(['status' => 'pending']);

        $v1 = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 1,
            'disk' => 'local',
            'path' => 'vendor-docs/applications/'.$application->id.'/v1.pdf',
            'original_name' => 'v1-secret.pdf',
            'uploaded_by' => $owner->id,
            'review_status' => 'superseded',
        ]);
        $v2 = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 2,
            'supersedes_id' => $v1->id,
            'disk' => 'local',
            'path' => 'vendor-docs/applications/'.$application->id.'/v2.pdf',
            'original_name' => 'v2-secret.pdf',
            'uploaded_by' => $owner->id,
            'review_status' => 'submitted',
        ]);

        [$otherApplication] = $this->makeLive(['status' => 'pending']);
        $otherDoc = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $otherApplication->id,
            'version' => 1,
            'disk' => 'local',
            'review_status' => 'submitted',
        ]);

        $service = app(VendorApplicationDocumentService::class);

        // Superseded earlier version rejected.
        try {
            $service->accept($application, $v1, $admin, 'Should fail');
            $this->fail('Expected superseded document accept to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('document', $exception->errors());
        }

        // Document belonging to another application rejected.
        try {
            $service->accept($application, $otherDoc, $admin, 'Should fail');
            $this->fail('Expected cross-application document accept to fail.');
        } catch (ModelNotFoundException) {
            // Expected.
        }

        // Valid accept on latest submitted document.
        $accepted = $service->accept($application, $v2, $admin, '  Clear and legible.  ');

        $this->assertSame('accepted', $accepted->review_status);
        $this->assertSame($admin->id, $accepted->reviewed_by);
        $this->assertNotNull($accepted->reviewed_at);
        $this->assertSame('Clear and legible.', $accepted->review_note);

        // Overall application status must remain pending.
        $this->assertSame('pending', $application->fresh()->status);
        $this->assertSame('pending', $vendor->fresh()->verification_status);
        $this->assertSame('not_ready', $vendor->fresh()->activation_status);
        $this->assertFalse($vendor->fresh()->isPubliclyVisible());

        // Duplicate accept rejected.
        try {
            $service->accept($application, $v2->fresh(), $admin, 'Again');
            $this->fail('Expected duplicate accept to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('document', $exception->errors());
        }

        $event = $application->events()->sole();
        $this->assertSame('document_accepted', $event->type);
        $this->assertSame('pending', $event->from_status);
        $this->assertSame('pending', $event->to_status);
        $this->assertSame($admin->id, $event->actor_id);
        $this->assertSame('Clear and legible.', $event->note);

        $log = AuditLog::query()->sole();
        $this->assertSame('vendor.application.document_accepted', $log->action);
        $this->assertSame($application->id, $log->metadata['application_id']);
        $this->assertSame($vendor->id, $log->metadata['vendor_id']);
        $this->assertSame($v2->id, $log->metadata['document_id']);
        $this->assertSame('accepted', $log->metadata['review_status']);
        $this->assertSame('pending', $log->metadata['application_status']);

        $encodedMetadata = json_encode($log->metadata);
        foreach (['v2-secret.pdf', $v2->path, 'Clear and legible.'] as $sensitive) {
            $this->assertStringNotContainsString($sensitive, $encodedMetadata);
        }
        $this->assertArrayNotHasKey('note', $log->metadata);
        $this->assertArrayNotHasKey('path', $log->metadata);
        $this->assertArrayNotHasKey('original_name', $log->metadata);
    }

    public function test_request_replacement_requires_note_moves_pending_to_documents_requested_and_supports_unauthenticated_reviewer(): void
    {
        [$application, $vendor, $owner] = $this->makeLive(['status' => 'pending']);
        $document = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 1,
            'disk' => 'local',
            'path' => 'vendor-docs/applications/'.$application->id.'/blurry.pdf',
            'original_name' => 'blurry-br-copy.pdf',
            'uploaded_by' => $owner->id,
            'review_status' => 'submitted',
        ]);

        $service = app(VendorApplicationDocumentService::class);

        try {
            $service->requestReplacement($application, $document, null, '   ');
            $this->fail('Expected empty note to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('note', $exception->errors());
        }

        $this->assertSame('submitted', $document->fresh()->review_status);
        $this->assertSame('pending', $application->fresh()->status);

        $updated = $service->requestReplacement(
            $application,
            $document,
            null,
            '  Certificate corners are cut off; please upload the full page.  ',
        );

        $this->assertSame('changes_requested', $updated->review_status);
        $this->assertNull($updated->reviewed_by);
        $this->assertNotNull($updated->reviewed_at);
        $this->assertSame('Certificate corners are cut off; please upload the full page.', $updated->review_note);
        $this->assertSame('documents_requested', $application->fresh()->status);

        $event = $application->events()->sole();
        $this->assertSame('documents_requested', $event->type);
        $this->assertSame('pending', $event->from_status);
        $this->assertSame('documents_requested', $event->to_status);
        $this->assertNull($event->actor_id);
        $this->assertSame('Unauthenticated Admin', $event->actor_name);
        $this->assertSame('unauthenticated', $event->actor_role);
        $this->assertSame('Certificate corners are cut off; please upload the full page.', $event->note);

        $log = AuditLog::query()->sole();
        $this->assertSame('vendor.application.document_replacement_requested', $log->action);
        $this->assertSame('system', $log->actor_type);
        $this->assertNull($log->actor_id);
        $this->assertSame('Unauthenticated Admin', $log->actor_name);
        $this->assertSame('unauthenticated', $log->actor_role);
        $this->assertSame($application->id, $log->metadata['application_id']);
        $this->assertSame($vendor->id, $log->metadata['vendor_id']);
        $this->assertSame($document->id, $log->metadata['document_id']);
        $this->assertSame('changes_requested', $log->metadata['review_status']);
        $this->assertSame('pending', $log->metadata['from_status']);
        $this->assertSame('documents_requested', $log->metadata['to_status']);

        $encodedMetadata = json_encode($log->metadata);
        foreach ([
            'blurry-br-copy.pdf',
            $document->path,
            'Certificate corners are cut off; please upload the full page.',
        ] as $sensitive) {
            $this->assertStringNotContainsString($sensitive, $encodedMetadata);
        }
        $this->assertArrayNotHasKey('note', $log->metadata);
        $this->assertArrayNotHasKey('path', $log->metadata);
        $this->assertArrayNotHasKey('original_name', $log->metadata);

        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);
    }

    public function test_request_replacement_keeps_existing_documents_requested_status_and_blocks_finalized_applications(): void
    {
        [$docsRequested] = $this->makeLive(['status' => 'documents_requested']);
        $docsRequestedDoc = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $docsRequested->id,
            'version' => 1,
            'disk' => 'local',
            'review_status' => 'submitted',
        ]);

        [$approved] = $this->makeLive(['status' => 'approved']);
        $approvedDoc = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $approved->id,
            'version' => 1,
            'disk' => 'local',
            'review_status' => 'submitted',
        ]);

        [$rejected] = $this->makeLive(['status' => 'rejected']);
        $rejectedDoc = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $rejected->id,
            'version' => 1,
            'disk' => 'local',
            'review_status' => 'submitted',
        ]);

        $invalidOrigin = VendorApplication::factory()->create([
            'record_origin' => 'unknown_origin',
            'status' => 'pending',
        ]);
        $invalidDoc = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $invalidOrigin->id,
            'version' => 1,
            'disk' => 'local',
            'review_status' => 'submitted',
        ]);

        $service = app(VendorApplicationDocumentService::class);

        $service->requestReplacement($docsRequested, $docsRequestedDoc, null, 'Still unreadable.');
        $this->assertSame('documents_requested', $docsRequested->fresh()->status);
        $this->assertSame('changes_requested', $docsRequestedDoc->fresh()->review_status);

        foreach ([[$approved, $approvedDoc, 'approved'], [$rejected, $rejectedDoc, 'rejected']] as [$app, $doc, $expectedStatus]) {
            try {
                $service->requestReplacement($app, $doc, null, 'No changes.');
                $this->fail('Expected finalized application replacement request to fail.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('status', $exception->errors());
            }

            try {
                $service->accept($app, $doc, null, 'No changes.');
                $this->fail('Expected finalized application document accept to fail.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('status', $exception->errors());
            }

            $this->assertSame($expectedStatus, $app->fresh()->status);
            $this->assertSame('submitted', $doc->fresh()->review_status);
        }

        try {
            $service->accept($invalidOrigin, $invalidDoc, null);
            $this->fail('Expected invalid-origin application accept to fail.');
        } catch (ModelNotFoundException) {
            // Expected.
        }

        try {
            $service->requestReplacement($invalidOrigin, $invalidDoc, null, 'No invalid edits.');
            $this->fail('Expected invalid-origin application replacement request to fail.');
        } catch (ModelNotFoundException) {
            // Expected.
        }

        $this->assertSame('submitted', $invalidDoc->fresh()->review_status);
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
