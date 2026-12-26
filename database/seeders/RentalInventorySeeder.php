<?php

namespace Database\Seeders;

use App\Http\Middleware\EnsureAuthorizedRentalVendor;
use App\Models\RentalDeliverySetting;
use App\Models\RentalDeliveryZone;
use App\Models\RentalEquipment;
use App\Models\RentalMaintenanceLog;
use App\Models\RentalPackage;
use App\Models\RentalReservation;
use App\Models\RentalReservationItem;
use App\Models\User;
use Illuminate\Database\Seeder;

class RentalInventorySeeder extends Seeder
{
    /**
     * Safely seed initial database-backed equipment, reservations, preparation checklists,
     * and delivery zones exclusively for rental.vendor@weddingsphere.lk if none exist yet.
     */
    public function run(): void
    {
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [EnsureAuthorizedRentalVendor::AUTHORIZED_VENDOR_EMAIL])
            ->first();

        $vendor = $user?->vendor;
        if (! $vendor) {
            return;
        }

        // Preserve any existing rental inventory records without overwriting
        if (RentalEquipment::query()->where('vendor_id', $vendor->id)->exists()) {
            return;
        }

        $equipmentSeed = [
            [
                'name' => 'Line Array Speaker',
                'sku' => 'SND-001',
                'category' => 'sound-systems',
                'brand' => 'L-Acoustics',
                'model' => 'Kiva II Rig Pair',
                'unit_label' => 'sets',
                'total_quantity' => 8,
                'maintenance_quantity' => 0,
                'low_stock_threshold' => 2,
                'daily_rate' => 45000,
                'power_spec' => '3-Phase 400V • LA4X Amp Rack',
                'technical_specs' => '138 dB Peak SPL, 80 Hz–20 kHz, rigging bumper & Neutrik NL4 looms included.',
                'image_path' => 'images/rental/line-array-speaker.webp',
            ],
            [
                'name' => 'LED Stage Light',
                'sku' => 'LGT-014',
                'category' => 'lighting',
                'brand' => 'Martin',
                'model' => 'MAC Aura XB Wash',
                'unit_label' => 'units',
                'total_quantity' => 24,
                'maintenance_quantity' => 2,
                'low_stock_threshold' => 4,
                'daily_rate' => 6500,
                'power_spec' => '230V AC • PowerCON TRUE1',
                'technical_specs' => '6,000 lm quad-color RGBW moving head wash with wireless DMX receiver.',
                'image_path' => 'images/rental/led-stage-light.webp',
            ],
            [
                'name' => 'Chiavari Chairs',
                'sku' => 'FUR-088',
                'category' => 'furniture',
                'brand' => 'Ceylon Banquet Craft',
                'model' => 'Mahogany Beechwood',
                'unit_label' => 'pcs',
                'total_quantity' => 60,
                'maintenance_quantity' => 0,
                'low_stock_threshold' => 10,
                'daily_rate' => 450,
                'power_spec' => 'Non-powered',
                'technical_specs' => 'Solid mahogany-finish beechwood banquet chairs with ivory tie-on cushions.',
                'image_path' => 'images/rental/chiavari-chairs.webp',
            ],
            [
                'name' => 'Marquee Tent',
                'sku' => 'TNT-020',
                'category' => 'marquees',
                'brand' => 'EuroSpan',
                'model' => 'Clear-Top 40x60 Pavilion',
                'unit_label' => 'sets',
                'total_quantity' => 6,
                'maintenance_quantity' => 0,
                'low_stock_threshold' => 1,
                'daily_rate' => 75000,
                'power_spec' => 'Structural • 90 km/h wind rated',
                'technical_specs' => 'Clear-span anodized aluminum marquee bay with side curtains and tie-downs.',
                'image_path' => 'images/rental/marquee-tent.webp',
            ],
            [
                'name' => 'Silent Generator',
                'sku' => 'GEN-002',
                'category' => 'generators',
                'brand' => 'Cummins',
                'model' => '45 kVA Acoustic Trailer',
                'unit_label' => 'units',
                'total_quantity' => 6,
                'maintenance_quantity' => 1,
                'low_stock_threshold' => 1,
                'daily_rate' => 38000,
                'power_spec' => '3-Phase 400V • 62 dBA @ 7m',
                'technical_specs' => 'Acoustic sound-attenuated mobile diesel generator with dual ATS failover.',
                'image_path' => 'images/rental/silent-generator.webp',
            ],
            [
                'name' => 'Stage Truss (Aluminium)',
                'sku' => 'STR-005',
                'category' => 'staging',
                'brand' => 'Prolyte',
                'model' => 'H30V Box Truss 16x12ft',
                'unit_label' => 'sets',
                'total_quantity' => 8,
                'maintenance_quantity' => 0,
                'low_stock_threshold' => 2,
                'daily_rate' => 52000,
                'power_spec' => 'Structural • 1,200 kg load',
                'technical_specs' => 'Modular aircraft-grade aluminum box truss with baseplates and chain hoists.',
                'image_path' => 'images/rental/stage-truss.webp',
            ],
            [
                'name' => 'Audio Flight Cases',
                'sku' => 'STG-009',
                'category' => 'staging',
                'brand' => 'Swan Flight',
                'model' => '12U Shock-Mount Rack',
                'unit_label' => 'units',
                'total_quantity' => 12,
                'maintenance_quantity' => 0,
                'low_stock_threshold' => 2,
                'daily_rate' => 4500,
                'power_spec' => 'Non-powered',
                'technical_specs' => 'Heavy-duty wheeled road cases with recessed butterfly latches for audio racks.',
                'image_path' => 'images/rental/audio-flight-cases.webp',
            ],
        ];

