<?php

namespace Tests\Feature;

use App\Models\RentalCategory;
use App\Models\RentalDeliverySetting;
use App\Models\RentalDeliveryZone;
use App\Models\RentalEquipment;
use App\Models\RentalMaintenanceLog;
use App\Models\RentalPackage;
use App\Models\RentalReservation;
use App\Models\RentalReservationItem;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class VendorRentalInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_are_redirected_to_login_on_rental_routes(): void
    {
        $this->get('/vendor/rental')->assertRedirect(route('login'));
        $this->get('/vendor/rental/export')->assertRedirect(route('login'));
        $this->post('/vendor/rental/equipment', [])->assertRedirect(route('login'));
        $this->post('/vendor/rental/reservations', [])->assertRedirect(route('login'));
        $this->post('/vendor/rental/delivery-zones', [])->assertRedirect(route('login'));
    }

    public function test_unauthorized_vendors_couples_and_admins_receive_403_on_all_rental_endpoints(): void
    {
        [$portfolioUser] = $this->makeVendor('portfolio.vendor@weddingsphere.lk', 'portfolio', 'Serendib Photography');
        [$serviceUser] = $this->makeVendor('service.vendor@weddingsphere.lk', 'service', 'Ceylon Brass Band');
        [$otherRentalUser] = $this->makeVendor('other.rental@weddingsphere.lk', 'rental', 'Other Marquee Rentals');

        $couple = User::factory()->create(['email' => 'couple@weddingsphere.lk', 'role' => 'couple']);
        $admin = User::factory()->create(['email' => 'admin@weddingsphere.lk', 'role' => 'admin']);
        $nonVendorEmailMatch = User::factory()->create(['email' => 'rental.vendor@weddingsphere.lk', 'role' => 'couple']);

        foreach ([$portfolioUser, $serviceUser, $otherRentalUser, $couple, $admin, $nonVendorEmailMatch] as $unauthorized) {
            $this->actingAs($unauthorized)->get('/vendor/rental')->assertForbidden();
            $this->actingAs($unauthorized)->get('/vendor/rental?tab=reservations')->assertForbidden();
            $this->actingAs($unauthorized)->get('/vendor/rental?tab=delivery')->assertForbidden();
            $this->actingAs($unauthorized)->get('/vendor/rental/export')->assertForbidden();
            $this->actingAs($unauthorized)->post('/vendor/rental/equipment', ['name' => 'Hack'])->assertForbidden();
            $this->actingAs($unauthorized)->post('/vendor/rental/reservations', ['event_name' => 'Hack'])->assertForbidden();
            $this->actingAs($unauthorized)->post('/vendor/rental/delivery-zones', ['service_area' => 'Hack'])->assertForbidden();
            $this->actingAs($unauthorized)->put('/vendor/rental/delivery-settings', [])->assertForbidden();
        }

        // Sidebar link must be hidden for all other vendor accounts
        foreach ([$portfolioUser, $serviceUser, $otherRentalUser] as $vendorUser) {
            $this->actingAs($vendorUser)
                ->get(route('vendor.dashboard'))
                ->assertOk()
                ->assertDontSee('Equipment &amp; Rental Inventory', false)
                ->assertDontSee(route('vendor.rental'), false);
        }
    }

    public function test_authorized_vendor_sees_route_based_active_sidebar_across_all_three_tabs(): void
    {
        [$user] = $this->makeVendor('rental.vendor@weddingsphere.lk', 'rental', 'Lanka Royal Marquee & Lighting Hire');

        // Dashboard shows the sidebar link
        $this->actingAs($user)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('Equipment &amp; Rental Inventory', false)
            ->assertSee(route('vendor.rental'), false);

        // Active sidebar highlight persists across all 3 internal tabs via Laravel route detection
        // and sidebar/topbar links point cleanly to real vendor routes
        foreach (['inventory', 'reservations', 'delivery'] as $tab) {
            $response = $this->actingAs($user)->get(route('vendor.rental', ['tab' => $tab]));

            $response->assertOk();
            $response->assertSee('Equipment Inventory');
            $response->assertSee('Inventory');
            $response->assertSee('Reservations');
            $response->assertSee('Delivery rates');
            $response->assertSee('aria-current="page"', false);
            $response->assertSee('Equipment &amp; Rental Inventory', false);
            $response->assertSee(route('vendor.calendar'), false);
            $response->assertSee(route('vendor.notifications'), false);
        }
    }

    public function test_equipment_crud_real_statistics_filtering_sorting_pagination_and_csv_export(): void
    {
        [$user, $vendor] = $this->makeVendor('rental.vendor@weddingsphere.lk', 'rental', 'Lanka Royal Marquee & Lighting Hire');

        // Empty database shows 0 stats and real empty state (no hardcoded fake counts)
        $this->actingAs($user)
            ->get(route('vendor.rental', ['tab' => 'inventory']))
            ->assertOk()
            ->assertSee('No equipment in your inventory yet')
            ->assertDontSee('142');

        // Create equipment
        $this->actingAs($user)
            ->post(route('vendor.rental.equipment.store'), [
                'name' => 'Line Array Speaker',
                'sku' => 'SND-001',
                'category' => 'sound-systems',
                'brand' => 'L-Acoustics',
                'model' => 'Kiva II',
                'unit_label' => 'sets',
                'total_quantity' => 8,
                'maintenance_quantity' => 1,
                'low_stock_threshold' => 2,
                'daily_rate' => 45000,
                'power_spec' => '3-Phase 400V',
                'technical_specs' => '138 dB Peak SPL',
            ])
            ->assertRedirect(route('vendor.rental', ['tab' => 'inventory']));

        $speaker = RentalEquipment::query()->where('vendor_id', $vendor->id)->where('sku', 'SND-001')->firstOrFail();

        // Add second item
        $this->actingAs($user)
            ->post(route('vendor.rental.equipment.store'), [
                'name' => 'LED Stage Light',
                'sku' => 'LGT-014',
                'category' => 'lighting',
                'brand' => 'Martin',
                'model' => 'MAC Aura',
                'unit_label' => 'units',
                'total_quantity' => 10,
                'maintenance_quantity' => 0,
                'low_stock_threshold' => 2,
                'daily_rate' => 6500,
            ])
            ->assertRedirect(route('vendor.rental', ['tab' => 'inventory']));

        // Edit speaker
        $this->actingAs($user)
            ->put(route('vendor.rental.equipment.update', $speaker), [
                'name' => 'Line Array Speaker Pro',
                'sku' => 'SND-001',
                'category' => 'sound-systems',
                'brand' => 'L-Acoustics',
                'model' => 'Kiva II Pro',
                'unit_label' => 'sets',
                'total_quantity' => 10,
                'maintenance_quantity' => 2,
                'low_stock_threshold' => 2,
                'daily_rate' => 48000,
            ])
            ->assertRedirect(route('vendor.rental', ['tab' => 'inventory']));

        $this->assertDatabaseHas('rental_equipment', [
            'id' => $speaker->id,
            'name' => 'Line Array Speaker Pro',
            'total_quantity' => 10,
            'maintenance_quantity' => 2,
        ]);

        // Search and category filtering (verify paginator results + visible table count)
        $this->actingAs($user)
            ->get(route('vendor.rental', ['tab' => 'inventory', 'q' => 'LGT-014']))
            ->assertOk()
            ->assertSee('LED Stage Light')
            ->assertSee('1&ndash;1 of 1 type', false)
            ->assertViewHas('equipmentPaginator', function ($paginator): bool {
                return $paginator->total() === 1 && $paginator->first()->sku === 'LGT-014';
            });

        $this->actingAs($user)
            ->get(route('vendor.rental', ['tab' => 'inventory', 'category' => 'sound-systems', 'view' => 'grid']))
            ->assertOk()
            ->assertSee('Line Array Speaker Pro')
            ->assertSee('1&ndash;1 of 1 type', false)
            ->assertViewHas('equipmentPaginator', function ($paginator): bool {
                return $paginator->total() === 1 && $paginator->first()->sku === 'SND-001';
            });

        // CSV Export works and includes real rows
        $export = $this->actingAs($user)->get(route('vendor.rental.export'));
        $export->assertOk();
        $this->assertStringContainsString('text/csv', (string) $export->headers->get('Content-Type'));
        $csvContent = $export->streamedContent();
        $this->assertStringContainsString('SND-001', $csvContent);
        $this->assertStringContainsString('Line Array Speaker Pro', $csvContent);

        // Build rental package
        $this->actingAs($user)
            ->post(route('vendor.rental.packages.store'), [
                'name' => 'Poruwa Sound Package',
                'package_rate' => 95000,
                'items' => [
                    ['equipment_id' => $speaker->id, 'quantity' => 2],
                ],
            ])
            ->assertRedirect(route('vendor.rental', ['tab' => 'inventory']));

        $this->assertDatabaseHas('rental_packages', [
            'vendor_id' => $vendor->id,
            'name' => 'Poruwa Sound Package',
        ]);

        // Archive equipment
        $this->actingAs($user)
            ->delete(route('vendor.rental.equipment.destroy', $speaker), ['mode' => 'archive'])
            ->assertRedirect(route('vendor.rental', ['tab' => 'inventory']));

        $this->assertTrue((bool) $speaker->fresh()->is_archived);
    }

    public function test_reservations_prevent_overlapping_over_allocation_and_maintenance_conflicts(): void
    {
        [$user, $vendor] = $this->makeVendor('rental.vendor@weddingsphere.lk', 'rental', 'Lanka Royal Marquee & Lighting Hire');

        $light = RentalEquipment::create([
            'vendor_id' => $vendor->id,
            'name' => 'LED Stage Light',
            'sku' => 'LGT-014',
            'category' => 'lighting',
            'unit_label' => 'units',
            'total_quantity' => 10,
            'maintenance_quantity' => 0,
            'low_stock_threshold' => 2,
            'daily_rate' => 6500,
        ]);

        $start = now()->addDays(10)->toDateString();
        $mid = now()->addDays(11)->toDateString();
        $end = now()->addDays(12)->toDateString();

        // Schedule 2 units for maintenance during [start, end] -> only 8 units available
        $this->actingAs($user)
            ->post(route('vendor.rental.maintenance.store'), [
                'rental_equipment_id' => $light->id,
                'quantity' => 2,
                'start_date' => $start,
                'end_date' => $end,
                'status' => 'scheduled',
                'notes' => 'DMX board calibration',
            ])
            ->assertRedirect(route('vendor.rental', ['tab' => 'inventory']));

        // First confirmed reservation takes 6 units -> 2 units remaining
        $this->actingAs($user)
            ->post(route('vendor.rental.reservations.store'), [
                'event_name' => 'Nuwara Eliya Hill Club Gala',
                'client_name' => 'Dr. S. Ratnayake',
                'venue' => 'Nuwara Eliya Hill Club',
                'start_date' => $start,
                'end_date' => $end,
                'status' => 'confirmed',
                'items' => [
                    ['equipment_id' => $light->id, 'quantity' => 6],
                ],
            ])
            ->assertRedirect();

        $res1 = RentalReservation::query()->where('vendor_id', $vendor->id)->firstOrFail();
        $this->assertSame('confirmed', $res1->status);

        // Overlapping reservation asking for 3 units must be REJECTED (only 2 available!)
        $this->actingAs($user)
            ->from(route('vendor.rental', ['tab' => 'reservations']))
            ->post(route('vendor.rental.reservations.store'), [
                'event_name' => 'Conflicting Reception',
                'venue' => 'Colombo Ballroom',
                'start_date' => $mid,
                'end_date' => $end,
                'status' => 'confirmed',
                'items' => [
                    ['equipment_id' => $light->id, 'quantity' => 3],
                ],
            ])
            ->assertSessionHasErrors(["items.{$light->id}"]);

        $this->assertSame(1, RentalReservation::query()->where('vendor_id', $vendor->id)->count());

        // Overlapping reservation asking for 2 units succeeds (0 remaining -> shows warning on inspector)
        $this->actingAs($user)
            ->post(route('vendor.rental.reservations.store'), [
                'event_name' => 'Colombo Wedding Reception',
                'venue' => 'Shangri-La Colombo',
                'start_date' => $mid,
                'end_date' => $end,
                'status' => 'pending',
                'items' => [
                    ['equipment_id' => $light->id, 'quantity' => 2],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(2, RentalReservation::query()->where('vendor_id', $vendor->id)->count());

        // Reservations tab shows selected booking, stock exhaustion warning, and equipment preparation card
        $this->actingAs($user)
            ->get(route('vendor.rental', ['tab' => 'reservations', 'reservation' => $res1->id]))
            ->assertOk()
            ->assertSee('Nuwara Eliya Hill Club Gala')
            ->assertSee('no stock remaining')
            ->assertSee('Equipment preparation');

        // Update persisted preparation checklist
        $prepItem = RentalReservationItem::query()->where('rental_reservation_id', $res1->id)->firstOrFail();

        $this->actingAs($user)
            ->patch(route('vendor.rental.preparation.update', $prepItem), [
                'preparation_status' => 'ready_for_dispatch',
                'inspection_status' => 'passed',
                'completed_keys' => ['stock_verified', 'power_tested', 'cables_packed', 'cases_sealed'],
                'dispatch_notes' => 'Loaded in Bay A.',
            ])
            ->assertRedirect();

        $prepItem->refresh();
        $this->assertSame('ready_for_dispatch', $prepItem->preparation_status);
        $this->assertSame('passed', $prepItem->inspection_status);
        $this->assertSame(100, $prepItem->checklistProgress()['percent']);
    }

    public function test_delivery_zones_crud_and_transparent_additional_charges_settings(): void
    {
        [$user, $vendor] = $this->makeVendor('rental.vendor@weddingsphere.lk', 'rental', 'Lanka Royal Marquee & Lighting Hire');

        // Create delivery zone
        $this->actingAs($user)
            ->post(route('vendor.rental.delivery-zones.store'), [
                'service_area' => 'Greater Colombo',
                'base_rate' => 8000,
                'included_service' => 'Standard delivery',
                'is_active' => 1,
            ])
            ->assertRedirect(route('vendor.rental', ['tab' => 'delivery']));

        $zone = RentalDeliveryZone::query()->where('vendor_id', $vendor->id)->firstOrFail();

        // Simplified Delivery Rates tab shows only the clean delivery zones table (no redundant default/lookup cards)
        $this->actingAs($user)
            ->get(route('vendor.rental', ['tab' => 'delivery']))
            ->assertOk()
            ->assertSee('Greater Colombo')
            ->assertSee('Standard delivery')
            ->assertDontSee('Default delivery rates')
            ->assertDontSee('Quick zone rate lookup')
            ->assertDontSee('Default crew policy')
            ->assertDontSee('Edit charges');

        // Edit delivery zone
        $this->actingAs($user)
            ->put(route('vendor.rental.delivery-zones.update', $zone), [
                'service_area' => 'Greater Colombo Metro',
                'base_rate' => 9500,
                'included_service' => 'Same-day delivery & tailgate unload',
                'is_active' => 1,
            ])
            ->assertRedirect(route('vendor.rental', ['tab' => 'delivery']));

        $this->assertDatabaseHas('rental_delivery_zones', [
            'id' => $zone->id,
            'service_area' => 'Greater Colombo Metro',
            'base_rate' => 9500,
        ]);

        // Configure fuel surcharge & additional trip fee while keeping extra distance null
        $this->actingAs($user)
            ->put(route('vendor.rental.delivery-settings.update'), [
                'section' => 'charges',
                'fuel_surcharge' => 3500,
                'additional_trip_fee' => 5000,
                'extra_distance_rate' => null,
                'crew_charge' => null,
            ])
            ->assertRedirect(route('vendor.rental', ['tab' => 'delivery']));

        $settings = RentalDeliverySetting::query()->where('vendor_id', $vendor->id)->firstOrFail();
        $this->assertSame('3500.00', number_format((float) $settings->fuel_surcharge, 2, '.', ''));
        $this->assertSame('5000.00', number_format((float) $settings->additional_trip_fee, 2, '.', ''));
        $this->assertNull($settings->extra_distance_rate);

        // Save crew policy
        $this->actingAs($user)
            ->put(route('vendor.rental.delivery-settings.update'), [
                'section' => 'crew',
                'crew_requirement' => 'full_setup_breakdown',
                'crew_notes' => 'Two rigging technicians dispatched for truss setups.',
            ])
            ->assertRedirect(route('vendor.rental', ['tab' => 'delivery']));

        $this->assertSame('full_setup_breakdown', $settings->fresh()->crew_requirement);

        // Delete zone
        $this->actingAs($user)
            ->delete(route('vendor.rental.delivery-zones.destroy', $zone))
            ->assertRedirect(route('vendor.rental', ['tab' => 'delivery']));

        $this->assertDatabaseMissing('rental_delivery_zones', ['id' => $zone->id]);
    }

    public function test_vendor_cannot_modify_records_owned_by_another_vendor(): void
    {
        [$authorizedUser] = $this->makeVendor('rental.vendor@weddingsphere.lk', 'rental', 'Lanka Royal Marquee & Lighting Hire');
        [, $foreignVendor] = $this->makeVendor('other.owner@weddingsphere.lk', 'rental', 'Foreign Vendor');

        $foreignEquipment = RentalEquipment::create([
            'vendor_id' => $foreignVendor->id,
            'name' => 'Foreign Speaker',
            'sku' => 'FOR-001',
            'category' => 'sound-systems',
            'unit_label' => 'sets',
            'total_quantity' => 5,
            'daily_rate' => 10000,
        ]);

        $foreignZone = RentalDeliveryZone::create([
            'vendor_id' => $foreignVendor->id,
            'service_area' => 'Jaffna',
            'base_rate' => 50000,
            'included_service' => 'Long haul',
            'is_active' => true,
        ]);

        $foreignRes = RentalReservation::create([
            'vendor_id' => $foreignVendor->id,
            'booking_reference' => 'WS-BK-9999',
            'event_name' => 'Foreign Gala',
            'start_date' => now()->addDays(20)->toDateString(),
            'end_date' => now()->addDays(21)->toDateString(),
            'status' => 'confirmed',
        ]);

        $foreignPrep = RentalReservationItem::create([
            'rental_reservation_id' => $foreignRes->id,
            'rental_equipment_id' => $foreignEquipment->id,
            'quantity' => 1,
            'preparation_status' => 'not_started',
            'checklist' => RentalReservationItem::defaultChecklist(),
        ]);

        $this->actingAs($authorizedUser)
            ->delete(route('vendor.rental.equipment.destroy', $foreignEquipment))
            ->assertForbidden();

        $this->actingAs($authorizedUser)
            ->delete(route('vendor.rental.delivery-zones.destroy', $foreignZone))
            ->assertForbidden();

        $this->actingAs($authorizedUser)
            ->patch(route('vendor.rental.reservations.status', $foreignRes), ['status' => 'cancelled'])
            ->assertForbidden();

        $this->actingAs($authorizedUser)
            ->patch(route('vendor.rental.preparation.update', $foreignPrep), [
                'preparation_status' => 'dispatched',
                'inspection_status' => 'passed',
            ])
            ->assertForbidden();
    }

    public function test_image_upload_archive_restore_categories_filtered_export_and_package_editing(): void
    {
        Storage::fake('public');
        [$user, $vendor] = $this->makeVendor('rental.vendor@weddingsphere.lk', 'rental', 'Lanka Royal Marquee & Lighting Hire');

        // 1. Custom category CRUD
        $this->actingAs($user)
            ->post(route('vendor.rental.categories.store'), [
                'name' => 'Special Effects & Fog',
                'description' => 'Low-lying fog and cold sparks',
            ])
            ->assertRedirect(route('vendor.rental', ['tab' => 'inventory']));

        $category = $vendor->rentalCategories()->where('slug', 'special-effects-fog')->firstOrFail();

        // 2. Upload equipment image (1x1 PNG) and store equipment in custom category
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $image = UploadedFile::fake()->createWithContent('fog-machine.png', $tinyPng);

        $this->actingAs($user)
            ->post(route('vendor.rental.equipment.store'), [
                'name' => 'Low-Lying Dry Ice Machine',
                'sku' => 'SFX-001',
                'category' => 'special-effects-fog',
                'brand' => 'Chauvet',
                'model' => 'Nimbus',
                'description' => 'Creates dense dance-floor cloud effect.',
                'unit_label' => 'units',
                'total_quantity' => 4,
                'daily_rate' => 18500,
                'image' => $image,
            ])
            ->assertRedirect(route('vendor.rental', ['tab' => 'inventory']));

        $sfx = $vendor->rentalEquipment()->where('sku', 'SFX-001')->firstOrFail();
        $this->assertSame($category->id, $sfx->rental_category_id);
        $this->assertNotNull($sfx->image_path);
        Storage::disk('public')->assertExists($sfx->image_path);

        // Second item in a different category to test filtered CSV export
        $speaker = RentalEquipment::create([
            'vendor_id' => $vendor->id,
            'name' => 'Line Array Speaker',
            'sku' => 'SND-999',
            'category' => 'sound-systems',
            'unit_label' => 'sets',
            'total_quantity' => 5,
            'daily_rate' => 45000,
        ]);

        // 3. Filtered CSV export respects category & search query
        $filteredExport = $this->actingAs($user)->get(route('vendor.rental.export', [
            'category' => 'special-effects-fog',
        ]));
        $filteredExport->assertOk();
        $csv = $filteredExport->streamedContent();
        $this->assertStringContainsString('SFX-001', $csv);
        $this->assertStringNotContainsString('SND-999', $csv);

        // 4. Archive and restore equipment
        $this->actingAs($user)
            ->delete(route('vendor.rental.equipment.destroy', $sfx), ['mode' => 'archive'])
            ->assertRedirect(route('vendor.rental', ['tab' => 'inventory']));

        $sfx->refresh();
        $this->assertTrue((bool) $sfx->is_archived);
        $this->assertNotNull($sfx->archived_at);

        $this->actingAs($user)
            ->get(route('vendor.rental', ['tab' => 'inventory', 'show_archived' => '1']))
            ->assertOk()
            ->assertSee('Low-Lying Dry Ice Machine')
            ->assertSee('Restore');

        $this->actingAs($user)
            ->patch(route('vendor.rental.equipment.restore', $sfx))
            ->assertRedirect(route('vendor.rental', ['tab' => 'inventory']));

        $sfx->refresh();
        $this->assertFalse((bool) $sfx->is_archived);
        $this->assertNull($sfx->archived_at);

        // 5. Create & edit rental package with normalized rental_package_items pivot
        $this->actingAs($user)
            ->post(route('vendor.rental.packages.store'), [
                'name' => 'First Dance Bundle',
                'package_rate' => 60000,
                'items' => [
                    ['equipment_id' => $sfx->id, 'quantity' => 1],
                ],
            ])
            ->assertRedirect(route('vendor.rental', ['tab' => 'inventory']));

        $pkg = $vendor->rentalPackages()->firstOrFail();
        $this->assertSame(1, $pkg->packageItems()->count());

        $this->actingAs($user)
            ->put(route('vendor.rental.packages.update', $pkg), [
                'name' => 'Grand First Dance Bundle',
                'package_rate' => 95000,
                'items' => [
                    ['equipment_id' => $sfx->id, 'quantity' => 2],
                    ['equipment_id' => $speaker->id, 'quantity' => 1],
                ],
            ])
            ->assertRedirect(route('vendor.rental', ['tab' => 'inventory']));

        $this->assertSame('Grand First Dance Bundle', $pkg->fresh()->name);
        $this->assertSame(2, $pkg->packageItems()->count());
    }

    public function test_reservation_editing_hold_expiration_inquiry_link_and_server_delivery_estimator(): void
    {
        [$user, $vendor] = $this->makeVendor('rental.vendor@weddingsphere.lk', 'rental', 'Lanka Royal Marquee & Lighting Hire');

        $eq = RentalEquipment::create([
            'vendor_id' => $vendor->id,
            'name' => 'Marquee Tent',
            'sku' => 'TNT-500',
            'category' => 'marquees',
            'unit_label' => 'sets',
            'total_quantity' => 5,
            'daily_rate' => 75000,
        ]);

        $inquiry = VendorInquiry::create([
            'vendor_id' => $vendor->id,
            'reference_code' => 'WS-INQ-2026-0500',
            'couple_name' => 'Shehan & Dilini',
            'email' => 'shehan@example.lk',
            'phone' => '+94 77 111 2233',
            'wedding_date' => now()->addDays(15)->toDateString(),
            'event_venue' => 'Galle Fort Lawn',
            'message' => 'Need clear-top marquees for outdoor dinner.',
            'status' => 'confirmed',
        ]);

        $start = now()->addDays(15)->toDateString();
        $end = now()->addDays(16)->toDateString();

        // Create reservation linked to inquiry with calendar sync
        $this->actingAs($user)
            ->post(route('vendor.rental.reservations.store'), [
                'event_name' => 'Shehan & Dilini Reception',
                'client_name' => 'Shehan & Dilini',
                'venue' => 'Galle Fort Lawn',
                'vendor_inquiry_id' => $inquiry->id,
                'start_date' => $start,
                'end_date' => $end,
                'status' => 'confirmed',
                'sync_calendar' => 1,
                'items' => [
                    ['equipment_id' => $eq->id, 'quantity' => 3],
                ],
            ])
            ->assertRedirect();

        $res = $vendor->rentalReservations()->with('items')->firstOrFail();
        $this->assertSame($inquiry->id, $res->vendor_inquiry_id);
        // 3 sets * 75,000 * 2 days = 450,000
        $this->assertSame('450000.00', number_format((float) $res->items->first()->line_total, 2, '.', ''));
        $this->assertDatabaseHas('vendor_unavailable_dates', [
            'vendor_id' => $vendor->id,
            'reason' => "Rental reservation ({$res->booking_reference})",
        ]);

        // Edit reservation: increase from 3 to 5 sets (excludes prior 3 sets so 5 <= 5 succeeds!)
        $this->actingAs($user)
            ->put(route('vendor.rental.reservations.update', $res), [
                'event_name' => 'Shehan & Dilini Expanded Reception',
                'client_name' => 'Shehan & Dilini',
                'venue' => 'Galle Fort Lawn',
                'vendor_inquiry_id' => $inquiry->id,
                'start_date' => $start,
                'end_date' => $end,
                'status' => 'confirmed',
                'items' => [
                    ['equipment_id' => $eq->id, 'quantity' => 5],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(5, (int) $res->fresh()->items()->first()->quantity);

        // Edit reservation requesting 6 sets (> 5 total) must fail validation
        $this->actingAs($user)
            ->put(route('vendor.rental.reservations.update', $res), [
                'event_name' => 'Too Many Sets',
                'start_date' => $start,
                'end_date' => $end,
                'status' => 'confirmed',
                'items' => [
                    ['equipment_id' => $eq->id, 'quantity' => 6],
                ],
            ])
            ->assertSessionHasErrors(["items.{$eq->id}"]);

        // Expired tentative hold can be released via expire-holds endpoint
        $expiredHold = RentalReservation::create([
            'vendor_id' => $vendor->id,
            'booking_reference' => 'WS-BK-HOLD9',
            'event_name' => 'Overdue Tentative Hold',
            'start_date' => now()->addDays(25)->toDateString(),
            'end_date' => now()->addDays(26)->toDateString(),
            'status' => 'pending',
            'hold_expires_at' => now()->subHours(2),
        ]);

        $this->actingAs($user)
            ->post(route('vendor.rental.reservations.expire-holds'))
            ->assertRedirect(route('vendor.rental', ['tab' => 'reservations']));

        $this->assertSame('cancelled', $expiredHold->fresh()->status);

        // Delivery zone toggle & server-validated delivery estimate endpoint
        $zone = RentalDeliveryZone::create([
            'vendor_id' => $vendor->id,
            'service_area' => 'Southern Province',
            'base_rate' => 22000,
            'included_service' => 'Delivery and tolls',
            'is_active' => true,
        ]);

        RentalDeliverySetting::create([
            'vendor_id' => $vendor->id,
            'fuel_surcharge' => 3000,
            'extra_distance_rate' => null,
            'additional_trip_fee' => 8000,
            'crew_charge' => null,
            'crew_requirement' => 'technical_crew_selected',
            'min_crew_quantity' => 2,
            'crew_active' => true,
        ]);

        $this->actingAs($user)
            ->postJson(route('vendor.rental.delivery-estimate'), [
                'zone_id' => $zone->id,
                'trips' => 2,
                'extra_km' => 10,
                'include_crew' => true,
            ])
            ->assertOk()
            ->assertJsonPath('base_rate', 22000)
            ->assertJsonPath('extra_trips_cost', 8000)
            ->assertJsonPath('fuel_surcharge', 3000)
            ->assertJsonPath('estimated_total', 33000)
            ->assertJsonPath('has_unconfigured', true);

        // Toggle zone inactive -> estimator rejects inactive zone with 422
        $this->actingAs($user)
            ->patch(route('vendor.rental.delivery-zones.toggle', $zone))
            ->assertRedirect(route('vendor.rental', ['tab' => 'delivery']));

        $this->assertFalse((bool) $zone->fresh()->is_active);

        $this->actingAs($user)
            ->postJson(route('vendor.rental.delivery-estimate'), [
                'zone_id' => $zone->id,
                'trips' => 1,
            ])
            ->assertUnprocessable();
    }

    public function test_interactive_kpi_cards_filter_equipment_accurately_across_views_filters_pagination_and_csv_export(): void
    {
        [$user, $vendor] = $this->makeVendor('rental.vendor@weddingsphere.lk', 'rental', 'Lanka Royal Marquee & Lighting Hire');

        $start = now()->addDays(20)->toDateString();
        $end = now()->addDays(22)->toDateString();

        // 1. Mixed item: total=10, reserved=6, maintenance=2, available=2 (low_stock_threshold=2 => belongs to ALL 4 KPIs!)
        $mixed = RentalEquipment::create([
            'vendor_id' => $vendor->id,
            'name' => 'Line Array Speaker Rig',
            'sku' => 'KPI-MIX-01',
            'category' => 'sound-systems',
            'unit_label' => 'sets',
            'total_quantity' => 10,
            'low_stock_threshold' => 2,
            'daily_rate' => 45000,
        ]);

        // 2. Fully rented item: total=4, reserved=4, maintenance=0, available=0 (belongs to Total & On rent only)
        $fullyRented = RentalEquipment::create([
            'vendor_id' => $vendor->id,
            'name' => 'Clear-Span Marquee Tent',
            'sku' => 'KPI-RNT-02',
            'category' => 'marquees',
            'unit_label' => 'sets',
            'total_quantity' => 4,
            'low_stock_threshold' => 1,
            'daily_rate' => 75000,
        ]);

        // 3. Fully in maintenance item: total=2, reserved=0, maintenance=2, available=0 (belongs to Total & Maintenance only)
        $inMaint = RentalEquipment::create([
            'vendor_id' => $vendor->id,
            'name' => 'Silent Diesel Generator 45kVA',
            'sku' => 'KPI-MNT-03',
            'category' => 'generators',
            'unit_label' => 'units',
            'total_quantity' => 2,
            'low_stock_threshold' => 1,
            'daily_rate' => 38000,
        ]);

        // 4. Idle available item: total=20, reserved=0, maintenance=0, available=20 (belongs to Total & Available only)
        $idle = RentalEquipment::create([
            'vendor_id' => $vendor->id,
            'name' => 'Mahogany Chiavari Chairs',
            'sku' => 'KPI-AVL-04',
            'category' => 'furniture',
            'unit_label' => 'pcs',
            'total_quantity' => 20,
            'low_stock_threshold' => 5,
            'daily_rate' => 450,
        ]);

        // 5. Archived item: must never appear in active KPI filters
        RentalEquipment::create([
            'vendor_id' => $vendor->id,
            'name' => 'Retired Halogen Floodlight',
            'sku' => 'KPI-ARC-05',
            'category' => 'lighting',
            'unit_label' => 'units',
            'total_quantity' => 5,
            'daily_rate' => 1500,
            'is_archived' => true,
            'archived_at' => now(),
        ]);

        // Confirmed reservation covering [start, end]: 6 mixed + 4 marquee
        $reservation = RentalReservation::create([
            'vendor_id' => $vendor->id,
            'booking_reference' => 'WS-KPI-2026-01',
            'event_name' => 'Colombo Grand Ballroom Gala',
            'client_name' => 'Nimali & Tharindu',
            'venue' => 'Shangri-La Colombo',
            'start_date' => $start,
            'end_date' => $end,
            'status' => 'confirmed',
        ]);

        RentalReservationItem::create([
            'rental_reservation_id' => $reservation->id,
            'rental_equipment_id' => $mixed->id,
            'quantity' => 6,
            'unit_rate' => 45000,
            'line_total' => 810000,
        ]);

        RentalReservationItem::create([
            'rental_reservation_id' => $reservation->id,
            'rental_equipment_id' => $fullyRented->id,
            'quantity' => 4,
            'unit_rate' => 75000,
            'line_total' => 900000,
        ]);

        // Scheduled maintenance logs covering [start, end]: 2 mixed + 2 generator
        RentalMaintenanceLog::create([
            'vendor_id' => $vendor->id,
            'rental_equipment_id' => $mixed->id,
            'maintenance_type' => 'calibration',
            'quantity' => 2,
            'start_date' => $start,
            'end_date' => $end,
            'status' => 'scheduled',
        ]);

        RentalMaintenanceLog::create([
            'vendor_id' => $vendor->id,
            'rental_equipment_id' => $inMaint->id,
            'maintenance_type' => 'repair',
            'quantity' => 2,
            'start_date' => $start,
            'end_date' => $end,
            'status' => 'in_progress',
        ]);

        // Expected overall KPI totals across all active items: total=36, on_rent=10, maintenance=4, available=22
        $expectedKpis = [
            'total_units' => 36,
            'on_rent_units' => 10,
            'maintenance_units' => 4,
            'available_units' => 22,
        ];

        $baseQuery = [
            'tab' => 'inventory',
            'start_date' => $start,
            'end_date' => $end,
        ];

        // 1. Total units (default / reset): all 4 active items, Total units card active
        $totalRes = $this->actingAs($user)->get(route('vendor.rental', $baseQuery));
        $totalRes->assertOk()
            ->assertSee('data-kpi-card="all"', false)
            ->assertSee('data-kpi-active="true"', false)
            ->assertDontSee('data-active-kpi-indicator', false)
            ->assertViewHas('inventoryKpis', fn (array $kpis) => $kpis['total_units'] === 36
                && $kpis['on_rent_units'] === 10
                && $kpis['maintenance_units'] === 4
                && $kpis['available_units'] === 22)
            ->assertViewHas('equipmentPaginator', function ($paginator): bool {
                $skus = collect($paginator->items())->pluck('sku')->sort()->values()->all();

                return $skus === ['KPI-AVL-04', 'KPI-MIX-01', 'KPI-MNT-03', 'KPI-RNT-02'];
            });

        // 2. On rent KPI: mixed + fullyRented; KPI totals remain unchanged; active indicator shown
        $onRentRes = $this->actingAs($user)->get(route('vendor.rental', array_merge($baseQuery, ['status' => 'on_rent'])));
        $onRentRes->assertOk()
            ->assertSee('data-active-kpi-indicator', false)
            ->assertSee('Filtered by: On rent')
            ->assertViewHas('inventoryKpis', fn (array $kpis) => array_intersect_key($kpis, $expectedKpis) === $expectedKpis)
            ->assertViewHas('equipmentPaginator', function ($paginator): bool {
                $skus = collect($paginator->items())->pluck('sku')->sort()->values()->all();

                return $skus === ['KPI-MIX-01', 'KPI-RNT-02'];
            });

        // 3. Maintenance KPI in Grid view: mixed + inMaint; KPI totals remain unchanged
        $maintRes = $this->actingAs($user)->get(route('vendor.rental', array_merge($baseQuery, [
            'status' => 'maintenance',
            'view' => 'grid',
        ])));
        $maintRes->assertOk()
            ->assertSee('Filtered by: Maintenance')
            ->assertViewHas('invFilters', fn (array $f) => $f['status'] === 'maintenance' && $f['view'] === 'grid')
            ->assertViewHas('inventoryKpis', fn (array $kpis) => array_intersect_key($kpis, $expectedKpis) === $expectedKpis)
            ->assertViewHas('equipmentPaginator', function ($paginator): bool {
                $skus = collect($paginator->items())->pluck('sku')->sort()->values()->all();

                return $skus === ['KPI-MIX-01', 'KPI-MNT-03'];
            });

        // 4. Available KPI: mixed (available=2 even though low_stock) + idle (available=20); excludes fullyRented & inMaint
        $availRes = $this->actingAs($user)->get(route('vendor.rental', array_merge($baseQuery, ['status' => 'available'])));
        $availRes->assertOk()
            ->assertSee('Filtered by: Available')
            ->assertViewHas('inventoryKpis', fn (array $kpis) => array_intersect_key($kpis, $expectedKpis) === $expectedKpis)
            ->assertViewHas('equipmentPaginator', function ($paginator): bool {
                $skus = collect($paginator->items())->pluck('sku')->sort()->values()->all();

                return $skus === ['KPI-AVL-04', 'KPI-MIX-01'];
            });

        // 5. KPI links preserve date range, search, category, sort, view and reset pagination (no page=2)
        $preservedRes = $this->actingAs($user)->get(route('vendor.rental', array_merge($baseQuery, [
            'q' => 'Speaker',
            'category' => 'sound-systems',
            'sort' => 'rate_desc',
            'view' => 'grid',
            'page' => 2,
            'status' => 'on_rent',
        ])));
        $preservedRes->assertOk();
        $html = $preservedRes->getContent();
        $this->assertStringContainsString('q=Speaker', $html);
        $this->assertStringContainsString('category=sound-systems', $html);
        $this->assertStringContainsString('sort=rate_desc', $html);
        $this->assertStringContainsString('view=grid', $html);
        $this->assertStringNotContainsString('page=2&amp;status=maintenance', $html);
        $this->assertStringNotContainsString('status=maintenance&amp;page=2', $html);

        // 6. CSV export respects each KPI filter over the selected date range
        $onRentCsv = $this->actingAs($user)
            ->get(route('vendor.rental.export', array_merge($baseQuery, ['status' => 'on_rent'])))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString('KPI-MIX-01', $onRentCsv);
        $this->assertStringContainsString('KPI-RNT-02', $onRentCsv);
        $this->assertStringNotContainsString('KPI-MNT-03', $onRentCsv);
        $this->assertStringNotContainsString('KPI-AVL-04', $onRentCsv);

        $maintCsv = $this->actingAs($user)
            ->get(route('vendor.rental.export', array_merge($baseQuery, ['status' => 'maintenance'])))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString('KPI-MIX-01', $maintCsv);
        $this->assertStringContainsString('KPI-MNT-03', $maintCsv);
        $this->assertStringNotContainsString('KPI-RNT-02', $maintCsv);
        $this->assertStringNotContainsString('KPI-AVL-04', $maintCsv);

        $availCsv = $this->actingAs($user)
            ->get(route('vendor.rental.export', array_merge($baseQuery, ['status' => 'available'])))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString('KPI-MIX-01', $availCsv);
        $this->assertStringContainsString('KPI-AVL-04', $availCsv);
        $this->assertStringNotContainsString('KPI-RNT-02', $availCsv);
        $this->assertStringNotContainsString('KPI-MNT-03', $availCsv);

        // 7. Empty state when KPI filter matches no items in an unrelated future range
        $emptyFutureStart = now()->addDays(60)->toDateString();
        $emptyFutureEnd = now()->addDays(62)->toDateString();
        $this->actingAs($user)
            ->get(route('vendor.rental', [
                'tab' => 'inventory',
                'start_date' => $emptyFutureStart,
                'end_date' => $emptyFutureEnd,
                'status' => 'maintenance',
            ]))
            ->assertOk()
            ->assertSee('No equipment under maintenance')
            ->assertSee('Show all active equipment');
    }

    public function test_equipment_details_modal_calendar_endpoint_returns_accurate_daily_schedule_and_enforces_authorization(): void
    {
        [$user, $vendor] = $this->makeVendor('rental.vendor@weddingsphere.lk', 'rental', 'Lanka Royal Marquee & Lighting Hire');
        [$otherUser, $otherVendor] = $this->makeVendor('other.rental2@weddingsphere.lk', 'rental', 'Other Hire');

        $equipment = RentalEquipment::create([
            'vendor_id' => $vendor->id,
            'name' => 'Audio Flight Cases',
            'sku' => 'STG-009',
            'category' => 'staging',
            'unit_label' => 'units',
            'total_quantity' => 12,
            'daily_rate' => 4500,
        ]);

        $otherEquipment = RentalEquipment::create([
            'vendor_id' => $otherVendor->id,
            'name' => 'Other Vendor Speaker',
            'sku' => 'OTH-001',
            'category' => 'sound-systems',
            'unit_label' => 'sets',
            'total_quantity' => 4,
            'daily_rate' => 15000,
        ]);

        $targetMonth = now()->addMonth()->startOfMonth();
        $monthParam = $targetMonth->format('Y-m');
        $confirmedDay = $targetMonth->copy()->day(10)->toDateString();
        $pendingDay = $targetMonth->copy()->day(15)->toDateString();
        $blockedDay = $targetMonth->copy()->day(20)->toDateString();
        $expiredDay = $targetMonth->copy()->day(22)->toDateString();

        // Confirmed reservation: 4 units on day 10
        $confirmedRes = RentalReservation::create([
            'vendor_id' => $vendor->id,
            'booking_reference' => 'WS-CAL-01',
            'event_name' => 'Dilini & Shehan',
            'client_name' => 'Dilini & Shehan',
            'venue' => 'Galle Face Hotel',
            'start_date' => $confirmedDay,
            'end_date' => $confirmedDay,
            'status' => 'confirmed',
        ]);
        RentalReservationItem::create([
            'rental_reservation_id' => $confirmedRes->id,
            'rental_equipment_id' => $equipment->id,
            'quantity' => 4,
            'unit_rate' => 4500,
            'line_total' => 18000,
        ]);

        // Valid pending hold: 3 units on day 15
        $pendingRes = RentalReservation::create([
            'vendor_id' => $vendor->id,
            'booking_reference' => 'WS-CAL-02',
            'event_name' => 'Kandy Garden Hold',
            'start_date' => $pendingDay,
            'end_date' => $pendingDay,
            'status' => 'pending',
            'hold_expires_at' => now()->addHours(24),
        ]);
        RentalReservationItem::create([
            'rental_reservation_id' => $pendingRes->id,
            'rental_equipment_id' => $equipment->id,
            'quantity' => 3,
            'unit_rate' => 4500,
            'line_total' => 13500,
        ]);

        // Expired pending hold: must NOT block day 22
        $expiredRes = RentalReservation::create([
            'vendor_id' => $vendor->id,
            'booking_reference' => 'WS-CAL-EXP',
            'event_name' => 'Expired Hold Event',
            'start_date' => $expiredDay,
            'end_date' => $expiredDay,
            'status' => 'pending',
            'hold_expires_at' => now()->subHours(2),
        ]);
        RentalReservationItem::create([
            'rental_reservation_id' => $expiredRes->id,
            'rental_equipment_id' => $equipment->id,
            'quantity' => 12,
            'unit_rate' => 4500,
            'line_total' => 54000,
        ]);

        // Maintenance blocking all 12 units on day 20
        RentalMaintenanceLog::create([
            'vendor_id' => $vendor->id,
            'rental_equipment_id' => $equipment->id,
            'maintenance_type' => 'inspection',
            'quantity' => 12,
            'start_date' => $blockedDay,
            'end_date' => $blockedDay,
            'status' => 'scheduled',
            'notes' => 'Full latch & foam overhaul',
        ]);

        // Security checks: guest redirects, unauthorized vendor 403, cross-vendor equipment 403
        $this->get(route('vendor.rental.equipment.calendar', $equipment))->assertRedirect(route('login'));
        $this->actingAs($otherUser)->get(route('vendor.rental.equipment.calendar', $equipment))->assertForbidden();
        $this->actingAs($user)->get(route('vendor.rental.equipment.calendar', $otherEquipment))->assertForbidden();

        // Modal markup & calendar URL present on /vendor/rental (both List and Grid views compile JSON safely)
        $this->actingAs($user)
            ->get(route('vendor.rental', ['tab' => 'inventory']))
            ->assertOk()
            ->assertSee('data-equipment-calendar', false)
            ->assertSee('viewEqCalGrid', false)
            ->assertSee(trim(json_encode(route('vendor.rental.equipment.calendar', $equipment)), '"'), false)
            ->assertDontSee('@json($payload)', false);

        $this->actingAs($user)
            ->get(route('vendor.rental', ['tab' => 'inventory', 'view' => 'grid']))
            ->assertOk()
            ->assertSee(trim(json_encode(route('vendor.rental.equipment.calendar', $equipment)), '"'), false)
            ->assertDontSee('@json($payload)', false);

        // Reservations tab Edit reservation button compiles valid JSON payload (not literal @json directive)
        $resPage = $this->actingAs($user)
            ->get(route('vendor.rental', ['tab' => 'reservations', 'reservation' => $confirmedRes->id]))
            ->assertOk()
            ->assertSee('Edit reservation')
            ->assertDontSee('@json($editResPayload)', false);

        $this->assertMatchesRegularExpression('/data-edit-reservation="([^"]+)"/', $resPage->getContent());
        preg_match('/data-edit-reservation="([^"]+)"/', $resPage->getContent(), $matches);
        $decodedEditPayload = json_decode(html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8'), true);
        $this->assertIsArray($decodedEditPayload);
        $this->assertSame('Dilini & Shehan', $decodedEditPayload['event_name']);
        $this->assertSame(route('vendor.rental.reservations.update', $confirmedRes), $decodedEditPayload['update_url']);
        $this->assertCount(1, $decodedEditPayload['items']);

        // Calendar JSON payload accuracy
        $response = $this->actingAs($user)
            ->getJson(route('vendor.rental.equipment.calendar', ['equipment' => $equipment->id, 'month' => $monthParam]))
            ->assertOk()
            ->assertJsonPath('equipment.sku', 'STG-009')
            ->assertJsonPath('month', $monthParam);

        $daysByDate = collect($response->json('days'))->keyBy('date');

        $this->assertSame('confirmed', $daysByDate[$confirmedDay]['state']);
        $this->assertSame(4, $daysByDate[$confirmedDay]['confirmed']);
        $this->assertSame(8, $daysByDate[$confirmedDay]['available']);
        $this->assertSame('Dilini & Shehan', $daysByDate[$confirmedDay]['events'][0]['title']);

        $this->assertSame('pending', $daysByDate[$pendingDay]['state']);
        $this->assertSame(3, $daysByDate[$pendingDay]['pending']);
        $this->assertSame(9, $daysByDate[$pendingDay]['available']);

        $this->assertSame('blocked', $daysByDate[$blockedDay]['state']);
        $this->assertSame(12, $daysByDate[$blockedDay]['maintenance']);
        $this->assertSame(0, $daysByDate[$blockedDay]['available']);

        // Expired hold must be open with full 12 available
        $this->assertSame('open', $daysByDate[$expiredDay]['state']);
        $this->assertSame(0, $daysByDate[$expiredDay]['reserved']);
        $this->assertSame(12, $daysByDate[$expiredDay]['available']);
    }

    public function test_equipment_preparation_shows_only_checklists_relevant_to_selected_reservation_with_optional_all_active_scope(): void
    {
        [$user, $vendor] = $this->makeVendor('rental.vendor@weddingsphere.lk', 'rental', 'Lanka Royal Marquee & Lighting Hire');

        $speaker = RentalEquipment::create([
            'vendor_id' => $vendor->id,
            'name' => 'Line Array Speaker',
            'sku' => 'PREP-SND-01',
            'category' => 'sound-systems',
            'unit_label' => 'sets',
            'total_quantity' => 8,
            'daily_rate' => 45000,
        ]);

        $marquee = RentalEquipment::create([
            'vendor_id' => $vendor->id,
            'name' => 'Clear-Span Marquee Tent',
            'sku' => 'PREP-TNT-02',
            'category' => 'marquees',
            'unit_label' => 'sets',
            'total_quantity' => 4,
            'daily_rate' => 75000,
        ]);

        $start = now()->addDays(12)->toDateString();
        $end = now()->addDays(13)->toDateString();

        $resA = RentalReservation::create([
            'vendor_id' => $vendor->id,
            'booking_reference' => 'WS-PREP-A',
            'event_name' => 'Nuwara Eliya Hill Club Gala',
            'start_date' => $start,
            'end_date' => $end,
            'status' => 'confirmed',
        ]);
        RentalReservationItem::create([
            'rental_reservation_id' => $resA->id,
            'rental_equipment_id' => $speaker->id,
            'quantity' => 3,
            'unit_rate' => 45000,
            'line_total' => 270000,
            'preparation_status' => 'preparing',
            'checklist' => [
                ['key' => 'qa_audio', 'label' => 'Soundcheck amp racks', 'done' => true],
                ['key' => 'pack_cases', 'label' => 'Pack line array rigging', 'done' => false],
            ],
        ]);

        $resB = RentalReservation::create([
            'vendor_id' => $vendor->id,
            'booking_reference' => 'WS-PREP-B',
            'event_name' => 'Colombo Wedding Reception',
            'start_date' => $start,
            'end_date' => $end,
            'status' => 'pending',
            'hold_expires_at' => now()->addHours(24),
        ]);
        RentalReservationItem::create([
            'rental_reservation_id' => $resB->id,
            'rental_equipment_id' => $marquee->id,
            'quantity' => 2,
            'unit_rate' => 75000,
            'line_total' => 300000,
            'preparation_status' => 'not_started',
            'checklist' => [
                ['key' => 'canopy_wash', 'label' => 'Inspect marquee roof sheets', 'done' => false],
            ],
        ]);

        $resCancelled = RentalReservation::create([
            'vendor_id' => $vendor->id,
            'booking_reference' => 'WS-PREP-CXL',
            'event_name' => 'Cancelled Reception',
            'start_date' => $start,
            'end_date' => $end,
            'status' => 'cancelled',
        ]);
        RentalReservationItem::create([
            'rental_reservation_id' => $resCancelled->id,
            'rental_equipment_id' => $speaker->id,
            'quantity' => 1,
            'unit_rate' => 45000,
            'line_total' => 90000,
        ]);

        // 1. Selecting Res A shows ONLY Res A's equipment checklist (not Res B's)
        $this->actingAs($user)
            ->get(route('vendor.rental', ['tab' => 'reservations', 'reservation' => $resA->id]))
            ->assertOk()
            ->assertSee('Soundcheck amp racks')
            ->assertSee('Pack line array rigging')
            ->assertDontSee('Inspect marquee roof sheets')
            ->assertViewHas('preparationItems', fn ($items) => $items->count() === 1 && $items->first()->rental_reservation_id === $resA->id);

        // 2. Selecting Res B switches to ONLY Res B's equipment checklist
        $this->actingAs($user)
            ->get(route('vendor.rental', ['tab' => 'reservations', 'reservation' => $resB->id]))
            ->assertOk()
            ->assertSee('Inspect marquee roof sheets')
            ->assertDontSee('Soundcheck amp racks')
            ->assertViewHas('preparationItems', fn ($items) => $items->count() === 1 && $items->first()->rental_reservation_id === $resB->id);

        // 3. Selecting a cancelled reservation shows empty preparation notice (0 items)
        $this->actingAs($user)
            ->get(route('vendor.rental', ['tab' => 'reservations', 'reservation' => $resCancelled->id]))
            ->assertOk()
            ->assertSee('equipment preparation is not required')
            ->assertViewHas('preparationItems', fn ($items) => $items->isEmpty());

        // 4. Switching to All active scope shows both active allocations
        $this->actingAs($user)
            ->get(route('vendor.rental', ['tab' => 'reservations', 'reservation' => $resA->id, 'prep_scope' => 'all']))
            ->assertOk()
            ->assertSee('Soundcheck amp racks')
            ->assertSee('Inspect marquee roof sheets')
            ->assertViewHas('preparationItems', fn ($items) => $items->count() === 2);
    }

    public function test_reservation_delivery_charges_persistence_historical_preservation_isolation_and_security(): void
    {
        [$user, $vendor] = $this->makeVendor('rental.vendor@weddingsphere.lk', 'rental', 'Lanka Royal Marquee & Lighting Hire');
        [$otherUser, $otherVendor] = $this->makeVendor('other.delivery@weddingsphere.lk', 'rental', 'Foreign Rentals');

        $equipment = RentalEquipment::create([
            'vendor_id' => $vendor->id,
            'name' => 'Line Array Speaker',
            'sku' => 'DEL-SND-01',
            'category' => 'sound-systems',
            'unit_label' => 'sets',
            'total_quantity' => 10,
            'daily_rate' => 100000,
        ]);

        $centralZone = RentalDeliveryZone::create([
            'vendor_id' => $vendor->id,
            'service_area' => 'Central Province',
            'base_rate' => 28000,
            'included_service' => 'Hill-country haul',
            'is_active' => true,
        ]);

        $colomboZone = RentalDeliveryZone::create([
            'vendor_id' => $vendor->id,
            'service_area' => 'Greater Colombo',
            'base_rate' => 8000,
            'included_service' => 'Metro drop',
            'is_active' => true,
        ]);

        $foreignZone = RentalDeliveryZone::create([
            'vendor_id' => $otherVendor->id,
            'service_area' => 'Foreign Zone',
            'base_rate' => 1000,
            'included_service' => 'Foreign',
            'is_active' => true,
        ]);

        $settings = RentalDeliverySetting::create([
            'vendor_id' => $vendor->id,
            'fuel_surcharge' => 1000,
            'extra_distance_rate' => 250,
            'additional_trip_fee' => 5000,
            'crew_charge' => 1000,
            'crew_requirement' => 'technical_crew_selected',
            'min_crew_quantity' => 1,
            'crew_active' => true,
        ]);

        $start = now()->addDays(15)->toDateString();
        $end = now()->addDays(16)->toDateString();

        // Reservation A (confirmed, Nuwara Eliya Hill Club => auto-matches Central Province)
        // 2 sets * 100,000 * 2 days = 400,000 equipment total
        $resA = RentalReservation::create([
            'vendor_id' => $vendor->id,
            'booking_reference' => 'WS-DEL-A',
            'event_name' => 'Nuwara Eliya Hill Club Gala',
            'venue' => 'Nuwara Eliya Hill Club',
            'start_date' => $start,
            'end_date' => $end,
            'status' => 'confirmed',
        ]);
        RentalReservationItem::create([
            'rental_reservation_id' => $resA->id,
            'rental_equipment_id' => $equipment->id,
            'quantity' => 2,
            'unit_rate' => 100000,
            'line_total' => 400000,
        ]);

        // Reservation B (pending, Colombo) -> must stay isolated from A
        $resB = RentalReservation::create([
            'vendor_id' => $vendor->id,
            'booking_reference' => 'WS-DEL-B',
            'event_name' => 'Colombo Gala',
            'venue' => 'Shangri-La Colombo',
            'start_date' => $start,
            'end_date' => $end,
            'status' => 'pending',
        ]);
        RentalReservationItem::create([
            'rental_reservation_id' => $resB->id,
            'rental_equipment_id' => $equipment->id,
            'quantity' => 1,
            'unit_rate' => 100000,
            'line_total' => 200000,
        ]);

        // 1. Security: guest redirects to login before any authentication
        $this->put(route('vendor.rental.reservations.delivery.update', $resA), [])->assertRedirect(route('login'));

        // 2. Before configuration: shows unconfigured state + auto-matched Central Province suggestion
        $this->actingAs($user)
            ->get(route('vendor.rental', ['tab' => 'reservations', 'reservation' => $resA->id]))
            ->assertOk()
            ->assertSee('Delivery charges have not been configured for this reservation yet.')
            ->assertSee('Central Province')
            ->assertSee('Reservation cost summary')
            ->assertSee('Grand total');

        // Unauthorized vendor gets 403, foreign delivery zone rejected
        $this->actingAs($otherUser)
            ->put(route('vendor.rental.reservations.delivery.update', $resA), [
                'rental_delivery_zone_id' => $centralZone->id,
                'crew_requirement' => 'technical_crew_selected',
            ])
            ->assertForbidden();

        $this->actingAs($user)
            ->put(route('vendor.rental.reservations.delivery.update', $resA), [
                'rental_delivery_zone_id' => $foreignZone->id,
                'crew_requirement' => 'technical_crew_selected',
            ])
            ->assertSessionHasErrors('rental_delivery_zone_id');

        // 3. Save delivery details on Res A:
        // 28,000 base + 1,000 fuel + (4 km * 250 = 1,000) + (1 extra trip * 5,000 = 5,000) + 1,000 crew = 36,000 delivery
        // Grand total = 400,000 + 36,000 = 436,000
        $this->actingAs($user)
            ->put(route('vendor.rental.reservations.delivery.update', $resA), [
                'rental_delivery_zone_id' => $centralZone->id,
                'apply_fuel_surcharge' => 1,
                'extra_distance_km' => 4,
                'additional_trips' => 1,
                'crew_requirement' => 'technical_crew_selected',
                'crew_quantity' => 2,
                'crew_dispatch_enabled' => 1,
                'crew_notes' => 'Arrive 4 hours prior to setup.',
            ])
            ->assertRedirect(route('vendor.rental', ['tab' => 'reservations', 'reservation' => $resA->id]));

        $resA->refresh();
        $this->assertTrue((bool) $resA->delivery_configured);
        $this->assertSame('Central Province', $resA->delivery_zone_name);
        $this->assertSame('28000.00', number_format((float) $resA->delivery_base_rate, 2, '.', ''));
        $this->assertSame('1000.00', number_format((float) $resA->applied_fuel_surcharge, 2, '.', ''));
        $this->assertSame('1000.00', number_format((float) $resA->applied_extra_distance_cost, 2, '.', ''));
        $this->assertSame('5000.00', number_format((float) $resA->applied_additional_trip_cost, 2, '.', ''));
        $this->assertSame('1000.00', number_format((float) $resA->applied_crew_charge, 2, '.', ''));
        $this->assertSame('36000.00', number_format((float) $resA->delivery_total, 2, '.', ''));
        $this->assertSame('436000.00', number_format((float) $resA->grand_total, 2, '.', ''));

        // Res B remains completely unaffected (still unconfigured)
        $this->assertFalse((bool) $resB->fresh()->delivery_configured);

        // 4. Historical price preservation: changing default zone rate & settings does NOT change Res A's saved totals
        $centralZone->update(['base_rate' => 55000]);
        $settings->update(['fuel_surcharge' => 9999, 'crew_charge' => 9999]);

        $this->actingAs($user)
            ->get(route('vendor.rental', ['tab' => 'reservations', 'reservation' => $resA->id]))
            ->assertOk()
            ->assertSee('LKR 28,000')
            ->assertSee('LKR 36,000')
            ->assertSee('LKR 436,000')
            ->assertViewHas('selectedReservationDelivery', fn (array $d) => $d['base_rate'] === 28000.0
                && $d['applied_fuel_surcharge'] === 1000.0
                && $d['applied_crew_charge'] === 1000.0
                && $d['delivery_total'] === 36000.0
                && $d['grand_total'] === 436000.0);

        // 5. Updating saved pricing on an already-confirmed reservation requires explicit confirmation
        $this->actingAs($user)
            ->put(route('vendor.rental.reservations.delivery.update', $resA), [
                'rental_delivery_zone_id' => $colomboZone->id,
                'apply_fuel_surcharge' => 0,
                'extra_distance_km' => 0,
                'additional_trips' => 0,
                'crew_requirement' => 'technical_crew_selected',
                'crew_quantity' => 0,
                'crew_dispatch_enabled' => 0,
            ])
            ->assertSessionHasErrors('confirm_price_change');

        // With explicit confirmation, update succeeds (8,000 base only -> grand total 408,000)
        $this->actingAs($user)
            ->put(route('vendor.rental.reservations.delivery.update', $resA), [
                'rental_delivery_zone_id' => $colomboZone->id,
                'apply_fuel_surcharge' => 0,
                'extra_distance_km' => 0,
                'additional_trips' => 0,
                'crew_requirement' => 'technical_crew_selected',
                'crew_quantity' => 0,
                'crew_dispatch_enabled' => 0,
                'confirm_price_change' => 1,
            ])
            ->assertRedirect(route('vendor.rental', ['tab' => 'reservations', 'reservation' => $resA->id]));

        $resA->refresh();
        $this->assertSame('8000.00', number_format((float) $resA->delivery_total, 2, '.', ''));
        $this->assertSame('408000.00', number_format((float) $resA->grand_total, 2, '.', ''));

        // 6. Editing equipment quantities updates grand_total automatically (3 sets * 100k * 2 days = 600,000 + 8,000 = 608,000)
        $this->actingAs($user)
            ->put(route('vendor.rental.reservations.update', $resA), [
                'event_name' => 'Nuwara Eliya Hill Club Gala',
                'venue' => 'Nuwara Eliya Hill Club',
                'start_date' => $start,
                'end_date' => $end,
                'status' => 'confirmed',
                'items' => [
                    ['equipment_id' => $equipment->id, 'quantity' => 3],
                ],
            ])
            ->assertRedirect(route('vendor.rental', ['tab' => 'reservations', 'reservation' => $resA->id]));

        $this->assertSame('608000.00', number_format((float) $resA->fresh()->grand_total, 2, '.', ''));

        // 7. Cancelled reservation retains historical totals & blocks delivery modification
        $resA->update(['status' => 'cancelled']);
        $this->actingAs($user)
            ->put(route('vendor.rental.reservations.delivery.update', $resA), [
                'rental_delivery_zone_id' => $centralZone->id,
                'crew_requirement' => 'technical_crew_selected',
                'confirm_price_change' => 1,
            ])
            ->assertSessionHasErrors('delivery');

        $this->assertSame('608000.00', number_format((float) $resA->fresh()->grand_total, 2, '.', ''));
    }

    public function test_new_delivery_zone_sync_duplicate_prevention_inactive_handling_and_reservation_rate_overrides(): void
    {
        [$user, $vendor] = $this->makeVendor('rental.vendor@weddingsphere.lk', 'rental', 'Lanka Royal Marquee & Lighting Hire');
        [$otherUser] = $this->makeVendor('unauth.sync@weddingsphere.lk', 'rental', 'Unauthorized Vendor');

        $equipment = RentalEquipment::create([
            'vendor_id' => $vendor->id,
            'name' => 'Chiavari Chairs',
            'sku' => 'SYN-CHR-01',
            'category' => 'furniture',
            'unit_label' => 'pcs',
            'total_quantity' => 100,
            'daily_rate' => 500,
        ]);

        $colombo = RentalDeliveryZone::create([
            'vendor_id' => $vendor->id,
            'service_area' => 'Colombo',
            'base_rate' => 8000,
            'included_service' => 'Standard metro delivery',
            'is_active' => true,
        ]);

        $inactiveGalle = RentalDeliveryZone::create([
            'vendor_id' => $vendor->id,
            'service_area' => 'Galle',
            'base_rate' => 22000,
            'included_service' => 'Coastal haul',
            'is_active' => false,
        ]);

        $start1 = now()->addDays(25)->toDateString();
        $end1 = now()->addDays(26)->toDateString();
        $start2 = now()->addDays(30)->toDateString();
        $end2 = now()->addDays(31)->toDateString();

        // 1. Create reservation with an existing active zone -> retrieves base_rate 8,000 automatically
        // 20 pcs * 500 * 2 days = 20,000 equipment + 8,000 delivery = 28,000 grand total
        $this->actingAs($user)
            ->post(route('vendor.rental.reservations.store'), [
                'event_name' => 'Colombo Existing Zone Wedding',
                'venue' => 'Colombo Ballroom',
                'start_date' => $start1,
                'end_date' => $end1,
                'status' => 'confirmed',
                'rental_delivery_zone_id' => (string) $colombo->id,
                'items' => [['equipment_id' => $equipment->id, 'quantity' => 20]],
            ])
            ->assertRedirect();

        $resExisting = $vendor->rentalReservations()->where('event_name', 'Colombo Existing Zone Wedding')->firstOrFail();
        $this->assertTrue((bool) $resExisting->delivery_configured);
        $this->assertSame($colombo->id, $resExisting->rental_delivery_zone_id);
        $this->assertSame('8000.00', number_format((float) $resExisting->delivery_base_rate, 2, '.', ''));
        $this->assertSame('28000.00', number_format((float) $resExisting->grand_total, 2, '.', ''));

        // 2. Create reservation with a BRAND NEW delivery location (with extra whitespace)
        // Automatically creates Active zone "Kandy" in rental_delivery_zones and displays in Delivery Rates tab
        $this->actingAs($user)
            ->post(route('vendor.rental.reservations.store'), [
                'event_name' => 'Kandy Peradeniya Reception',
                'venue' => 'Peradeniya Royal Botanical Lawn',
                'start_date' => $start2,
                'end_date' => $end2,
                'status' => 'pending',
                'rental_delivery_zone_id' => '__new__',
                'new_zone_service_area' => '   Kandy   ',
                'new_zone_base_rate' => 20000,
                'new_zone_included_service' => 'Hill-country delivery & unload',
                'items' => [['equipment_id' => $equipment->id, 'quantity' => 10]],
            ])
            ->assertRedirect();

        $kandyZone = $vendor->rentalDeliveryZones()->where('service_area', 'Kandy')->firstOrFail();
        $this->assertTrue((bool) $kandyZone->is_active);
        $this->assertSame('20000.00', number_format((float) $kandyZone->base_rate, 2, '.', ''));
        $this->assertSame('Hill-country delivery & unload', $kandyZone->included_service);

        $resNew = $vendor->rentalReservations()->where('event_name', 'Kandy Peradeniya Reception')->firstOrFail();
        $this->assertSame($kandyZone->id, $resNew->rental_delivery_zone_id);
        // 10 pcs * 500 * 2 days = 10,000 + 20,000 delivery = 30,000
        $this->assertSame('30000.00', number_format((float) $resNew->grand_total, 2, '.', ''));

        // Newly created zone immediately appears in Delivery Rates table
        $this->actingAs($user)
            ->get(route('vendor.rental', ['tab' => 'delivery']))
            ->assertOk()
            ->assertSee('Kandy')
            ->assertSee('20,000')
            ->assertSee('Hill-country delivery &amp; unload', false);

        // 3. Reusing "KANDY" (case-insensitive) via __new__ on another reservation does NOT create duplicate
        // AND per-reservation base rate / additional charges / crew charge override does NOT overwrite Kandy's 20,000 standard rate
        $resThird = RentalReservation::create([
            'vendor_id' => $vendor->id,
            'booking_reference' => 'WS-SYN-03',
            'event_name' => 'Second Kandy Event',
            'venue' => 'Kandy Lake Club',
            'start_date' => now()->addDays(35)->toDateString(),
            'end_date' => now()->addDays(35)->toDateString(),
            'status' => 'pending',
        ]);
        RentalReservationItem::create([
            'rental_reservation_id' => $resThird->id,
            'rental_equipment_id' => $equipment->id,
            'quantity' => 10,
            'unit_rate' => 500,
            'line_total' => 5000,
        ]);

        // 25,000 override base + 1,500 fuel + (10 km * 300 = 3,000) + (1 trip * 4,000 = 4,000) + 2,500 crew = 36,000 delivery
        // Grand total = 5,000 + 36,000 = 41,000
        $this->actingAs($user)
            ->put(route('vendor.rental.reservations.delivery.update', $resThird), [
                'rental_delivery_zone_id' => '__new__',
                'new_zone_service_area' => 'kAnDy',
                'new_zone_base_rate' => 25000,
                'new_zone_included_service' => 'Custom night drop',
                'apply_fuel_surcharge' => 1,
                'fuel_surcharge_rate' => 1500,
                'extra_distance_km' => 10,
                'extra_distance_rate' => 300,
                'additional_trips' => 1,
                'additional_trip_rate' => 4000,
                'crew_requirement' => 'full_setup_breakdown',
                'crew_quantity' => 2,
                'crew_dispatch_enabled' => 1,
                'crew_charge_rate' => 2500,
                'crew_notes' => 'Setup at 6am',
            ])
            ->assertRedirect(route('vendor.rental', ['tab' => 'reservations', 'reservation' => $resThird->id]));

        // Still ONLY 1 Kandy zone (no duplicate), and its standard catalog rate stayed 20,000!
        $this->assertSame(1, $vendor->rentalDeliveryZones()->whereRaw('LOWER(service_area) = ?', ['kandy'])->count());
        $this->assertSame('20000.00', number_format((float) $kandyZone->fresh()->base_rate, 2, '.', ''));

        // Reservation 3 saved its own 25,000 base & 36,000 delivery & 41,000 grand total; Reservation 2 kept 20,000 / 30,000!
        $resThird->refresh();
        $this->assertSame($kandyZone->id, $resThird->rental_delivery_zone_id);
        $this->assertSame('25000.00', number_format((float) $resThird->delivery_base_rate, 2, '.', ''));
        $this->assertSame('36000.00', number_format((float) $resThird->delivery_total, 2, '.', ''));
        $this->assertSame('41000.00', number_format((float) $resThird->grand_total, 2, '.', ''));
        $this->assertSame('30000.00', number_format((float) $resNew->fresh()->grand_total, 2, '.', ''));

        // 4. Inactive zone matching ("  GALLE ") is handled explicitly with validation error (no silent duplicate)
        $this->actingAs($user)
            ->put(route('vendor.rental.reservations.delivery.update', $resThird), [
                'rental_delivery_zone_id' => '__new__',
                'new_zone_service_area' => '  GALLE ',
                'new_zone_base_rate' => 22000,
                'new_zone_included_service' => 'Coastal haul',
                'crew_requirement' => 'technical_crew_selected',
            ])
            ->assertSessionHasErrors('new_zone_service_area');

        $this->assertSame(1, $vendor->rentalDeliveryZones()->whereRaw('LOWER(service_area) = ?', ['galle'])->count());
        $this->assertFalse((bool) $inactiveGalle->fresh()->is_active);

        // 5. Direct Delivery Rates tab duplicate check rejects "KANDY"
        $this->actingAs($user)
            ->post(route('vendor.rental.delivery-zones.store'), [
                'service_area' => 'KANDY',
                'base_rate' => 21000,
                'included_service' => 'Duplicate attempt',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('service_area');

        // 6. Unauthorized vendor is blocked from saving reservation delivery or adding zones
        $this->actingAs($otherUser)
            ->put(route('vendor.rental.reservations.delivery.update', $resThird), [
                'rental_delivery_zone_id' => '__new__',
                'new_zone_service_area' => 'Matara',
                'new_zone_base_rate' => 25000,
                'new_zone_included_service' => 'Delivery',
                'crew_requirement' => 'technical_crew_selected',
            ])
            ->assertForbidden();
    }

    /**
     * @return array{0: User, 1: Vendor}
     */
    private function makeVendor(string $email, string $type, string $businessName): array
    {
        $user = User::factory()->create([
            'email' => $email,
            'role' => 'vendor',
            'name' => 'Suresh Gunasekara',
        ]);

        $vendor = Vendor::create([
            'user_id' => $user->id,
            'business_name' => $businessName,
            'slug' => Str::slug($businessName).'-'.Str::lower(Str::random(6)),
            'vendor_type' => $type,
            'category' => $type === 'rental' ? 'tent-rental' : ($type === 'service' ? 'music-bands' : 'photography'),
            'location' => 'colombo',
            'island_wide' => true,
            'description' => 'Vendor profile for rental inventory tests.',
            'starting_price' => 95000,
            'verification_status' => 'approved',
        ]);

        return [$user, $vendor];
    }
}
