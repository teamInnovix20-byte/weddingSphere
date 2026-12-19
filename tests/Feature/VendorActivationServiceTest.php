<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorActivationCheck;
use App\Models\VendorApplication;
use App\Models\VendorApplicationDocument;
use App\Services\AuditLogger;
use App\Services\VendorActivationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class VendorActivationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_evaluate_readiness_passes_all_four_areas_without_custom_cover_image_and_never_exposes_private_paths(): void
    {
        [$application, $vendor, , $document] = $this->makeReadyApprovedApplication([
            'cover_image_path' => null,
            'starter_samples' => [],
        ]);

        $evaluation = app(VendorActivationService::class)->evaluateReadiness($application);

        $this->assertSame($application->id, $evaluation['application_id']);
        $this->assertSame($vendor->id, $evaluation['vendor_id']);
        $this->assertSame('approved', $evaluation['application_status']);
        $this->assertSame('approved', $evaluation['verification_status']);
        $this->assertSame('not_ready', $evaluation['activation_status']);
        $this->assertTrue($evaluation['all_prerequisites_met']);
        $this->assertFalse($evaluation['all_checks_completed']);
        $this->assertFalse($evaluation['is_eligible_for_activation']);

        $this->assertSame(array_keys(VendorActivationCheck::AREAS), array_keys($evaluation['checks']));

        foreach (VendorActivationCheck::AREAS as $area => $label) {
            $this->assertTrue($evaluation['checks'][$area]['prerequisites_met'], "Area failed: {$area}");
            $this->assertSame([], $evaluation['checks'][$area]['issues']);
            $this->assertFalse($evaluation['checks'][$area]['is_checked']);
            $this->assertSame($label, $evaluation['checks'][$area]['label']);
        }

        $this->assertTrue($evaluation['checks']['public_profile_readiness']['using_default_cover']);

        $encoded = json_encode($evaluation);
        $this->assertStringNotContainsString($document->path, $encoded);
        $this->assertStringNotContainsString('vendor-docs/applications/', $encoded);
        $this->assertStringNotContainsString((string) $document->original_name, $encoded);
    }

    public function test_evaluate_readiness_flags_account_and_business_profile_missing_or_invalid_prerequisites(): void
    {
        [$application, $vendor, $owner] = $this->makeReadyApprovedApplication([
            'business_name' => ' ',
            'category' => 'venues', // Legacy alias, not canonical slug.
            'location' => '',
            'description' => null,
            'business_registration_no' => null,
            'contact_phone' => '',
            'contact_email' => ' ',
            'starting_price' => -10,
            'terms_accepted_at' => null,
            'slug' => 'Invalid Slug!',
        ]);
        $owner->update([
            'role' => 'couple',
            'name' => ' ',
            'email_verified_at' => null,
        ]);

        $evaluation = app(VendorActivationService::class)->evaluateReadiness($application);

        $this->assertFalse($evaluation['all_prerequisites_met']);

        $accountIssues = $evaluation['checks']['vendor_account_readiness']['issues'];
        $this->assertFalse($evaluation['checks']['vendor_account_readiness']['prerequisites_met']);
        $this->assertContains('Linked user account must have the vendor role.', $accountIssues);
        $this->assertContains('Vendor account name is required.', $accountIssues);
        $this->assertContains('Vendor terms acceptance timestamp is required.', $accountIssues);
        $this->assertStringNotContainsString('email_verified', implode(' ', $accountIssues));

        $profileIssues = $evaluation['checks']['business_profile_completeness']['issues'];
        $this->assertFalse($evaluation['checks']['business_profile_completeness']['prerequisites_met']);
        $this->assertContains('Business name is required.', $profileIssues);
        $this->assertContains('Business category must match a canonical WeddingSphere category.', $profileIssues);
        $this->assertContains('Business location is required.', $profileIssues);
        $this->assertContains('Business description is required.', $profileIssues);
        $this->assertContains('Business registration number is required.', $profileIssues);
        $this->assertContains('Business contact phone is required.', $profileIssues);
        $this->assertContains('Business contact email is required.', $profileIssues);
        $this->assertContains('Starting price must be present and non-negative.', $profileIssues);

        $publicIssues = $evaluation['checks']['public_profile_readiness']['issues'];
        $this->assertFalse($evaluation['checks']['public_profile_readiness']['prerequisites_met']);
        $this->assertContains('Vendor public slug is missing or invalid.', $publicIssues);
        $this->assertContains('Public business category must match a canonical WeddingSphere category.', $publicIssues);
        $this->assertContains('Public starting price must be present and non-negative.', $publicIssues);

        // email_verified_at remaining null must never block vendor_account_readiness.
        $owner->update(['role' => 'vendor', 'name' => 'Verified Name', 'email_verified_at' => null]);
        $vendor->update(['terms_accepted_at' => now()]);
        $recheck = app(VendorActivationService::class)->evaluateReadiness($application);
        $this->assertTrue($recheck['checks']['vendor_account_readiness']['prerequisites_met']);
    }

    public function test_required_document_readiness_rejects_missing_unaccepted_public_disk_outside_path_and_missing_file(): void
    {
        $service = app(VendorActivationService::class);

        // Missing document.
        [$noDocApp] = $this->makeReadyApprovedApplication(withDocument: false);
        $this->assertFalse($service->evaluateReadiness($noDocApp)['checks']['required_document_readiness']['prerequisites_met']);

        // Unaccepted latest document (even if v1 was accepted).
        [$unacceptedApp, , $unacceptedOwner] = $this->makeReadyApprovedApplication();
        $v2Path = 'vendor-docs/applications/'.$unacceptedApp->id.'/latest-submitted.pdf';
        Storage::disk('local')->put($v2Path, 'v2');
        VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $unacceptedApp->id,
            'version' => 2,
            'disk' => 'local',
            'path' => $v2Path,
            'uploaded_by' => $unacceptedOwner->id,
            'review_status' => 'submitted',
        ]);
        $this->assertFalse($service->evaluateReadiness($unacceptedApp)['checks']['required_document_readiness']['prerequisites_met']);

        // Public disk document.
        [$publicApp, , $publicOwner] = $this->makeReadyApprovedApplication(withDocument: false);
        $publicPath = 'vendor-docs/applications/'.$publicApp->id.'/public.pdf';
        Storage::disk('public')->put($publicPath, 'public');
        VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $publicApp->id,
            'version' => 1,
            'disk' => 'public',
            'path' => $publicPath,
            'uploaded_by' => $publicOwner->id,
            'review_status' => 'accepted',
        ]);
        $this->assertFalse($service->evaluateReadiness($publicApp)['checks']['required_document_readiness']['prerequisites_met']);

        // Path outside application directory.
        [$outsideApp, , $outsideOwner] = $this->makeReadyApprovedApplication(withDocument: false);
        $outsidePath = 'vendor-docs/applications/'.($outsideApp->id + 999).'/other.pdf';
        Storage::disk('local')->put($outsidePath, 'other');
        VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $outsideApp->id,
            'version' => 1,
            'disk' => 'local',
            'path' => $outsidePath,
            'uploaded_by' => $outsideOwner->id,
            'review_status' => 'accepted',
        ]);
        $this->assertFalse($service->evaluateReadiness($outsideApp)['checks']['required_document_readiness']['prerequisites_met']);

        // Missing file on private disk.
        [$missingFileApp, , $missingOwner] = $this->makeReadyApprovedApplication(withDocument: false);
        VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $missingFileApp->id,
            'version' => 1,
            'disk' => 'local',
            'path' => 'vendor-docs/applications/'.$missingFileApp->id.'/deleted.pdf',
            'uploaded_by' => $missingOwner->id,
            'review_status' => 'accepted',
        ]);
        $this->assertFalse($service->evaluateReadiness($missingFileApp)['checks']['required_document_readiness']['prerequisites_met']);
    }

    public function test_update_check_persists_safe_audit_metadata_and_refuses_unmet_prerequisites_or_long_notes(): void
    {
        $admin = User::factory()->create(['name' => 'Activation Admin', 'role' => 'admin']);
        [$application, $vendor] = $this->makeReadyApprovedApplication();
        $service = app(VendorActivationService::class);

        // Unauthenticated check update records null checked_by and anonymous audit actor.
        $check = $service->updateCheck(
            $application,
            'vendor_account_readiness',
            true,
            null,
            '  Account details verified.  ',
        );

        $this->assertTrue($check->is_checked);
        $this->assertNotNull($check->checked_at);
        $this->assertNull($check->checked_by);
        $this->assertSame('Account details verified.', $check->note);

        $log = AuditLog::query()->sole();
        $this->assertSame('vendor.activation.check_updated', $log->action);
        $this->assertSame('system', $log->actor_type);
        $this->assertNull($log->actor_id);
        $this->assertSame('Unauthenticated Admin', $log->actor_name);
        $this->assertSame('unauthenticated', $log->actor_role);
        $this->assertSame('vendor_account_readiness', $log->metadata['area']);
        $this->assertTrue($log->metadata['is_checked']);
        $this->assertTrue($log->metadata['prerequisites_met']);
        $this->assertArrayNotHasKey('note', $log->metadata);
        $this->assertStringNotContainsString('Account details verified.', json_encode($log->metadata));

        // Note over 255 characters is rejected.
        try {
            $service->updateCheck($application, 'business_profile_completeness', true, $admin, str_repeat('a', 256));
            $this->fail('Expected long check note to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('note', $exception->errors());
        }

        // Unmet prerequisite cannot be marked checked.
        $vendor->update(['description' => '']);

        try {
            $service->updateCheck($application, 'business_profile_completeness', true, $admin);
            $this->fail('Expected unmet prerequisite check to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('business_profile_completeness', $exception->errors());
        }

        $this->assertSame(1, VendorActivationCheck::count());
        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);
    }

    public function test_activate_requires_all_four_checks_and_freshly_passing_prerequisites(): void
    {
        $admin = User::factory()->create(['name' => 'Lead Admin', 'role' => 'admin']);
        [$application, $vendor] = $this->makeReadyApprovedApplication();
        $service = app(VendorActivationService::class);

        // Complete only three checks.
        $areas = array_keys(VendorActivationCheck::AREAS);
        foreach (array_slice($areas, 0, 3) as $area) {
            $service->updateCheck($application, $area, true, $admin);
        }

        try {
            $service->activate($application, $admin);
            $this->fail('Expected activation with incomplete checks to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('public_profile_readiness', $exception->errors());
        }

        // Complete fourth check, then invalidate a prerequisite.
        $service->updateCheck($application, 'public_profile_readiness', true, $admin);
        $vendor->update(['business_registration_no' => null]);

        try {
            $service->activate($application, $admin);
            $this->fail('Expected activation with invalidated prerequisite to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('business_profile_completeness', $exception->errors());
        }

        $vendor->refresh();
        $this->assertSame('not_ready', $vendor->activation_status);
        $this->assertNull($vendor->activated_at);
        $this->assertNull($vendor->activated_by);
        $this->assertSame(0, $application->events()->count());
        $this->assertFalse($vendor->isPubliclyVisible());
    }

    public function test_successful_activation_sets_fields_records_event_and_safe_audit_and_blocks_duplicates(): void
    {
        $admin = User::factory()->create(['name' => 'Activation Lead', 'role' => 'admin']);
        [$application, $vendor, , $document] = $this->makeReadyApprovedApplication();
        $service = app(VendorActivationService::class);

        foreach (array_keys(VendorActivationCheck::AREAS) as $area) {
            $service->updateCheck($application, $area, true, $admin);
        }

        $this->assertTrue($service->evaluateReadiness($application)['is_eligible_for_activation']);

        $activated = $service->activate($application, $admin, '  All four checks confirmed.  ');

        $this->assertSame('active', $activated->activation_status);
        $this->assertNotNull($activated->activated_at);
        $this->assertSame($admin->id, $activated->activated_by);
        $this->assertSame('approved', $activated->verification_status);
        $this->assertSame('approved', $application->fresh()->status);
        $this->assertTrue($activated->isPubliclyVisible());
        $this->assertTrue(Vendor::query()->approved()->whereKey($vendor->id)->exists());

        $event = $application->events()->sole();
        $this->assertSame('activated', $event->type);
        $this->assertSame('approved', $event->from_status);
        $this->assertSame('approved', $event->to_status);
        $this->assertSame($admin->id, $event->actor_id);
        $this->assertSame('Activation Lead', $event->actor_name);
        $this->assertSame('admin', $event->actor_role);
        $this->assertSame('All four checks confirmed.', $event->note);

        $activationLog = AuditLog::query()
            ->where('action', 'vendor.application.activated')
            ->sole();
        $this->assertSame('human', $activationLog->actor_type);
        $this->assertSame($admin->id, $activationLog->actor_id);
        $this->assertSame($application->id, $activationLog->metadata['application_id']);
        $this->assertSame($vendor->id, $activationLog->metadata['vendor_id']);
        $this->assertSame('approved', $activationLog->metadata['application_status']);
        $this->assertSame('approved', $activationLog->metadata['verification_status']);
        $this->assertSame('active', $activationLog->metadata['activation_status']);
        $this->assertSame(4, $activationLog->metadata['checks_completed']);

        $encodedMetadata = json_encode($activationLog->metadata);
        $this->assertStringNotContainsString('All four checks confirmed.', $encodedMetadata);
        $this->assertStringNotContainsString($document->path, $encodedMetadata);
        $this->assertArrayNotHasKey('note', $activationLog->metadata);
        $this->assertArrayNotHasKey('path', $activationLog->metadata);

        // Duplicate activation must be rejected with no extra events/audit rows.
        $auditCountBefore = AuditLog::count();

        try {
            $service->activate($application, $admin, 'Second try');
            $this->fail('Expected duplicate activation to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('activation_status', $exception->errors());
        }

        $this->assertSame(1, $application->events()->count());
        $this->assertSame($auditCountBefore, AuditLog::count());
        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);
    }

    public function test_unauthenticated_activation_attributes_anonymous_actor_safely(): void
    {
        [$application, $vendor] = $this->makeReadyApprovedApplication();
        $service = app(VendorActivationService::class);

        foreach (array_keys(VendorActivationCheck::AREAS) as $area) {
            $service->updateCheck($application, $area, true, null);
        }

        $activated = $service->activate($application, null);

        $this->assertSame('active', $activated->activation_status);
        $this->assertNull($activated->activated_by);
        $this->assertNotNull($activated->activated_at);

        $event = $application->events()->sole();
        $this->assertNull($event->actor_id);
        $this->assertSame('Unauthenticated Admin', $event->actor_name);
        $this->assertSame('unauthenticated', $event->actor_role);

        $log = AuditLog::query()->where('action', 'vendor.application.activated')->sole();
        $this->assertSame('system', $log->actor_type);
        $this->assertNull($log->actor_id);
        $this->assertSame('Unauthenticated Admin', $log->actor_name);
        $this->assertSame('unauthenticated', $log->actor_role);
        $this->assertTrue($vendor->fresh()->isPubliclyVisible());
    }

    public function test_unapproved_rejected_and_demo_applications_cannot_update_checks_or_activate(): void
    {
        $service = app(VendorActivationService::class);

        foreach (['pending', 'documents_requested', 'rejected'] as $status) {
            [$application, $vendor] = $this->makeReadyApprovedApplication(
                ['verification_status' => $status === 'approved' ? 'approved' : 'pending'],
                ['status' => $status],
            );

            try {
                $service->updateCheck($application, 'vendor_account_readiness', true);
                $this->fail("Expected {$status} check update to fail.");
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('status', $exception->errors());
            }

            try {
                $service->activate($application);
                $this->fail("Expected {$status} activation to fail.");
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('status', $exception->errors());
            }

            $this->assertSame('not_ready', $vendor->fresh()->activation_status);
        }

        $invalidOrigin = VendorApplication::factory()->create([
            'record_origin' => 'unknown_origin',
            'status' => 'approved',
        ]);

        try {
            $service->evaluateReadiness($invalidOrigin);
            $this->fail('Expected invalid-origin readiness evaluation to fail.');
        } catch (ModelNotFoundException) {
            // Expected.
        }

        try {
            $service->activate($invalidOrigin);
            $this->fail('Expected invalid-origin activation to fail.');
        } catch (ModelNotFoundException) {
            // Expected.
        }

        $this->assertSame(0, AuditLog::count());
    }

    /**
     * @return array{0: VendorApplication, 1: Vendor, 2: User, 3: VendorApplicationDocument|null}
     */
    private function makeReadyApprovedApplication(
        array $vendorOverrides = [],
        array $applicationOverrides = [],
        bool $withDocument = true,
    ): array {
        $owner = User::factory()->create([
            'name' => 'Owner '.Str::title(Str::random(6)),
            'email' => 'vendor-'.Str::lower(Str::random(8)).'@example.lk',
            'role' => 'vendor',
            'email_verified_at' => null,
        ]);

        $vendor = Vendor::factory()->create(array_merge([
            'user_id' => $owner->id,
            'business_name' => 'Kandy Heritage Lens',
            'slug' => 'kandy-heritage-lens-'.Str::lower(Str::random(6)),
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'kandy',
            'description' => 'Editorial wedding photography across Sri Lanka.',
            'business_registration_no' => 'BR-123456',
            'contact_phone' => '+94 77 111 2222',
            'contact_email' => 'hello@kandyheritage.lk',
            'starting_price' => 150000,
            'cover_image_path' => null,
            'starter_samples' => [],
            'verification_status' => 'approved',
            'activation_status' => 'not_ready',
            'terms_accepted_at' => now(),
        ], $vendorOverrides));

        $application = VendorApplication::factory()
            ->forVendor($vendor)
            ->create(array_merge([
                'status' => 'approved',
                'business_name' => $vendor->business_name,
                'owner_name' => $owner->name,
                'vendor_type' => $vendor->vendor_type,
                'category' => $vendor->category,
                'category_label' => 'Photography',
                'location' => $vendor->location,
                'location_label' => 'Kandy',
            ], $applicationOverrides));

        $document = null;

        if ($withDocument) {
            $path = 'vendor-docs/applications/'.$application->id.'/'.Str::uuid()->toString().'.pdf';
            Storage::disk('local')->put($path, '%PDF-1.4 valid private document');

            $document = VendorApplicationDocument::factory()->create([
                'vendor_application_id' => $application->id,
                'document_type' => 'verification_document',
                'version' => 1,
                'disk' => 'local',
                'path' => $path,
                'original_name' => 'br-certificate-private.pdf',
                'mime' => 'application/pdf',
                'size' => 31,
                'uploaded_by' => $owner->id,
                'review_status' => 'accepted',
                'reviewed_at' => now(),
            ]);

            $vendor->update(['verification_doc_path' => $path]);
        }

        return [$application, $vendor, $owner, $document];
    }
}
