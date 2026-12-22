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
        // and topbar anchor links point back to /vendor/dashboard rather than broken hash-only anchors
        foreach (['inventory', 'reservations', 'delivery'] as $tab) {
            $response = $this->actingAs($user)->get(route('vendor.rental', ['tab' => $tab]));

            $response->assertOk();
            $response->assertSee('Equipment Inventory');
            $response->assertSee('Inventory');
            $response->assertSee('Reservations');
            $response->assertSee('Delivery rates');
            $response->assertSee('aria-current="page"', false);
            $response->assertSee('Equipment &amp; Rental Inventory', false);
            $response->assertSee(route('vendor.dashboard').'#master-availability', false);
            $response->assertSee(route('vendor.dashboard').'#incoming-inquiries-heading', false);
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

        // Initially unconfigured charges show "Not configured" transparently
        $this->actingAs($user)
            ->get(route('vendor.rental', ['tab' => 'delivery']))
            ->assertOk()
            ->assertSee('Greater Colombo')
            ->assertSee('Not configured')
            ->assertSee('Estimated base fee');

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
