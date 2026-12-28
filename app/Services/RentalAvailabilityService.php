<?php

namespace App\Services;

use App\Models\RentalDeliverySetting;
use App\Models\RentalDeliveryZone;
use App\Models\RentalEquipment;
use App\Models\RentalMaintenanceLog;
use App\Models\RentalReservationItem;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class RentalAvailabilityService
{
    /**
     * Compute accurate date-range availability for a collection of equipment items over [startDate, endDate].
     *
     * Rules:
     * - Confirmed reservations overlapping [startDate, endDate] always deduct stock.
     * - Pending tentative holds only deduct stock when not expired (hold_expires_at IS NULL or > now()).
     * - Maintenance deductions come strictly from overlapping scheduled/in_progress rental_maintenance_logs.
     *   A static equipment.maintenance_quantity fallback is ONLY applied if the date range includes today
     *   AND no overlapping maintenance log exists for that equipment — preventing stale deductions on future dates
     *   and preventing double deduction between static counts and logs.
     *
     * @param  Collection<int, RentalEquipment>  $equipmentList
     * @return array<int, array{
     *     total: int,
     *     confirmed: int,
     *     pending: int,
     *     reserved: int,
     *     maintenance: int,
     *     available: int,
     *     status: string,
     *     status_label: string
     * }>
     */
    public function calculateForRange(
        int $vendorId,
        Collection $equipmentList,
        string $startDate,
        string $endDate,
        ?int $excludeReservationId = null,
        ?int $excludeMaintenanceLogId = null
    ): array {
        $ids = $equipmentList->pluck('id')->map(fn ($id) => (int) $id)->all();

        if ($ids === []) {
            return [];
        }

        $now = now();
        $today = $now->toDateString();
        $rangeIncludesToday = $startDate <= $today && $endDate >= $today;

        // Overlapping confirmed reservations + non-expired pending tentative holds
        $resQuery = RentalReservationItem::query()
            ->selectRaw('rental_reservation_items.rental_equipment_id, rental_reservations.status, SUM(rental_reservation_items.quantity) as qty')
            ->join('rental_reservations', 'rental_reservations.id', '=', 'rental_reservation_items.rental_reservation_id')
            ->where('rental_reservations.vendor_id', $vendorId)
            ->whereIn('rental_reservation_items.rental_equipment_id', $ids)
            ->where(function ($statusQuery) use ($now): void {
                $statusQuery->where('rental_reservations.status', 'confirmed')
                    ->orWhere(function ($pendingQuery) use ($now): void {
                        $pendingQuery->where('rental_reservations.status', 'pending')
                            ->where(function ($expQuery) use ($now): void {
                                $expQuery->whereNull('rental_reservations.hold_expires_at')
                                    ->orWhere('rental_reservations.hold_expires_at', '>', $now);
                            });
                    });
            })
            ->whereDate('rental_reservations.start_date', '<=', $endDate)
            ->whereDate('rental_reservations.end_date', '>=', $startDate);

        if ($excludeReservationId !== null) {
            $resQuery->where('rental_reservations.id', '!=', $excludeReservationId);
        }

        $reservationRows = $resQuery
            ->groupBy('rental_reservation_items.rental_equipment_id', 'rental_reservations.status')
            ->get();

        $confirmedByItem = [];
        $pendingByItem = [];

        foreach ($reservationRows as $row) {
            $eqId = (int) $row->rental_equipment_id;
            $qty = (int) $row->qty;
            if ($row->status === 'confirmed') {
                $confirmedByItem[$eqId] = ($confirmedByItem[$eqId] ?? 0) + $qty;
            } elseif ($row->status === 'pending') {
                $pendingByItem[$eqId] = ($pendingByItem[$eqId] ?? 0) + $qty;
            }
        }

        // Overlapping scheduled / in_progress maintenance periods
        $maintQuery = RentalMaintenanceLog::query()
            ->selectRaw('rental_equipment_id, SUM(quantity) as qty')
            ->where('vendor_id', $vendorId)
            ->whereIn('rental_equipment_id', $ids)
            ->whereIn('status', ['scheduled', 'in_progress'])
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate);

        if ($excludeMaintenanceLogId !== null) {
            $maintQuery->where('id', '!=', $excludeMaintenanceLogId);
        }

        $maintenanceByItem = $maintQuery
            ->groupBy('rental_equipment_id')
            ->pluck('qty', 'rental_equipment_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $metrics = [];

        foreach ($equipmentList as $equipment) {
            $eqId = (int) $equipment->id;
            $total = max(0, (int) $equipment->total_quantity);
            $confirmed = $confirmedByItem[$eqId] ?? 0;
            $pending = $pendingByItem[$eqId] ?? 0;
            $reserved = $confirmed + $pending;

            $logMaintenance = $maintenanceByItem[$eqId] ?? 0;
            if ($logMaintenance > 0) {
                $maintenance = min($total, $logMaintenance);
            } elseif ($rangeIncludesToday && (int) $equipment->maintenance_quantity > 0) {
                $maintenance = min($total, (int) $equipment->maintenance_quantity);
            } else {
                $maintenance = 0;
            }

            $available = max(0, $total - $reserved - $maintenance);

            if ($available <= 0) {
                $status = 'unavailable';
                $statusLabel = 'Unavailable';
            } elseif ($available <= max(1, (int) $equipment->low_stock_threshold)) {
                $status = 'low_stock';
                $statusLabel = 'Low stock';
            } else {
                $status = 'available';
                $statusLabel = 'Available';
            }

            $metrics[$eqId] = [
                'total' => $total,
                'confirmed' => $confirmed,
                'pending' => $pending,
                'reserved' => $reserved,
                'maintenance' => $maintenance,
                'available' => $available,
                'status' => $status,
                'status_label' => $statusLabel,
            ];
        }

        return $metrics;
    }

    /**
     * Lock requested equipment rows inside an active DB transaction and verify
     * no requested quantity exceeds remaining available stock for [startDate, endDate].
     *
     * @param  array<int, int>  $requestedQuantities  Map of equipment_id => quantity
     *
     * @throws ValidationException
     */
    public function assertAllocationsAvailable(
        int $vendorId,
        array $requestedQuantities,
        string $startDate,
        string $endDate,
        ?int $excludeReservationId = null
    ): void {
        $equipmentIds = array_keys($requestedQuantities);

        $lockedEquipment = RentalEquipment::query()
            ->where('vendor_id', $vendorId)
            ->where('is_archived', false)
            ->whereIn('id', $equipmentIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $errors = [];

        foreach ($requestedQuantities as $equipmentId => $requestedQty) {
            $equipment = $lockedEquipment->get($equipmentId);
            if (! $equipment) {
                $errors['items'] = 'One or more selected equipment items do not belong to your active inventory.';
                continue;
            }

            if ($requestedQty <= 0) {
                $errors['items'] = "Requested quantity for {$equipment->name} must be at least 1.";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $metrics = $this->calculateForRange(
            $vendorId,
            $lockedEquipment->values(),
            $startDate,
            $endDate,
            $excludeReservationId
        );

        foreach ($requestedQuantities as $equipmentId => $requestedQty) {
            $equipment = $lockedEquipment->get($equipmentId);
            $avail = $metrics[$equipmentId]['available'] ?? 0;
            $maint = $metrics[$equipmentId]['maintenance'] ?? 0;

            if ($requestedQty > $avail) {
                $maintNote = $maint > 0 ? " ({$maint} in maintenance)" : '';
                $errors["items.{$equipmentId}"] = "{$equipment->name} ({$equipment->sku}): requested {$requestedQty} {$equipment->unit_label}, but only {$avail} available between {$startDate} and {$endDate}{$maintNote}.";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Lock equipment inside an active DB transaction and ensure maintenance quantity
     * does not exceed unallocated stock during [startDate, endDate].
     *
     * @throws ValidationException
     */
    public function assertMaintenanceQuantityValid(
        int $vendorId,
        int $equipmentId,
        int $requestedQty,
        string $startDate,
        string $endDate,
        ?int $excludeLogId = null
    ): RentalEquipment {
        $equipment = RentalEquipment::query()
            ->where('vendor_id', $vendorId)
            ->where('is_archived', false)
            ->where('id', $equipmentId)
            ->lockForUpdate()
            ->firstOrFail();

        if ($requestedQty > (int) $equipment->total_quantity) {
            throw ValidationException::withMessages([
                'quantity' => "Maintenance quantity ({$requestedQty}) cannot exceed total stock ({$equipment->total_quantity} {$equipment->unit_label}).",
            ]);
        }

        $metrics = $this->calculateForRange(
            $vendorId,
            collect([$equipment]),
            $startDate,
            $endDate,
            null,
            $excludeLogId
        );

        $availableForMaintenance = $metrics[$equipment->id]['available'] ?? 0;
        if ($requestedQty > $availableForMaintenance) {
            $reserved = $metrics[$equipment->id]['reserved'] ?? 0;
            $existingMaint = $metrics[$equipment->id]['maintenance'] ?? 0;
            throw ValidationException::withMessages([
                'quantity' => "Cannot schedule {$requestedQty} {$equipment->unit_label} for maintenance between {$startDate} and {$endDate}: {$reserved} reserved and {$existingMaint} already in maintenance (only {$availableForMaintenance} available).",
            ]);
        }

        return $equipment;
    }

    /**
     * Compute aggregate fleet utilization (confirmed, tentative, available) across active equipment
     * for a specific date range.
     *
     * @param  Collection<int, RentalEquipment>  $equipmentList
     * @return array{
     *     total_units: int,
     *     confirmed_units: int,
     *     tentative_units: int,
     *     maintenance_units: int,
     *     available_units: int,
     *     confirmed_pct: int,
     *     tentative_pct: int,
     *     available_pct: int
     * }
     */
    public function calculateUtilization(
        int $vendorId,
        Collection $equipmentList,
        string $startDate,
        string $endDate
    ): array {
        $metrics = $this->calculateForRange($vendorId, $equipmentList, $startDate, $endDate);

        $totalUnits = 0;
        $confirmedUnits = 0;
        $tentativeUnits = 0;
        $maintenanceUnits = 0;
        $availableUnits = 0;

        foreach ($metrics as $m) {
            $totalUnits += $m['total'];
            $confirmedUnits += $m['confirmed'];
            $tentativeUnits += $m['pending'];
            $maintenanceUnits += $m['maintenance'];
            $availableUnits += $m['available'];
        }

        $operationalTotal = max(1, $confirmedUnits + $tentativeUnits + $availableUnits);
        $confirmedPct = $totalUnits > 0 ? (int) round(($confirmedUnits / $operationalTotal) * 100) : 0;
        $tentativePct = $totalUnits > 0 ? (int) round(($tentativeUnits / $operationalTotal) * 100) : 0;
        $availablePct = $totalUnits > 0 ? max(0, 100 - $confirmedPct - $tentativePct) : 0;

        return [
            'total_units' => $totalUnits,
            'confirmed_units' => $confirmedUnits,
            'tentative_units' => $tentativeUnits,
            'maintenance_units' => $maintenanceUnits,
            'available_units' => $availableUnits,
            'confirmed_pct' => $confirmedPct,
            'tentative_pct' => $tentativePct,
            'available_pct' => $availablePct,
        ];
    }

    /**
     * Calculate a transparent server-side delivery cost estimate using only verified configured rates.
     *
     * @return array{
     *     service_area: string,
     *     trips: int,
     *     base_rate: float,
     *     extra_trips_cost: float|null,
     *     fuel_surcharge: float|null,
     *     extra_distance_cost: float|null,
     *     crew_charge: float|null,
     *     estimated_total: float,
     *     has_unconfigured: bool,
     *     unconfigured_labels: list<string>
     * }
     */
    public function calculateDeliveryEstimate(
        RentalDeliveryZone $zone,
        RentalDeliverySetting $settings,
        int $trips = 1,
        float $extraKm = 0.0,
        bool $includeCrew = true
    ): array {
        $trips = max(1, $trips);
        $extraTrips = $trips - 1;
        $extraKm = max(0.0, $extraKm);

        $baseRate = round((float) $zone->base_rate, 2);
        $total = $baseRate;
        $unconfigured = [];

        $extraTripsCost = null;
        if ($extraTrips > 0) {
            if ($settings->additional_trip_fee !== null) {
                $extraTripsCost = round($extraTrips * (float) $settings->additional_trip_fee, 2);
                $total += $extraTripsCost;
            } else {
                $unconfigured[] = 'Additional trip charge';
            }
        }

        $fuelSurcharge = null;
        if ($settings->fuel_surcharge !== null) {
            $fuelSurcharge = round((float) $settings->fuel_surcharge, 2);
            $total += $fuelSurcharge;
        } else {
            $unconfigured[] = 'Fuel surcharge';
        }

        $extraDistanceCost = null;
        if ($settings->extra_distance_rate !== null) {
            $extraDistanceCost = round($extraKm * (float) $settings->extra_distance_rate, 2);
            $total += $extraDistanceCost;
        } else {
            $unconfigured[] = 'Extra distance fee';
        }

        $crewCharge = null;
        if ($settings->crew_charge !== null) {
            if ($includeCrew) {
                $crewCharge = round((float) $settings->crew_charge, 2);
                $total += $crewCharge;
            } else {
                $crewCharge = 0.0;
            }
        } else {
            $unconfigured[] = 'Crew charge';
        }

        return [
            'service_area' => $zone->service_area,
            'trips' => $trips,
            'base_rate' => $baseRate,
            'extra_trips_cost' => $extraTripsCost,
            'fuel_surcharge' => $fuelSurcharge,
            'extra_distance_cost' => $extraDistanceCost,
            'crew_charge' => $crewCharge,
            'estimated_total' => round($total, 2),
            'has_unconfigured' => $unconfigured !== [],
            'unconfigured_labels' => $unconfigured,
        ];
    }

    /**
     * Normalize a delivery service area name by trimming and collapsing repeated whitespace.
     */
    public function normalizeServiceAreaName(string $name): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $name));
    }

    /**
     * Find an existing delivery zone for this vendor using case-insensitive, whitespace-normalized matching.
     */
    public function findMatchingDeliveryZone(int $vendorId, string $serviceArea, ?int $ignoreZoneId = null): ?RentalDeliveryZone
    {
        $normalized = mb_strtolower($this->normalizeServiceAreaName($serviceArea));
        if ($normalized === '') {
            return null;
        }

        return RentalDeliveryZone::query()
            ->where('vendor_id', $vendorId)
            ->when($ignoreZoneId !== null, fn ($q) => $q->where('id', '!=', $ignoreZoneId))
            ->get()
            ->first(fn (RentalDeliveryZone $zone): bool => mb_strtolower($this->normalizeServiceAreaName($zone->service_area)) === $normalized);
    }

    /**
     * Resolve an existing active delivery zone or create a new active zone for the vendor
     * without duplicating existing locations (case-insensitive, whitespace-normalized)
     * and while handling inactive zones explicitly.
     *
     * @return array{zone: RentalDeliveryZone, created: bool, reused_existing: bool}
     *
     * @throws ValidationException
     */
    public function resolveOrCreateReservationDeliveryZone(
        int $vendorId,
        mixed $zoneSelection,
        ?string $newServiceArea = null,
        ?float $newBaseRate = null,
        ?string $newIncludedService = null,
        ?int $currentlyBookedZoneId = null
    ): array {
        if ((string) $zoneSelection === '__new__') {
            $normalizedArea = $this->normalizeServiceAreaName((string) $newServiceArea);
            $included = trim((string) $newIncludedService);

            if ($normalizedArea === '') {
                throw ValidationException::withMessages([
                    'new_zone_service_area' => 'Please enter a service area name for the new delivery location.',
                ]);
            }
            if ($newBaseRate === null || $newBaseRate < 0) {
                throw ValidationException::withMessages([
                    'new_zone_base_rate' => 'Please enter a valid basic delivery rate in LKR (0 or higher).',
                ]);
            }
            if ($included === '') {
                throw ValidationException::withMessages([
                    'new_zone_included_service' => 'Please specify the included service for the new delivery location.',
                ]);
            }

            $existing = $this->findMatchingDeliveryZone($vendorId, $normalizedArea);
            if ($existing) {
                if (! $existing->is_active) {
                    throw ValidationException::withMessages([
                        'new_zone_service_area' => "Delivery zone \"{$existing->service_area}\" already exists for your account but is currently inactive. Reactivate it in the Delivery Rates tab or choose another delivery zone.",
                    ]);
                }

                // Reuse the existing active zone without overwriting its standard catalog rate
                return [
                    'zone' => $existing,
                    'created' => false,
                    'reused_existing' => true,
                ];
            }

            $created = RentalDeliveryZone::create([
                'vendor_id' => $vendorId,
                'service_area' => $normalizedArea,
                'base_rate' => round($newBaseRate, 2),
                'included_service' => $included,
                'is_active' => true,
            ]);

            return [
                'zone' => $created,
                'created' => true,
                'reused_existing' => false,
            ];
        }

        $zoneId = (int) $zoneSelection;
        $zone = $zoneId > 0
            ? RentalDeliveryZone::query()->where('vendor_id', $vendorId)->find($zoneId)
            : null;

        if (! $zone) {
            throw ValidationException::withMessages([
                'rental_delivery_zone_id' => 'Selected delivery zone must be an active zone belonging to your vendor account.',
            ]);
        }

        if (! $zone->is_active && $currentlyBookedZoneId !== (int) $zone->id) {
            throw ValidationException::withMessages([
                'rental_delivery_zone_id' => "Delivery zone \"{$zone->service_area}\" is currently inactive. Reactivate it in the Delivery Rates tab or select an active zone.",
            ]);
        }

        return [
            'zone' => $zone,
            'created' => false,
            'reused_existing' => false,
        ];
    }

    /**
     * Attempt to reliably match an event venue string to one of the vendor's active delivery zones.
     * Returns null when no confident match exists rather than guessing an arbitrary zone.
     *
     * @param  Collection<int, RentalDeliveryZone>  $activeZones
     */
    public function matchDeliveryZoneForVenue(?string $venue, Collection $activeZones): ?RentalDeliveryZone
    {
        $needle = mb_strtolower(trim((string) $venue));
        if ($needle === '' || $activeZones->isEmpty()) {
            return null;
        }

        // 1. Direct service area name match (exact substring or significant tokens)
        foreach ($activeZones as $zone) {
            $area = mb_strtolower(trim($zone->service_area));
            if ($area !== '' && str_contains($needle, $area)) {
                return $zone;
            }
        }

        // 2. Sri Lankan regional & city synonym map -> zone service area keywords
        $regionMap = [
            'colombo' => ['colombo', 'mount lavinia', 'dehiwala', 'nugegoda', 'maharagama', 'nawala', 'rajagiriya', 'battaramulla', 'kotte', 'negombo', 'gampaha', 'ja-ela', 'wattala', 'panadura', 'moratuwa', 'kalutara', 'wadduwa', 'western', 'shangri-la', 'cinnamon grand', 'galle face hotel', 'kingsbury', 'hilton colombo', 'taj samudra'],
            'central' => ['central', 'kandy', 'nuwara eliya', 'hill club', 'hill country', 'hill circuit', 'hatton', 'peradeniya', 'matale', 'dambulla', 'kandalama', 'sigiriya', 'ella', 'bandarawela', 'haputale', 'gampola'],
            'southern' => ['southern', 'galle', 'galle fort', 'bentota', 'beruwala', 'ahungalla', 'hikkaduwa', 'unawatuna', 'weligama', 'mirissa', 'matara', 'tangalle', 'hambantota', 'yala', 'amangalla'],
            'north_west' => ['kurunegala', 'puttalam', 'chilaw', 'wayamba', 'north western'],
            'sabaragamuwa' => ['ratnapura', 'kegalle', 'sabaragamuwa'],
            'eastern' => ['trincomalee', 'batticaloa', 'pasikudah', 'arugam', 'eastern'],
            'northern' => ['jaffna', 'vavuniya', 'mannar', 'kilinochchi', 'northern'],
            'north_central' => ['anuradhapura', 'polonnaruwa', 'north central'],
        ];

        $matchedRegions = [];
        foreach ($regionMap as $region => $keywords) {
            foreach ($keywords as $kw) {
                if (str_contains($needle, $kw)) {
                    $matchedRegions[] = $region;
                    break;
                }
            }
        }

        if ($matchedRegions !== []) {
            foreach ($activeZones as $zone) {
                $zoneHaystack = mb_strtolower($zone->service_area.' '.($zone->included_service ?? '').' '.($zone->notes ?? ''));
                foreach ($matchedRegions as $region) {
                    foreach ($regionMap[$region] as $kw) {
                        if (str_contains($zoneHaystack, $kw)) {
                            return $zone;
                        }
                    }
                }
            }
        }

        // 3. Fallback token overlap on non-generic words (>= 4 chars) in zone service_area
        $ignoreWords = ['greater', 'metro', 'province', 'district', 'circuit', 'express', 'highway', 'zone', 'area', 'region', 'island', 'wide', 'delivery'];
        foreach ($activeZones as $zone) {
            $tokens = preg_split('/[\s\-\/(),]+/', mb_strtolower($zone->service_area)) ?: [];
            foreach ($tokens as $tok) {
                if (mb_strlen($tok) >= 4 && ! in_array($tok, $ignoreWords, true) && str_contains($needle, $tok)) {
                    return $zone;
                }
            }
        }

        return null;
    }

    /**
     * Authoritatively calculate reservation-specific delivery charges & grand total on the server,
     * reusing the vendor's configured delivery settings without duplicating crew or optional charges.
     *
     * @param  array{
     *     apply_fuel_surcharge?: bool,
     *     extra_distance_km?: float|int,
     *     additional_trips?: int,
     *     crew_requirement?: string,
     *     crew_quantity?: int,
     *     crew_dispatch_enabled?: bool,
     *     base_rate_override?: float|null,
     *     fuel_rate_override?: float|null,
     *     distance_rate_override?: float|null,
     *     trip_rate_override?: float|null,
     *     crew_rate_override?: float|null
     * }  $input
     * @return array{
     *     delivery_zone_name: string|null,
     *     delivery_base_rate: float|null,
     *     apply_fuel_surcharge: bool,
     *     fuel_surcharge_rate: float|null,
     *     applied_fuel_surcharge: float,
     *     extra_distance_km: float,
     *     extra_distance_rate: float|null,
     *     applied_extra_distance_cost: float,
     *     additional_trips: int,
     *     additional_trip_rate: float|null,
     *     applied_additional_trip_cost: float,
     *     crew_requirement: string,
     *     crew_quantity: int,
     *     crew_dispatch_enabled: bool,
     *     crew_charge_rate: float|null,
     *     applied_crew_charge: float,
     *     delivery_total: float,
     *     equipment_total: float,
     *     grand_total: float,
     *     unconfigured_warnings: list<string>
     * }
     */
    public function calculateReservationDeliveryPricing(
        ?RentalDeliveryZone $zone,
        RentalDeliverySetting $settings,
        float $equipmentTotal,
        array $input = []
    ): array {
        $equipmentTotal = round(max(0.0, $equipmentTotal), 2);
        $warnings = [];

        $baseRate = array_key_exists('base_rate_override', $input) && $input['base_rate_override'] !== null
            ? round(max(0.0, (float) $input['base_rate_override']), 2)
            : ($zone ? round(max(0.0, (float) $zone->base_rate), 2) : null);

        if ($baseRate === null) {
            $warnings[] = 'No delivery zone selected. Select a configured delivery zone to apply a base delivery rate.';
        }

        $fuelRate = array_key_exists('fuel_rate_override', $input)
            ? ($input['fuel_rate_override'] !== null ? round(max(0.0, (float) $input['fuel_rate_override']), 2) : null)
            : ($settings->fuel_surcharge !== null ? round(max(0.0, (float) $settings->fuel_surcharge), 2) : null);

        $distanceRate = array_key_exists('distance_rate_override', $input)
            ? ($input['distance_rate_override'] !== null ? round(max(0.0, (float) $input['distance_rate_override']), 2) : null)
            : ($settings->extra_distance_rate !== null ? round(max(0.0, (float) $settings->extra_distance_rate), 2) : null);

        $tripRate = array_key_exists('trip_rate_override', $input)
            ? ($input['trip_rate_override'] !== null ? round(max(0.0, (float) $input['trip_rate_override']), 2) : null)
            : ($settings->additional_trip_fee !== null ? round(max(0.0, (float) $settings->additional_trip_fee), 2) : null);

        $crewRate = array_key_exists('crew_rate_override', $input)
            ? ($input['crew_rate_override'] !== null ? round(max(0.0, (float) $input['crew_rate_override']), 2) : null)
            : ($settings->crew_charge !== null ? round(max(0.0, (float) $settings->crew_charge), 2) : null);

        $applyFuel = (bool) ($input['apply_fuel_surcharge'] ?? false);
        $extraKm = round(max(0.0, (float) ($input['extra_distance_km'] ?? 0)), 2);
        $extraTrips = max(0, (int) ($input['additional_trips'] ?? 0));

        $crewRequirement = (string) ($input['crew_requirement'] ?? ($settings->crew_requirement ?: 'technical_crew_selected'));
        if (! array_key_exists($crewRequirement, RentalDeliverySetting::CREW_REQUIREMENTS)) {
            $crewRequirement = 'technical_crew_selected';
        }
        $crewDispatchEnabled = (bool) ($input['crew_dispatch_enabled'] ?? false);
        $crewQuantity = $crewDispatchEnabled && $crewRequirement !== 'self_pickup_none'
            ? max(0, (int) ($input['crew_quantity'] ?? ($settings->min_crew_quantity ?? 1)))
            : 0;

        // Apply optional charges ONLY when enabled/positive and rate is configured
        $appliedFuel = 0.0;
        if ($applyFuel) {
            if ($fuelRate !== null) {
                $appliedFuel = $fuelRate;
            } else {
                $warnings[] = 'Fuel surcharge default rate is not configured in Delivery Rates.';
            }
        }

        $appliedDistance = 0.0;
        if ($extraKm > 0) {
            if ($distanceRate !== null) {
                $appliedDistance = round($extraKm * $distanceRate, 2);
            } else {
                $warnings[] = 'Extra distance per-km rate is not configured in Delivery Rates.';
            }
        }

        $appliedTrips = 0.0;
        if ($extraTrips > 0) {
            if ($tripRate !== null) {
                $appliedTrips = round($extraTrips * $tripRate, 2);
            } else {
                $warnings[] = 'Additional trip fee is not configured in Delivery Rates.';
            }
        }

        // Apply crew setup/breakdown charge ONCE when crew dispatch is enabled & requirement needs crew
        $appliedCrew = 0.0;
        if ($crewDispatchEnabled && $crewRequirement !== 'self_pickup_none') {
            if ($crewRate !== null) {
                $appliedCrew = $crewRate;
            } else {
                $warnings[] = 'Crew setup & breakdown charge is not configured in Delivery Rates.';
            }
        }

        $deliveryTotal = round(($baseRate ?? 0.0) + $appliedFuel + $appliedDistance + $appliedTrips + $appliedCrew, 2);
        $grandTotal = round($equipmentTotal + $deliveryTotal, 2);

        return [
            'delivery_zone_name' => $zone?->service_area,
            'delivery_base_rate' => $baseRate,
            'apply_fuel_surcharge' => $applyFuel,
            'fuel_surcharge_rate' => $fuelRate,
            'applied_fuel_surcharge' => $appliedFuel,
            'extra_distance_km' => $extraKm,
            'extra_distance_rate' => $distanceRate,
            'applied_extra_distance_cost' => $appliedDistance,
            'additional_trips' => $extraTrips,
            'additional_trip_rate' => $tripRate,
            'applied_additional_trip_cost' => $appliedTrips,
            'crew_requirement' => $crewRequirement,
            'crew_quantity' => $crewQuantity,
            'crew_dispatch_enabled' => $crewDispatchEnabled && $crewRequirement !== 'self_pickup_none',
            'crew_charge_rate' => $crewRate,
            'applied_crew_charge' => $appliedCrew,
            'delivery_total' => $deliveryTotal,
            'equipment_total' => $equipmentTotal,
            'grand_total' => $grandTotal,
            'unconfigured_warnings' => $warnings,
        ];
    }
}
