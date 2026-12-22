<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorApplication;
use App\Models\VendorApplicationDocument;
use App\Services\AuditLogger;
use App\Services\VendorApplicationDecisionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class VendorApplicationAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_queue_includes_live_and_demo_applications_with_demo_badge_and_combined_counts(): void
    {
        [$pending] = $this->makeLive([
            'business_name' => 'Serendib Live Studio',
            'status' => 'pending',
        ]);
        [$approved] = $this->makeLive([
            'business_name' => 'Kandy Approved Atelier',
            'status' => 'approved',
        ]);

        $demo = VendorApplication::factory()->create([
            'business_name' => 'Demo Cohort Pending Studio',
            'status' => 'pending',
            'category' => 'photography',
            'category_label' => 'Photography',
            'location' => 'colombo',
            'location_label' => 'Colombo',
        ]);

        $invalidOrigin = VendorApplication::factory()->create([
            'business_name' => 'Invalid Origin Should Stay Hidden',
            'record_origin' => 'unknown_origin',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->makeAdmin())
            ->get(route('admin.vendor-applications'))
            ->assertOk()
            ->assertViewIs('admin.vendor-applications');

        $applications = $response->viewData('applications');
        $this->assertSame(2, $applications->total());
        $this->assertEqualsCanonicalizing(
            [$pending->id, $demo->id],
            collect($applications->items())->pluck('id')->all(),
        );

        $response->assertSee('Serendib Live Studio');
        $response->assertSee('Demo Cohort Pending Studio');
        $response->assertSee('data-demo-row', false);
        $response->assertSee('data-demo-badge', false);
        $response->assertSee('>Demo<', false);
        $response->assertDontSee('Invalid Origin Should Stay Hidden');

        $queue = $response->viewData('queue');
        $this->assertSame(2, $queue->total());

        $counts = $response->viewData('counts');
        $this->assertSame(2, $counts['pending']);
        $this->assertSame(0, $counts['documents_requested']);
        $this->assertSame(1, $counts['approved']);
        $this->assertSame(0, $counts['rejected']);
        $this->assertSame(3, $counts['all']);

        // Search, category and district filters also match demo applications.
        $filtered = $this->get(route('admin.vendor-applications', [
            'status' => 'pending',
            'category' => 'photography',
            'location' => 'colombo',
            'q' => 'Demo Cohort',
        ]))->assertOk();
        $this->assertSame([$demo->id], collect($filtered->viewData('applications')->items())->pluck('id')->all());

        $this->assertNotSame($approved->id, $applications->items()[0]->id);
        $this->assertTrue($demo->isDemo());
        $this->assertFalse($invalidOrigin->isDemo());
    }

    public function test_queue_supports_search_status_category_and_location_filters(): void
    {
        [$kandyPhoto] = $this->makeLive([
            'business_name' => 'Kandy Bride Films',
            'owner_name' => 'Chathura Silva',
            'category' => 'photography',
            'category_label' => 'Photography',
            'location' => 'kandy',
            'location_label' => 'Kandy',
            'status' => 'pending',
        ]);

        [$colomboHall] = $this->makeLive([
            'business_name' => 'Colombo Ballroom',
            'owner_name' => 'Nadeesha Perera',
            'category' => 'wedding-halls',
            'category_label' => 'Wedding Halls',
            'location' => 'colombo',
            'location_label' => 'Colombo',
            'status' => 'documents_requested',
        ]);

        [$legacyHall] = $this->makeLive([
            'business_name' => 'Galle Legacy Hall',
            'owner_name' => 'Suresh de Silva',
            'category' => 'venues',
            'category_label' => 'Wedding Halls',
            'location' => 'galle',
            'location_label' => 'Galle',
            'status' => 'pending',
        ], [
            'category' => 'wedding-halls',
            'location' => 'galle',
        ]);

        [$approvedPhoto] = $this->makeLive([
            'business_name' => 'Galle Approved Lens',
            'owner_name' => 'Ishara Fernando',
            'category' => 'photography',
            'category_label' => 'Photography',
            'location' => 'galle',
            'location_label' => 'Galle',
            'status' => 'approved',
        ]);

        VendorApplication::factory()->create([
            'business_name' => 'Hidden Demo Halls',
            'status' => 'documents_requested',
            'category' => 'wedding-halls',
            'category_label' => 'Wedding Halls',
            'location' => 'colombo',
            'location_label' => 'Colombo',
        ]);

        $admin = $this->makeAdmin();

        $namesFor = fn (array $query): array => collect(
            $this->actingAs($admin)
                ->get(route('admin.vendor-applications', $query))
                ->assertOk()
                ->viewData('applications')
                ->items()
        )->pluck('business_name')->all();

        $this->assertContains('Kandy Bride Films', $namesFor(['status' => 'all', 'q' => 'Chathura']));
        $this->assertNotContains('Colombo Ballroom', $namesFor(['status' => 'all', 'q' => 'Chathura']));
        $this->assertContains('Hidden Demo Halls', $namesFor(['status' => 'all', 'q' => 'Hidden']));

        $this->assertSame(
            ['Colombo Ballroom'],
            $namesFor(['status' => 'all', 'search' => 'ballroom'])
        );

        $this->assertEqualsCanonicalizing(
            ['Colombo Ballroom', 'Hidden Demo Halls'],
            $namesFor(['status' => 'documents_requested'])
        );

        // Legacy status alias remains accepted from the existing Admin UI.
        $this->assertEqualsCanonicalizing(
            ['Colombo Ballroom', 'Hidden Demo Halls'],
            $namesFor(['status' => 'documents_under_review'])
        );

        $hallNames = $namesFor(['status' => 'all', 'category' => 'venues']);
        $this->assertContains('Colombo Ballroom', $hallNames);
        $this->assertContains('Galle Legacy Hall', $hallNames);
        $this->assertContains('Hidden Demo Halls', $hallNames);
        $this->assertNotContains('Kandy Bride Films', $hallNames);
        $this->assertNotContains('Galle Approved Lens', $hallNames);

        $this->assertSame(
            ['Kandy Bride Films'],
            $namesFor(['status' => 'all', 'location' => 'Kandy'])
        );

        $this->assertSame(
            ['Kandy Bride Films'],
            $namesFor(['status' => 'pending', 'category' => 'photography', 'location' => 'kandy'])
        );

        $this->assertSame(
            ['Galle Approved Lens'],
            $namesFor(['status' => 'approved'])
        );

        $this->assertSame(
            collect([$kandyPhoto->id, $legacyHall->id])->sort()->values()->all(),
            collect($this->get(route('admin.vendor-applications', ['status' => 'pending']))
                ->viewData('applications')
                ->items())->pluck('id')->sort()->values()->all()
        );

        $this->assertCount(
            5,
            $this->get(route('admin.vendor-applications', ['status' => 'all']))
                ->viewData('applications')
                ->items()
        );
    }

    public function test_queue_exposes_canonical_25_districts_and_22_categories_and_filters_accurately(): void
    {
        $expectedDistricts = [
            'ampara' => 'Ampara',
            'anuradhapura' => 'Anuradhapura',
            'badulla' => 'Badulla',
            'batticaloa' => 'Batticaloa',
            'colombo' => 'Colombo',
            'galle' => 'Galle',
            'gampaha' => 'Gampaha',
            'hambantota' => 'Hambantota',
            'jaffna' => 'Jaffna',
            'kalutara' => 'Kalutara',
            'kandy' => 'Kandy',
            'kegalle' => 'Kegalle',
            'kilinochchi' => 'Kilinochchi',
            'kurunegala' => 'Kurunegala',
            'mannar' => 'Mannar',
            'matale' => 'Matale',
            'matara' => 'Matara',
            'monaragala' => 'Monaragala',
            'mullaitivu' => 'Mullaitivu',
            'nuwara-eliya' => 'Nuwara Eliya',
            'polonnaruwa' => 'Polonnaruwa',
            'puttalam' => 'Puttalam',
            'ratnapura' => 'Ratnapura',
            'trincomalee' => 'Trincomalee',
            'vavuniya' => 'Vavuniya',
        ];

        $expectedCategories = [
            'photography' => 'Photography',
            'videography' => 'Videography',
            'makeup-artists' => 'Makeup Artists',
            'bridal-dressing' => 'Bridal Dressing',
            'wedding-cakes' => 'Wedding Cakes',
            'decorations' => 'Decorations',
            'floral-decorations' => 'Floral Decorations',
            'wedding-halls' => 'Wedding Halls',
            'luxury-cars' => 'Luxury Cars',
            'poruwa-suppliers' => 'Poruwa Suppliers',
            'honeymoon-packages' => 'Honeymoon Packages',
            'djs' => 'DJs',
            'music-bands' => 'Music Bands',
            'dance-groups' => 'Dance Groups',
            'event-hosts' => 'Event Hosts',
            'catering' => 'Catering',
            'security-services' => 'Security Services',
            'sound-systems' => 'Sound Systems',
            'lighting' => 'Lighting',
            'tent-rental' => 'Tent Rental',
            'furniture-rental' => 'Furniture Rental',
            'generator-rental' => 'Generator Rental',
        ];

        [$gampahaFloral] = $this->makeLive([
            'business_name' => 'Gampaha Orchid Florals',
            'category' => 'floral-decorations',
            'category_label' => 'Floral Decorations',
            'location' => 'gampaha',
            'location_label' => 'Gampaha',
            'status' => 'pending',
        ]);

        [$badullaMakeup] = $this->makeLive([
            'business_name' => 'Uva Bridal Makeup Studio',
            'category' => 'makeup-artists',
            'category_label' => 'Makeup Artists',
            'location' => 'badulla',
            'location_label' => 'Badulla',
            'status' => 'documents_requested',
        ]);

        [$kalutaraPoruwa] = $this->makeLive([
            'business_name' => 'Bentota Royal Poruwa',
            'category' => 'poruwa-suppliers',
            'category_label' => 'Poruwa Suppliers',
            'location' => 'kalutara',
            'location_label' => 'Kalutara & Bentota',
            'status' => 'pending',
        ]);

        $response = $this->get(route('admin.vendor-applications'))
            ->assertOk();

        $this->assertSame($expectedDistricts, $response->viewData('locations'));
        $this->assertCount(25, $response->viewData('locations'));
        $this->assertSame($expectedCategories, $response->viewData('categories'));
        $this->assertCount(22, $response->viewData('categories'));

        $content = $response->getContent();

        preg_match('/<select id="appDistrict"[^>]*>(.*?)<\/select>/s', $content, $districtMatch);
        $this->assertNotEmpty($districtMatch[1] ?? '');
        preg_match_all('/<option value="([^"]*)"[^>]*>([^<]+)<\/option>/', $districtMatch[1], $districtOptions, PREG_SET_ORDER);
        $districtMap = collect($districtOptions)->mapWithKeys(fn (array $m): array => [$m[1] => html_entity_decode($m[2])])->all();
        $this->assertSame(['' => 'All Districts'] + $expectedDistricts, $districtMap);

        preg_match('/<select id="appCategory"[^>]*>(.*?)<\/select>/s', $content, $categoryMatch);
        $this->assertNotEmpty($categoryMatch[1] ?? '');
        preg_match_all('/<option value="([^"]*)"[^>]*>([^<]+)<\/option>/', $categoryMatch[1], $categoryOptions, PREG_SET_ORDER);
        $categoryMap = collect($categoryOptions)->mapWithKeys(fn (array $m): array => [$m[1] => html_entity_decode($m[2])])->all();
        $this->assertSame(['' => 'All Vendor Categories'] + $expectedCategories, $categoryMap);

        $namesFor = fn (array $query): array => collect(
            $this->get(route('admin.vendor-applications', $query))
                ->assertOk()
                ->viewData('applications')
                ->items()
        )->pluck('business_name')->all();

        $this->assertSame(['Gampaha Orchid Florals'], $namesFor([
            'status' => 'pending',
            'category' => 'floral-decorations',
            'location' => 'gampaha',
            'q' => 'Orchid',
        ]));

        $this->assertSame(['Uva Bridal Makeup Studio'], $namesFor([
            'status' => 'documents_requested',
            'category' => 'makeup-artists',
            'location' => 'Badulla',
        ]));

        $this->assertSame(['Bentota Royal Poruwa'], $namesFor([
            'status' => 'pending',
            'category' => 'poruwa-suppliers',
            'location' => 'Kalutara',
        ]));

        $this->assertSame([], $namesFor([
            'status' => 'pending',
            'category' => 'floral-decorations',
            'location' => 'badulla',
        ]));

        $this->assertSame(
            [$gampahaFloral->id, $kalutaraPoruwa->id],
            collect($this->get(route('admin.vendor-applications', ['status' => 'pending']))
                ->viewData('applications')
                ->items())->pluck('id')->sort()->values()->all()
        );
        $this->assertSame('documents_requested', $badullaMakeup->status);
    }

    public function test_queue_normalises_invalid_filters_instead_of_failing(): void
    {
        $this->makeLive(['business_name' => 'Filter Safe Studio']);

        $response = $this->actingAs($this->makeAdmin())
            ->get(route('admin.vendor-applications', [
                'q' => ['unexpected'],
                'status' => ['bogus'],
                'category' => ['not-a-category'],
                'location' => ['mars'],
                'sort' => ['weird'],
            ]))->assertOk();

        $filters = $response->viewData('filters');
        $this->assertSame('', $filters['q']);
        $this->assertSame('all', $filters['status']);
        $this->assertNull($filters['category']);
        $this->assertNull($filters['location']);
        $this->assertSame('default', $filters['sort']);
        $this->assertSame(1, $response->viewData('applications')->total());
    }

    public function test_queue_sorts_and_paginates_live_applications_server_side(): void
    {
        $admin = $this->makeAdmin();
        $applications = [];

        for ($i = 1; $i <= 6; $i++) {
            [$application] = $this->makeLive([
                'business_name' => "Sorted Studio {$i}",
                'status' => 'pending',
            ]);
            $application->forceFill([
                'created_at' => Carbon::parse('2026-12-10 09:00:00')->addDays($i),
            ])->save();
            $applications[] = $application->fresh();
        }

        $firstPage = $this->actingAs($admin)
            ->get(route('admin.vendor-applications', [
                'status' => 'all',
                'sort' => 'newest',
            ]))
            ->assertOk()
            ->viewData('applications');

        $this->assertSame(6, $firstPage->total());
        $this->assertCount(5, $firstPage->items());
        $this->assertSame(2, $firstPage->lastPage());
        $this->assertSame($applications[5]->id, $firstPage->items()[0]->id);
        $this->assertSame($applications[1]->id, $firstPage->items()[4]->id);
        $this->assertStringContainsString('sort=newest', $firstPage->url(1));

        $secondPage = $this->get(route('admin.vendor-applications', [
            'status' => 'all',
            'sort' => 'newest',
            'page' => 2,
        ]))->assertOk()->viewData('applications');

        $this->assertCount(1, $secondPage->items());
        $this->assertSame($applications[0]->id, $secondPage->items()[0]->id);

        $oldestFirst = $this->get(route('admin.vendor-applications', [
            'status' => 'all',
            'sort' => 'oldest',
        ]))->assertOk()->viewData('applications');

        $this->assertSame($applications[0]->id, $oldestFirst->items()[0]->id);
        $this->assertSame($applications[4]->id, $oldestFirst->items()[4]->id);
    }

    public function test_review_page_shows_live_application_with_linked_vendor_fallback_details_and_chronological_events(): void
    {
        [$application, $vendor, $owner] = $this->makeLive([
            'business_name' => 'Serendib Lens Studio',
            'headline' => null,
            'description' => null,
            'contact_email' => null,
            'contact_phone' => null,
            'specialties' => [],
            'starting_price' => null,
            'price_note' => null,
        ], [
            'business_name' => 'Serendib Lens Studio',
            'business_registration_no' => 'BR-778899',
            'starter_samples' => ['vendor-samples/sample-one.jpg'],
            'verification_doc_path' => 'vendor-docs/applications/99/private-secret.pdf',
            'contact_email' => 'vendor-fallback@example.lk',
            'contact_phone' => '+94 77 000 1111',
            'description' => 'Vendor description fallback.',
            'specialties' => ['Kandyan Poruwa', 'Drone Cinema'],
            'terms_accepted_at' => Carbon::parse('2026-12-15 09:00:00'),
        ]);

        VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 1,
            'disk' => 'local',
            'path' => 'vendor-docs/applications/99/private-secret.pdf',
            'original_name' => 'business-registration-cert.pdf',
            'uploaded_by' => $owner->id,
            'review_status' => 'submitted',
        ]);

        // Insert the later event first so chronological ordering is proven.
        $application->events()->create([
            'type' => 'documents_requested',
            'from_status' => 'pending',
            'to_status' => 'documents_requested',
            'actor_id' => $owner->id,
            'actor_name' => $owner->name,
            'actor_role' => $owner->role,
            'note' => 'Second chronological event.',
            'created_at' => Carbon::parse('2026-12-15 10:00:00'),
        ]);
        $application->events()->create([
            'type' => 'submitted',
            'from_status' => null,
            'to_status' => 'pending',
            'actor_id' => $owner->id,
            'actor_name' => $owner->name,
            'actor_role' => $owner->role,
            'note' => 'First chronological event.',
            'created_at' => Carbon::parse('2026-12-15 09:15:00'),
        ]);

        $response = $this->actingAs($this->makeAdmin())
            ->get(route('admin.vendor-applications.show', $application->getKey()))
            ->assertOk()
            ->assertViewIs('admin.vendor-application-review');

        $viewApplication = $response->viewData('application');
        $this->assertSame($application->id, $viewApplication->id);
        $this->assertTrue($viewApplication->relationLoaded('vendor'));
        $this->assertTrue($viewApplication->relationLoaded('documents'));
        $this->assertTrue($viewApplication->relationLoaded('events'));
        $this->assertSame(
            ['First chronological event.', 'Second chronological event.'],
            $viewApplication->events->pluck('note')->all()
        );

        $response->assertSee('Serendib Lens Studio');
        $response->assertSee('BR-778899');
        $response->assertSee('business-registration-cert.pdf');
        $response->assertSee('vendor-fallback@example.lk');
        $response->assertSee('+94 77 000 1111');
        $response->assertSee('Vendor description fallback.');
        $response->assertSee('Kandyan Poruwa');
        $response->assertSee('Drone Cinema');
        $response->assertSee('1 starter sample attached.');
        $response->assertSee('Application History');
        $response->assertSee('First chronological event.');
        $response->assertSee('Second chronological event.');
        $response->assertSee('Private');

        $response->assertDontSee('vendor-samples/sample-one.jpg');
        $response->assertDontSee('storage/vendor-samples');
        $response->assertDontSee('private-secret.pdf');
        $response->assertDontSee('vendor-docs/applications/99');
        $response->assertDontSee('/storage/vendor-docs/');
        $response->assertSee('Accept Document');
        $response->assertSee('Request Replacement');
        $response->assertDontSee('Activate Vendor');
        $response->assertDontSee('Activation Readiness');

        $vendor->refresh();
        $this->assertSame('pending', $vendor->verification_status);
    }

    public function test_review_page_handles_missing_optional_values_without_errors(): void
    {
        [$application, , $owner] = $this->makeLive([
            'business_name' => 'Minimal Live Studio',
            'headline' => null,
            'owner_name' => null,
            'description' => null,
            'specialties' => [],
            'service_specs' => null,
            'delivery_setup' => null,
            'starting_price' => null,
            'price_note' => null,
            'contact_email' => null,
            'contact_phone' => null,
        ], [
            'business_name' => 'Minimal Live Studio',
            'business_registration_no' => null,
            'starter_samples' => null,
            'verification_doc_path' => null,
            'description' => null,
            'specialties' => [],
            'delivery_setup' => null,
        ]);

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.vendor-applications.show', $application->getKey()))
            ->assertOk()
            ->assertSee('Minimal Live Studio')
            ->assertSee($owner->name)
            ->assertSee('No verification document has been submitted yet.')
            ->assertSee('No starter samples have been submitted yet.')
            ->assertSee('Not recorded');
    }

    public function test_review_page_displays_demo_badge_and_returns_404_for_unknown_invalid_origin_and_non_numeric_ids(): void
    {
        $admin = $this->makeAdmin();
        $demo = VendorApplication::factory()->create([
            'business_name' => 'Demo Review Visible Studio',
        ]);
        $invalidOrigin = VendorApplication::factory()->create([
            'business_name' => 'Invalid Origin Should Not Leak',
            'record_origin' => 'unknown_origin',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.vendor-applications.show', $demo->getKey()))
            ->assertOk()
            ->assertSee('Demo Review Visible Studio')
            ->assertSee('data-demo-badge', false);

        $this->actingAs($admin)
            ->get(route('admin.vendor-applications.show', $invalidOrigin->getKey()))
            ->assertNotFound()
            ->assertDontSee('Invalid Origin Should Not Leak');

        $this->get('/admin/vendor-applications/999999')->assertNotFound();
        $this->get('/admin/vendor-applications/not-a-number')->assertNotFound();
        $this->get('/admin/vendor-applications/0')->assertNotFound();
    }

    public function test_review_page_uses_canonical_kalutara_district_label_and_accurate_documents_popup_copy(): void
    {
        [$application] = $this->makeLive([
            'business_name' => 'Kalutara Coastal Studio',
            'location' => 'kalutara',
            'location_label' => 'Kalutara & Bentota',
            'status' => 'pending',
        ], [
            'location' => 'kalutara',
        ]);

        $response = $this->get(route('admin.vendor-applications.show', $application->getKey()))
            ->assertOk()
            ->assertViewIs('admin.vendor-application-review');

        $content = $response->getContent();

        preg_match('/<dt[^>]*>District<\/dt>\s*<dd[^>]*>(.*?)<\/dd>/s', $content, $districtMatch);
        $this->assertNotEmpty($districtMatch[1] ?? '');
        $this->assertSame('Kalutara', trim(strip_tags($districtMatch[1])));

        preg_match('/<dt[^>]*>Location \/ coverage<\/dt>\s*<dd[^>]*>(.*?)<\/dd>/s', $content, $coverageMatch);
        $this->assertNotEmpty($coverageMatch[1] ?? '');
        $this->assertSame('Kalutara & Bentota', html_entity_decode(trim(strip_tags($coverageMatch[1]))));

        $response->assertSee('data-district="Kalutara"', false);
        $response->assertSee('The note is recorded in the application history, and the action is recorded in the Admin audit log.');
        $response->assertSee('The explanation is recorded in the application history, and the request action and administrator are recorded in the Admin audit log.');
        $response->assertDontSee('The note is recorded on the application timeline and audit log.');
        $response->assertDontSee('The request, explanation, and administrator are recorded in the application history and Admin audit log.');
    }

    public function test_admin_can_approve_pending_application_without_activating_or_publishing_vendor(): void
    {
        $admin = $this->makeAdmin();
        [$application, $vendor, $owner] = $this->makeLive([
            'business_name' => 'Approved Awaiting Activation Studio',
            'status' => 'pending',
        ]);
        $this->attachAcceptedDocument($application, $owner);

        $response = $this->actingAs($admin)->post(
            route('admin.vendor-applications.approve', $application->getKey()),
            ['note' => '  Documents look complete.  '],
        );

        $response->assertRedirect(route('admin.vendor-applications.show', $application->getKey()));
        $this->assertStringContainsString('approved', (string) session('status'));
        $this->assertStringContainsString('awaiting activation', (string) session('status'));

        $application->refresh();
        $this->assertSame('approved', $application->status);

        $events = $application->events()->get();
        $this->assertCount(1, $events);
        $event = $events->first();
        $this->assertSame('approved', $event->type);
        $this->assertSame('pending', $event->from_status);
        $this->assertSame('approved', $event->to_status);
        $this->assertSame($admin->id, $event->actor_id);
        $this->assertSame($admin->name, $event->actor_name);
        $this->assertSame('admin', $event->actor_role);
        $this->assertSame('Documents look complete.', $event->note);
        $this->assertNull($event->metadata);
        $this->assertNotNull($event->created_at);

        $logs = AuditLog::query()->get();
        $this->assertCount(1, $logs);
        $log = $logs->first();
        $this->assertSame('ven', $log->domain);
        $this->assertSame('info', $log->severity);
        $this->assertSame('vendor.application.approved', $log->action);
        $this->assertSame('Vendor Application Approved', $log->title);
        $this->assertSame('vendor_application', $log->subject_type);
        $this->assertSame((string) $application->id, $log->subject_id);
        $this->assertSame('Approved Awaiting Activation Studio', $log->subject_label);
        $this->assertSame('human', $log->actor_type);
        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame($admin->name, $log->actor_name);
        $this->assertSame('admin', $log->actor_role);
        $this->assertSame($application->id, $log->metadata['application_id']);
        $this->assertSame($vendor->id, $log->metadata['vendor_id']);
        $this->assertSame('pending', $log->metadata['from_status']);
        $this->assertSame('approved', $log->metadata['to_status']);
        $this->assertSame('approved', $log->metadata['decision']);
        $this->assertArrayNotHasKey('note', $log->metadata);
        $this->assertStringNotContainsString('Documents look complete.', json_encode($log->metadata));
        $this->assertArrayNotHasKey('path', $log->metadata);

        $vendor->refresh();
        $this->assertSame('approved', $vendor->verification_status);
        $this->assertSame('not_ready', $vendor->activation_status);
        $this->assertNull($vendor->activated_at);
        $this->assertNull($vendor->activated_by);
        $this->assertFalse($vendor->isPubliclyVisible());
        $this->assertFalse(Vendor::query()->approved()->whereKey($vendor->id)->exists());

        $this->get(route('vendors.explore'))
            ->assertOk()
            ->assertDontSee('Approved Awaiting Activation Studio');
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Approved Awaiting Activation Studio');
        $this->get(route('vendors.show', $vendor))->assertNotFound();

        $chain = app(AuditLogger::class)->verifyChain();
        $this->assertTrue($chain['valid']);
        $this->assertSame(1, $chain['checked']);
    }

    public function test_admin_can_request_documents_with_a_mandatory_note(): void
    {
        $admin = $this->makeAdmin();
        [$application, $vendor] = $this->makeLive([
            'business_name' => 'Needs Documents Studio',
            'status' => 'pending',
        ]);
        $showUrl = route('admin.vendor-applications.show', $application->getKey());

        $this->actingAs($admin)
            ->from($showUrl)
            ->post(route('admin.vendor-applications.documents.request', $application->getKey()), [])
            ->assertRedirect($showUrl)
            ->assertSessionHasErrors('note');

        $this->assertSame('pending', $application->fresh()->status);
        $this->assertSame(0, $application->events()->count());
        $this->assertSame(0, AuditLog::query()->count());

        $this->actingAs($admin)
            ->from($showUrl)
            ->post(route('admin.vendor-applications.documents.request', $application->getKey()), ['note' => '     '])
            ->assertRedirect($showUrl)
            ->assertSessionHasErrors('note');

        $this->assertSame('pending', $application->fresh()->status);
        $this->assertSame(0, $application->events()->count());
        $this->assertSame(0, AuditLog::query()->count());

        $this->actingAs($admin)
            ->post(route('admin.vendor-applications.documents.request', $application->getKey()), [
                'note' => '  Please upload a clearer business registration certificate.  ',
            ])
            ->assertRedirect($showUrl);

        $application->refresh();
        $this->assertSame('documents_requested', $application->status);

        $event = $application->events()->sole();
        $this->assertSame('documents_requested', $event->type);
        $this->assertSame('pending', $event->from_status);
        $this->assertSame('documents_requested', $event->to_status);
        $this->assertSame('Please upload a clearer business registration certificate.', $event->note);
        $this->assertSame($admin->id, $event->actor_id);

        $log = AuditLog::query()->sole();
        $this->assertSame('vendor.application.documents_requested', $log->action);
        $this->assertSame('Vendor Application Documents Requested', $log->title);
        $this->assertSame($application->id, $log->metadata['application_id']);
        $this->assertSame($vendor->id, $log->metadata['vendor_id']);
        $this->assertSame('pending', $log->metadata['from_status']);
        $this->assertSame('documents_requested', $log->metadata['to_status']);
        $this->assertSame('documents_requested', $log->metadata['decision']);
        $this->assertArrayNotHasKey('note', $log->metadata);
        $this->assertStringNotContainsString(
            'Please upload a clearer business registration certificate.',
            json_encode($log->metadata),
        );

        $vendor->refresh();
        $this->assertSame('pending', $vendor->verification_status);
        $this->assertSame('not_ready', $vendor->activation_status);
        $this->assertNull($vendor->activated_at);

        $chain = app(AuditLogger::class)->verifyChain();
        $this->assertTrue($chain['valid']);
        $this->assertSame(1, $chain['checked']);
    }

    public function test_approval_is_blocked_when_latest_verification_document_is_missing_submitted_or_changes_requested(): void
    {
        $admin = $this->makeAdmin();

        // 1. Missing required verification document.
        [$missingApp, $missingVendor] = $this->makeLive([
            'business_name' => 'Missing Doc Studio',
            'status' => 'pending',
        ]);
        $missingUrl = route('admin.vendor-applications.show', $missingApp->getKey());

        $this->actingAs($admin)
            ->from($missingUrl)
            ->post(route('admin.vendor-applications.approve', $missingApp->getKey()), [])
            ->assertRedirect($missingUrl)
            ->assertSessionHasErrors('document');

        $this->assertSame('pending', $missingApp->fresh()->status);
        $this->assertSame('pending', $missingVendor->fresh()->verification_status);
        $this->assertSame(0, $missingApp->events()->count());

        // 2. Latest verification document is still submitted (even when v1 was accepted).
        [$submittedApp, $submittedVendor, $submittedOwner] = $this->makeLive([
            'business_name' => 'Submitted Doc Studio',
            'status' => 'pending',
        ]);
        $v1 = $this->attachAcceptedDocument($submittedApp, $submittedOwner);
        VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $submittedApp->id,
            'document_type' => 'verification_document',
            'version' => 2,
            'supersedes_id' => $v1->id,
            'disk' => 'local',
            'uploaded_by' => $submittedOwner->id,
            'review_status' => 'submitted',
        ]);
        $submittedUrl = route('admin.vendor-applications.show', $submittedApp->getKey());

        $this->actingAs($admin)
            ->from($submittedUrl)
            ->post(route('admin.vendor-applications.approve', $submittedApp->getKey()), [])
            ->assertRedirect($submittedUrl)
            ->assertSessionHasErrors('document');

        $this->assertSame('pending', $submittedApp->fresh()->status);
        $this->assertSame('pending', $submittedVendor->fresh()->verification_status);
        $this->assertSame(0, $submittedApp->events()->count());

        // 3. Latest verification document has changes_requested.
        [$changesApp, $changesVendor, $changesOwner] = $this->makeLive([
            'business_name' => 'Changes Requested Doc Studio',
            'status' => 'documents_requested',
        ]);
        VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $changesApp->id,
            'document_type' => 'verification_document',
            'version' => 1,
            'disk' => 'local',
            'uploaded_by' => $changesOwner->id,
            'review_status' => 'changes_requested',
            'review_note' => 'Please upload a clearer scan.',
        ]);
        $changesUrl = route('admin.vendor-applications.show', $changesApp->getKey());

        $this->actingAs($admin)
            ->from($changesUrl)
            ->post(route('admin.vendor-applications.approve', $changesApp->getKey()), [])
            ->assertRedirect($changesUrl)
            ->assertSessionHasErrors('document');

        $this->assertSame('documents_requested', $changesApp->fresh()->status);
        $this->assertSame('pending', $changesVendor->fresh()->verification_status);
        $this->assertSame(0, $changesApp->events()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_decision_failure_rolls_back_status_event_vendor_and_audit_changes(): void
    {
        $admin = $this->makeAdmin();
        [$application, $vendor, $owner] = $this->makeLive([
            'business_name' => 'Rollback Studio',
            'status' => 'pending',
        ]);
        $this->attachAcceptedDocument($application, $owner);

        $failAudit = true;
        Event::listen('eloquent.creating: '.AuditLog::class, function () use (&$failAudit): void {
            if ($failAudit) {
                throw new RuntimeException('audit ledger unavailable');
            }
        });

        try {
            app(VendorApplicationDecisionService::class)
                ->approve($application, $admin, 'Attempt approval');
            $this->fail('Expected the audit failure to abort the approval.');
        } catch (RuntimeException $exception) {
            $this->assertSame('audit ledger unavailable', $exception->getMessage());
        } finally {
            $failAudit = false;
        }

        $this->assertSame('pending', $application->fresh()->status);
        $this->assertSame(0, $application->events()->count());
        $this->assertSame('pending', $vendor->fresh()->verification_status);
        $this->assertSame('not_ready', $vendor->fresh()->activation_status);
        $this->assertNull($vendor->fresh()->activated_at);
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_documents_requested_applications_can_be_approved_or_rejected(): void
    {
        $admin = $this->makeAdmin();
        [$approvedApplication, $approvedVendor, $approvedOwner] = $this->makeLive([
            'business_name' => 'Requested Docs To Approve',
            'status' => 'documents_requested',
        ]);
        $this->attachAcceptedDocument($approvedApplication, $approvedOwner);
        [$rejectedApplication, $rejectedVendor] = $this->makeLive([
            'business_name' => 'Requested Docs To Reject',
            'status' => 'documents_requested',
        ]);

        $this->actingAs($admin)->post(
            route('admin.vendor-applications.approve', $approvedApplication->getKey()),
            ['note' => '   '],
        )->assertRedirect(route('admin.vendor-applications.show', $approvedApplication->getKey()));

        $approvedApplication->refresh();
        $this->assertSame('approved', $approvedApplication->status);
        $approvalEvent = $approvedApplication->events()->firstOrFail();
        $this->assertSame('documents_requested', $approvalEvent->from_status);
        $this->assertSame('approved', $approvalEvent->to_status);
        $this->assertNull($approvalEvent->note);

        $this->actingAs($admin)->post(
            route('admin.vendor-applications.reject', $rejectedApplication->getKey()),
            ['note' => 'Still missing the requested licence.'],
        )->assertRedirect(route('admin.vendor-applications.show', $rejectedApplication->getKey()));

        $rejectedApplication->refresh();
        $this->assertSame('rejected', $rejectedApplication->status);
        $rejectionEvent = $rejectedApplication->events()->firstOrFail();
        $this->assertSame('documents_requested', $rejectionEvent->from_status);
        $this->assertSame('rejected', $rejectionEvent->to_status);
        $this->assertSame('Still missing the requested licence.', $rejectionEvent->note);

        $approvedVendor->refresh();
        $rejectedVendor->refresh();
        $this->assertSame('approved', $approvedVendor->verification_status);
        $this->assertSame('pending', $rejectedVendor->verification_status);
        $this->assertSame('not_ready', $approvedVendor->activation_status);
        $this->assertSame('not_ready', $rejectedVendor->activation_status);
        $this->assertFalse($approvedVendor->isPubliclyVisible());
        $this->assertFalse($rejectedVendor->isPubliclyVisible());
        $logs = AuditLog::query()->orderBy('id')->get();
        $this->assertSame(2, $logs->count());

        $approvalLog = $logs[0];
        $this->assertSame('vendor.application.approved', $approvalLog->action);
        $this->assertSame($approvedApplication->id, $approvalLog->metadata['application_id']);
        $this->assertSame($approvedVendor->id, $approvalLog->metadata['vendor_id']);
        $this->assertSame('documents_requested', $approvalLog->metadata['from_status']);
        $this->assertSame('approved', $approvalLog->metadata['to_status']);
        $this->assertSame('approved', $approvalLog->metadata['decision']);
        $this->assertArrayNotHasKey('note', $approvalLog->metadata);

        $rejectionLog = $logs[1];
        $this->assertSame('vendor.application.rejected', $rejectionLog->action);
        $this->assertSame($rejectedApplication->id, $rejectionLog->metadata['application_id']);
        $this->assertSame($rejectedVendor->id, $rejectionLog->metadata['vendor_id']);
        $this->assertSame('documents_requested', $rejectionLog->metadata['from_status']);
        $this->assertSame('rejected', $rejectionLog->metadata['to_status']);
        $this->assertSame('rejected', $rejectionLog->metadata['decision']);
        $this->assertArrayNotHasKey('note', $rejectionLog->metadata);
        $this->assertStringNotContainsString(
            'Still missing the requested licence.',
            json_encode($rejectionLog->metadata),
        );

        $chain = app(AuditLogger::class)->verifyChain();
        $this->assertTrue($chain['valid']);
        $this->assertSame(2, $chain['checked']);
    }

    public function test_admin_can_reject_with_reason_and_it_is_recorded_as_final_decision(): void
    {
        $admin = $this->makeAdmin();
        [$application, $vendor] = $this->makeLive([
            'business_name' => 'Rejected Studio',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->post(
            route('admin.vendor-applications.reject', $application->getKey()),
            ['note' => '  Incomplete business registration document.  '],
        );

        $response->assertRedirect(route('admin.vendor-applications.show', $application->getKey()));
        $this->assertStringContainsString('rejected', (string) session('status'));

        $application->refresh();
        $this->assertSame('rejected', $application->status);

        $events = $application->events()->get();
        $this->assertCount(1, $events);
        $event = $events->first();
        $this->assertSame('rejected', $event->type);
        $this->assertSame('pending', $event->from_status);
        $this->assertSame('rejected', $event->to_status);
        $this->assertSame($admin->id, $event->actor_id);
        $this->assertSame($admin->name, $event->actor_name);
        $this->assertSame('admin', $event->actor_role);
        $this->assertSame('Incomplete business registration document.', $event->note);

        $logs = AuditLog::query()->get();
        $this->assertCount(1, $logs);
        $log = $logs->first();
        $this->assertSame('ven', $log->domain);
        $this->assertSame('vendor.application.rejected', $log->action);
        $this->assertSame('Vendor Application Rejected', $log->title);
        $this->assertSame((string) $application->id, $log->subject_id);
        $this->assertSame($application->id, $log->metadata['application_id']);
        $this->assertSame($vendor->id, $log->metadata['vendor_id']);
        $this->assertSame('pending', $log->metadata['from_status']);
        $this->assertSame('rejected', $log->metadata['to_status']);
        $this->assertSame('rejected', $log->metadata['decision']);
        $this->assertArrayNotHasKey('note', $log->metadata);
        $this->assertStringNotContainsString(
            'Incomplete business registration document.',
            json_encode($log->metadata),
        );

        $vendor->refresh();
        $this->assertSame('pending', $vendor->verification_status);
        $this->assertSame('not_ready', $vendor->activation_status);
        $this->assertNull($vendor->activated_at);
        $this->assertNull($vendor->activated_by);
        $this->assertFalse($vendor->isPubliclyVisible());

        $chain = app(AuditLogger::class)->verifyChain();
        $this->assertTrue($chain['valid']);
        $this->assertSame(1, $chain['checked']);
    }

    public function test_rejection_requires_a_non_empty_reason_and_changes_nothing(): void
    {
        $admin = $this->makeAdmin();
        [$application] = $this->makeLive([
            'business_name' => 'Needs Reason Studio',
            'status' => 'pending',
        ]);
        $showUrl = route('admin.vendor-applications.show', $application->getKey());

        $this->actingAs($admin)
            ->from($showUrl)
            ->post(route('admin.vendor-applications.reject', $application->getKey()), [])
            ->assertRedirect($showUrl)
            ->assertSessionHasErrors('note');

        $this->assertSame('pending', $application->fresh()->status);
        $this->assertSame(0, $application->events()->count());
        $this->assertSame(0, AuditLog::query()->count());

        $this->actingAs($admin)
            ->from($showUrl)
            ->post(route('admin.vendor-applications.reject', $application->getKey()), ['note' => '     '])
            ->assertRedirect($showUrl)
            ->assertSessionHasErrors('note');

        $this->assertSame('pending', $application->fresh()->status);
        $this->assertSame(0, $application->events()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_terminal_applications_cannot_be_changed_or_reopened_and_duplicate_decisions_are_blocked(): void
    {
        $admin = $this->makeAdmin();
        [$approved] = $this->makeLive(['status' => 'approved']);
        [$rejected] = $this->makeLive(['status' => 'rejected']);
        [$duplicateEventApplication] = $this->makeLive(['status' => 'pending']);
        $duplicateEventApplication->events()->create([
            'type' => 'approved',
            'from_status' => 'pending',
            'to_status' => 'approved',
            'actor_name' => 'Previous Admin',
            'actor_role' => 'admin',
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.vendor-applications.show', $approved->getKey()))
            ->post(route('admin.vendor-applications.reject', $approved->getKey()), ['note' => 'Try reopening.'])
            ->assertSessionHasErrors('status');

        $this->assertSame('approved', $approved->fresh()->status);
        $this->assertSame(0, $approved->events()->count());

        $this->actingAs($admin)
            ->from(route('admin.vendor-applications.show', $approved->getKey()))
            ->post(route('admin.vendor-applications.approve', $approved->getKey()), [])
            ->assertSessionHasErrors('status');

        $this->assertSame('approved', $approved->fresh()->status);
        $this->assertSame(0, $approved->events()->count());

        $this->actingAs($admin)
            ->from(route('admin.vendor-applications.show', $approved->getKey()))
            ->post(route('admin.vendor-applications.documents.request', $approved->getKey()), ['note' => 'No.'])
            ->assertSessionHasErrors('status');

        $this->assertSame('approved', $approved->fresh()->status);
        $this->assertSame(0, $approved->events()->count());

        $this->actingAs($admin)
            ->from(route('admin.vendor-applications.show', $rejected->getKey()))
            ->post(route('admin.vendor-applications.approve', $rejected->getKey()), [])
            ->assertSessionHasErrors('status');

        $this->assertSame('rejected', $rejected->fresh()->status);
        $this->assertSame(0, $rejected->events()->count());

        $this->actingAs($admin)
            ->from(route('admin.vendor-applications.show', $rejected->getKey()))
            ->post(route('admin.vendor-applications.documents.request', $rejected->getKey()), ['note' => 'No.'])
            ->assertSessionHasErrors('status');

        $this->assertSame('rejected', $rejected->fresh()->status);
        $this->assertSame(0, $rejected->events()->count());

        $this->actingAs($admin)
            ->from(route('admin.vendor-applications.show', $duplicateEventApplication->getKey()))
            ->post(route('admin.vendor-applications.approve', $duplicateEventApplication->getKey()), [])
            ->assertSessionHasErrors('status');

        $duplicateEventApplication->refresh();
        $this->assertSame('pending', $duplicateEventApplication->status);
        $this->assertSame(1, $duplicateEventApplication->events()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_queue_and_review_page_are_accessible_without_authentication(): void
    {
        [$application] = $this->makeLive([
            'business_name' => 'Local Open Queue Studio',
            'status' => 'pending',
        ]);

        $this->assertGuest();

        $this->get(route('admin.vendor-applications'))
            ->assertOk()
            ->assertViewIs('admin.vendor-applications')
            ->assertSee('Local Open Queue Studio');

        $this->get(route('admin.vendor-applications.show', $application->getKey()))
            ->assertOk()
            ->assertViewIs('admin.vendor-application-review')
            ->assertSee('Local Open Queue Studio');
    }

    public function test_decisions_execute_without_authentication_and_attribute_the_anonymous_actor_safely(): void
    {
        [$documentsApplication, $documentsVendor] = $this->makeLive([
            'business_name' => 'Anonymous Documents Studio',
            'status' => 'pending',
        ]);
        [$approvedApplication, $approvedVendor, $approvedOwner] = $this->makeLive([
            'business_name' => 'Anonymous Approve Studio',
            'status' => 'pending',
        ]);
        $this->attachAcceptedDocument($approvedApplication, $approvedOwner);
        [$rejectedApplication, $rejectedVendor] = $this->makeLive([
            'business_name' => 'Anonymous Reject Studio',
            'status' => 'pending',
        ]);

        $this->assertGuest();

        $this->post(route('admin.vendor-applications.documents.request', $documentsApplication->getKey()), [
            'note' => '  Please supply a clearer registration certificate.  ',
        ])->assertRedirect(route('admin.vendor-applications.show', $documentsApplication->getKey()));

        $this->post(route('admin.vendor-applications.approve', $approvedApplication->getKey()), [
            'note' => '  Approved during local review.  ',
        ])->assertRedirect(route('admin.vendor-applications.show', $approvedApplication->getKey()));

        $this->post(route('admin.vendor-applications.reject', $rejectedApplication->getKey()), [
            'note' => '  Missing required business registration details.  ',
        ])->assertRedirect(route('admin.vendor-applications.show', $rejectedApplication->getKey()));

        $documentsApplication->refresh();
        $this->assertSame('documents_requested', $documentsApplication->status);
        $documentsEvent = $documentsApplication->events()->sole();
        $this->assertNull($documentsEvent->actor_id);
        $this->assertSame('Unauthenticated Admin', $documentsEvent->actor_name);
        $this->assertSame('unauthenticated', $documentsEvent->actor_role);
        $this->assertSame('Please supply a clearer registration certificate.', $documentsEvent->note);

        $approvedApplication->refresh();
        $this->assertSame('approved', $approvedApplication->status);
        $approvedEvent = $approvedApplication->events()->sole();
        $this->assertNull($approvedEvent->actor_id);
        $this->assertSame('Unauthenticated Admin', $approvedEvent->actor_name);
        $this->assertSame('unauthenticated', $approvedEvent->actor_role);
        $this->assertSame('Approved during local review.', $approvedEvent->note);

        $rejectedApplication->refresh();
        $this->assertSame('rejected', $rejectedApplication->status);
        $rejectedEvent = $rejectedApplication->events()->sole();
        $this->assertNull($rejectedEvent->actor_id);
        $this->assertSame('Unauthenticated Admin', $rejectedEvent->actor_name);
        $this->assertSame('unauthenticated', $rejectedEvent->actor_role);
        $this->assertSame('Missing required business registration details.', $rejectedEvent->note);

        $logs = AuditLog::query()->orderBy('id')->get();
        $this->assertCount(3, $logs);

        foreach ([
            [$logs[0], 'vendor.application.documents_requested', $documentsApplication, 'pending', 'documents_requested'],
            [$logs[1], 'vendor.application.approved', $approvedApplication, 'pending', 'approved'],
            [$logs[2], 'vendor.application.rejected', $rejectedApplication, 'pending', 'rejected'],
        ] as [$log, $action, $application, $fromStatus, $toStatus]) {
            $this->assertSame('ven', $log->domain);
            $this->assertSame($action, $log->action);
            $this->assertSame('system', $log->actor_type);
            $this->assertNull($log->actor_id);
            $this->assertSame('Unauthenticated Admin', $log->actor_name);
            $this->assertSame('unauthenticated', $log->actor_role);
            $this->assertSame($application->id, $log->metadata['application_id']);
            $this->assertSame($fromStatus, $log->metadata['from_status']);
            $this->assertSame($toStatus, $log->metadata['to_status']);
            $this->assertSame($toStatus, $log->metadata['decision']);
            $this->assertArrayNotHasKey('note', $log->metadata);
        }

        $this->assertSame('pending', $documentsVendor->fresh()->verification_status);
        $this->assertSame('approved', $approvedVendor->fresh()->verification_status);
        $this->assertSame('pending', $rejectedVendor->fresh()->verification_status);
        $this->assertSame('not_ready', $approvedVendor->fresh()->activation_status);
        $this->assertFalse($approvedVendor->fresh()->isPubliclyVisible());

        $chain = app(AuditLogger::class)->verifyChain();
        $this->assertTrue($chain['valid']);
        $this->assertSame(3, $chain['checked']);
    }

    public function test_any_authenticated_user_can_use_the_local_module_with_actor_attribution(): void
    {
        $couple = User::factory()->create([
            'name' => 'Local Couple Reviewer',
            'role' => 'couple',
        ]);
        [$application, , $owner] = $this->makeLive([
            'business_name' => 'Authenticated Couple Access Studio',
            'status' => 'pending',
        ]);
        $this->attachAcceptedDocument($application, $owner);

        $this->actingAs($couple)
            ->get(route('admin.vendor-applications'))
            ->assertOk();
        $this->actingAs($couple)
            ->get(route('admin.vendor-applications.show', $application->getKey()))
            ->assertOk();
        $this->actingAs($couple)
            ->post(route('admin.vendor-applications.approve', $application->getKey()), [])
            ->assertRedirect(route('admin.vendor-applications.show', $application->getKey()));

        $application->refresh();
        $this->assertSame('approved', $application->status);
        $event = $application->events()->sole();
        $this->assertSame($couple->id, $event->actor_id);
        $this->assertSame('Local Couple Reviewer', $event->actor_name);
        $this->assertSame('couple', $event->actor_role);

        $log = AuditLog::query()->sole();
        $this->assertSame('human', $log->actor_type);
        $this->assertSame($couple->id, $log->actor_id);
        $this->assertSame('Local Couple Reviewer', $log->actor_name);
        $this->assertSame('couple', $log->actor_role);
    }

    public function test_decision_routes_support_demo_applications_and_return_404_for_unknown_or_invalid_origin_applications(): void
    {
        $admin = $this->makeAdmin();
        $demoVendorOwner = User::factory()->create(['role' => 'vendor']);
        $demoVendor = Vendor::factory()->create([
            'user_id' => $demoVendorOwner->id,
            'verification_status' => 'pending',
            'activation_status' => 'not_ready',
        ]);
        $demo = VendorApplication::factory()->create([
            'vendor_id' => $demoVendor->id,
            'user_id' => $demoVendorOwner->id,
            'business_name' => 'Demo Decision Workflow Studio',
            'record_origin' => 'application_demo',
            'status' => 'pending',
        ]);
        $this->attachAcceptedDocument($demo, $demoVendorOwner);

        $invalidOrigin = VendorApplication::factory()->create([
            'business_name' => 'Invalid Origin Must Not Change',
            'record_origin' => 'unknown_origin',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.vendor-applications.approve', $demo->getKey()), ['note' => 'Approved demo.'])
            ->assertRedirect(route('admin.vendor-applications.show', $demo->getKey()));

        $this->assertSame('approved', $demo->fresh()->status);
        $this->assertSame('approved', $demoVendor->fresh()->verification_status);
        $this->assertSame('not_ready', $demoVendor->fresh()->activation_status);
        $this->assertFalse($demoVendor->fresh()->isPubliclyVisible());

        $this->actingAs($admin)
            ->post(route('admin.vendor-applications.approve', $invalidOrigin->getKey()), ['note' => 'No.'])
            ->assertNotFound();

        $this->actingAs($admin)
            ->post(route('admin.vendor-applications.reject', $invalidOrigin->getKey()), ['note' => 'No.'])
            ->assertNotFound();

        $this->actingAs($admin)
            ->post(route('admin.vendor-applications.documents.request', $invalidOrigin->getKey()), ['note' => 'No.'])
            ->assertNotFound();

        $this->actingAs($admin)
            ->post('/admin/vendor-applications/999999/reject', ['note' => 'No.'])
            ->assertNotFound();

        $this->actingAs($admin)
            ->post('/admin/vendor-applications/not-a-number/approve', [])
            ->assertNotFound();

        $this->assertSame('pending', $invalidOrigin->fresh()->status);
        $this->assertSame(0, $invalidOrigin->events()->count());
        $this->assertSame(1, AuditLog::query()->count());
    }

    public function test_approval_does_not_modify_the_existing_seeded_directory_demo_vendors(): void
    {
        $this->seed(DatabaseSeeder::class);

        $existingVendors = Vendor::query()
            ->orderBy('id')
            ->limit(26)
            ->get();
        $existingIds = $existingVendors->pluck('id')->all();
        $existingAttributes = $existingVendors
            ->map(fn (Vendor $vendor): array => $vendor->getAttributes())
            ->all();

        $this->assertCount(26, $existingVendors);

        $admin = $this->makeAdmin();
        [$application, $liveVendor, $owner] = $this->makeLive([
            'business_name' => 'Live Candidate Not Yet Public',
            'status' => 'pending',
        ]);
        $this->attachAcceptedDocument($application, $owner);

        $this->actingAs($admin)
            ->post(route('admin.vendor-applications.approve', $application->getKey()), [])
            ->assertRedirect(route('admin.vendor-applications.show', $application->getKey()));

        $remainingDemoVendors = Vendor::query()->whereIn('id', $existingIds)->orderBy('id')->get();

        $this->assertCount(26, $remainingDemoVendors);
        $this->assertSame(
            $existingAttributes,
            $remainingDemoVendors
                ->map(fn (Vendor $vendor): array => $vendor->getAttributes())
                ->all()
        );
        $this->assertSame(26, $remainingDemoVendors->where('verification_status', 'approved')->count());
        $this->assertSame(26, Vendor::query()->approved()->whereIn('id', $existingIds)->count());

        $this->assertSame('approved', $application->fresh()->status);
        $liveVendor->refresh();
        $this->assertSame('approved', $liveVendor->verification_status);
        $this->assertSame('not_ready', $liveVendor->activation_status);
        $this->assertNull($liveVendor->activated_at);
        $this->assertFalse(Vendor::query()->approved()->whereKey($liveVendor->id)->exists());

        $this->get(route('vendors.explore'))
            ->assertOk()
            ->assertDontSee('Live Candidate Not Yet Public');
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Live Candidate Not Yet Public');
        $this->get(route('vendors.show', $liveVendor))->assertNotFound();
    }

    private function attachAcceptedDocument(VendorApplication $application, ?User $owner = null): VendorApplicationDocument
    {
        return VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'document_type' => 'verification_document',
            'version' => 1,
            'disk' => 'local',
            'path' => 'vendor-docs/applications/'.$application->id.'/'.Str::uuid()->toString().'.pdf',
            'original_name' => 'accepted-br-certificate.pdf',
            'uploaded_by' => $owner?->id ?? $application->user_id,
            'review_status' => 'accepted',
            'reviewed_at' => now(),
        ]);
    }

    private function makeAdmin(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Lead Admin Reviewer',
            'role' => 'admin',
        ], $overrides));
    }

    /**
     * Create a live vendor application with a real vendor profile and account.
     *
     * @return array{0: VendorApplication, 1: Vendor, 2: User}
     */
    private function makeLive(
        array $snapshot = [],
        array $vendorOverrides = [],
        ?User $owner = null,
    ): array {
        $owner ??= User::factory()->create([
            'name' => 'Owner '.Str::title(Str::random(6)),
            'role' => 'vendor',
        ]);

        $vendor = Vendor::factory()->create(array_merge([
            'user_id' => $owner->id,
            'business_name' => 'Serendib Lens Studio',
            'category' => 'photography',
            'location' => 'colombo',
            'verification_status' => 'pending',
            'activation_status' => 'not_ready',
        ], $vendorOverrides));

        $baseSnapshot = [
            'status' => 'pending',
            'business_name' => $vendor->business_name,
            'owner_name' => $owner->name,
            'headline' => 'Editorial wedding photography',
            'vendor_type' => $vendor->vendor_type,
            'category' => $vendor->category,
            'category_label' => $vendor->category_label,
            'location' => $vendor->location,
            'location_label' => $vendor->location_label,
            'contact_email' => 'studio@example.lk',
            'contact_phone' => '+94 77 123 4567',
            'description' => 'Wedding photography across Sri Lanka.',
            'starting_price' => 125000,
            'price_note' => 'Starting package rate',
            'highlights' => ['Drone coverage'],
            'specialties' => ['Poruwa Coverage', 'Drone Cinema'],
            'service_specs' => null,
            'delivery_setup' => null,
        ];

        $application = VendorApplication::factory()
            ->forVendor($vendor)
            ->create(array_merge($baseSnapshot, $snapshot));

        return [$application, $vendor, $owner];
    }
}