        $equipmentBySku = [];
        foreach ($equipmentSeed as $row) {
            $equipmentBySku[$row['sku']] = RentalEquipment::create(array_merge($row, [
                'vendor_id' => $vendor->id,
            ]));
        }

        // Maintenance schedule entries
        RentalMaintenanceLog::create([
            'vendor_id' => $vendor->id,
            'rental_equipment_id' => $equipmentBySku['LGT-014']->id,
            'quantity' => 2,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(4)->toDateString(),
            'status' => 'in_progress',
            'notes' => 'DMX lens recalibration and fan cleaning in Depot Bay 02.',
        ]);

        RentalMaintenanceLog::create([
            'vendor_id' => $vendor->id,
            'rental_equipment_id' => $equipmentBySku['GEN-002']->id,
            'quantity' => 1,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'status' => 'in_progress',
            'notes' => 'Scheduled 250-hour oil filter service and load-bank check.',
        ]);

        // Reservations with real persisted preparation checklists
        $start1 = now()->addDays(2)->toDateString();
        $end1 = now()->addDays(4)->toDateString();

        $res1 = RentalReservation::create([
            'vendor_id' => $vendor->id,
            'booking_reference' => 'WS-BK-8921',
            'event_name' => 'Nuwara Eliya Hill Club Gala',
            'client_name' => 'Dr. S. Ratnayake',
            'venue' => 'Nuwara Eliya Hill Club',
            'start_date' => $start1,
            'end_date' => $end1,
            'status' => 'confirmed',
            'notes' => '3-day hill-country rig block (setup, ceremony & strike).',
        ]);

        RentalReservationItem::create([
            'rental_reservation_id' => $res1->id,
            'rental_equipment_id' => $equipmentBySku['LGT-014']->id,
            'quantity' => 12,
            'preparation_status' => 'preparing',
            'inspection_status' => 'pending',
            'checklist' => [
                ['key' => 'stock_verified', 'label' => 'Physical unit count & serial check', 'done' => true],
                ['key' => 'power_tested', 'label' => 'Functional power & DMX test', 'done' => true],
                ['key' => 'cables_packed', 'label' => 'PowerCON looms & clamps packed', 'done' => false],
                ['key' => 'cases_sealed', 'label' => 'Quad flight cases labelled & staged', 'done' => false],
            ],
            'dispatch_notes' => 'Pack extra weatherproof DMX splitters for evening mist.',
        ]);

        RentalReservationItem::create([
            'rental_reservation_id' => $res1->id,
            'rental_equipment_id' => $equipmentBySku['GEN-002']->id,
            'quantity' => 2,
            'preparation_status' => 'ready_for_dispatch',
            'inspection_status' => 'passed',
            'checklist' => [
                ['key' => 'stock_verified', 'label' => 'Trailer coupling & tyre check', 'done' => true],
                ['key' => 'power_tested', 'label' => 'ATS failover load test passed', 'done' => true],
                ['key' => 'cables_packed', 'label' => '50m 3-phase armored feeder cables loaded', 'done' => true],
                ['key' => 'cases_sealed', 'label' => 'Fuel tank topped & safety cones staged', 'done' => true],
            ],
            'dispatch_notes' => 'Scheduled departure 04:30 AM via Kandy–Nuwara Eliya highway.',
        ]);

        RentalReservationItem::create([
            'rental_reservation_id' => $res1->id,
            'rental_equipment_id' => $equipmentBySku['SND-001']->id,
            'quantity' => 3,
            'preparation_status' => 'qa_completed',
            'inspection_status' => 'passed',
            'checklist' => [
                ['key' => 'stock_verified', 'label' => 'Cabinet & bumper inspection', 'done' => true],
                ['key' => 'power_tested', 'label' => 'LA4X rack DSP calibration check', 'done' => true],
                ['key' => 'cables_packed', 'label' => 'Neutrik NL4 looms & pins packed', 'done' => true],
                ['key' => 'cases_sealed', 'label' => 'Audio flight cases sealed for bay A', 'done' => true],
            ],
            'dispatch_notes' => 'FOH Sound Engineer assigned.',
        ]);

        $res2 = RentalReservation::create([
            'vendor_id' => $vendor->id,
            'booking_reference' => 'WS-BK-8934',
            'event_name' => 'Colombo Wedding Reception',
            'client_name' => 'Amaya & Kavinda Perera',
            'venue' => 'Shangri-La Colombo Ballroom',
            'start_date' => now()->addDays(3)->toDateString(),
            'end_date' => now()->addDays(4)->toDateString(),
            'status' => 'pending',
            'notes' => '48-hour tentative hold awaiting deposit confirmation.',
        ]);

