<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureAuthorizedRentalVendor;
use App\Models\RentalCategory;
use App\Models\RentalDeliverySetting;
use App\Models\RentalDeliveryZone;
use App\Models\RentalEquipment;
use App\Models\RentalMaintenanceLog;
use App\Models\RentalPackage;
use App\Models\RentalPackageItem;
use App\Models\RentalReservation;
use App\Models\RentalReservationItem;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Models\VendorUnavailableDate;
use App\Services\RentalAvailabilityService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VendorRentalInventoryController extends Controller
{
    public const AUTHORIZED_VENDOR_EMAIL = EnsureAuthorizedRentalVendor::AUTHORIZED_VENDOR_EMAIL;

    public function __construct(
        private readonly RentalAvailabilityService $availability
    ) {}

    /**
     * Check whether a user is the authorized rental vendor account.
     */
    public static function isAuthorizedUser(?User $user): bool
    {
        return EnsureAuthorizedRentalVendor::isAuthorized($user);
    }

    /**
     * Render the Equipment & Rental Inventory module (Inventory, Reservations, and Delivery Rates tabs).
     */
    public function index(Request $request): View
    {
        $vendor = $this->resolveVendor($request);
        $user = $request->user();

        $tab = (string) $request->query('tab', 'inventory');
        if (! in_array($tab, ['inventory', 'reservations', 'delivery'], true)) {
            $tab = 'inventory';
        }

        // Shared date-range parameters (defaults to a 7-day window starting today)
        $startDate = $this->parseDate($request->query('start_date')) ?? now()->toDateString();
        $endDate = $this->parseDate($request->query('end_date')) ?? Carbon::parse($startDate)->addDays(6)->toDateString();
        if ($endDate < $startDate) {
            $endDate = $startDate;
        }

        // Vendor inquiry counts & linkable inquiries for booking integration
        $ownedVendorIds = Vendor::query()->where('user_id', $user->id)->pluck('id');
        $inquiryStats = [
            'total' => $ownedVendorIds->isEmpty() ? 0 : VendorInquiry::query()->whereIn('vendor_id', $ownedVendorIds)->count(),
            'new' => $ownedVendorIds->isEmpty() ? 0 : VendorInquiry::query()->whereIn('vendor_id', $ownedVendorIds)->where('status', 'new')->count(),
            'confirmed' => $ownedVendorIds->isEmpty() ? 0 : VendorInquiry::query()->whereIn('vendor_id', $ownedVendorIds)->where('status', 'confirmed')->count(),
            'declined' => $ownedVendorIds->isEmpty() ? 0 : VendorInquiry::query()->whereIn('vendor_id', $ownedVendorIds)->where('status', 'declined')->count(),
        ];

        $vendorInquiries = VendorInquiry::query()
            ->where('vendor_id', $vendor->id)
            ->whereIn('status', ['new', 'confirmed'])
            ->latest()
            ->limit(25)
            ->get(['id', 'reference_code', 'couple_name', 'wedding_date', 'event_venue', 'status']);

        // Merged category catalog (default WeddingSphere categories + vendor custom DB categories)
        $customCategories = $vendor->rentalCategories()->orderBy('name')->get();
        $equipmentCategories = $this->mergedCategoryOptions($customCategories);

        // Active equipment for KPIs, dropdowns & availability calculations
        $allEquipment = $vendor->rentalEquipment()
            ->with('categoryRecord')
            ->active()
            ->orderBy('name')
            ->get();

        $archivedCount = $vendor->rentalEquipment()->where('is_archived', true)->count();

        $allMetrics = $this->availability->calculateForRange(
            $vendor->id,
            $allEquipment,
            $startDate,
            $endDate
        );

        // ============================================================
        // TAB 1: INVENTORY DATA (REAL DB STATS, FILTERING, ARCHIVED VIEW, SORTING, PAGINATION)
        // ============================================================
        $inventoryKpis = [
            'total_units' => 0,
            'on_rent_units' => 0,
            'maintenance_units' => 0,
            'available_units' => 0,
            'total_types' => $allEquipment->count(),
            'archived_types' => $archivedCount,
            'attention_types' => 0,
            'low_stock_types' => 0,
            'unavailable_types' => 0,
        ];

        foreach ($allMetrics as $metric) {
            $inventoryKpis['total_units'] += $metric['total'];
            $inventoryKpis['on_rent_units'] += $metric['reserved'];
            $inventoryKpis['maintenance_units'] += $metric['maintenance'];
            $inventoryKpis['available_units'] += $metric['available'];
            if ($metric['status'] === 'low_stock') {
                $inventoryKpis['low_stock_types']++;
                $inventoryKpis['attention_types']++;
            } elseif ($metric['status'] === 'unavailable') {
                $inventoryKpis['unavailable_types']++;
                $inventoryKpis['attention_types']++;
            }
        }

        $invSearch = trim((string) $request->query('q', ''));
        $invCategory = (string) $request->query('category', 'all');
        $invStatus = $this->normalizeInventoryStatus((string) $request->query('status', 'all'));
        $invSort = (string) $request->query('sort', 'name_asc');
        $invView = (string) $request->query('view', 'list');
        $showArchived = $request->boolean('show_archived');
        if (! in_array($invView, ['list', 'grid'], true)) {
            $invView = 'list';
        }

        $sourceEquipment = $showArchived
            ? $vendor->rentalEquipment()->with('categoryRecord')->where('is_archived', true)->orderBy('name')->get()
            : $allEquipment;

        $displayMetrics = $showArchived
            ? $this->availability->calculateForRange($vendor->id, $sourceEquipment, $startDate, $endDate)
            : $allMetrics;

        $filteredEquipment = $this->applyInventoryFilters(
            $sourceEquipment,
            $displayMetrics,
            $invSearch,
            $invCategory,
            $invStatus,
            $showArchived
        );

        $sortedEquipment = match ($invSort) {
            'name_desc' => $filteredEquipment->sortByDesc(fn (RentalEquipment $e) => mb_strtolower($e->name)),
            'sku_asc' => $filteredEquipment->sortBy(fn (RentalEquipment $e) => mb_strtolower($e->sku)),
            'total_desc' => $filteredEquipment->sortByDesc('total_quantity'),
            'reserved_desc' => $filteredEquipment->sortByDesc(fn (RentalEquipment $e) => $displayMetrics[$e->id]['reserved'] ?? 0),
            'available_desc' => $filteredEquipment->sortByDesc(fn (RentalEquipment $e) => $displayMetrics[$e->id]['available'] ?? 0),
            'available_asc' => $filteredEquipment->sortBy(fn (RentalEquipment $e) => $displayMetrics[$e->id]['available'] ?? 0),
            'rate_asc' => $filteredEquipment->sortBy('daily_rate'),
            'rate_desc' => $filteredEquipment->sortByDesc('daily_rate'),
            default => $filteredEquipment->sortBy(fn (RentalEquipment $e) => mb_strtolower($e->name)),
        };

        $perPage = 6;
        $page = max(1, (int) $request->query('page', 1));
        $sortedValues = $sortedEquipment->values();
        $equipmentPaginator = new LengthAwarePaginator(
            $sortedValues->forPage($page, $perPage)->values(),
            $sortedValues->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $maintenanceLogs = $vendor->rentalMaintenanceLogs()
            ->with('equipment:id,name,sku,unit_label')
            ->whereIn('status', ['scheduled', 'in_progress'])
            ->orderBy('start_date')
            ->limit(15)
            ->get();

        $rentalPackages = $vendor->rentalPackages()
            ->with('packageItems.equipment')
            ->latest()
            ->get();

        // ============================================================
        // TAB 2: RESERVATIONS & EQUIPMENT PREPARATION DATA
        // ============================================================
        $resSearch = trim((string) $request->query('res_q', ''));
        $resStatus = (string) $request->query('res_status', 'all');
        $resView = (string) $request->query('res_view', 'list');
        if (! in_array($resView, ['list', 'calendar'], true)) {
            $resView = 'list';
        }
        $resStartDate = $this->parseDate($request->query('res_start')) ?? null;
        $resEndDate = $this->parseDate($request->query('res_end')) ?? null;

        $allReservations = $vendor->rentalReservations()
            ->with(['items.equipment', 'inquiry:id,reference_code,couple_name', 'deliveryZone'])
            ->orderBy('start_date')
            ->get();

        $expiredHoldsCount = $allReservations->filter(fn (RentalReservation $r) => $r->isExpiredHold())->count();

        $reservationKpis = [
            'confirmed' => $allReservations->where('status', 'confirmed')->count(),
            'pending' => $allReservations->filter(fn (RentalReservation $r) => $r->status === 'pending' && ! $r->isExpiredHold())->count(),
            'expired_holds' => $expiredHoldsCount,
            'cancelled' => $allReservations->where('status', 'cancelled')->count(),
            'needs_preparation' => $allReservations
                ->filter(fn (RentalReservation $r) => $r->status === 'confirmed' || ($r->status === 'pending' && ! $r->isExpiredHold()))
                ->flatMap(fn (RentalReservation $r) => $r->items)
                ->filter(fn (RentalReservationItem $item) => $item->needsPreparation())
                ->count(),
        ];

        $filteredReservations = $allReservations->filter(function (RentalReservation $res) use ($resSearch, $resStatus, $resStartDate, $resEndDate): bool {
            if ($resStatus === 'expired') {
                if (! $res->isExpiredHold()) {
                    return false;
                }
            } elseif ($resStatus !== '' && $resStatus !== 'all' && $res->status !== $resStatus) {
                return false;
            }

            if ($resStartDate && $res->end_date && $res->end_date->toDateString() < $resStartDate) {
                return false;
            }

            if ($resEndDate && $res->start_date && $res->start_date->toDateString() > $resEndDate) {
                return false;
            }

            if ($resSearch !== '') {
                $needle = mb_strtolower($resSearch);
                $equipNames = $res->items->map(fn ($i) => $i->equipment?->name.' '.$i->equipment?->sku)->implode(' ');
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $res->event_name,
                    $res->booking_reference,
                    $res->client_name,
                    $res->venue,
                    $equipNames,
                ])));
                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        })->values();

        $selectedReservationId = (int) $request->query('reservation', 0);
        $selectedReservation = $selectedReservationId > 0
            ? $filteredReservations->firstWhere('id', $selectedReservationId)
            : null;
        if (! $selectedReservation) {
            $selectedReservation = $filteredReservations->first();
        }

        $selectedReservationMetrics = [];
        $selectedReservationWarnings = [];
        $selectedUtilization = [
            'total_units' => $inventoryKpis['total_units'],
            'confirmed_units' => 0,
            'tentative_units' => 0,
            'maintenance_units' => $inventoryKpis['maintenance_units'],
            'available_units' => $inventoryKpis['available_units'],
            'confirmed_pct' => 0,
            'tentative_pct' => 0,
            'available_pct' => $inventoryKpis['total_units'] > 0 ? 100 : 0,
        ];

        if ($selectedReservation && $selectedReservation->start_date && $selectedReservation->end_date) {
            $selStart = $selectedReservation->start_date->toDateString();
            $selEnd = $selectedReservation->end_date->toDateString();

            $selectedReservationMetrics = $this->availability->calculateForRange(
                $vendor->id,
                $allEquipment,
                $selStart,
                $selEnd
            );

            $selectedUtilization = $this->availability->calculateUtilization(
                $vendor->id,
                $allEquipment,
                $selStart,
                $selEnd
            );

            foreach ($selectedReservation->items as $item) {
                $eq = $item->equipment;
                if (! $eq) {
                    continue;
                }
                $m = $selectedReservationMetrics[$eq->id] ?? null;
                $remaining = $m['available'] ?? 0;

                if ($remaining <= 0) {
                    $selectedReservationWarnings[] = "{$eq->name}: no stock remaining between {$selectedReservation->start_date->format('d M')} and {$selectedReservation->end_date->format('d M Y')}.";
                } elseif ($remaining <= max(1, (int) $eq->low_stock_threshold)) {
                    $selectedReservationWarnings[] = "{$eq->name}: only {$remaining} {$eq->unit_label} remaining during these dates.";
                }
            }
        }

        $prepScope = (string) $request->query('prep_scope', 'selected');
        if (! in_array($prepScope, ['selected', 'all'], true)) {
            $prepScope = 'selected';
        }

        $sortPrepItems = function (Collection $items): Collection {
            return $items->sortBy(function (RentalReservationItem $item): array {
                $priority = match ($item->preparation_status) {
                    'not_started' => 0,
                    'preparing' => 1,
                    'qa_completed' => 2,
                    'ready_for_dispatch' => 3,
                    'dispatched' => 4,
                    default => 5,
                };

                return [$priority, $item->reservation?->start_date?->timestamp ?? PHP_INT_MAX, $item->id];
            })->values();
        };

        $allActivePreparationItems = $sortPrepItems(
            $allReservations
                ->filter(fn (RentalReservation $r) => $r->status === 'confirmed' || ($r->status === 'pending' && ! $r->isExpiredHold()))
                ->flatMap(function (RentalReservation $res) {
                    return $res->items->map(function (RentalReservationItem $item) use ($res) {
                        $item->setRelation('reservation', $res);

                        return $item;
                    });
                })
        );

        $selectedReservationPreparationItems = ($selectedReservation
            && ($selectedReservation->status === 'confirmed' || ($selectedReservation->status === 'pending' && ! $selectedReservation->isExpiredHold())))
            ? $sortPrepItems(
                $selectedReservation->items->map(function (RentalReservationItem $item) use ($selectedReservation) {
                    $item->setRelation('reservation', $selectedReservation);

                    return $item;
                })
            )
            : collect();

        $preparationItems = $prepScope === 'all'
            ? $allActivePreparationItems
            : $selectedReservationPreparationItems;

        $calendarMonthParam = $this->parseDate($request->query('cal_month') ? $request->query('cal_month').'-01' : null);
        $calendarMonth = $calendarMonthParam
            ? Carbon::parse($calendarMonthParam)->startOfMonth()
            : ($selectedReservation?->start_date?->copy()->startOfMonth() ?? now()->startOfMonth());

        // ============================================================
        // TAB 3: DELIVERY RATES & LOGISTICS DATA
        // ============================================================
        $zoneSearch = trim((string) $request->query('zone_q', ''));
        $zoneStatus = (string) $request->query('zone_status', 'all');
        $zoneSort = (string) $request->query('zone_sort', 'area_asc');

        $allDeliveryZones = $vendor->rentalDeliveryZones()->orderBy('service_area')->get();

        $deliveryZones = $allDeliveryZones->filter(function (RentalDeliveryZone $zone) use ($zoneSearch, $zoneStatus): bool {
            if ($zoneStatus === 'active' && ! $zone->is_active) {
                return false;
            }
            if ($zoneStatus === 'inactive' && $zone->is_active) {
                return false;
            }
            if ($zoneSearch !== '') {
                $needle = mb_strtolower($zoneSearch);
                $haystack = mb_strtolower($zone->service_area.' '.$zone->included_service.' '.($zone->notes ?? ''));
                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        });

        $deliveryZones = match ($zoneSort) {
            'area_desc' => $deliveryZones->sortByDesc(fn (RentalDeliveryZone $z) => mb_strtolower($z->service_area)),
            'rate_asc' => $deliveryZones->sortBy('base_rate'),
            'rate_desc' => $deliveryZones->sortByDesc('base_rate'),
            default => $deliveryZones->sortBy(fn (RentalDeliveryZone $z) => mb_strtolower($z->service_area)),
        };

        $deliverySettings = RentalDeliverySetting::query()
            ->firstOrCreate(
                ['vendor_id' => $vendor->id],
                ['crew_requirement' => 'technical_crew_selected', 'min_crew_quantity' => 1, 'crew_active' => true]
            );

        $activeDeliveryZones = $allDeliveryZones->where('is_active', true)->values();

        // Build selected reservation delivery summary & edit defaults (preserving historical snapshot when saved)
        $selectedReservationDelivery = null;
        if ($selectedReservation) {
            $equipmentTotal = $selectedReservation->totalValue();
            $suggestedZone = $this->availability->matchDeliveryZoneForVenue($selectedReservation->venue, $activeDeliveryZones);

            if ($selectedReservation->delivery_configured) {
                $deliveryTotal = $selectedReservation->deliveryTotalValue();
                $grandTotal = round($equipmentTotal + $deliveryTotal, 2);

                $selectedReservationDelivery = [
                    'is_configured' => true,
                    'zone_id' => $selectedReservation->rental_delivery_zone_id,
                    'zone_name' => $selectedReservation->delivery_zone_name ?: ($selectedReservation->deliveryZone?->service_area ?? 'Custom delivery zone'),
                    'suggested_zone_id' => $suggestedZone?->id,
                    'suggested_zone_name' => $suggestedZone?->service_area,
                    'base_rate' => $selectedReservation->delivery_base_rate !== null ? (float) $selectedReservation->delivery_base_rate : 0.0,
                    'apply_fuel_surcharge' => (bool) $selectedReservation->apply_fuel_surcharge,
                    'fuel_surcharge_rate' => $selectedReservation->fuel_surcharge_rate !== null ? (float) $selectedReservation->fuel_surcharge_rate : null,
                    'applied_fuel_surcharge' => (float) $selectedReservation->applied_fuel_surcharge,
                    'extra_distance_km' => (float) $selectedReservation->extra_distance_km,
                    'extra_distance_rate' => $selectedReservation->extra_distance_rate !== null ? (float) $selectedReservation->extra_distance_rate : null,
                    'applied_extra_distance_cost' => (float) $selectedReservation->applied_extra_distance_cost,
                    'additional_trips' => (int) $selectedReservation->additional_trips,
                    'additional_trip_rate' => $selectedReservation->additional_trip_rate !== null ? (float) $selectedReservation->additional_trip_rate : null,
                    'applied_additional_trip_cost' => (float) $selectedReservation->applied_additional_trip_cost,
                    'crew_requirement' => $selectedReservation->crew_requirement ?: ($deliverySettings->crew_requirement ?: 'technical_crew_selected'),
                    'crew_requirement_label' => $selectedReservation->crewRequirementLabel(),
                    'crew_quantity' => (int) $selectedReservation->crew_quantity,
                    'crew_dispatch_enabled' => (bool) $selectedReservation->crew_dispatch_enabled,
                    'crew_charge_rate' => $selectedReservation->crew_charge_rate !== null ? (float) $selectedReservation->crew_charge_rate : null,
                    'applied_crew_charge' => (float) $selectedReservation->applied_crew_charge,
                    'crew_notes' => $selectedReservation->crew_notes ?? '',
                    'equipment_total' => $equipmentTotal,
                    'delivery_total' => $deliveryTotal,
                    'grand_total' => $grandTotal,
                    'saved_at' => $selectedReservation->delivery_saved_at,
                ];
            } else {
                $defaultCrewReq = $deliverySettings->crew_requirement ?: 'technical_crew_selected';
                $defaultCrewEnabled = (bool) ($deliverySettings->crew_active ?? true) && $defaultCrewReq !== 'self_pickup_none';

                $selectedReservationDelivery = [
                    'is_configured' => false,
                    'zone_id' => $suggestedZone?->id,
                    'zone_name' => $suggestedZone?->service_area,
                    'suggested_zone_id' => $suggestedZone?->id,
                    'suggested_zone_name' => $suggestedZone?->service_area,
                    'base_rate' => $suggestedZone ? (float) $suggestedZone->base_rate : null,
                    'apply_fuel_surcharge' => false,
                    'fuel_surcharge_rate' => $deliverySettings->fuel_surcharge !== null ? (float) $deliverySettings->fuel_surcharge : null,
                    'applied_fuel_surcharge' => 0.0,
                    'extra_distance_km' => 0.0,
                    'extra_distance_rate' => $deliverySettings->extra_distance_rate !== null ? (float) $deliverySettings->extra_distance_rate : null,
                    'applied_extra_distance_cost' => 0.0,
                    'additional_trips' => 0,
                    'additional_trip_rate' => $deliverySettings->additional_trip_fee !== null ? (float) $deliverySettings->additional_trip_fee : null,
                    'applied_additional_trip_cost' => 0.0,
                    'crew_requirement' => $defaultCrewReq,
                    'crew_requirement_label' => RentalDeliverySetting::CREW_REQUIREMENTS[$defaultCrewReq] ?? 'Technical crew',
                    'crew_quantity' => $defaultCrewEnabled ? max(1, (int) ($deliverySettings->min_crew_quantity ?? 1)) : 0,
                    'crew_dispatch_enabled' => $defaultCrewEnabled,
                    'crew_charge_rate' => $deliverySettings->crew_charge !== null ? (float) $deliverySettings->crew_charge : null,
                    'applied_crew_charge' => 0.0,
                    'crew_notes' => $deliverySettings->crew_notes ?? '',
                    'equipment_total' => $equipmentTotal,
                    'delivery_total' => 0.0,
                    'grand_total' => $equipmentTotal,
                    'saved_at' => null,
                ];
            }
        }

        $vendorType = $vendor->vendor_type ?: 'rental';

        return view('vendor.rental', [
            'user' => $user,
            'vendor' => $vendor,
            'classification' => Vendor::CLASSIFICATIONS[$vendorType] ?? Vendor::CLASSIFICATIONS['rental'],
            'inquiryStats' => $inquiryStats,
            'vendorInquiries' => $vendorInquiries,
            'activeTab' => $tab,
            'startDate' => $startDate,
            'endDate' => $endDate,

            // Inventory tab
            'inventoryKpis' => $inventoryKpis,
            'equipmentCategories' => $equipmentCategories,
            'customCategories' => $customCategories,
            'allEquipment' => $allEquipment,
            'equipmentPaginator' => $equipmentPaginator,
            'equipmentMetrics' => $displayMetrics,
            'invFilters' => [
                'q' => $invSearch,
                'category' => $invCategory,
                'status' => $invStatus,
                'sort' => $invSort,
                'view' => $invView,
                'show_archived' => $showArchived,
            ],
            'maintenanceLogs' => $maintenanceLogs,
            'maintenanceTypes' => RentalMaintenanceLog::TYPES,
            'rentalPackages' => $rentalPackages,

            // Reservations & Preparation tab
            'reservationKpis' => $reservationKpis,
            'reservations' => $filteredReservations,
            'selectedReservation' => $selectedReservation,
            'selectedReservationMetrics' => $selectedReservationMetrics,
            'selectedReservationWarnings' => $selectedReservationWarnings,
            'selectedReservationDelivery' => $selectedReservationDelivery,
            'selectedUtilization' => $selectedUtilization,
            'preparationItems' => $preparationItems,
            'prepScope' => $prepScope,
            'selectedPreparationCount' => $selectedReservationPreparationItems->count(),
            'allPreparationCount' => $allActivePreparationItems->count(),
            'preparationStatuses' => RentalReservationItem::PREPARATION_STATUSES,
            'inspectionStatuses' => RentalReservationItem::INSPECTION_STATUSES,
            'resFilters' => [
                'q' => $resSearch,
                'status' => $resStatus,
                'view' => $resView,
                'start' => $resStartDate,
                'end' => $resEndDate,
            ],
            'calendarMonth' => $calendarMonth,

            // Delivery Rates tab
            'allDeliveryZones' => $allDeliveryZones,
            'activeDeliveryZones' => $activeDeliveryZones,
            'deliveryZones' => $deliveryZones->values(),
            'deliverySettings' => $deliverySettings,
            'crewRequirements' => RentalDeliverySetting::CREW_REQUIREMENTS,
            'zoneFilters' => [
                'q' => $zoneSearch,
                'status' => $zoneStatus,
                'sort' => $zoneSort,
            ],
        ]);
    }

    /**
     * Create a custom vendor-scoped equipment category.
     */
    public function storeCategory(Request $request): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $slug = Str::slug($validated['name']);
        if ($slug === '') {
            $slug = 'cat-'.Str::lower(Str::random(6));
        }

        if ($vendor->rentalCategories()->where('slug', $slug)->exists()) {
            return back()->withErrors(['name' => 'A category with this name already exists.'])->withInput();
        }

        $vendor->rentalCategories()->create([
            'name' => trim($validated['name']),
            'slug' => $slug,
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'icon' => 'package',
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('vendor.rental', ['tab' => 'inventory'])
            ->with('status', "Added equipment category \"{$validated['name']}\".");
    }

    /**
     * Update a vendor-owned equipment category.
     */
    public function updateCategory(Request $request, RentalCategory $category): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $category->vendor_id === (int) $vendor->id, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category->update([
            'name' => trim($validated['name']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('vendor.rental', ['tab' => 'inventory'])
            ->with('status', "Updated category \"{$category->name}\".");
    }

    /**
     * Delete a vendor-owned custom equipment category (nullifying FK on equipment safely).
     */
    public function destroyCategory(Request $request, RentalCategory $category): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $category->vendor_id === (int) $vendor->id, 403);

        $name = $category->name;
        $category->delete();

        return redirect()
            ->route('vendor.rental', ['tab' => 'inventory'])
            ->with('status', "Removed category \"{$name}\".");
    }

    /**
     * Store a new equipment item for the authorized rental vendor.
     */
    public function storeEquipment(Request $request): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        $validCategories = array_keys($this->mergedCategoryOptions($vendor->rentalCategories()->get()));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'sku' => [
                'required',
                'string',
                'max:60',
                Rule::unique('rental_equipment', 'sku')->where(fn ($q) => $q->where('vendor_id', $vendor->id)),
            ],
            'category' => ['required', 'string', Rule::in($validCategories)],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'unit_label' => ['required', 'string', 'max:32'],
            'total_quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'maintenance_quantity' => ['nullable', 'integer', 'min:0', 'lte:total_quantity'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'daily_rate' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'power_spec' => ['nullable', 'string', 'max:120'],
            'technical_specs' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $ext = strtolower($request->file('image')->getClientOriginalExtension() ?: 'jpg');
            $safeName = 'eq-'.$vendor->id.'-'.Str::uuid().'.'.$ext;
            $imagePath = $request->file('image')->storeAs('rental-equipment', $safeName, 'public');
        }

        $categoryRecord = $vendor->rentalCategories()->where('slug', $validated['category'])->first();

        RentalEquipment::create([
            'vendor_id' => $vendor->id,
            'rental_category_id' => $categoryRecord?->id,
            'name' => trim($validated['name']),
            'sku' => strtoupper(trim($validated['sku'])),
            'category' => $validated['category'],
            'brand' => isset($validated['brand']) ? trim($validated['brand']) : null,
            'model' => isset($validated['model']) ? trim($validated['model']) : null,
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'unit_label' => trim($validated['unit_label']),
            'total_quantity' => (int) $validated['total_quantity'],
            'maintenance_quantity' => (int) ($validated['maintenance_quantity'] ?? 0),
            'low_stock_threshold' => (int) ($validated['low_stock_threshold'] ?? 2),
            'daily_rate' => (float) $validated['daily_rate'],
            'power_spec' => isset($validated['power_spec']) ? trim($validated['power_spec']) : null,
            'technical_specs' => isset($validated['technical_specs']) ? trim($validated['technical_specs']) : null,
            'image_path' => $imagePath,
            'is_archived' => false,
        ]);

        return redirect()
            ->route('vendor.rental', ['tab' => 'inventory'])
            ->with('status', "Added equipment \"{$validated['name']}\" to your rental inventory.");
    }

    /**
     * Update an existing vendor-owned equipment item.
     */
    public function updateEquipment(Request $request, RentalEquipment $equipment): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $equipment->vendor_id === (int) $vendor->id, 403);

        $validCategories = array_keys($this->mergedCategoryOptions($vendor->rentalCategories()->get()));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'sku' => [
                'required',
                'string',
                'max:60',
                Rule::unique('rental_equipment', 'sku')
                    ->where(fn ($q) => $q->where('vendor_id', $vendor->id))
                    ->ignore($equipment->id),
            ],
            'category' => ['required', 'string', Rule::in($validCategories)],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'unit_label' => ['required', 'string', 'max:32'],
            'total_quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'maintenance_quantity' => ['nullable', 'integer', 'min:0', 'lte:total_quantity'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'daily_rate' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'power_spec' => ['nullable', 'string', 'max:120'],
            'technical_specs' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($request->hasFile('image')) {
            if ($equipment->image_path && ! str_starts_with($equipment->image_path, 'images/')) {
                Storage::disk('public')->delete($equipment->image_path);
            }
            $ext = strtolower($request->file('image')->getClientOriginalExtension() ?: 'jpg');
            $safeName = 'eq-'.$vendor->id.'-'.Str::uuid().'.'.$ext;
            $equipment->image_path = $request->file('image')->storeAs('rental-equipment', $safeName, 'public');
        }

        $categoryRecord = $vendor->rentalCategories()->where('slug', $validated['category'])->first();

        $equipment->fill([
            'rental_category_id' => $categoryRecord?->id,
            'name' => trim($validated['name']),
            'sku' => strtoupper(trim($validated['sku'])),
            'category' => $validated['category'],
            'brand' => isset($validated['brand']) ? trim($validated['brand']) : null,
            'model' => isset($validated['model']) ? trim($validated['model']) : null,
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'unit_label' => trim($validated['unit_label']),
            'total_quantity' => (int) $validated['total_quantity'],
            'maintenance_quantity' => (int) ($validated['maintenance_quantity'] ?? 0),
            'low_stock_threshold' => (int) ($validated['low_stock_threshold'] ?? 2),
            'daily_rate' => (float) $validated['daily_rate'],
            'power_spec' => isset($validated['power_spec']) ? trim($validated['power_spec']) : null,
            'technical_specs' => isset($validated['technical_specs']) ? trim($validated['technical_specs']) : null,
        ]);
        $equipment->save();

        return redirect()
            ->route('vendor.rental', ['tab' => 'inventory'])
            ->with('status', "Updated equipment \"{$equipment->name}\".");
    }

    /**
     * Restore a previously archived equipment item back to active inventory.
     */
    public function restoreEquipment(Request $request, RentalEquipment $equipment): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $equipment->vendor_id === (int) $vendor->id, 403);

        $equipment->is_archived = false;
        $equipment->archived_at = null;
        $equipment->save();

        return redirect()
            ->route('vendor.rental', ['tab' => 'inventory'])
            ->with('status', "Restored \"{$equipment->name}\" to active inventory.");
    }

    /**
     * Archive or permanently delete a vendor-owned equipment item safely.
     * Never deletes equipment that has any historical or active reservation record.
     */
    public function destroyEquipment(Request $request, RentalEquipment $equipment): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $equipment->vendor_id === (int) $vendor->id, 403);

        $hasAnyReservations = RentalReservationItem::query()
            ->where('rental_equipment_id', $equipment->id)
            ->exists();

        $mode = (string) $request->input('mode', 'archive');
        $name = $equipment->name;

        if ($mode === 'delete' && ! $hasAnyReservations) {
            if ($equipment->image_path && ! str_starts_with($equipment->image_path, 'images/')) {
                Storage::disk('public')->delete($equipment->image_path);
            }
            $equipment->delete();

            return redirect()
                ->route('vendor.rental', ['tab' => 'inventory'])
                ->with('status', "Removed \"{$name}\" from equipment inventory.");
        }

        $equipment->is_archived = true;
        $equipment->archived_at = now();
        $equipment->save();

        $msg = $hasAnyReservations
            ? "Archived \"{$name}\" (preserved historical reservation records)."
            : "Archived \"{$name}\" from active inventory.";

        return redirect()
            ->route('vendor.rental', ['tab' => 'inventory'])
            ->with('status', $msg);
    }

    /**
     * Return a monthly per-day reservation & maintenance calendar for a single vendor-owned equipment item.
     */
    public function equipmentCalendar(Request $request, RentalEquipment $equipment): JsonResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $equipment->vendor_id === (int) $vendor->id, 403);

        $rawMonth = trim((string) $request->query('month', ''));
        try {
            $calendarMonth = preg_match('/^\d{4}-\d{2}$/', $rawMonth)
                ? Carbon::createFromFormat('Y-m-d', $rawMonth.'-01')->startOfMonth()
                : now()->startOfMonth();
        } catch (\Throwable) {
            $calendarMonth = now()->startOfMonth();
        }

        $monthStart = $calendarMonth->copy()->startOfMonth()->toDateString();
        $monthEnd = $calendarMonth->copy()->endOfMonth()->toDateString();
        $now = now();
        $today = $now->toDateString();

        // Active confirmed reservations & non-expired pending holds overlapping this month for this equipment
        $reservationItems = RentalReservationItem::query()
            ->with(['reservation:id,vendor_id,booking_reference,event_name,client_name,venue,start_date,end_date,status,hold_expires_at'])
            ->where('rental_equipment_id', $equipment->id)
            ->whereHas('reservation', function ($q) use ($vendor, $monthStart, $monthEnd, $now): void {
                $q->where('vendor_id', $vendor->id)
                    ->whereDate('start_date', '<=', $monthEnd)
                    ->whereDate('end_date', '>=', $monthStart)
                    ->where(function ($statusQuery) use ($now): void {
                        $statusQuery->where('status', 'confirmed')
                            ->orWhere(function ($pendingQuery) use ($now): void {
                                $pendingQuery->where('status', 'pending')
                                    ->where(function ($expQuery) use ($now): void {
                                        $expQuery->whereNull('hold_expires_at')
                                            ->orWhere('hold_expires_at', '>', $now);
                                    });
                            });
                    });
            })
            ->get();

        // Active scheduled / in-progress maintenance logs overlapping this month for this equipment
        $maintenanceLogs = RentalMaintenanceLog::query()
            ->where('vendor_id', $vendor->id)
            ->where('rental_equipment_id', $equipment->id)
            ->whereIn('status', ['scheduled', 'in_progress'])
            ->whereDate('start_date', '<=', $monthEnd)
            ->whereDate('end_date', '>=', $monthStart)
            ->orderBy('start_date')
            ->get();

        $totalQty = max(0, (int) $equipment->total_quantity);
        $daysInMonth = $calendarMonth->daysInMonth;
        $days = [];

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $dateObj = $calendarMonth->copy()->day($day);
            $dateStr = $dateObj->toDateString();

            $confirmedQty = 0;
            $pendingQty = 0;
            $logMaintQty = 0;
            $events = [];

            foreach ($reservationItems as $item) {
                $res = $item->reservation;
                if (! $res || ! $res->start_date || ! $res->end_date) {
                    continue;
                }
                if ($res->start_date->toDateString() <= $dateStr && $res->end_date->toDateString() >= $dateStr) {
                    $qty = (int) $item->quantity;
                    if ($res->status === 'confirmed') {
                        $confirmedQty += $qty;
                    } else {
                        $pendingQty += $qty;
                    }
                    $events[] = [
                        'type' => $res->status === 'confirmed' ? 'confirmed' : 'pending',
                        'title' => $res->event_name,
                        'subtitle' => $res->client_name ?: ($res->venue ?: $res->booking_reference),
                        'booking_reference' => $res->booking_reference,
                        'venue' => $res->venue,
                        'quantity' => $qty,
                        'status_label' => $res->status === 'confirmed' ? 'Confirmed' : 'Pending Hold',
                        'date_range' => $res->start_date->equalTo($res->end_date)
                            ? $res->start_date->format('d M Y')
                            : $res->start_date->format('d M').' – '.$res->end_date->format('d M Y'),
                        'url' => route('vendor.rental', ['tab' => 'reservations', 'reservation' => $res->id]),
                    ];
                }
            }

            foreach ($maintenanceLogs as $log) {
                if (! $log->start_date || ! $log->end_date) {
                    continue;
                }
                if ($log->start_date->toDateString() <= $dateStr && $log->end_date->toDateString() >= $dateStr) {
                    $qty = (int) $log->quantity;
                    $logMaintQty += $qty;
                    $events[] = [
                        'type' => 'maintenance',
                        'title' => $log->typeLabel(),
                        'subtitle' => $log->notes ?: 'Scheduled equipment maintenance',
                        'booking_reference' => null,
                        'venue' => null,
                        'quantity' => $qty,
                        'status_label' => $log->status === 'in_progress' ? 'In Maintenance' : 'Scheduled Maint.',
                        'date_range' => $log->start_date->equalTo($log->end_date)
                            ? $log->start_date->format('d M Y')
                            : $log->start_date->format('d M').' – '.$log->end_date->format('d M Y'),
                        'url' => null,
                    ];
                }
            }

            if ($logMaintQty > 0) {
                $maintQty = min($totalQty, $logMaintQty);
            } elseif ($dateStr === $today && (int) $equipment->maintenance_quantity > 0) {
                $maintQty = min($totalQty, (int) $equipment->maintenance_quantity);
                $events[] = [
                    'type' => 'maintenance',
                    'title' => 'Depot Maintenance',
                    'subtitle' => 'Marked under maintenance in inventory',
                    'booking_reference' => null,
                    'venue' => null,
                    'quantity' => $maintQty,
                    'status_label' => 'Maintenance',
                    'date_range' => $dateObj->format('d M Y'),
                    'url' => null,
                ];
            } else {
                $maintQty = 0;
            }

            $reservedQty = $confirmedQty + $pendingQty;
            $availableQty = max(0, $totalQty - $reservedQty - $maintQty);

            if ($availableQty <= 0 && ($reservedQty > 0 || $maintQty > 0 || $totalQty === 0)) {
                $state = 'blocked';
            } elseif ($maintQty > 0 && $confirmedQty === 0 && $pendingQty === 0) {
                $state = 'maintenance';
            } elseif ($confirmedQty > 0) {
                $state = 'confirmed';
            } elseif ($pendingQty > 0) {
                $state = 'pending';
            } elseif ($maintQty > 0) {
                $state = 'maintenance';
            } else {
                $state = 'open';
            }

            $days[] = [
                'day' => $day,
                'date' => $dateStr,
                'formatted_date' => $dateObj->format('l, d F Y'),
                'is_today' => $dateStr === $today,
                'is_past' => $dateStr < $today,
                'total' => $totalQty,
                'confirmed' => $confirmedQty,
                'pending' => $pendingQty,
                'reserved' => $reservedQty,
                'maintenance' => $maintQty,
                'available' => $availableQty,
                'state' => $state,
                'events' => $events,
            ];
        }

        return response()->json([
            'equipment' => [
                'id' => $equipment->id,
                'name' => $equipment->name,
                'sku' => $equipment->sku,
                'total_quantity' => $totalQty,
                'unit_label' => $equipment->unit_label,
            ],
            'month' => $calendarMonth->format('Y-m'),
            'month_label' => $calendarMonth->format('F Y'),
            'prev_month' => $calendarMonth->copy()->subMonth()->format('Y-m'),
            'next_month' => $calendarMonth->copy()->addMonth()->format('Y-m'),
            'today_month' => now()->format('Y-m'),
            'today' => $today,
            'start_offset' => $calendarMonth->dayOfWeekIso - 1,
            'days_in_month' => $daysInMonth,
            'days' => $days,
        ]);
    }

    /**
     * Export the vendor's filtered equipment inventory with date-range availability as CSV.
     */
    public function exportInventory(Request $request): StreamedResponse
    {
        $vendor = $this->resolveVendor($request);

        $startDate = $this->parseDate($request->query('start_date')) ?? now()->toDateString();
        $endDate = $this->parseDate($request->query('end_date')) ?? Carbon::parse($startDate)->addDays(6)->toDateString();
        if ($endDate < $startDate) {
            $endDate = $startDate;
        }

        $search = trim((string) $request->query('q', ''));
        $category = (string) $request->query('category', 'all');
        $status = $this->normalizeInventoryStatus((string) $request->query('status', 'all'));
        $showArchived = $request->boolean('show_archived');

        $equipmentList = $vendor->rentalEquipment()
            ->with('categoryRecord')
            ->where('is_archived', $showArchived)
            ->orderBy('name')
            ->get();

        $metrics = $this->availability->calculateForRange($vendor->id, $equipmentList, $startDate, $endDate);
        $filtered = $this->applyInventoryFilters($equipmentList, $metrics, $search, $category, $status, $showArchived);

        $filename = sprintf('weddingsphere-equipment-inventory-%s-to-%s.csv', $startDate, $endDate);

        return response()->streamDownload(function () use ($filtered, $metrics, $startDate, $endDate): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'SKU',
                'Equipment Name',
                'Category',
                'Brand',
                'Model',
                'Unit',
                'Total Stock',
                'Reserved ('.$startDate.' to '.$endDate.')',
                'Maintenance',
                'Available',
                'Daily Rate (LKR)',
                'Availability Status',
            ]);

            foreach ($filtered as $eq) {
                $m = $metrics[$eq->id] ?? [
                    'total' => $eq->total_quantity,
                    'reserved' => 0,
                    'maintenance' => 0,
                    'available' => $eq->total_quantity,
                    'status_label' => 'Available',
                ];
                fputcsv($out, [
                    $eq->sku,
                    $eq->name,
                    $eq->category_label,
                    $eq->brand ?? '',
                    $eq->model ?? '',
                    $eq->unit_label,
                    $m['total'],
                    $m['reserved'],
                    $m['maintenance'],
                    $m['available'],
                    number_format((float) $eq->daily_rate, 2, '.', ''),
                    $eq->is_archived ? 'Archived' : $m['status_label'],
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Record a dated maintenance period with atomic validation against stock and overlapping reservations.
     */
    public function storeMaintenance(Request $request): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);

        $validated = $request->validate([
            'rental_equipment_id' => ['required', 'integer'],
            'maintenance_type' => ['nullable', 'string', Rule::in(array_keys(RentalMaintenanceLog::TYPES))],
            'quantity' => ['required', 'integer', 'min:1'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'string', Rule::in(array_keys(RentalMaintenanceLog::STATUSES))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $equipment = DB::transaction(function () use ($vendor, $validated): RentalEquipment {
            $eq = $this->availability->assertMaintenanceQuantityValid(
                $vendor->id,
                (int) $validated['rental_equipment_id'],
                (int) $validated['quantity'],
                $validated['start_date'],
                $validated['end_date']
            );

            RentalMaintenanceLog::create([
                'vendor_id' => $vendor->id,
                'rental_equipment_id' => $eq->id,
                'maintenance_type' => $validated['maintenance_type'] ?? 'routine_service',
                'quantity' => (int) $validated['quantity'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'status' => $validated['status'],
                'notes' => isset($validated['notes']) ? trim($validated['notes']) : null,
                'completed_at' => $validated['status'] === 'completed' ? now() : null,
            ]);

            $this->syncCurrentMaintenanceQuantity($eq);

            return $eq;
        });

        return redirect()
            ->route('vendor.rental', ['tab' => 'inventory'])
            ->with('status', "Recorded maintenance for {$equipment->name} ({$validated['quantity']} {$equipment->unit_label}).");
    }

    /**
     * Update maintenance status (e.g. mark completed) and release units cleanly.
     */
    public function updateMaintenance(Request $request, RentalMaintenanceLog $log): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $log->vendor_id === (int) $vendor->id, 403);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(RentalMaintenanceLog::STATUSES))],
        ]);

        DB::transaction(function () use ($log, $validated): void {
            $log->status = $validated['status'];
            $log->completed_at = $validated['status'] === 'completed' ? now() : null;
            $log->save();

            if ($log->equipment) {
                $this->syncCurrentMaintenanceQuantity($log->equipment);
            }
        });

        return redirect()
            ->route('vendor.rental', ['tab' => 'inventory'])
            ->with('status', 'Maintenance log status updated.');
    }

    /**
     * Create a reusable rental package bundle with normalized rental_package_items rows.
     */
    public function storePackage(Request $request): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'package_rate' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.equipment_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $bundleItems = $this->normalizeOwnedPackageItems($vendor, $validated['items']);
        if ($bundleItems === null) {
            return back()->withErrors(['items' => 'Selected equipment must belong to your active inventory.'])->withInput();
        }

        DB::transaction(function () use ($vendor, $validated, $bundleItems): void {
            $package = RentalPackage::create([
                'vendor_id' => $vendor->id,
                'name' => trim($validated['name']),
                'description' => isset($validated['description']) ? trim($validated['description']) : null,
                'package_rate' => (float) $validated['package_rate'],
                'items' => $bundleItems,
                'is_active' => true,
            ]);

            foreach ($bundleItems as $entry) {
                RentalPackageItem::create([
                    'rental_package_id' => $package->id,
                    'rental_equipment_id' => $entry['equipment_id'],
                    'quantity' => $entry['quantity'],
                ]);
            }
        });

        return redirect()
            ->route('vendor.rental', ['tab' => 'inventory'])
            ->with('status', "Created rental package \"{$validated['name']}\".");
    }

    /**
     * Edit an existing vendor-owned rental package bundle.
     */
    public function updatePackage(Request $request, RentalPackage $package): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $package->vendor_id === (int) $vendor->id, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'package_rate' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.equipment_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $bundleItems = $this->normalizeOwnedPackageItems($vendor, $validated['items']);
        if ($bundleItems === null) {
            return back()->withErrors(['items' => 'Selected equipment must belong to your active inventory.'])->withInput();
        }

        DB::transaction(function () use ($package, $validated, $bundleItems): void {
            $package->update([
                'name' => trim($validated['name']),
                'description' => isset($validated['description']) ? trim($validated['description']) : null,
                'package_rate' => (float) $validated['package_rate'],
                'items' => $bundleItems,
            ]);

            $package->packageItems()->delete();
            foreach ($bundleItems as $entry) {
                RentalPackageItem::create([
                    'rental_package_id' => $package->id,
                    'rental_equipment_id' => $entry['equipment_id'],
                    'quantity' => $entry['quantity'],
                ]);
            }
        });

        return redirect()
            ->route('vendor.rental', ['tab' => 'inventory'])
            ->with('status', "Updated rental package \"{$package->name}\".");
    }

    /**
     * Delete a vendor-owned rental package.
     */
    public function destroyPackage(Request $request, RentalPackage $package): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $package->vendor_id === (int) $vendor->id, 403);

        $name = $package->name;
        $package->delete();

        return redirect()
            ->route('vendor.rental', ['tab' => 'inventory'])
            ->with('status', "Deleted rental package \"{$name}\".");
    }

    /**
     * Create a new equipment reservation with atomic overlap & maintenance validation,
     * booked rate snapshots, optional inquiry linking, and optional tentative hold expiration.
     */
    public function storeReservation(Request $request): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);

        $validated = $request->validate([
            'event_name' => ['required', 'string', 'max:160'],
            'client_name' => ['nullable', 'string', 'max:140'],
            'venue' => ['nullable', 'string', 'max:180'],
            'vendor_inquiry_id' => ['nullable', 'integer'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'string', Rule::in(['confirmed', 'pending'])],
            'hold_expires_at' => ['nullable', 'date'],
            'sync_calendar' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'rental_delivery_zone_id' => ['nullable', 'regex:/^(__new__|[1-9][0-9]*)$/'],
            'new_zone_service_area' => ['required_if:rental_delivery_zone_id,__new__', 'nullable', 'string', 'max:140'],
            'new_zone_base_rate' => ['required_if:rental_delivery_zone_id,__new__', 'nullable', 'numeric', 'min:0', 'max:100000000'],
            'new_zone_included_service' => ['required_if:rental_delivery_zone_id,__new__', 'nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.equipment_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ], [
            'items.required' => 'Please select at least one equipment item to reserve.',
        ]);

        $inquiry = $this->resolveOwnedInquiry($vendor, $validated['vendor_inquiry_id'] ?? null);
        $requestedMap = $this->collapseRequestedItems($validated['items']);

        if ($requestedMap === []) {
            return back()->withErrors(['items' => 'Please request at least 1 unit of equipment.'])->withInput();
        }

        $zoneResult = null;
        $reservation = DB::transaction(function () use ($vendor, $validated, $requestedMap, $inquiry, $request, &$zoneResult): RentalReservation {
            $this->availability->assertAllocationsAvailable(
                $vendor->id,
                $requestedMap,
                $validated['start_date'],
                $validated['end_date']
            );

            $equipmentById = RentalEquipment::query()
                ->where('vendor_id', $vendor->id)
                ->whereIn('id', array_keys($requestedMap))
                ->get()
                ->keyBy('id');

            $zoneSelection = trim((string) ($validated['rental_delivery_zone_id'] ?? ''));
            if ($zoneSelection !== '') {
                $zoneResult = $this->availability->resolveOrCreateReservationDeliveryZone(
                    $vendor->id,
                    $zoneSelection,
                    $validated['new_zone_service_area'] ?? null,
                    isset($validated['new_zone_base_rate']) ? (float) $validated['new_zone_base_rate'] : null,
                    $validated['new_zone_included_service'] ?? null
                );
            }

            $holdExpiresAt = $validated['status'] === 'pending' && ! empty($validated['hold_expires_at'])
                ? Carbon::parse($validated['hold_expires_at'])
                : null;

            $res = RentalReservation::create([
                'vendor_id' => $vendor->id,
                'vendor_inquiry_id' => $inquiry?->id,
                'user_id' => $inquiry?->user_id,
                'booking_reference' => 'WS-BK-TMP-'.uniqid(),
                'event_name' => trim($validated['event_name']),
                'client_name' => isset($validated['client_name']) ? trim($validated['client_name']) : ($inquiry?->couple_name),
                'venue' => isset($validated['venue']) ? trim($validated['venue']) : ($inquiry?->event_venue),
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'status' => $validated['status'],
                'hold_expires_at' => $holdExpiresAt,
                'notes' => isset($validated['notes']) ? trim($validated['notes']) : null,
            ]);

            $res->booking_reference = sprintf('WS-BK-%04d', 8900 + $res->id);
            $res->save();

            $days = $res->durationDays();
            $equipmentTotal = 0.0;

            foreach ($requestedMap as $equipmentId => $qty) {
                $unitRate = (float) ($equipmentById->get($equipmentId)?->daily_rate ?? 0);
                $lineTotal = round($unitRate * $qty * $days, 2);
                $equipmentTotal += $lineTotal;
                RentalReservationItem::create([
                    'rental_reservation_id' => $res->id,
                    'rental_equipment_id' => $equipmentId,
                    'quantity' => $qty,
                    'unit_rate' => $unitRate,
                    'line_total' => $lineTotal,
                    'preparation_status' => 'not_started',
                    'inspection_status' => 'pending',
                    'checklist' => RentalReservationItem::defaultChecklist(),
                ]);
            }

            if ($zoneResult !== null) {
                /** @var RentalDeliveryZone $zone */
                $zone = $zoneResult['zone'];
                $settings = RentalDeliverySetting::query()->firstOrCreate(
                    ['vendor_id' => $vendor->id],
                    ['crew_requirement' => 'technical_crew_selected', 'min_crew_quantity' => 1, 'crew_active' => true]
                );

                $baseRateOverride = $zoneResult['reused_existing'] && isset($validated['new_zone_base_rate'])
                    ? (float) $validated['new_zone_base_rate']
                    : null;

                $calc = $this->availability->calculateReservationDeliveryPricing(
                    $zone,
                    $settings,
                    $equipmentTotal,
                    [
                        'base_rate_override' => $baseRateOverride,
                        'apply_fuel_surcharge' => false,
                        'extra_distance_km' => 0,
                        'additional_trips' => 0,
                        'crew_requirement' => $settings->crew_requirement ?: 'technical_crew_selected',
                        'crew_quantity' => 0,
                        'crew_dispatch_enabled' => false,
                    ]
                );

                $res->update([
                    'rental_delivery_zone_id' => $zone->id,
                    'delivery_zone_name' => $zone->service_area,
                    'delivery_configured' => true,
                    'delivery_base_rate' => $calc['delivery_base_rate'],
                    'apply_fuel_surcharge' => false,
                    'fuel_surcharge_rate' => $calc['fuel_surcharge_rate'],
                    'applied_fuel_surcharge' => 0,
                    'extra_distance_km' => 0,
                    'extra_distance_rate' => $calc['extra_distance_rate'],
                    'applied_extra_distance_cost' => 0,
                    'additional_trips' => 0,
                    'additional_trip_rate' => $calc['additional_trip_rate'],
                    'applied_additional_trip_cost' => 0,
                    'crew_requirement' => $calc['crew_requirement'],
                    'crew_quantity' => 0,
                    'crew_dispatch_enabled' => false,
                    'crew_charge_rate' => $calc['crew_charge_rate'],
                    'applied_crew_charge' => 0,
                    'delivery_total' => $calc['delivery_total'],
                    'grand_total' => $calc['grand_total'],
                    'delivery_saved_at' => now(),
                ]);
            }

            if ($res->status === 'confirmed' && $request->boolean('sync_calendar')) {
                $this->syncVendorCalendarBlock($res, true);
            }

            return $res;
        });

        $statusMessage = "Reservation {$reservation->booking_reference} created for \"{$reservation->event_name}\".";
        if ($zoneResult !== null && $zoneResult['created']) {
            $statusMessage .= " Added new delivery zone \"{$zoneResult['zone']->service_area}\" to Delivery Rates.";
        } elseif ($zoneResult !== null && $zoneResult['reused_existing']) {
            $statusMessage .= " Reused existing active delivery zone \"{$zoneResult['zone']->service_area}\".";
        }

        return redirect()
            ->route('vendor.rental', ['tab' => 'reservations', 'reservation' => $reservation->id])
            ->with('status', $statusMessage);
    }

    /**
     * Edit an existing reservation (dates, venue, status, hold expiration, and equipment allocations),
     * excluding its previous allocation from availability checks inside an atomic transaction.
     */
    public function updateReservation(Request $request, RentalReservation $reservation): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $reservation->vendor_id === (int) $vendor->id, 403);

        $validated = $request->validate([
            'event_name' => ['required', 'string', 'max:160'],
            'client_name' => ['nullable', 'string', 'max:140'],
            'venue' => ['nullable', 'string', 'max:180'],
            'vendor_inquiry_id' => ['nullable', 'integer'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'string', Rule::in(['confirmed', 'pending', 'cancelled'])],
            'hold_expires_at' => ['nullable', 'date'],
            'sync_calendar' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.equipment_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $inquiry = $this->resolveOwnedInquiry($vendor, $validated['vendor_inquiry_id'] ?? null);
        $requestedMap = $this->collapseRequestedItems($validated['items']);

        if ($requestedMap === []) {
            return back()->withErrors(['items' => 'Please request at least 1 unit of equipment.'])->withInput();
        }

        DB::transaction(function () use ($vendor, $reservation, $validated, $requestedMap, $inquiry, $request): void {
            // Re-validate stock when confirmed or pending (excluding this reservation's own prior allocation)
            if (in_array($validated['status'], ['confirmed', 'pending'], true)) {
                $this->availability->assertAllocationsAvailable(
                    $vendor->id,
                    $requestedMap,
                    $validated['start_date'],
                    $validated['end_date'],
                    $reservation->id
                );
            }

            $existingItems = $reservation->items()->get()->keyBy('rental_equipment_id');
            $equipmentById = RentalEquipment::query()
                ->where('vendor_id', $vendor->id)
                ->whereIn('id', array_keys($requestedMap))
                ->get()
                ->keyBy('id');

            // Clear old calendar block if dates or status changed
            $this->syncVendorCalendarBlock($reservation, false);

            $holdExpiresAt = $validated['status'] === 'pending' && ! empty($validated['hold_expires_at'])
                ? Carbon::parse($validated['hold_expires_at'])
                : null;

            $reservation->update([
                'vendor_inquiry_id' => $inquiry?->id,
                'user_id' => $inquiry?->user_id ?? $reservation->user_id,
                'event_name' => trim($validated['event_name']),
                'client_name' => isset($validated['client_name']) ? trim($validated['client_name']) : null,
                'venue' => isset($validated['venue']) ? trim($validated['venue']) : null,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'status' => $validated['status'],
                'hold_expires_at' => $holdExpiresAt,
                'notes' => isset($validated['notes']) ? trim($validated['notes']) : null,
            ]);

            $days = $reservation->durationDays();

            // Remove dropped equipment items
            $reservation->items()
                ->whereNotIn('rental_equipment_id', array_keys($requestedMap))
                ->delete();

            // Upsert allocated equipment items while preserving existing preparation progress
            foreach ($requestedMap as $equipmentId => $qty) {
                $existing = $existingItems->get($equipmentId);
                $unitRate = $existing && (float) $existing->unit_rate > 0
                    ? (float) $existing->unit_rate
                    : (float) ($equipmentById->get($equipmentId)?->daily_rate ?? 0);

                if ($existing) {
                    $existing->update([
                        'quantity' => $qty,
                        'unit_rate' => $unitRate,
                        'line_total' => round($unitRate * $qty * $days, 2),
                    ]);
                } else {
                    RentalReservationItem::create([
                        'rental_reservation_id' => $reservation->id,
                        'rental_equipment_id' => $equipmentId,
                        'quantity' => $qty,
                        'unit_rate' => $unitRate,
                        'line_total' => round($unitRate * $qty * $days, 2),
                        'preparation_status' => 'not_started',
                        'inspection_status' => 'pending',
                        'checklist' => RentalReservationItem::defaultChecklist(),
                    ]);
                }
            }

            if ($reservation->delivery_configured) {
                $reservation->load('items');
                $reservation->grand_total = round($reservation->totalValue() + $reservation->deliveryTotalValue(), 2);
                $reservation->save();
            }

            if ($reservation->status === 'confirmed' && $request->boolean('sync_calendar')) {
                $this->syncVendorCalendarBlock($reservation, true);
            }
        });

        return redirect()
            ->route('vendor.rental', ['tab' => 'reservations', 'reservation' => $reservation->id])
            ->with('status', "Updated reservation {$reservation->booking_reference}.");
    }

    /**
     * Save reservation-specific delivery zone, additional charges, crew requirements,
     * delivery total, and grand total using authoritative server-side calculation
     * while preserving historical booked rates per reservation.
     */
    public function updateReservationDelivery(Request $request, RentalReservation $reservation): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $reservation->vendor_id === (int) $vendor->id, 403);

        if ($reservation->status === 'cancelled') {
            return redirect()
                ->route('vendor.rental', ['tab' => 'reservations', 'reservation' => $reservation->id])
                ->withErrors(['delivery' => 'Cancelled reservations retain their historical cost breakdown and cannot be modified.']);
        }

        $validated = $request->validate([
            'rental_delivery_zone_id' => ['required', 'regex:/^(__new__|[1-9][0-9]*)$/'],
            'new_zone_service_area' => ['required_if:rental_delivery_zone_id,__new__', 'nullable', 'string', 'max:140'],
            'new_zone_base_rate' => ['required_if:rental_delivery_zone_id,__new__', 'nullable', 'numeric', 'min:0', 'max:100000000'],
            'new_zone_included_service' => ['required_if:rental_delivery_zone_id,__new__', 'nullable', 'string', 'max:255'],
            'delivery_base_rate' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'apply_fuel_surcharge' => ['nullable', 'boolean'],
            'fuel_surcharge_rate' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'extra_distance_km' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'extra_distance_rate' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'additional_trips' => ['nullable', 'integer', 'min:0', 'max:50'],
            'additional_trip_rate' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'crew_requirement' => ['required', 'string', Rule::in(array_keys(RentalDeliverySetting::CREW_REQUIREMENTS))],
            'crew_quantity' => ['nullable', 'integer', 'min:0', 'max:100'],
            'crew_dispatch_enabled' => ['nullable', 'boolean'],
            'crew_charge_rate' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'crew_notes' => ['nullable', 'string', 'max:1000'],
            'confirm_price_change' => ['nullable', 'boolean'],
        ], [
            'rental_delivery_zone_id.required' => 'Please select a configured delivery zone or add a new delivery location before saving.',
            'new_zone_service_area.required_if' => 'Please enter a service area name for the new delivery location.',
            'new_zone_base_rate.required_if' => 'Please enter a basic delivery rate in LKR for the new delivery location.',
            'new_zone_included_service.required_if' => 'Please specify the included service for the new delivery location.',
        ]);

        // Updating saved pricing on an already-confirmed reservation requires explicit confirmation
        if ($reservation->status === 'confirmed' && $reservation->delivery_configured && ! $request->boolean('confirm_price_change')) {
            return redirect()
                ->route('vendor.rental', ['tab' => 'reservations', 'reservation' => $reservation->id])
                ->withErrors(['confirm_price_change' => 'Please confirm updating the saved delivery pricing for this confirmed reservation.'])
                ->withInput();
        }

        $settings = RentalDeliverySetting::query()->firstOrCreate(
            ['vendor_id' => $vendor->id],
            ['crew_requirement' => 'technical_crew_selected', 'min_crew_quantity' => 1, 'crew_active' => true]
        );

        $reservation->load('items');
        $equipmentTotal = $reservation->totalValue();

        $zoneResult = null;
        $calc = null;

        DB::transaction(function () use ($vendor, $reservation, $settings, $equipmentTotal, $validated, $request, &$zoneResult, &$calc): void {
            $zoneResult = $this->availability->resolveOrCreateReservationDeliveryZone(
                $vendor->id,
                $validated['rental_delivery_zone_id'],
                $validated['new_zone_service_area'] ?? null,
                isset($validated['new_zone_base_rate']) ? (float) $validated['new_zone_base_rate'] : null,
                $validated['new_zone_included_service'] ?? null,
                $reservation->rental_delivery_zone_id ? (int) $reservation->rental_delivery_zone_id : null
            );

            /** @var RentalDeliveryZone $zone */
            $zone = $zoneResult['zone'];

            $pricingInput = [
                'apply_fuel_surcharge' => $request->boolean('apply_fuel_surcharge'),
                'extra_distance_km' => (float) ($validated['extra_distance_km'] ?? 0),
                'additional_trips' => (int) ($validated['additional_trips'] ?? 0),
                'crew_requirement' => $validated['crew_requirement'],
                'crew_quantity' => (int) ($validated['crew_quantity'] ?? 0),
                'crew_dispatch_enabled' => $request->boolean('crew_dispatch_enabled'),
            ];

            // Support per-reservation base rate override WITHOUT overwriting the standard delivery zone catalog rate
            if ($validated['rental_delivery_zone_id'] === '__new__' && $zoneResult['reused_existing'] && isset($validated['new_zone_base_rate'])) {
                $pricingInput['base_rate_override'] = (float) $validated['new_zone_base_rate'];
            } elseif (isset($validated['delivery_base_rate']) && $validated['delivery_base_rate'] !== '' && $validated['delivery_base_rate'] !== null) {
                $pricingInput['base_rate_override'] = (float) $validated['delivery_base_rate'];
            }

            // Support reservation-specific editable rates while falling back to existing defaults when omitted
            if ($request->filled('fuel_surcharge_rate')) {
                $pricingInput['fuel_rate_override'] = (float) $validated['fuel_surcharge_rate'];
            }
            if ($request->filled('extra_distance_rate')) {
                $pricingInput['distance_rate_override'] = (float) $validated['extra_distance_rate'];
            }
            if ($request->filled('additional_trip_rate')) {
                $pricingInput['trip_rate_override'] = (float) $validated['additional_trip_rate'];
            }
            if ($request->filled('crew_charge_rate')) {
                $pricingInput['crew_rate_override'] = (float) $validated['crew_charge_rate'];
            }

            $calc = $this->availability->calculateReservationDeliveryPricing(
                $zone,
                $settings,
                $equipmentTotal,
                $pricingInput
            );

            $reservation->update([
                'rental_delivery_zone_id' => $zone->id,
                'delivery_zone_name' => $calc['delivery_zone_name'],
                'delivery_configured' => true,
                'delivery_base_rate' => $calc['delivery_base_rate'],
                'apply_fuel_surcharge' => $calc['apply_fuel_surcharge'],
                'fuel_surcharge_rate' => $calc['fuel_surcharge_rate'],
                'applied_fuel_surcharge' => $calc['applied_fuel_surcharge'],
                'extra_distance_km' => $calc['extra_distance_km'],
                'extra_distance_rate' => $calc['extra_distance_rate'],
                'applied_extra_distance_cost' => $calc['applied_extra_distance_cost'],
                'additional_trips' => $calc['additional_trips'],
                'additional_trip_rate' => $calc['additional_trip_rate'],
                'applied_additional_trip_cost' => $calc['applied_additional_trip_cost'],
                'crew_requirement' => $calc['crew_requirement'],
                'crew_quantity' => $calc['crew_quantity'],
                'crew_dispatch_enabled' => $calc['crew_dispatch_enabled'],
                'crew_charge_rate' => $calc['crew_charge_rate'],
                'applied_crew_charge' => $calc['applied_crew_charge'],
                'crew_notes' => isset($validated['crew_notes']) ? trim((string) $validated['crew_notes']) : null,
                'delivery_total' => $calc['delivery_total'],
                'grand_total' => $calc['grand_total'],
                'delivery_saved_at' => now(),
            ]);
        });

        $deliveryFormatted = number_format($calc['delivery_total']);
        $grandFormatted = number_format($calc['grand_total']);
        $statusMsg = "Saved delivery details for {$reservation->booking_reference}: Delivery LKR {$deliveryFormatted} • Grand total LKR {$grandFormatted}.";

        if ($zoneResult['created']) {
            $statusMsg .= " New delivery zone \"{$zoneResult['zone']->service_area}\" was added to Delivery Rates.";
        } elseif ($zoneResult['reused_existing']) {
            $statusMsg .= " Reused existing active delivery zone \"{$zoneResult['zone']->service_area}\".";
        }

        if ($calc['unconfigured_warnings'] !== []) {
            $statusMsg .= ' Note: '.implode(' ', $calc['unconfigured_warnings']);
        }

        return redirect()
            ->route('vendor.rental', ['tab' => 'reservations', 'reservation' => $reservation->id])
            ->with('status', $statusMsg);
    }

    /**
     * Update a reservation's status (re-validating equipment availability before re-confirming or reviving an expired hold).
     */
    public function updateReservationStatus(Request $request, RentalReservation $reservation): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $reservation->vendor_id === (int) $vendor->id, 403);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(RentalReservation::STATUSES))],
        ]);

        $newStatus = $validated['status'];

        DB::transaction(function () use ($vendor, $reservation, $newStatus): void {
            $needsRevalidation = in_array($newStatus, ['confirmed', 'pending'], true)
                && ($reservation->status === 'cancelled' || $reservation->isExpiredHold());

            if ($needsRevalidation) {
                $requestedMap = $reservation->items()
                    ->pluck('quantity', 'rental_equipment_id')
                    ->map(fn ($q) => (int) $q)
                    ->all();

                if ($requestedMap !== []) {
                    $this->availability->assertAllocationsAvailable(
                        $vendor->id,
                        $requestedMap,
                        $reservation->start_date->toDateString(),
                        $reservation->end_date->toDateString(),
                        $reservation->id
                    );
                }
            }

            if ($newStatus === 'confirmed') {
                $reservation->hold_expires_at = null;
            } elseif ($newStatus === 'pending' && $reservation->isExpiredHold()) {
                $reservation->hold_expires_at = now()->addHours(48);
            } elseif ($newStatus === 'cancelled') {
                $this->syncVendorCalendarBlock($reservation, false);
            }

            $reservation->status = $newStatus;
            $reservation->save();
        });

        $label = RentalReservation::STATUSES[$newStatus] ?? ucfirst($newStatus);

        return redirect()
            ->route('vendor.rental', ['tab' => 'reservations', 'reservation' => $reservation->id])
            ->with('status', "Reservation {$reservation->booking_reference} marked as {$label}.");
    }

    /**
     * Explicitly cancel all overdue tentative holds for this vendor to finalize stock release.
     */
    public function expireOverdueHolds(Request $request): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);

        $expired = $vendor->rentalReservations()
            ->where('status', 'pending')
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<=', now())
            ->get();

        $count = $expired->count();
        foreach ($expired as $hold) {
            $hold->status = 'cancelled';
            $hold->save();
        }

        $msg = $count > 0
            ? "Released {$count} expired tentative ".($count === 1 ? 'hold' : 'holds').'.'
            : 'No expired tentative holds were found.';

        return redirect()
            ->route('vendor.rental', ['tab' => 'reservations'])
            ->with('status', $msg);
    }

    /**
     * Update persisted preparation checklist, readiness status, inspection status,
     * optional custom task step, and completion/dispatch timestamps.
     */
    public function updatePreparation(Request $request, RentalReservationItem $item): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        $item->loadMissing('reservation', 'equipment');
        abort_unless($item->reservation && (int) $item->reservation->vendor_id === (int) $vendor->id, 403);

        $validated = $request->validate([
            'preparation_status' => ['required', 'string', Rule::in(array_keys(RentalReservationItem::PREPARATION_STATUSES))],
            'inspection_status' => ['required', 'string', Rule::in(array_keys(RentalReservationItem::INSPECTION_STATUSES))],
            'completed_keys' => ['nullable', 'array'],
            'completed_keys.*' => ['string', 'max:64'],
            'new_step_label' => ['nullable', 'string', 'max:140'],
            'dispatch_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $completedKeys = $validated['completed_keys'] ?? [];
        $existingChecklist = is_array($item->checklist) && count($item->checklist) > 0
            ? $item->checklist
            : RentalReservationItem::defaultChecklist();

        $updatedChecklist = array_map(function (array $step) use ($completedKeys): array {
            $key = (string) ($step['key'] ?? '');
            $step['done'] = in_array($key, $completedKeys, true);

            return $step;
        }, $existingChecklist);

        $newStep = trim((string) ($validated['new_step_label'] ?? ''));
        if ($newStep !== '') {
            $updatedChecklist[] = [
                'key' => 'custom_'.Str::lower(Str::random(6)),
                'label' => $newStep,
                'done' => false,
            ];
        }

        $newPrepStatus = $validated['preparation_status'];
        $item->preparation_status = $newPrepStatus;
        $item->inspection_status = $validated['inspection_status'];
        $item->checklist = $updatedChecklist;
        $item->dispatch_notes = isset($validated['dispatch_notes']) ? trim($validated['dispatch_notes']) : null;

        if (in_array($newPrepStatus, ['qa_completed', 'ready_for_dispatch', 'dispatched'], true)) {
            $item->completed_at = $item->completed_at ?? now();
        } else {
            $item->completed_at = null;
        }

        if ($newPrepStatus === 'dispatched') {
            $item->dispatched_at = $item->dispatched_at ?? now();
        } else {
            $item->dispatched_at = null;
        }

        $item->save();

        return redirect()
            ->route('vendor.rental', ['tab' => 'reservations', 'reservation' => $item->rental_reservation_id])
            ->with('status', 'Updated equipment preparation checklist for '.($item->equipment?->name ?? 'item').'.');
    }

    /**
     * Add a delivery service area / rate zone.
     */
    public function storeDeliveryZone(Request $request): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);

        $validated = $request->validate([
            'service_area' => ['required', 'string', 'max:140'],
            'base_rate' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'included_service' => ['required', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $normalizedArea = $this->availability->normalizeServiceAreaName($validated['service_area']);
        $duplicate = $this->availability->findMatchingDeliveryZone($vendor->id, $normalizedArea);
        if ($duplicate) {
            return redirect()
                ->route('vendor.rental', ['tab' => 'delivery'])
                ->withErrors(['service_area' => "A delivery zone named \"{$duplicate->service_area}\" already exists for your account."])
                ->withInput();
        }

        RentalDeliveryZone::create([
            'vendor_id' => $vendor->id,
            'service_area' => $normalizedArea,
            'base_rate' => (float) $validated['base_rate'],
            'included_service' => trim($validated['included_service']),
            'is_active' => $request->boolean('is_active', true),
            'notes' => isset($validated['notes']) ? trim($validated['notes']) : null,
        ]);

        return redirect()
            ->route('vendor.rental', ['tab' => 'delivery'])
            ->with('status', "Added delivery zone \"{$normalizedArea}\".");
    }

    /**
     * Edit a vendor-owned delivery zone.
     */
    public function updateDeliveryZone(Request $request, RentalDeliveryZone $zone): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $zone->vendor_id === (int) $vendor->id, 403);

        $validated = $request->validate([
            'service_area' => ['required', 'string', 'max:140'],
            'base_rate' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'included_service' => ['required', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $normalizedArea = $this->availability->normalizeServiceAreaName($validated['service_area']);
        $duplicate = $this->availability->findMatchingDeliveryZone($vendor->id, $normalizedArea, (int) $zone->id);
        if ($duplicate) {
            return redirect()
                ->route('vendor.rental', ['tab' => 'delivery'])
                ->withErrors(['service_area' => "Another delivery zone named \"{$duplicate->service_area}\" already exists for your account."])
                ->withInput();
        }

        $zone->update([
            'service_area' => $normalizedArea,
            'base_rate' => (float) $validated['base_rate'],
            'included_service' => trim($validated['included_service']),
            'is_active' => $request->boolean('is_active', false),
            'notes' => isset($validated['notes']) ? trim($validated['notes']) : null,
        ]);

        return redirect()
            ->route('vendor.rental', ['tab' => 'delivery'])
            ->with('status', "Updated delivery zone \"{$zone->service_area}\".");
    }

    /**
     * Quickly toggle a delivery zone's active/inactive status.
     */
    public function toggleDeliveryZone(Request $request, RentalDeliveryZone $zone): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $zone->vendor_id === (int) $vendor->id, 403);

        $zone->is_active = ! $zone->is_active;
        $zone->save();

        $state = $zone->is_active ? 'activated' : 'deactivated';

        return redirect()
            ->route('vendor.rental', ['tab' => 'delivery'])
            ->with('status', "Delivery zone \"{$zone->service_area}\" {$state}.");
    }

    /**
     * Delete a vendor-owned delivery zone.
     */
    public function destroyDeliveryZone(Request $request, RentalDeliveryZone $zone): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $zone->vendor_id === (int) $vendor->id, 403);

        $area = $zone->service_area;
        $zone->delete();

        return redirect()
            ->route('vendor.rental', ['tab' => 'delivery'])
            ->with('status', "Deleted delivery zone \"{$area}\".");
    }

    /**
     * Update additional charges (nullable so unconfigured charges stay transparent) and crew requirements.
     */
    public function updateDeliverySettings(Request $request): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);

        $validated = $request->validate([
            'fuel_surcharge' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'extra_distance_rate' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'additional_trip_fee' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'crew_charge' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'crew_requirement' => ['nullable', 'string', Rule::in(array_keys(RentalDeliverySetting::CREW_REQUIREMENTS))],
            'min_crew_quantity' => ['nullable', 'integer', 'min:0', 'max:100'],
            'crew_active' => ['nullable', 'boolean'],
            'crew_notes' => ['nullable', 'string', 'max:1000'],
            'section' => ['nullable', 'string', Rule::in(['charges', 'crew', 'all'])],
        ]);

        $settings = RentalDeliverySetting::query()->firstOrCreate(
            ['vendor_id' => $vendor->id],
            ['crew_requirement' => 'technical_crew_selected', 'min_crew_quantity' => 1, 'crew_active' => true]
        );

        $section = $validated['section'] ?? 'all';

        if (in_array($section, ['charges', 'all'], true)) {
            $settings->fuel_surcharge = $request->filled('fuel_surcharge') ? (float) $validated['fuel_surcharge'] : null;
            $settings->extra_distance_rate = $request->filled('extra_distance_rate') ? (float) $validated['extra_distance_rate'] : null;
            $settings->additional_trip_fee = $request->filled('additional_trip_fee') ? (float) $validated['additional_trip_fee'] : null;
            $settings->crew_charge = $request->filled('crew_charge') ? (float) $validated['crew_charge'] : null;
        }

        if (in_array($section, ['crew', 'all'], true) && ! empty($validated['crew_requirement'])) {
            $settings->crew_requirement = $validated['crew_requirement'];
            $settings->min_crew_quantity = (int) ($validated['min_crew_quantity'] ?? 1);
            $settings->crew_active = $request->boolean('crew_active', true);
            $settings->crew_notes = isset($validated['crew_notes']) ? trim($validated['crew_notes']) : null;
        }

        $settings->save();

        return redirect()
            ->route('vendor.rental', ['tab' => 'delivery'])
            ->with('status', 'Delivery logistics settings saved.');
    }

    /**
     * Server-validated delivery cost estimate endpoint using configured database rates.
     */
    public function estimateDelivery(Request $request): JsonResponse
    {
        $vendor = $this->resolveVendor($request);

        $validated = $request->validate([
            'zone_id' => ['required', 'integer'],
            'trips' => ['required', 'integer', 'min:1', 'max:20'],
            'extra_km' => ['nullable', 'numeric', 'min:0', 'max:2000'],
            'include_crew' => ['nullable', 'boolean'],
        ]);

        $zone = $vendor->rentalDeliveryZones()
            ->where('is_active', true)
            ->find($validated['zone_id']);

        if (! $zone) {
            return response()->json([
                'message' => 'Please select an active delivery zone.',
                'errors' => ['zone_id' => ['Selected delivery zone is not active or does not belong to your account.']],
            ], 422);
        }

        $settings = RentalDeliverySetting::query()->firstOrCreate(
            ['vendor_id' => $vendor->id],
            ['crew_requirement' => 'technical_crew_selected', 'min_crew_quantity' => 1, 'crew_active' => true]
        );

        $estimate = $this->availability->calculateDeliveryEstimate(
            $zone,
            $settings,
            (int) $validated['trips'],
            (float) ($validated['extra_km'] ?? 0),
            $request->boolean('include_crew', true)
        );

        return response()->json($estimate);
    }

    /**
     * Resolve the authenticated authorized rental vendor's Vendor profile.
     */
    private function resolveVendor(Request $request): Vendor
    {
        $user = $request->user();
        abort_unless(self::isAuthorizedUser($user), 403);

        $vendor = $user->vendor;
        abort_unless($vendor !== null, 403, 'A vendor business profile is required to manage rental inventory.');

        return $vendor;
    }

    /**
     * Merge default WeddingSphere equipment categories with vendor-defined custom categories.
     *
     * @param  Collection<int, RentalCategory>  $customCategories
     * @return array<string, array{label: string, icon: string, default_image: string}>
     */
    private function mergedCategoryOptions(Collection $customCategories): array
    {
        $options = RentalEquipment::CATEGORIES;

        foreach ($customCategories as $cat) {
            if (! $cat->is_active) {
                continue;
            }
            $options[$cat->slug] = [
                'label' => $cat->name,
                'icon' => $cat->icon ?: 'package',
                'default_image' => $options[$cat->slug]['default_image'] ?? RentalEquipment::FALLBACK_WAREHOUSE_IMAGE,
            ];
        }

        return $options;
    }

    /**
     * Normalize inventory stock/KPI status filter values.
     */
    private function normalizeInventoryStatus(string $status): string
    {
        $valid = ['all', 'on_rent', 'maintenance', 'available', 'low_stock', 'unavailable', 'attention'];

        return in_array($status, $valid, true) ? $status : 'all';
    }

    /**
     * Apply search, category, and stock/KPI filters consistently for both table/grid views and CSV export.
     *
     * @param  Collection<int, RentalEquipment>  $equipmentList
     * @param  array<int, array<string, mixed>>  $metrics
     * @return Collection<int, RentalEquipment>
     */
    private function applyInventoryFilters(
        Collection $equipmentList,
        array $metrics,
        string $search,
        string $category,
        string $status,
        bool $showArchived
    ): Collection {
        return $equipmentList->filter(function (RentalEquipment $eq) use ($search, $category, $status, $metrics, $showArchived): bool {
            if ($category !== '' && $category !== 'all' && $eq->category !== $category) {
                return false;
            }

            if (! $showArchived) {
                $metric = $metrics[$eq->id] ?? null;
                $itemStatus = $metric['status'] ?? 'available';

                if ($status === 'on_rent') {
                    if (($metric['reserved'] ?? 0) <= 0) {
                        return false;
                    }
                } elseif ($status === 'maintenance') {
                    if (($metric['maintenance'] ?? 0) <= 0) {
                        return false;
                    }
                } elseif ($status === 'available') {
                    if (($metric['available'] ?? 0) <= 0) {
                        return false;
                    }
                } elseif ($status === 'attention') {
                    if (! in_array($itemStatus, ['low_stock', 'unavailable'], true)) {
                        return false;
                    }
                } elseif ($status !== '' && $status !== 'all' && $itemStatus !== $status) {
                    return false;
                }
            }

            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $eq->name,
                    $eq->sku,
                    $eq->brand,
                    $eq->model,
                    $eq->description,
                    $eq->category_label,
                    $eq->power_spec,
                ])));
                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        });
    }

    /**
     * Collapse duplicate equipment IDs in submitted reservation items into equipment_id => sum(quantity).
     *
     * @param  array<int, array{equipment_id: mixed, quantity: mixed}>  $rawItems
     * @return array<int, int>
     */
    private function collapseRequestedItems(array $rawItems): array
    {
        $map = [];
        foreach ($rawItems as $entry) {
            $eqId = (int) ($entry['equipment_id'] ?? 0);
            $qty = (int) ($entry['quantity'] ?? 0);
            if ($eqId > 0 && $qty > 0) {
                $map[$eqId] = ($map[$eqId] ?? 0) + $qty;
            }
        }

        return $map;
    }

    /**
     * Validate and deduplicate package equipment rows owned by the vendor.
     *
     * @param  array<int, array{equipment_id: mixed, quantity: mixed}>  $rawItems
     * @return list<array{equipment_id: int, quantity: int}>|null
     */
    private function normalizeOwnedPackageItems(Vendor $vendor, array $rawItems): ?array
    {
        $ownedIds = $vendor->rentalEquipment()
            ->active()
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $collapsed = $this->collapseRequestedItems($rawItems);
        if ($collapsed === []) {
            return null;
        }

        $result = [];
        foreach ($collapsed as $eqId => $qty) {
            if (! in_array($eqId, $ownedIds, true)) {
                return null;
            }
            $result[] = [
                'equipment_id' => $eqId,
                'quantity' => $qty,
            ];
        }

        return $result;
    }

    /**
     * Resolve an optional vendor-owned inquiry for linking to a reservation.
     */
    private function resolveOwnedInquiry(Vendor $vendor, mixed $inquiryId): ?VendorInquiry
    {
        $id = (int) $inquiryId;
        if ($id <= 0) {
            return null;
        }

        return VendorInquiry::query()
            ->where('vendor_id', $vendor->id)
            ->find($id);
    }

    /**
     * Sync or release VendorUnavailableDate entries tied to a confirmed rental reservation.
     */
    private function syncVendorCalendarBlock(RentalReservation $reservation, bool $block): void
    {
        if (! $reservation->start_date || ! $reservation->end_date) {
            return;
        }

        $reason = "Rental reservation ({$reservation->booking_reference})";

        if (! $block) {
            VendorUnavailableDate::query()
                ->where('vendor_id', $reservation->vendor_id)
                ->where('reason', $reason)
                ->delete();

            return;
        }

        $period = CarbonPeriod::create($reservation->start_date, $reservation->end_date);
        foreach ($period as $date) {
            VendorUnavailableDate::firstOrCreate(
                [
                    'vendor_id' => $reservation->vendor_id,
                    'date' => $date->toDateString(),
                ],
                [
                    'reason' => $reason,
                ]
            );
        }
    }

    /**
     * Sync an equipment item's current maintenance_quantity with overlapping active maintenance logs today.
     */
    private function syncCurrentMaintenanceQuantity(RentalEquipment $equipment): void
    {
        $today = now()->toDateString();

        $activeMaintQty = (int) RentalMaintenanceLog::query()
            ->where('rental_equipment_id', $equipment->id)
            ->whereIn('status', ['scheduled', 'in_progress'])
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->sum('quantity');

        $equipment->maintenance_quantity = min((int) $equipment->total_quantity, $activeMaintQty);
        $equipment->save();
    }

    /**
     * Safely parse a Y-m-d date string.
     */
    private function parseDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', trim($value));

            return $parsed ? $parsed->toDateString() : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
