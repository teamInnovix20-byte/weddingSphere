<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorActivationCheck;
use App\Models\VendorApplication;
use App\Models\VendorApplicationDocument;
use App\Services\AuditLogger;
use App\Services\VendorActivationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class VendorActivationAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->admin = User::factory()->create([
            'name' => 'Activation Review Admin',
            'role' => 'admin',
        ]);
        $this->actingAs($this->admin);
    }

    public function test_admin_can_update_a_valid_readiness_check_with_safe_audit_metadata(): void
    {
        [$application, $vendor, , $document] = $this->makeReadyApprovedApplication();
        $showUrl = route('admin.vendor-applications.show', $application->getKey());

        $response = $this->from($showUrl)
            ->post(
                route('admin.vendor-applications.activation-checks.update', [
                    'application' => $application->getKey(),
                    'area' => 'vendor_account_readiness',
                ]),
                [
                    'is_checked' => '1',
                    'note' => '  Account verified for activation.  ',
                ],
            );

        $response->assertRedirect($showUrl);
        $response->assertSessionHas('status', 'Vendor account readiness marked complete.');
        $this->assertStringNotContainsString($document->path, (string) session('status'));
        $this->assertStringNotContainsString((string) $document->original_name, (string) session('status'));

        $check = VendorActivationCheck::query()
            ->where('vendor_id', $vendor->id)
            ->where('area', 'vendor_account_readiness')
            ->sole();

        $this->assertTrue($check->is_checked);
        $this->assertSame($this->admin->getKey(), $check->checked_by);
        $this->assertNotNull($check->checked_at);
        $this->assertSame('Account verified for activation.', $check->note);

        // Checking an area must never activate the vendor.
        $this->assertSame('not_ready', $vendor->fresh()->activation_status);
        $this->assertNull($vendor->fresh()->activated_at);

        $log = AuditLog::query()->sole();
        $this->assertSame('vendor.activation.check_updated', $log->action);
        $this->assertSame('human', $log->actor_type);
        $this->assertSame($this->admin->getKey(), $log->actor_id);
        $this->assertSame($this->admin->name, $log->actor_name);
        $this->assertSame('admin', $log->actor_role);
        $this->assertArrayNotHasKey('note', $log->metadata);
        $this->assertStringNotContainsString('Account verified for activation.', json_encode($log->metadata));
        $this->assertStringNotContainsString($document->path, json_encode($log->metadata));
    }

    public function test_invalid_area_and_invalid_payload_values_are_rejected(): void
    {
        [$application, $vendor] = $this->makeReadyApprovedApplication();
        $showUrl = route('admin.vendor-applications.show', $application->getKey());

        $this->from($showUrl)
            ->post(
                route('admin.vendor-applications.activation-checks.update', [
                    'application' => $application->getKey(),
                    'area' => 'not_a_real_area',
                ]),
                ['is_checked' => true],
            )
            ->assertRedirect($showUrl)
            ->assertSessionHasErrors('area');

        $this->from($showUrl)
            ->post(
                route('admin.vendor-applications.activation-checks.update', [
                    'application' => $application->getKey(),
                    'area' => 'vendor_account_readiness',
                ]),
                ['is_checked' => 'not-bool'],
            )
            ->assertRedirect($showUrl)
            ->assertSessionHasErrors('is_checked');

        $this->from($showUrl)
            ->post(
                route('admin.vendor-applications.activation-checks.update', [
                    'application' => $application->getKey(),
                    'area' => 'vendor_account_readiness',
                ]),
                [
                    'is_checked' => true,
                    'note' => str_repeat('x', 256),
                ],
            )
            ->assertRedirect($showUrl)
            ->assertSessionHasErrors('note');

        $this->assertSame(0, VendorActivationCheck::where('vendor_id', $vendor->id)->count());
        $this->assertSame(0, AuditLog::count());
    }

    public function test_unapproved_rejected_and_demo_applications_are_rejected(): void
    {
        foreach (['pending', 'documents_requested', 'rejected'] as $status) {
            [$application, $vendor] = $this->makeReadyApprovedApplication(
                ['verification_status' => 'pending'],
                ['status' => $status],
            );
            $showUrl = route('admin.vendor-applications.show', $application->getKey());

            $this->from($showUrl)
                ->post(
                    route('admin.vendor-applications.activation-checks.update', [
                        'application' => $application->getKey(),
                        'area' => 'vendor_account_readiness',
                    ]),
                    ['is_checked' => true],
                )
                ->assertRedirect($showUrl)
                ->assertSessionHasErrors('status');

            $this->from($showUrl)
                ->post(route('admin.vendor-applications.activate', $application->getKey()), [])
                ->assertRedirect($showUrl)
                ->assertSessionHasErrors('status');

            $this->assertSame('not_ready', $vendor->fresh()->activation_status);
        }

        $invalidOrigin = VendorApplication::factory()->create([
            'record_origin' => 'unknown_origin',
            'status' => 'approved',
        ]);

        $this->post(
            route('admin.vendor-applications.activation-checks.update', [
                'application' => $invalidOrigin->getKey(),
                'area' => 'vendor_account_readiness',
            ]),
            ['is_checked' => true],
        )->assertNotFound();

        $this->post(route('admin.vendor-applications.activate', $invalidOrigin->getKey()), [])
            ->assertNotFound();

        $this->post('/admin/vendor-applications/not-a-number/activate', [])
            ->assertNotFound();

        $this->post('/admin/vendor-applications/999999/activation-checks/vendor_account_readiness', [
            'is_checked' => true,
        ])->assertNotFound();

        $this->assertSame(0, AuditLog::count());
    }

    public function test_incomplete_readiness_prevents_activation_and_unmet_check_is_refused(): void
    {
        [$application, $vendor] = $this->makeReadyApprovedApplication(['description' => '']);
        $showUrl = route('admin.vendor-applications.show', $application->getKey());

        $this->from($showUrl)
            ->post(
                route('admin.vendor-applications.activation-checks.update', [
                    'application' => $application->getKey(),
                    'area' => 'business_profile_completeness',
                ]),
                ['is_checked' => true],
            )
            ->assertRedirect($showUrl)
            ->assertSessionHasErrors('business_profile_completeness');

        $vendor->update(['description' => 'Complete editorial description.']);

        foreach (array_slice(array_keys(VendorActivationCheck::AREAS), 0, 3) as $area) {
            $this->from($showUrl)
                ->post(
                    route('admin.vendor-applications.activation-checks.update', [
                        'application' => $application->getKey(),
                        'area' => $area,
                    ]),
                    ['is_checked' => true],
                )
                ->assertRedirect($showUrl);
        }

        $this->from($showUrl)
            ->post(route('admin.vendor-applications.activate', $application->getKey()), [])
            ->assertRedirect($showUrl)
            ->assertSessionHasErrors('public_profile_readiness');

        $this->assertSame('not_ready', $vendor->fresh()->activation_status);
        $this->assertNull($vendor->fresh()->activated_at);
        $this->assertSame(0, $application->events()->count());
        $this->assertFalse($vendor->fresh()->isPubliclyVisible());
    }

    public function test_successful_activation_via_route_and_duplicate_activation_prevention(): void
    {
        $admin = User::factory()->create(['name' => 'Lead Activator', 'role' => 'admin']);
        [$application, $vendor, , $document] = $this->makeReadyApprovedApplication();
        $showUrl = route('admin.vendor-applications.show', $application->getKey());

        $activationService = app(VendorActivationService::class);
        foreach (array_keys(VendorActivationCheck::AREAS) as $area) {
            $activationService->updateCheck($application, $area, true, $admin);
        }

        $response = $this->actingAs($admin)
            ->from($showUrl)
            ->post(route('admin.vendor-applications.activate', $application->getKey()), [
                'note' => '  Ready for public directory.  ',
            ]);

        $response->assertRedirect($showUrl);
        $response->assertSessionHas('status');
        $this->assertStringContainsString('activated', (string) session('status'));
        $this->assertStringNotContainsString($document->path, (string) session('status'));
        $this->assertStringNotContainsString((string) $document->original_name, (string) session('status'));

        $vendor->refresh();
        $this->assertSame('active', $vendor->activation_status);
        $this->assertNotNull($vendor->activated_at);
        $this->assertSame($admin->id, $vendor->activated_by);
        $this->assertSame('approved', $vendor->verification_status);
        $this->assertSame('approved', $application->fresh()->status);
        $this->assertTrue($vendor->isPubliclyVisible());

        $event = $application->events()->sole();
        $this->assertSame('activated', $event->type);
        $this->assertSame($admin->id, $event->actor_id);
        $this->assertSame('Ready for public directory.', $event->note);

        $activationLog = AuditLog::query()->where('action', 'vendor.application.activated')->sole();
        $this->assertSame($vendor->id, $activationLog->metadata['vendor_id']);
        $this->assertSame('active', $activationLog->metadata['activation_status']);
        $this->assertArrayNotHasKey('note', $activationLog->metadata);
        $this->assertStringNotContainsString('Ready for public directory.', json_encode($activationLog->metadata));
        $this->assertStringNotContainsString($document->path, json_encode($activationLog->metadata));

        // Duplicate activation must be rejected cleanly with no extra records.
        $auditCountBefore = AuditLog::count();

        $this->actingAs($admin)
            ->from($showUrl)
            ->post(route('admin.vendor-applications.activate', $application->getKey()), [])
            ->assertRedirect($showUrl)
            ->assertSessionHasErrors('activation_status');

        $this->assertSame(1, $application->events()->count());
        $this->assertSame($auditCountBefore, AuditLog::count());
        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);
    }

    public function test_activation_routes_require_admin_middleware_and_authenticated_admin_attribution(): void
    {
        $checkRoute = Route::getRoutes()->getByName('admin.vendor-applications.activation-checks.update');
        $activateRoute = Route::getRoutes()->getByName('admin.vendor-applications.activate');

        $this->assertNotNull($checkRoute);
        $this->assertNotNull($activateRoute);
        $this->assertSame(['POST'], $checkRoute->methods());
        $this->assertSame(['POST'], $activateRoute->methods());
        $this->assertContains('web', $checkRoute->gatherMiddleware());
        $this->assertContains('web', $activateRoute->gatherMiddleware());
        $this->assertContains('auth', $checkRoute->gatherMiddleware());
        $this->assertContains('auth', $activateRoute->gatherMiddleware());
        $this->assertContains(EnsureUserIsAdmin::class, $checkRoute->gatherMiddleware());
        $this->assertContains(EnsureUserIsAdmin::class, $activateRoute->gatherMiddleware());

        [$application, $vendor] = $this->makeReadyApprovedApplication();
        $activationService = app(VendorActivationService::class);

        foreach (array_keys(VendorActivationCheck::AREAS) as $area) {
            $activationService->updateCheck($application, $area, true, $this->admin);
        }

        $showUrl = route('admin.vendor-applications.show', $application->getKey());

        Auth::logout();
        $this->assertGuest();

        $this->from($showUrl)
            ->post(route('admin.vendor-applications.activate', $application->getKey()), [])
            ->assertRedirect(route('login'));

        $this->assertSame('not_ready', $vendor->fresh()->activation_status);
        $this->assertSame(0, $application->events()->count());

        $couple = User::factory()->create(['role' => 'couple']);
        $this->actingAs($couple)
            ->from($showUrl)
            ->post(route('admin.vendor-applications.activate', $application->getKey()), [])
            ->assertForbidden();

        $this->assertSame('not_ready', $vendor->fresh()->activation_status);
        $this->assertSame(0, $application->events()->count());

        $this->actingAs($this->admin)
            ->from($showUrl)
            ->post(route('admin.vendor-applications.activate', $application->getKey()), [])
            ->assertRedirect($showUrl)
            ->assertSessionHas('status');

        $vendor->refresh();
        $this->assertSame('active', $vendor->activation_status);
        $this->assertSame($this->admin->getKey(), $vendor->activated_by);

        $event = $application->events()->sole();
        $this->assertSame($this->admin->getKey(), $event->actor_id);
        $this->assertSame($this->admin->name, $event->actor_name);
        $this->assertSame('admin', $event->actor_role);
    }

    public function test_review_page_displays_four_readiness_areas_missing_issues_controls_and_disabled_activate_button(): void
    {
        [$application, $vendor, , $document] = $this->makeReadyApprovedApplication([
            'description' => '',
        ]);

        $response = $this->get(route('admin.vendor-applications.show', $application->getKey()))
            ->assertOk()
            ->assertViewIs('admin.vendor-application-review');

        $response->assertSee('Activation Readiness');
        $response->assertSee('Awaiting Activation');
        $response->assertSee('Vendor Account Readiness');
        $response->assertSee('Business Profile Completeness');
        $response->assertSee('Required Document Readiness');
        $response->assertSee('Public Profile Readiness');

        $response->assertSee('Business description is required.');
        $response->assertSee('Action needed');
        $response->assertSee('Requirements met');
        $response->assertSee('maxlength="255"', false);
        $response->assertSee('Activation unavailable until all checks are complete.');
        $response->assertDontSee('id="activateVendorDialog"', false);

        foreach (array_keys(VendorActivationCheck::AREAS) as $area) {
            $response->assertSee(
                route('admin.vendor-applications.activation-checks.update', [
                    'application' => $application->getKey(),
                    'area' => $area,
                ]),
                false,
            );
        }

        // Private paths and filenames must never leak into the Activation Readiness UI.
        $response->assertDontSee($document->path, false);
        $response->assertDontSee('vendor-docs/applications/', false);

        // Once all four checks are completed, confirmation dialog becomes available.
        $vendor->update(['description' => 'Updated editorial wedding description.']);
        $activationService = app(VendorActivationService::class);
        foreach (array_keys(VendorActivationCheck::AREAS) as $area) {
            $activationService->updateCheck($application, $area, true, null);
        }

        $readyResponse = $this->get(route('admin.vendor-applications.show', $application->getKey()))
            ->assertOk();

        $readyResponse->assertSee('Ready to Activate');
        $readyResponse->assertSee('data-activation-open', false);
        $readyResponse->assertSee('id="activateVendorDialog"', false);
        $readyResponse->assertSee(route('admin.vendor-applications.activate', $application->getKey()), false);
        $readyResponse->assertSee('eligible for public visibility');
        $readyResponse->assertSee('Using category default cover image');
    }

    public function test_active_vendor_review_page_shows_read_only_activation_summary_without_edit_controls(): void
    {
        $admin = User::factory()->create(['name' => 'Activation Chief', 'role' => 'admin']);
        [$application, $vendor] = $this->makeReadyApprovedApplication();
        $activationService = app(VendorActivationService::class);

        foreach (array_keys(VendorActivationCheck::AREAS) as $area) {
            $activationService->updateCheck($application, $area, true, $admin, 'Checked OK.');
        }

        $activationService->activate($application, $admin, 'Launched publicly.');

        $response = $this->get(route('admin.vendor-applications.show', $application->getKey()))
            ->assertOk();

        $response->assertSee('Active – Publicly Visible');
        $response->assertSee('Activation status');
        $response->assertSee('Activated on');
        $response->assertSee('Activated by');
        $response->assertSee('Activation Chief');
        $response->assertSee('Checked OK.');

        // No mutation controls or repeat activation dialog for already-active vendors.
        $response->assertDontSee('Mark Complete');
        $response->assertDontSee('Mark Incomplete');
        $response->assertDontSee('data-activation-open', false);
        $response->assertDontSee('id="activateVendorDialog"', false);
        $response->assertDontSee(route('admin.vendor-applications.activate', $application->getKey()), false);
    }

    public function test_unapproved_and_rejected_review_pages_do_not_render_activation_readiness_section(): void
    {
        foreach (['pending', 'documents_requested', 'rejected'] as $status) {
            [$application] = $this->makeReadyApprovedApplication(
                ['verification_status' => 'pending'],
                ['status' => $status],
            );

            $response = $this->get(route('admin.vendor-applications.show', $application->getKey()))
                ->assertOk();

            $response->assertDontSee('id="activationReadinessTitle"', false);
            $response->assertDontSee('id="activateVendorDialog"', false);
            $response->assertDontSee('data-activation-open', false);
        }
    }

    public function test_vendor_dashboard_shows_accurate_banner_for_each_application_and_activation_status(): void
    {
        // Approved but not active: must NOT claim storefront is live.
        [, , $awaitingOwner] = $this->makeReadyApprovedApplication();
        $awaitingResponse = $this->actingAs($awaitingOwner)
            ->get(route('vendor.dashboard'))
            ->assertOk();

        $awaitingResponse->assertSee('Approved – Awaiting Activation');
        $awaitingResponse->assertSee('final readiness checks and activate your vendor account');
        $awaitingResponse->assertDontSee('Sphere Verified Artisan — Your storefront is live to couples across Sri Lanka.');

        // Approved AND active AND publicly visible: shows live storefront message.
        [$activeApp, , $activeOwner] = $this->makeReadyApprovedApplication();
        $activationService = app(VendorActivationService::class);
        foreach (array_keys(VendorActivationCheck::AREAS) as $area) {
            $activationService->updateCheck($activeApp, $area, true, null);
        }
        $activationService->activate($activeApp, null);

        $activeResponse = $this->actingAs($activeOwner)
            ->get(route('vendor.dashboard'))
            ->assertOk();

        $activeResponse->assertSee('Sphere Verified Artisan — Your storefront is live to couples across Sri Lanka.');
        $activeResponse->assertDontSee('Approved – Awaiting Activation');

        // Pending application preserves existing pending message.
        [, , $pendingOwner] = $this->makeReadyApprovedApplication(
            ['verification_status' => 'pending'],
            ['status' => 'pending'],
        );
        $this->actingAs($pendingOwner)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('Your storefront is currently Pending Admin Verification.')
            ->assertDontSee('Your storefront is live to couples across Sri Lanka.');

        // Documents requested shows document request message.
        [, , $docsOwner] = $this->makeReadyApprovedApplication(
            ['verification_status' => 'pending'],
            ['status' => 'documents_requested'],
        );
        $this->actingAs($docsOwner)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('Additional verification documents have been requested')
            ->assertDontSee('Your storefront is live to couples across Sri Lanka.');

        // Rejected application shows not-approved message.
        [, , $rejectedOwner] = $this->makeReadyApprovedApplication(
            ['verification_status' => 'pending'],
            ['status' => 'rejected'],
        );
        $this->actingAs($rejectedOwner)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('Your vendor application was not approved.')
            ->assertDontSee('Your storefront is live to couples across Sri Lanka.');
    }

    public function test_activated_live_and_demo_applications_display_activated_and_leave_awaiting_activation_tab(): void
    {
        $activationService = app(VendorActivationService::class);

        // Live approved (inactive).
        [$awaitingLive] = $this->makeReadyApprovedApplication(
            ['business_name' => 'Awaiting Live Studio'],
            ['status' => 'approved'],
        );

        // Live approved + active.
        [$activeLive, $activeLiveVendor] = $this->makeReadyApprovedApplication(
            ['business_name' => 'Activated Live Studio'],
            ['status' => 'approved'],
        );
        foreach (array_keys(VendorActivationCheck::AREAS) as $area) {
            $activationService->updateCheck($activeLive, $area, true, null);
        }
        $activationService->activate($activeLive, null);

        // Demo approved + active.
        [$activeDemo, $activeDemoVendor] = $this->makeReadyApprovedApplication(
            ['business_name' => 'Activated Demo Studio'],
            ['status' => 'approved', 'record_origin' => 'application_demo', 'demo_key' => 'demo-active-check'],
        );
        foreach (array_keys(VendorActivationCheck::AREAS) as $area) {
            $activationService->updateCheck($activeDemo, $area, true, null);
        }
        $activationService->activate($activeDemo, null);

        // Other standard statuses stay unchanged.
        $this->makeReadyApprovedApplication(
            ['business_name' => 'Pending Status Studio', 'verification_status' => 'pending'],
            ['status' => 'pending'],
        );
        $this->makeReadyApprovedApplication(
            ['business_name' => 'Docs Requested Status Studio', 'verification_status' => 'pending'],
            ['status' => 'documents_requested'],
        );
        $this->makeReadyApprovedApplication(
            ['business_name' => 'Rejected Status Studio', 'verification_status' => 'pending'],
            ['status' => 'rejected'],
        );

        // Underlying application status remains approved after activation.
        $this->assertSame('approved', $activeLive->fresh()->status);
        $this->assertSame('active', $activeLiveVendor->fresh()->activation_status);
        $this->assertSame('approved', $activeDemo->fresh()->status);
        $this->assertSame('active', $activeDemoVendor->fresh()->activation_status);

        // Approved – Awaiting Activation tab includes only the inactive approved app.
        $approvedTab = $this->get(route('admin.vendor-applications', ['status' => 'approved']))->assertOk();
        $this->assertSame([$awaitingLive->id], collect($approvedTab->viewData('applications')->items())->pluck('id')->all());
        $this->assertSame(1, $approvedTab->viewData('counts')['approved']);
        $this->assertSame(6, $approvedTab->viewData('counts')['all']);
        $approvedTab->assertSee('Awaiting Live Studio');
        $approvedTabHtml = $approvedTab->getContent();
        $this->assertStringNotContainsString('data-id="'.$activeLive->id.'"', $approvedTabHtml);
        $this->assertStringNotContainsString('data-id="'.$activeDemo->id.'"', $approvedTabHtml);

        // All Applications tab shows Activated label for both live and demo active apps, and keeps other labels intact.
        $allTabPage1 = $this->get(route('admin.vendor-applications', ['status' => 'all', 'sort' => 'newest', 'page' => 1]))->assertOk();
        $allTabPage2 = $this->get(route('admin.vendor-applications', ['status' => 'all', 'sort' => 'newest', 'page' => 2]))->assertOk();
        $content = $allTabPage1->getContent().$allTabPage2->getContent();

        $this->assertStringContainsString('Pending Review', $content);
        $this->assertStringContainsString('Documents Requested', $content);
        $this->assertStringContainsString('Approved – Awaiting Activation', $content);
        $this->assertStringContainsString('Rejected / Incomplete', $content);

        foreach ([$activeLive, $activeDemo] as $activeApp) {
            preg_match('/<article[^>]*data-id="'.$activeApp->id.'"[^>]*>.*?<\/article>/s', $content, $rowMatch);
            $this->assertNotEmpty($rowMatch[0] ?? '', "Row missing for application {$activeApp->id}");
            $this->assertStringContainsString('Activated', $rowMatch[0]);
            $this->assertStringNotContainsString('Approved – Awaiting Activation', $rowMatch[0]);

            // Review page shows Activated and never displays Approved – Awaiting Activation.
            $review = $this->get(route('admin.vendor-applications.show', $activeApp->getKey()))->assertOk();
            $review->assertSee('Activated');
            $review->assertDontSee('Approved – Awaiting Activation');
            $review->assertDontSee('Approved &ndash; Awaiting Activation', false);
        }

        // Inactive approved review page still shows Approved – Awaiting Activation.
        $awaitingReview = $this->get(route('admin.vendor-applications.show', $awaitingLive->getKey()))->assertOk();
        $awaitingReview->assertSee('Approved – Awaiting Activation');
    }

    /**
     * @return array{0: VendorApplication, 1: Vendor, 2: User, 3: VendorApplicationDocument}
     */
    private function makeReadyApprovedApplication(
        array $vendorOverrides = [],
        array $applicationOverrides = [],
    ): array {
        $owner = User::factory()->create([
            'name' => 'Owner '.Str::title(Str::random(6)),
            'email' => 'vendor-'.Str::lower(Str::random(8)).'@example.lk',
            'role' => 'vendor',
            'email_verified_at' => null,
        ]);

        $vendor = Vendor::factory()->create(array_merge([
            'user_id' => $owner->id,
            'business_name' => 'Galle Heritage Studio',
            'slug' => 'galle-heritage-studio-'.Str::lower(Str::random(6)),
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'galle',
            'description' => 'Editorial coastal wedding photography.',
            'business_registration_no' => 'BR-556677',
            'contact_phone' => '+94 77 333 4444',
            'contact_email' => 'hello@galleheritage.lk',
            'starting_price' => 175000,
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
                'location_label' => 'Galle',
            ], $applicationOverrides));

        $path = 'vendor-docs/applications/'.$application->id.'/'.Str::uuid()->toString().'.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 valid private document');

        $document = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'document_type' => 'verification_document',
            'version' => 1,
            'disk' => 'local',
            'path' => $path,
            'original_name' => 'galle-br-cert-secret.pdf',
            'mime' => 'application/pdf',
            'size' => 31,
            'uploaded_by' => $owner->id,
            'review_status' => 'accepted',
            'reviewed_at' => now(),
        ]);

        $vendor->update(['verification_doc_path' => $path]);

        return [$application, $vendor, $owner, $document];
    }
}
