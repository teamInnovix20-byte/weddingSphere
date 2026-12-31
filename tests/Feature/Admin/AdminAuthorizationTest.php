<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Invoice;
use App\Models\ModerationReport;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorActivationCheck;
use App\Models\VendorApplication;
use App\Models\VendorApplicationDocument;
use App\Models\VendorCategory;
use App\Models\VendorReview;
use App\Models\VendorPayout;
use App\Models\VendorPayoutAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_admin_route_is_in_the_shared_auth_and_admin_middleware_group(): void
    {
        $adminRoutes = $this->adminRoutes();

        $this->assertCount(83, $adminRoutes);
        $this->assertEqualsCanonicalizing([
            'admin.overview',
            'admin.analytics',
            'admin.analytics.export',
            'admin.categories',
            'admin.categories.export',
            'admin.categories.store',
            'admin.categories.show',
            'admin.categories.update',
            'admin.categories.status.update',
            'admin.categories.order.update',
            'admin.notifications',
            'admin.notifications.live',
            'admin.notifications.read-all',
            'admin.notifications.read',
            'admin.notifications.open',
            'admin.vendor-applications',
            'admin.vendor-applications.export',
            'admin.vendor-applications.show',
            'admin.vendor-applications.approve',
            'admin.vendor-applications.reject',
            'admin.vendor-applications.documents.request',
            'admin.vendor-applications.documents.download',
            'admin.vendor-applications.documents.accept',
            'admin.vendor-applications.documents.request-replacement',
            'admin.vendor-applications.activation-checks.update',
            'admin.vendor-applications.activate',
            'admin.couples',
            'admin.couples.export',
            'admin.couples.show',
            'admin.couples.status.update',
            'admin.vendors',
            'admin.vendors.export',
            'admin.vendors.show',
            'admin.vendors.status.update',
            'admin.users',
            'admin.users.export',
            'admin.users.show',
            'admin.users.status.update',
            'admin.bookings',
            'admin.bookings.export',
            'admin.bookings.show',
            'admin.bookings.invoice',
            'admin.bookings.notes.store',
            'admin.bookings.flag',
            'admin.bookings.flag.resolve',
            'admin.bookings.cancel',
            'admin.payments',
            'admin.payments.export',
            'admin.payments.show',
            'admin.invoices-payouts',
            'admin.invoices-payouts.invoices.export',
            'admin.invoices-payouts.invoices.show',
            'admin.invoices-payouts.invoices.download',
            'admin.invoices-payouts.vat-verify',
            'admin.invoices-payouts.payouts.export',
            'admin.invoices-payouts.payouts.show',
            'admin.invoices-payouts.payouts.settle',
            'admin.document-vault',
            'admin.document-vault.export',
            'admin.document-vault.export-zip',
            'admin.document-vault.store',
            'admin.document-vault.reminders.run',
            'admin.document-vault.show',
            'admin.document-vault.preview',
            'admin.document-vault.download',
            'admin.document-vault.metadata.update',
            'admin.document-vault.versions.store',
            'admin.document-vault.archive',
            'admin.audit',
            'admin.audit.verify',
            'admin.audit.export',
            'admin.reviews-reports',
            'admin.reviews-reports.reviews.moderate',
            'admin.reviews-reports.reviews.export',
            'admin.reviews-reports.reports.store',
            'admin.reviews-reports.reports.update',
            'admin.reviews-reports.reports.export',
            'admin.platform-settings',
            'admin.platform-settings.global.update',
            'admin.platform-settings.categories.update',
            'admin.platform-settings.vendors.update',
            'admin.platform-settings.export',
        ], $adminRoutes->map(fn (RoutingRoute $route): ?string => $route->getName())->filter()->values()->all());

        foreach ($adminRoutes as $route) {
            $middleware = $route->gatherMiddleware();

            $this->assertContains('auth', $middleware, 'Missing auth middleware on '.$route->uri());
            $this->assertContains(EnsureUserIsAdmin::class, $middleware, 'Missing admin middleware on '.$route->uri());
        }

        $nonAdminRoutes = collect(Route::getRoutes()->getRoutes())
            ->reject(fn (RoutingRoute $route): bool => $this->isAdminRoute($route));

        foreach ($nonAdminRoutes as $route) {
            $this->assertNotContains(
                EnsureUserIsAdmin::class,
                $route->gatherMiddleware(),
                'Admin middleware leaked onto '.$route->uri(),
            );
        }

        foreach ([
            'workspace.notifications',
            'workspace.notifications.live',
            'vendor.dashboard',
            'vendor.notifications',
            'vendor.notifications.live',
            'vendor.notifications.read',
            'vendor.notifications.open',
            'vendor.notifications.read-all',
        ] as $name) {
            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route, 'Missing route '.$name);
            $this->assertNotContains(EnsureUserIsAdmin::class, $route->gatherMiddleware(), $name);
        }
    }

    public function test_guests_are_redirected_to_login_for_every_admin_route(): void
    {
        $fixtures = $this->fixtures();
        Auth::logout();
        $this->assertGuest();

        foreach ($this->adminRoutes() as $route) {
            $this->callAdminRoute($route, $fixtures)
                ->assertRedirect(route('login'));
        }
    }

    public function test_couple_and_vendor_accounts_are_forbidden_from_every_admin_route(): void
    {
        $fixtures = $this->fixtures();

        foreach ([$fixtures['couple'], $fixtures['vendorViewer']] as $account) {
            foreach ($this->adminRoutes() as $route) {
                $this->actingAs($account);
                $response = $this->callAdminRoute($route, $fixtures);

                $this->assertSame(
                    403,
                    $response->getStatusCode(),
                    sprintf(
                        '%s (%s) received %d for %s %s',
                        $account->role,
                        $account->email,
                        $response->getStatusCode(),
                        implode('|', $route->methods()),
                        $route->uri(),
                    ),
                );
            }
        }
    }

    public function test_suspended_and_deactivated_admins_are_blocked_and_logged_out_of_every_admin_route(): void
    {
        $fixtures = $this->fixtures();

        foreach ([$fixtures['suspendedAdmin'], $fixtures['deactivatedAdmin']] as $blockedAdmin) {
            foreach ($this->adminRoutes() as $route) {
                $this->actingAs($blockedAdmin);
                $response = $this->callAdminRoute($route, $fixtures);

                $response->assertRedirect(route('login'));
                $response->assertSessionHasErrors('email');
                $this->assertGuest();
            }
        }
    }

    public function test_active_admin_can_reach_every_admin_route(): void
    {
        $fixtures = $this->fixtures();

        foreach ($this->adminRoutes() as $route) {
            $this->actingAs($fixtures['admin']);
            $response = $this->callAdminRoute($route, $fixtures);

            $status = $response->getStatusCode();

            $this->assertNotContains(
                $status,
                [401, 403],
                sprintf(
                    'Active admin was denied %d for %s %s',
                    $status,
                    implode('|', $route->methods()),
                    $route->uri(),
                ),
            );
            $this->assertFalse(
                $response->isRedirect(route('login')),
                'Active admin was redirected to login for '.$route->uri(),
            );
        }
    }

    public function test_login_and_role_portals_remain_functional_with_admin_middleware(): void
    {
        $this->get(route('login'))->assertOk();

        $couple = User::factory()->create([
            'email' => 'regression-couple@weddingsphere.lk',
            'password' => Hash::make('ValidPass123!'),
            'role' => 'couple',
        ]);
        $vendor = User::factory()->create([
            'email' => 'regression-vendor@weddingsphere.lk',
            'password' => Hash::make('ValidPass123!'),
            'role' => 'vendor',
        ]);
        Vendor::factory()->create(['user_id' => $vendor->getKey()]);
        $admin = User::factory()->create([
            'email' => 'regression-admin@weddingsphere.lk',
            'password' => Hash::make('ValidPass123!'),
            'role' => 'admin',
        ]);

        $this->post(route('login.store'), [
            'email' => $couple->email,
            'password' => 'ValidPass123!',
        ])->assertRedirect(route('workspace.overview'));
        $this->assertAuthenticatedAs($couple);
        $this->get(route('workspace.overview'))->assertOk();
        auth()->logout();

        $this->post(route('login.store'), [
            'email' => $vendor->email,
            'password' => 'ValidPass123!',
        ])->assertRedirect(route('vendor.dashboard'));
        $this->assertAuthenticatedAs($vendor);
        $this->get(route('vendor.dashboard'))->assertOk();
        $this->get(route('vendor.notifications'))->assertOk();
        auth()->logout();

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'ValidPass123!',
        ])->assertRedirect(route('admin.overview'));
        $this->assertAuthenticatedAs($admin);
        $this->get(route('admin.overview'))->assertOk();
    }

    public function test_existing_account_status_enforcement_still_applies_to_non_admin_routes(): void
    {
        $couple = User::factory()->suspended()->create(['role' => 'couple']);

        $this->actingAs($couple)
            ->get(route('workspace.overview'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_shell_shows_the_real_identity_logout_and_no_fake_security_indicators(): void
    {
        $fixtures = $this->fixtures();
        $admin = $fixtures['admin'];

        $response = $this->actingAs($admin)->get(route('admin.overview'))->assertOk();

        $response->assertSee('WeddingSphere Admin');
        $response->assertSee('Authenticated Admin session');
        $response->assertSee($admin->name);
        $response->assertSee($admin->email);
        $response->assertSee('action="'.route('logout').'"', false);
        $response->assertDontSee('Dr. Lasantha Alwis');
        $response->assertDontSee('Lead Platform Administrator');
        $response->assertDontSee('SuperAdmin');
        $response->assertDontSee('Core Engine');
        $response->assertDontSee('Payment Service: Operational');
        $response->assertDontSee('DB Sync: 100%');
        $response->assertDontSee('Tier-4 PCI-DSS');
        $response->assertDontSee('AES-256 Vault Active');
        $response->assertDontSee('Session #WSL-88204');
        $response->assertDontSee('192.241.140.2');

        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertDontSee('Read-only admin preview')
            ->assertDontSee('Sign in as Admin')
            ->assertDontSee('Admin sign-in required to change status');
    }

    /**
     * @return Collection<int, RoutingRoute>
     */
    private function adminRoutes()
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $route): bool => $this->isAdminRoute($route))
            ->values();
    }

    private function isAdminRoute(RoutingRoute $route): bool
    {
        return $route->uri() === 'admin' || Str::startsWith($route->uri(), 'admin/');
    }

    /**
     * @param  array<string, mixed>  $fixtures
     */
    private function callAdminRoute(RoutingRoute $route, array $fixtures): TestResponse
    {
        $method = collect($route->methods())->first(fn (string $verb): bool => $verb !== 'HEAD');
        $params = collect($route->parameterNames())
            ->mapWithKeys(fn (string $name): array => [$name => $fixtures[$name] ?? '1'])
            ->all();
        $url = $route->getName() !== null
            ? route($route->getName(), $params)
            : url($route->uri());

        return $this->call($method, $url);
    }

    /**
     * @return array<string, mixed>
     */
    private function fixtures(): array
    {
        Storage::fake('local');

        $admin = User::factory()->create([
            'name' => 'Real Authorization Admin',
            'email' => 'real.admin@example.lk',
            'role' => 'admin',
        ]);

        $couple = User::factory()->create([
            'name' => 'Active Couple Viewer',
            'role' => 'couple',
        ]);

        $vendorViewer = User::factory()->create([
            'name' => 'Active Vendor Viewer',
            'role' => 'vendor',
        ]);

        $suspendedAdmin = User::factory()->suspended()->create([
            'name' => 'Suspended Admin',
            'role' => 'admin',
        ]);

        $deactivatedAdmin = User::factory()->deactivated()->create([
            'name' => 'Deactivated Admin',
            'role' => 'admin',
        ]);

        $owner = User::factory()->create(['role' => 'vendor']);
        $vendor = Vendor::factory()->create([
            'user_id' => $owner->id,
            'business_name' => 'Authorization Test Studio',
            'verification_status' => 'pending',
            'activation_status' => 'not_ready',
        ]);

        $application = VendorApplication::factory()
            ->forVendor($vendor)
            ->create([
                'business_name' => $vendor->business_name,
                'owner_name' => $owner->name,
                'status' => 'pending',
            ]);

        $path = 'vendor-docs/applications/'.$application->getKey().'/authorization-test.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 authorization test document');

        $document = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->getKey(),
            'version' => 1,
            'disk' => 'local',
            'path' => $path,
            'original_name' => 'authorization-test.pdf',
            'uploaded_by' => $owner->getKey(),
            'review_status' => 'submitted',
        ]);

        $category = VendorCategory::query()->firstOrCreate(
            ['slug' => 'photography'],
            [
                'name' => 'Photography',
                'classification' => 'portfolio',
                'icon' => 'camera',
                'is_active' => true,
                'sort_order' => 10,
            ],
        );

        $booking = Booking::query()->create([
            'reference_code' => 'WS-BK-2026-AUTH',
            'user_id' => $couple->getKey(),
            'vendor_id' => $vendor->getKey(),
            'vendor_name_snapshot' => $vendor->business_name,
            'vendor_category_snapshot' => 'Photography',
            'package_name_snapshot' => 'Authorization Package',
            'package_price_snapshot' => 100000,
            'addons' => [],
            'event_date' => now()->addMonths(2)->toDateString(),
            'event_name' => 'Poruwa Ceremony',
            'venue_name' => 'Colombo',
            'customer_name' => $couple->name,
            'customer_email' => $couple->email,
            'customer_phone' => '+94 77 111 2222',
            'addons_total' => 0,
            'total_amount' => 100000,
            'deposit_amount' => 20000,
            'balance_amount' => 80000,
            'currency' => 'LKR',
            'status' => Booking::STATUS_PENDING_APPROVAL,
            'payment_status' => Booking::PAYMENT_UNPAID,
        ]);

        $payment = BookingPayment::query()->create([
            'booking_id' => $booking->getKey(),
            'user_id' => $couple->getKey(),
            'transaction_reference' => 'WS-TXN-2026-AUTH',
            'invoice_number' => 'WS-INV-2026-AUTH',
            'payment_type' => BookingPayment::TYPE_DEPOSIT,
            'method' => 'bank_transfer',
            'amount' => 20000,
            'currency' => 'LKR',
            'payer_name' => $couple->name,
            'payer_email' => $couple->email,
            'payer_phone' => '+94 77 111 2222',
            'status' => BookingPayment::STATUS_RECORDED,
            'terms_accepted_at' => now(),
            'paid_at' => now(),
        ]);

        $invoice = Invoice::query()->create([
            'user_id' => $couple->getKey(),
            'number' => 'INV-2026-99999',
            'description' => 'Authorization Invoice',
            'subtotal' => 10000,
            'vat_rate' => 18.00,
            'vat_amount' => 1800,
            'total' => 11800,
            'currency' => 'LKR',
            'status' => Invoice::STATUS_DUE,
            'issued_at' => now(),
            'due_at' => now()->addDays(14),
            'source' => 'plan_change',
        ]);

        VendorPayoutAccount::query()->create([
            'vendor_id' => $vendor->getKey(),
            'bank_name' => 'Commercial Bank of Ceylon',
            'account_holder_name' => $vendor->business_name,
            'account_number' => '100200300400',
        ]);

        $payout = VendorPayout::query()->create([
            'vendor_id' => $vendor->getKey(),
            'payout_reference' => 'WS-PAY-2026-AUTH',
            'couple_name' => $couple->name,
            'gross_amount' => 100000,
            'platform_fee' => 5000,
            'net_amount' => 95000,
            'bank_name' => 'Commercial Bank of Ceylon',
            'account_mask' => '•••• •••• 0400',
            'status' => VendorPayout::STATUS_PROCESSING,
        ]);

        $review = VendorReview::query()->create([
            'vendor_id' => $vendor->getKey(),
            'user_id' => $couple->getKey(),
            'couple_name' => $couple->name,
            'event_meta' => 'Poruwa Ceremony',
            'title' => 'Authorization Test Review',
            'body' => 'Review created to verify admin moderation route authorization.',
            'rating' => 5.00,
            'is_verified' => true,
            'moderation_status' => VendorReview::STATUS_PUBLISHED,
        ]);

        $report = ModerationReport::query()->create([
            'reference_code' => 'WS-RPT-AUTH-001',
            'reporter_id' => $admin->getKey(),
            'target_type' => 'review',
            'target_id' => $review->getKey(),
            'vendor_id' => $vendor->getKey(),
            'vendor_review_id' => $review->getKey(),
            'category' => 'fake_review',
            'severity' => ModerationReport::SEVERITY_MEDIUM,
            'status' => ModerationReport::STATUS_OPEN,
            'title' => 'Authorization Test Report',
            'description' => 'Report created to verify admin moderation route authorization.',
        ]);

        return [
            'admin' => $admin,
            'couple' => $couple,
            'vendorViewer' => $vendorViewer,
            'suspendedAdmin' => $suspendedAdmin,
            'deactivatedAdmin' => $deactivatedAdmin,
            'owner' => $owner,
            'vendor' => $vendor,
            'application' => $application->getKey(),
            'document' => $document->getKey(),
            'key' => 'app-'.$document->getKey(),
            'category' => $category->getKey(),
            'user' => $couple->getKey(),
            'booking' => $booking->reference_code,
            'payment' => $payment->transaction_reference,
            'invoice' => $invoice->number,
            'payout' => $payout->payout_reference,
            'area' => array_key_first(VendorActivationCheck::AREAS),
            'notification' => (string) Str::uuid(),
            'review' => $review->getKey(),
            'report' => $report->getKey(),
        ];
    }
}