        RentalReservationItem::create([
            'rental_reservation_id' => $res2->id,
            'rental_equipment_id' => $equipmentBySku['LGT-014']->id,
            'quantity' => 10,
            'preparation_status' => 'not_started',
            'inspection_status' => 'pending',
            'checklist' => RentalReservationItem::defaultChecklist(),
        ]);

        RentalReservationItem::create([
            'rental_reservation_id' => $res2->id,
            'rental_equipment_id' => $equipmentBySku['TNT-020']->id,
            'quantity' => 6,
            'preparation_status' => 'preparing',
            'inspection_status' => 'pending',
            'checklist' => [
                ['key' => 'stock_verified', 'label' => 'Canopy panels & frame poles verified', 'done' => true],
                ['key' => 'power_tested', 'label' => 'Warm fairy-light strings tested', 'done' => true],
                ['key' => 'cables_packed', 'label' => 'Anchor weights & storm straps packed', 'done' => false],
                ['key' => 'cases_sealed', 'label' => 'Loaded onto flatbed bay C', 'done' => false],
            ],
        ]);

        $res3 = RentalReservation::create([
            'vendor_id' => $vendor->id,
            'booking_reference' => 'WS-BK-8940',
            'event_name' => 'Galle Garden Wedding',
            'client_name' => 'Hashini & Kevin De Silva',
            'venue' => 'Jetwing Lighthouse Lawn, Galle',
            'start_date' => now()->addDays(6)->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'status' => 'confirmed',
            'notes' => 'Coastal lawn setup with generator backup.',
        ]);

        RentalReservationItem::create([
            'rental_reservation_id' => $res3->id,
            'rental_equipment_id' => $equipmentBySku['FUR-088']->id,
            'quantity' => 40,
            'preparation_status' => 'ready_for_dispatch',
            'inspection_status' => 'passed',
            'checklist' => [
                ['key' => 'stock_verified', 'label' => '40 mahogany chairs inspected', 'done' => true],
                ['key' => 'power_tested', 'label' => 'Ivory cushions freshly steamed', 'done' => true],
                ['key' => 'cables_packed', 'label' => 'Protective stack covers fitted', 'done' => true],
                ['key' => 'cases_sealed', 'label' => 'Staged for Southern Expressway haul', 'done' => true],
            ],
        ]);

        RentalReservationItem::create([
            'rental_reservation_id' => $res3->id,
            'rental_equipment_id' => $equipmentBySku['STR-005']->id,
            'quantity' => 3,
            'preparation_status' => 'preparing',
            'inspection_status' => 'pending',
            'checklist' => [
                ['key' => 'stock_verified', 'label' => 'Aluminum truss chords checked', 'done' => true],
                ['key' => 'power_tested', 'label' => 'Hoist chains & shackles load-checked', 'done' => true],
                ['key' => 'cables_packed', 'label' => 'Baseplates & pins packed', 'done' => false],
                ['key' => 'cases_sealed', 'label' => 'Wrapped for transit', 'done' => false],
            ],
        ]);

        // Sample rental package
        RentalPackage::create([
            'vendor_id' => $vendor->id,
            'name' => 'Grand Poruwa Audio & Lighting Rig',
            'description' => 'Complete ceremony & reception sound array, wash lighting, and silent generator backup.',
            'package_rate' => 145000,
            'items' => [
                ['equipment_id' => $equipmentBySku['SND-001']->id, 'quantity' => 2],
                ['equipment_id' => $equipmentBySku['LGT-014']->id, 'quantity' => 8],
                ['equipment_id' => $equipmentBySku['GEN-002']->id, 'quantity' => 1],
            ],
            'is_active' => true,
        ]);

        // Delivery zones
        foreach ([
            [
                'service_area' => 'Greater Colombo',
                'base_rate' => 8000,
                'included_service' => 'Standard delivery',
                'is_active' => true,
            ],
            [
                'service_area' => 'Central Province',
                'base_rate' => 28000,
                'included_service' => 'Hill-country transport & rigging crew',
                'is_active' => true,
            ],
            [
                'service_area' => 'Southern Province',
                'base_rate' => 22000,
                'included_service' => 'Delivery and tolls',
                'is_active' => true,
            ],
        ] as $zone) {
            RentalDeliveryZone::create(array_merge($zone, ['vendor_id' => $vendor->id]));
        }

        // Delivery settings — additional charges intentionally null ("Not configured") until vendor sets them
        RentalDeliverySetting::create([
            'vendor_id' => $vendor->id,
            'fuel_surcharge' => null,
            'extra_distance_rate' => null,
            'additional_trip_fee' => null,
            'crew_charge' => null,
            'crew_requirement' => 'technical_crew_selected',
            'crew_notes' => 'Assign a certified technician for high-output line array rigs, truss installations, and silent generators.',
        ]);
    }
}
