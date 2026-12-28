<?php

namespace Tests\Unit;

use App\Models\RentalDeliverySetting;
use App\Models\RentalDeliveryZone;
use App\Models\RentalEquipment;
use App\Models\RentalMaintenanceLog;
use App\Models\RentalReservation;
use App\Models\RentalReservationItem;
use App\Models\User;
use App\Models\Vendor;
use App\Services\RentalAvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RentalAvailabilityServiceTest extends TestCase
{
    use RefreshDatabase;

    private RentalAvailabilityService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(RentalAvailabilityService::class);
    }

    public function test_past_current_and_future_maintenance_periods_do_not_block_unrelated_dates_or_double_deduct(): void
    {
        $vendor = $this->makeVendor();

        // Equipment has static maintenance_quantity = 2 AND an active log for today..+3 days
        $equipment = RentalEquipment::create([
            'vendor_id' => $vendor->id,
            'name' => 'LED Stage Light',
            'sku' => 'LGT-100',
            'category' => 'lighting',
            'unit_label' => 'units',
            'total_quantity' => 10,
            'maintenance_quantity' => 2,
            'low_stock_threshold' => 2,
            'daily_rate' => 6500,
        ]);

        // Past completed maintenance (should never deduct)
        RentalMaintenanceLog::create([
            'vendor_id' => $vendor->id,
            'rental_equipment_id' => $equipment->id,
            'maintenance_type' => 'repair',
            'quantity' => 3,
            'start_date' => now()->subDays(10)->toDateString(),
            'end_date' => now()->subDays(8)->toDateString(),
            'status' => 'completed',
        ]);

        // Current maintenance (today .. +3 days)
        $activeLog = RentalMaintenanceLog::create([
            'vendor_id' => $vendor->id,
            'rental_equipment_id' => $equipment->id,
            'maintenance_type' => 'calibration',
            'quantity' => 2,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'status' => 'in_progress',
        ]);

        // 1. Current range: deducts 2 (NOT 4 — no double deduction!)
        $currentMetrics = $this->service->calculateForRange(
            $vendor->id,
            collect([$equipment]),
            now()->toDateString(),
            now()->addDays(2)->toDateString()
        );
        $this->assertSame(2, $currentMetrics[$equipment->id]['maintenance']);
        $this->assertSame(8, $currentMetrics[$equipment->id]['available']);

        // 2. Future range (+15..+17 days, after maintenance ends): 0 maintenance, full 10 available!
        $futureMetrics = $this->service->calculateForRange(
            $vendor->id,
            collect([$equipment]),
            now()->addDays(15)->toDateString(),
            now()->addDays(17)->toDateString()
        );
        $this->assertSame(0, $futureMetrics[$equipment->id]['maintenance']);
        $this->assertSame(10, $futureMetrics[$equipment->id]['available']);

        // 3. After marking active log completed & syncing maintenance_quantity = 0, today has 10 available
        $activeLog->update(['status' => 'completed', 'completed_at' => now()]);
        $equipment->update(['maintenance_quantity' => 0]);

        $afterComplete = $this->service->calculateForRange(
            $vendor->id,
            collect([$equipment]),
            now()->toDateString(),
            now()->addDays(2)->toDateString()
        );
        $this->assertSame(0, $afterComplete[$equipment->id]['maintenance']);
        $this->assertSame(10, $afterComplete[$equipment->id]['available']);
    }

    public function test_expired_tentative_holds_do_not_block_availability_while_active_holds_do(): void
    {
        $vendor = $this->makeVendor();
        $equipment = RentalEquipment::create([
            'vendor_id' => $vendor->id,
            'name' => 'Line Array Speaker',
            'sku' => 'SND-200',
            'category' => 'sound-systems',
            'unit_label' => 'sets',
            'total_quantity' => 6,
            'daily_rate' => 45000,
        ]);

        $start = now()->addDays(8)->toDateString();
        $end = now()->addDays(10)->toDateString();

        // Expired pending hold (hold_expires_at in the past -> 3 sets must NOT block)
        $expiredHold = RentalReservation::create([
            'vendor_id' => $vendor->id,
            'booking_reference' => 'WS-BK-EXP1',
            'event_name' => 'Expired Hold Event',
            'start_date' => $start,
            'end_date' => $end,
            'status' => 'pending',
            'hold_expires_at' => now()->subHour(),
        ]);
        RentalReservationItem::create([
            'rental_reservation_id' => $expiredHold->id,
            'rental_equipment_id' => $equipment->id,
            'quantity' => 3,
        ]);

        // Active pending hold (hold_expires_at in the future -> 2 sets MUST block)
        $activeHold = RentalReservation::create([
            'vendor_id' => $vendor->id,
            'booking_reference' => 'WS-BK-ACT1',
            'event_name' => 'Active Hold Event',
            'start_date' => $start,
            'end_date' => $end,
            'status' => 'pending',
            'hold_expires_at' => now()->addHours(24),
        ]);
        RentalReservationItem::create([
            'rental_reservation_id' => $activeHold->id,
            'rental_equipment_id' => $equipment->id,
            'quantity' => 2,
        ]);

        $metrics = $this->service->calculateForRange($vendor->id, collect([$equipment]), $start, $end);
        $this->assertSame(2, $metrics[$equipment->id]['pending']);
        $this->assertSame(4, $metrics[$equipment->id]['available']);
    }

    public function test_assert_maintenance_quantity_rejects_overlap_with_confirmed_reservations(): void
    {
        $vendor = $this->makeVendor();
        $equipment = RentalEquipment::create([
            'vendor_id' => $vendor->id,
            'name' => 'Silent Generator',
            'sku' => 'GEN-300',
            'category' => 'generators',
            'unit_label' => 'units',
            'total_quantity' => 5,
            'daily_rate' => 38000,
        ]);

        $start = now()->addDays(5)->toDateString();
        $end = now()->addDays(7)->toDateString();

        $res = RentalReservation::create([
            'vendor_id' => $vendor->id,
            'booking_reference' => 'WS-BK-CONF1',
            'event_name' => 'Kandy Gala',
            'start_date' => $start,
            'end_date' => $end,
            'status' => 'confirmed',
        ]);
        RentalReservationItem::create([
            'rental_reservation_id' => $res->id,
            'rental_equipment_id' => $equipment->id,
            'quantity' => 4,
        ]);

        $this->expectException(ValidationException::class);
        $this->service->assertMaintenanceQuantityValid($vendor->id, $equipment->id, 2, $start, $end);
    }

    public function test_delivery_estimate_calculates_only_configured_charges_and_flags_unconfigured(): void
    {
        $vendor = $this->makeVendor();
        $zone = RentalDeliveryZone::create([
            'vendor_id' => $vendor->id,
            'service_area' => 'Central Province',
            'base_rate' => 28000,
            'included_service' => 'Hill-country haul',
            'is_active' => true,
        ]);
        $settings = RentalDeliverySetting::create([
            'vendor_id' => $vendor->id,
            'fuel_surcharge' => 4500,
            'extra_distance_rate' => null,
            'additional_trip_fee' => 10000,
            'crew_charge' => 6000,
            'crew_requirement' => 'technical_crew_selected',
        ]);

        $estimate = $this->service->calculateDeliveryEstimate($zone, $settings, 2, 15, true);

        // 28,000 base + 10,000 (1 extra trip) + 4,500 fuel + 6,000 crew = 48,500; extra distance unconfigured
        $this->assertSame(28000.0, $estimate['base_rate']);
        $this->assertSame(10000.0, $estimate['extra_trips_cost']);
        $this->assertSame(4500.0, $estimate['fuel_surcharge']);
        $this->assertNull($estimate['extra_distance_cost']);
        $this->assertSame(6000.0, $estimate['crew_charge']);
        $this->assertSame(48500.0, $estimate['estimated_total']);
        $this->assertTrue($estimate['has_unconfigured']);
        $this->assertContains('Extra distance fee', $estimate['unconfigured_labels']);
    }

    public function test_reservation_delivery_zone_matching_and_non_duplicated_pricing_calculation(): void
    {
        $vendor = $this->makeVendor();
        $colombo = RentalDeliveryZone::create([
            'vendor_id' => $vendor->id,
            'service_area' => 'Greater Colombo Metro',
            'base_rate' => 8000,
            'included_service' => 'Same-day drop',
            'is_active' => true,
        ]);
        $central = RentalDeliveryZone::create([
            'vendor_id' => $vendor->id,
            'service_area' => 'Central Province',
            'base_rate' => 28000,
            'included_service' => 'Hill-country haul',
            'is_active' => true,
        ]);
        $southern = RentalDeliveryZone::create([
            'vendor_id' => $vendor->id,
            'service_area' => 'Southern Highway Express',
            'base_rate' => 22000,
            'included_service' => 'Coastal haul',
            'is_active' => true,
        ]);

        $zones = collect([$colombo, $central, $southern]);

        $this->assertSame($central->id, $this->service->matchDeliveryZoneForVenue('Nuwara Eliya Hill Club', $zones)?->id);
        $this->assertSame($southern->id, $this->service->matchDeliveryZoneForVenue('Galle Fort Lawn', $zones)?->id);
        $this->assertSame($colombo->id, $this->service->matchDeliveryZoneForVenue('Shangri-La Colombo', $zones)?->id);
        $this->assertNull($this->service->matchDeliveryZoneForVenue('Unknown Secret Resort', $zones));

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

        // Optional charges OFF by default -> fuel=0, distance=0, trips=0, crew=0
        $baseOnly = $this->service->calculateReservationDeliveryPricing($central, $settings, 868350, [
            'apply_fuel_surcharge' => false,
            'extra_distance_km' => 0,
            'additional_trips' => 0,
            'crew_requirement' => 'technical_crew_selected',
            'crew_quantity' => 0,
            'crew_dispatch_enabled' => false,
        ]);
        $this->assertSame(28000.0, $baseOnly['delivery_total']);
        $this->assertSame(896350.0, $baseOnly['grand_total']);
        $this->assertSame(0.0, $baseOnly['applied_fuel_surcharge']);
        $this->assertSame(0.0, $baseOnly['applied_crew_charge']);

        // Full breakdown: 28,000 base + 1,000 fuel + (10 km * 250 = 2,500) + (2 trips * 5,000 = 10,000) + 1,000 crew (ONCE) = 42,500
        $full = $this->service->calculateReservationDeliveryPricing($central, $settings, 868350, [
            'apply_fuel_surcharge' => true,
            'extra_distance_km' => 10,
            'additional_trips' => 2,
            'crew_requirement' => 'technical_crew_selected',
            'crew_quantity' => 3,
            'crew_dispatch_enabled' => true,
        ]);
        $this->assertSame(28000.0, $full['delivery_base_rate']);
        $this->assertSame(1000.0, $full['applied_fuel_surcharge']);
        $this->assertSame(2500.0, $full['applied_extra_distance_cost']);
        $this->assertSame(10000.0, $full['applied_additional_trip_cost']);
        $this->assertSame(1000.0, $full['applied_crew_charge']); // NOT multiplied by 3 or counted twice
        $this->assertSame(42500.0, $full['delivery_total']);
        $this->assertSame(910850.0, $full['grand_total']);

        // Self-pickup crew requirement disables crew charge even if toggle was sent true
        $selfPickup = $this->service->calculateReservationDeliveryPricing($central, $settings, 100000, [
            'apply_fuel_surcharge' => false,
            'crew_requirement' => 'self_pickup_none',
            'crew_quantity' => 2,
            'crew_dispatch_enabled' => true,
        ]);
        $this->assertFalse($selfPickup['crew_dispatch_enabled']);
        $this->assertSame(0, $selfPickup['crew_quantity']);
        $this->assertSame(0.0, $selfPickup['applied_crew_charge']);
        $this->assertSame(28000.0, $selfPickup['delivery_total']);
    }

    private function makeVendor(): Vendor
    {
        $user = User::factory()->create(['role' => 'vendor']);

        return Vendor::create([
            'user_id' => $user->id,
            'business_name' => 'Unit Test Rental Vendor',
            'slug' => 'unit-test-rental-'.Str::lower(Str::random(6)),
            'vendor_type' => 'rental',
            'category' => 'tent-rental',
            'location' => 'colombo',
            'description' => 'Test rental vendor',
            'starting_price' => 50000,
            'verification_status' => 'approved',
        ]);
    }
}
