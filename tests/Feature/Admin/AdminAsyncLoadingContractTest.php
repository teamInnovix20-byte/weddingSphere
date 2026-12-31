<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAsyncLoadingContractTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Async Test Admin',
            'role' => 'admin',
        ]);
    }

    public function test_all_eight_applicable_admin_pages_expose_shared_async_contract_without_duplicate_submit_handlers(): void
    {
        $admin = $this->createAdmin();
        $vendorOwner = User::factory()->create(['role' => 'vendor']);
        $vendor = Vendor::factory()->create([
            'user_id' => $vendorOwner->id,
            'business_name' => 'Async Test Studio',
            'category' => 'photography',
            'verification_status' => 'approved',
            'activation_status' => 'active',
        ]);

        VendorCategory::query()->firstOrCreate(
            ['slug' => 'photography'],
            [
                'name' => 'Photography',
                'classification' => 'portfolio',
                'icon' => 'camera',
                'is_active' => true,
                'sort_order' => 10,
            ],
        );

        $pages = [
            'couples' => [
                'url' => route('admin.couples'),
                'regions' => ['summary', 'results'],
                'sync' => ['export'],
                'expectForm' => true,
                'expectDebounce' => true,
            ],
            'vendors' => [
                'url' => route('admin.vendors'),
                'regions' => ['summary', 'tabs', 'results'],
                'sync' => ['export'],
                'expectForm' => true,
                'expectDebounce' => false, // Preserves Enter / Apply search behaviour
            ],
            'vendor-profile' => [
                'url' => route('admin.vendors.show', ['user' => $vendorOwner->id, 'tab' => 'overview']),
                'regions' => ['tabs', 'panel'],
                'sync' => [],
                'expectForm' => false,
                'expectDebounce' => false,
            ],
            'vendor-applications' => [
                'url' => route('admin.vendor-applications'),
                'regions' => ['stats', 'tabs', 'results'],
                'sync' => ['export', 'status-input'],
                'expectForm' => true,
                'expectDebounce' => true,
            ],
            'categories' => [
                'url' => route('admin.categories'),
                'regions' => ['tabs', 'classification-input', 'results'],
                'sync' => ['export'],
                'expectForm' => true,
                'expectDebounce' => true,
            ],
            'bookings' => [
                'url' => route('admin.bookings'),
                'regions' => ['date-alert', 'kpis', 'tabs', 'tab-input', 'reset-slot', 'results'],
                'sync' => ['export', 'flagged-badge'],
                'expectForm' => true,
                'expectDebounce' => false, // Preserves explicit Apply button workflow
            ],
            'audit' => [
                'url' => route('admin.audit'),
                'regions' => ['range-menu', 'results', 'presets'],
                'sync' => ['export-csv', 'range-input', 'range-label'],
                'expectForm' => true,
                'expectDebounce' => true,
            ],
            'notifications' => [
                'url' => route('admin.notifications'),
                'regions' => ['feed'],
                'sync' => [],
                'expectForm' => false,
                'expectDebounce' => false,
            ],
        ];

        foreach ($pages as $name => $config) {
            $response = $this->actingAs($admin)
                ->withHeaders([
                    'X-Requested-With' => 'XMLHttpRequest',
                    'Accept' => 'text/html',
                ])
                ->get($config['url'])
                ->assertOk();

            $html = $response->getContent();

            $this->assertStringContainsString('data-admin-async', $html, "Missing data-admin-async on {$name}");

            foreach ($config['regions'] as $region) {
                $this->assertStringContainsString(
                    'data-async-region="'.$region.'"',
                    $html,
                    "Missing data-async-region=\"{$region}\" on {$name}",
                );
            }

            foreach ($config['sync'] as $sync) {
                $this->assertStringContainsString(
                    'data-async-sync="'.$sync.'"',
                    $html,
                    "Missing data-async-sync=\"{$sync}\" on {$name}",
                );
            }

            if ($config['expectForm']) {
                $this->assertStringContainsString('data-async-form', $html, "Missing data-async-form on {$name}");
            }

            if ($config['expectDebounce']) {
                $this->assertStringContainsString('data-async-debounce=', $html, "Missing data-async-debounce on {$name}");
            } else {
                $this->assertStringNotContainsString('data-async-debounce=', $html, "Unexpected data-async-debounce on {$name}");
            }

            // Ensure no duplicate legacy form.submit() / requestSubmit() handlers remain.
            $this->assertStringNotContainsString('form.submit()', $html, "Legacy form.submit() found on {$name}");
            $this->assertStringNotContainsString('filterForm.requestSubmit()', $html, "Legacy requestSubmit() found on {$name}");

            // State-changing forms must NEVER opt into data-async-form.
            $this->assertDoesNotMatchRegularExpression(
                '/<form\b[^>]*method="(?:POST|PUT|PATCH|DELETE)"[^>]*data-async-form\b/i',
                $html,
                "State-changing form opted into data-async-form on {$name}",
            );
            $this->assertDoesNotMatchRegularExpression(
                '/<form\b[^>]*data-async-form\b[^>]*method="(?:POST|PUT|PATCH|DELETE)"/i',
                $html,
                "State-changing form opted into data-async-form on {$name}",
            );

            // Only explicit category ordering forms opt into async POST submission.
            if ($name === 'categories') {
                $this->assertStringContainsString('data-async-order-form', $html, 'Missing data-async-order-form on categories');
                $this->assertStringContainsString('data-category-row=', $html, 'Missing category row hook on categories');
                $this->assertStringContainsString('data-category-order', $html, 'Missing category order label hook on categories');
                $this->assertMatchesRegularExpression(
                    '/<form\b(?=[^>]*method="POST")(?=[^>]*action="[^"]*\/admin\/categories\/\d+\/order")(?=[^>]*data-async-order-form)[^>]*>/s',
                    $html,
                    'Category ordering forms must be explicit POST opt-ins',
                );
                $this->assertStringContainsString('data-order-feedback-slot', $html, 'Missing category order feedback slot');
            } else {
                $this->assertStringNotContainsString('data-async-order-form', $html, "Unexpected data-async-order-form on {$name}");
            }
        }

        // Vendor Profile tab switching returns valid HTML for alternate tabs via XHR.
        $this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html'])
            ->get(route('admin.vendors.show', ['user' => $vendorOwner->id, 'tab' => 'business']))
            ->assertOk()
            ->assertSee('data-async-region="panel"', false)
            ->assertSee($vendor->business_name);
    }

    public function test_flash_banners_on_async_pages_expose_shared_clearing_hook(): void
    {
        $admin = $this->createAdmin();
        $vendorOwner = User::factory()->create(['role' => 'vendor']);
        Vendor::factory()->create([
            'user_id' => $vendorOwner->id,
            'business_name' => 'Async Flash Studio',
            'category' => 'photography',
            'verification_status' => 'approved',
            'activation_status' => 'active',
        ]);
        VendorCategory::query()->firstOrCreate(
            ['slug' => 'photography'],
            [
                'name' => 'Photography',
                'classification' => 'portfolio',
                'icon' => 'camera',
                'is_active' => true,
                'sort_order' => 10,
            ],
        );

        $urls = [
            'couples' => route('admin.couples'),
            'vendors' => route('admin.vendors'),
            'vendor-profile' => route('admin.vendors.show', ['user' => $vendorOwner->id]),
            'vendor-applications' => route('admin.vendor-applications'),
            'categories' => route('admin.categories'),
            'bookings' => route('admin.bookings'),
            'notifications' => route('admin.notifications'),
        ];

        foreach ($urls as $name => $url) {
            $this->actingAs($admin)
                ->withSession(['status' => 'Saved from another action.'])
                ->get($url)
                ->assertOk()
                ->assertSee('Saved from another action.')
                ->assertSee('data-async-flash', false);
        }
    }

    public function test_admin_async_bootstrap_is_a_deterministic_vite_entry_without_location_reload(): void
    {
        $vite = file_get_contents(base_path('vite.config.js'));
        $layout = file_get_contents(resource_path('views/layouts/admin.blade.php'));
        $appJs = file_get_contents(resource_path('js/app.js'));
        $asyncJs = file_get_contents(resource_path('js/admin-async.js'));

        $this->assertStringContainsString('resources/js/admin-async.js', $vite);
        $this->assertStringContainsString('resources/js/admin-async.js', $layout);
        $this->assertStringNotContainsString("import('./admin-async.js')", $appJs);
        $this->assertStringContainsString('data-async-order-form', $asyncJs);
        $this->assertStringContainsString('data-async-focus', $asyncJs);
        $this->assertStringContainsString('resetScroll', $asyncJs);
        $this->assertStringNotContainsString('window.location.reload', $asyncJs);
        $this->assertStringNotContainsString('location.reload', $asyncJs);
    }

    public function test_overview_and_analytics_opt_into_shared_admin_async(): void
    {
        $admin = $this->createAdmin();

        $overviewHtml = $this->actingAs($admin)
            ->withHeaders([
                'X-Requested-With' => 'XMLHttpRequest',
                'Accept' => 'text/html',
            ])
            ->get(route('admin.overview'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-admin-async', $overviewHtml);
        $this->assertStringContainsString('data-async-error-slot', $overviewHtml);

        foreach ([
            'period-menu',
            'kpis',
            'bookings-filter-menu',
            'bookings-table',
            'bookings-footer',
            'market',
        ] as $region) {
            $this->assertStringContainsString(
                'data-async-region="'.$region.'"',
                $overviewHtml,
                "Missing data-async-region=\"{$region}\" on overview",
            );
        }

        foreach (['period-label', 'bookings-filter-label'] as $sync) {
            $this->assertStringContainsString(
                'data-async-sync="'.$sync.'"',
                $overviewHtml,
                "Missing data-async-sync=\"{$sync}\" on overview",
            );
        }

        $this->assertStringContainsString('data-async-targets="period-menu,period-label,kpis,market,bookings-filter-menu,bookings-table,bookings-footer"', $overviewHtml);
        $this->assertStringContainsString('data-async-targets="bookings-filter-menu,bookings-filter-label,bookings-table,bookings-footer,period-menu"', $overviewHtml);
        $this->assertStringContainsString('data-async-targets="bookings-table,bookings-footer"', $overviewHtml);
        $this->assertStringContainsString('data-async-no-window-scroll', $overviewHtml);
        $this->assertStringContainsString('data-async-scroll-reset', $overviewHtml);
        $this->assertStringContainsString('data-async-focus="#periodBtn"', $overviewHtml);
        $this->assertStringContainsString('data-async-focus="#filterBtn"', $overviewHtml);
        $this->assertStringContainsString('data-async-focus="#overviewBookingsResults"', $overviewHtml);
        $this->assertStringContainsString('<noscript>', $overviewHtml);
        $this->assertStringNotContainsString('data-async-order-form', $overviewHtml);
        $this->assertStringNotContainsString('form.submit()', $overviewHtml);
        $this->assertStringNotContainsString('requestSubmit()', $overviewHtml);

        $analyticsHtml = $this->actingAs($admin)
            ->withHeaders([
                'X-Requested-With' => 'XMLHttpRequest',
                'Accept' => 'text/html',
            ])
            ->get(route('admin.analytics'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-admin-async', $analyticsHtml);
        $this->assertStringContainsString('data-async-form', $analyticsHtml);
        $this->assertStringContainsString('data-async-autosubmit', $analyticsHtml);
        $this->assertStringContainsString('data-async-error-slot', $analyticsHtml);
        foreach (['filter-reset', 'kpis', 'trend-row', 'matrix', 'regions', 'bottom-row', 'analytics-footer'] as $region) {
            $this->assertStringContainsString('data-async-region="'.$region.'"', $analyticsHtml, "Missing {$region} on analytics");
        }
        $this->assertStringNotContainsString('data-async-order-form', $analyticsHtml);
    }
}
