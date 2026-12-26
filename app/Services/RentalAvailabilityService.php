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
}
