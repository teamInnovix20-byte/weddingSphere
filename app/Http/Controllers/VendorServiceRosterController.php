<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureAuthorizedServiceVendor;
use App\Models\ServiceAudioChannel;
use App\Models\ServiceEventAssignment;
use App\Models\ServiceEventPerformer;
use App\Models\ServicePerformanceSchedule;
use App\Models\ServiceRosterMember;
use App\Models\ServiceTechnicalRequirement;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Models\VendorPackage;
use App\Services\ServiceRosterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VendorServiceRosterController extends Controller
{
    public const AUTHORIZED_VENDOR_EMAIL = EnsureAuthorizedServiceVendor::AUTHORIZED_VENDOR_EMAIL;

    public function __construct(
        private readonly ServiceRosterService $rosterService
    ) {}

    public static function isAuthorizedUser(?User $user): bool
    {
        return EnsureAuthorizedServiceVendor::isAuthorized($user);
    }

    /**
     * Render the Service & Roster Management dashboard (/vendor/services).
     */
    public function index(Request $request): View
    {
        $vendor = $this->resolveVendor($request);
        $user = $request->user();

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

        // ------------------------------------------------------------------
        // PERFORMANCE PACKAGES (integrated with vendor_packages)
        // ------------------------------------------------------------------
        $allActivePackages = $vendor->packages()
            ->with(['rosterMembers:id,name,primary_discipline,member_type,availability_status'])
            ->where('is_archived', false)
            ->get();

        $archivedPackagesCount = $vendor->packages()->where('is_archived', true)->count();

        $pkgCategory = (string) $request->query('pkg_category', 'all');
        $pkgStatus = (string) $request->query('pkg_status', 'all');
        $pkgSearch = trim((string) $request->query('pkg_q', ''));
        $showArchivedPackages = $request->boolean('show_archived_packages');

        $sourcePackages = $showArchivedPackages
            ? $vendor->packages()->with(['rosterMembers:id,name,primary_discipline,member_type,availability_status'])->where('is_archived', true)->get()
            : $allActivePackages;

        $filteredPackages = $sourcePackages->filter(function (VendorPackage $pkg) use ($pkgCategory, $pkgStatus, $pkgSearch, $showArchivedPackages): bool {
            if ($pkgCategory !== '' && $pkgCategory !== 'all' && ($pkg->service_category ?? '') !== $pkgCategory) {
                return false;
            }
            if (! $showArchivedPackages && $pkgStatus !== '' && $pkgStatus !== 'all' && $pkg->effectiveStatus() !== $pkgStatus) {
                return false;
            }
            if ($pkgSearch !== '') {
                $needle = mb_strtolower($pkgSearch);
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $pkg->name,
                    $pkg->short_summary,
                    $pkg->repertoire_type,
                    $pkg->serviceCategoryLabel(),
                    implode(' ', (array) ($pkg->included_equipment ?? [])),
                ])));
                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        })->values();

        // Category counts across active packages for filter pills
        $categoryCounts = [];
        foreach (array_keys(VendorPackage::SERVICE_CATEGORIES) as $catSlug) {
            $categoryCounts[$catSlug] = $allActivePackages->where('service_category', $catSlug)->count();
        }

        // ------------------------------------------------------------------
        // ARTISTE & CREW ROSTER + EVENT ASSIGNMENTS
        // ------------------------------------------------------------------
        $allActiveRoster = $vendor->serviceRosterMembers()
            ->with([
                'defaultBackup:id,name,primary_discipline,availability_status',
                'packages:id,name',
                'eventPerformances' => fn ($q) => $q->with([
                    'eventAssignment:id,booking_reference,event_name,venue,event_date,start_time,end_time,status',
                    'backupMember:id,name,primary_discipline,availability_status',
                    'replacedMember:id,name',
                ])->latest(),
            ])
            ->where('is_archived', false)
            ->orderBy('name')
            ->get();

        $archivedRosterCount = $vendor->serviceRosterMembers()->where('is_archived', true)->count();

        $rosterSearch = trim((string) $request->query('roster_q', ''));
        $rosterStatus = (string) $request->query('roster_status', 'all');
        $rosterType = (string) $request->query('roster_type', 'all');
        $showArchivedRoster = $request->boolean('show_archived_roster');

        $sourceRoster = $showArchivedRoster
            ? $vendor->serviceRosterMembers()->with(['defaultBackup:id,name,primary_discipline,availability_status', 'packages:id,name', 'eventPerformances.eventAssignment'])->where('is_archived', true)->orderBy('name')->get()
            : $allActiveRoster;

        $filteredRoster = $sourceRoster->filter(function (ServiceRosterMember $m) use ($rosterSearch, $rosterStatus, $rosterType, $showArchivedRoster): bool {
            if ($rosterType !== '' && $rosterType !== 'all' && $m->member_type !== $rosterType) {
                return false;
            }
            if (! $showArchivedRoster && $rosterStatus !== '' && $rosterStatus !== 'all' && $m->availability_status !== $rosterStatus) {
                return false;
            }
            if ($rosterSearch !== '') {
                $needle = mb_strtolower($rosterSearch);
                $eventNames = $m->eventPerformances->map(fn ($ep) => $ep->eventAssignment?->event_name.' '.$ep->eventAssignment?->venue)->implode(' ');
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $m->name,
                    $m->primary_discipline,
                    $m->credentials,
                    $m->defaultBackup?->name,
                    $eventNames,
                ])));
                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        })->values();

        // Event assignments (upcoming & recent) with performer + backup + replacement history
        $eventAssignments = $vendor->serviceEventAssignments()
            ->with([
                'package:id,name,price,overtime_rate',
                'inquiry:id,reference_code,couple_name',
                'performers.member:id,name,primary_discipline,availability_status,photo_path',
                'performers.backupMember:id,name,primary_discipline,availability_status',
                'performers.replacedMember:id,name',
            ])
            ->orderBy('event_date')
            ->orderBy('start_time')
            ->get();

        // ------------------------------------------------------------------
        // TECHNICAL REQUIREMENTS, AUDIO PATCH & PORUWA SCHEDULE (SCOPED)
        // ------------------------------------------------------------------
        $techScope = (string) $request->query('tech_scope', 'default');
        [$scopePackageId, $scopeEventId, $techScopeLabel] = $this->resolveTechScope($vendor, $techScope, $allActivePackages, $eventAssignments);

        $technicalRequirement = $vendor->serviceTechnicalRequirements()
            ->where('vendor_package_id', $scopePackageId)
            ->where('service_event_assignment_id', $scopeEventId)
            ->first();

        $audioChannels = $vendor->serviceAudioChannels()
            ->where('vendor_package_id', $scopePackageId)
            ->where('service_event_assignment_id', $scopeEventId)
            ->orderBy('channel_number')
            ->get();

        $scheduleCues = $vendor->servicePerformanceSchedules()
            ->where('vendor_package_id', $scopePackageId)
            ->where('service_event_assignment_id', $scopeEventId)
            ->orderBy('sequence_order')
            ->orderBy('id')
            ->get();

        // ------------------------------------------------------------------
        // REAL DATABASE-DRIVEN KPI STATISTICS (ZERO HARDCODED CLAIMS)
        // ------------------------------------------------------------------
        $activeEnsemblesCount = $allActivePackages->filter(fn (VendorPackage $p) => $p->effectiveStatus() === 'active')->count();
        $waitlistEnsemblesCount = $allActivePackages->filter(fn (VendorPackage $p) => $p->effectiveStatus() === 'waitlist')->count();

        $durations = $allActivePackages->pluck('duration_hours')->filter(fn ($d) => $d !== null && (float) $d > 0);
        $avgDuration = $durations->isNotEmpty() ? round((float) $durations->avg(), 1) : null;

        $totalEquipmentItems = $allActivePackages->sum(fn (VendorPackage $p) => count((array) ($p->included_equipment ?? [])));
        $totalAudioChannelsAll = $vendor->serviceAudioChannels()->count();
        $totalTechSpecsAll = $vendor->serviceTechnicalRequirements()->count();
        $totalScheduleCuesAll = $vendor->servicePerformanceSchedules()->count();

        $kpis = [
            'active_ensembles' => $activeEnsemblesCount,
            'total_packages' => $allActivePackages->count(),
            'waitlist_packages' => $waitlistEnsemblesCount,
            'total_roster' => $allActiveRoster->count(),
            'artistes_count' => $allActiveRoster->where('member_type', 'artiste')->count(),
            'crew_count' => $allActiveRoster->where('member_type', 'crew')->count(),
            'standby_count' => $allActiveRoster->where('availability_status', 'on_standby')->count(),
            'avg_duration_hours' => $avgDuration,
            'technical_assets_count' => $totalEquipmentItems + $totalAudioChannelsAll,
            'audio_channels_count' => $totalAudioChannelsAll,
            'tech_specs_count' => $totalTechSpecsAll,
            'schedule_cues_count' => $totalScheduleCuesAll,
            'upcoming_events_count' => $eventAssignments->whereNotIn('status', ['cancelled'])->count(),
        ];

        $vendorType = $vendor->vendor_type ?: 'service';

        return view('vendor.services', [
            'user' => $user,
            'vendor' => $vendor,
            'classification' => Vendor::CLASSIFICATIONS[$vendorType] ?? Vendor::CLASSIFICATIONS['service'],
            'inquiryStats' => $inquiryStats,
            'vendorInquiries' => $vendorInquiries,
            'kpis' => $kpis,

            // Packages
            'serviceCategories' => VendorPackage::SERVICE_CATEGORIES,
            'packageStatuses' => VendorPackage::PACKAGE_STATUSES,
            'categoryCounts' => $categoryCounts,
            'allActivePackages' => $allActivePackages,
            'packages' => $filteredPackages,
            'archivedPackagesCount' => $archivedPackagesCount,
            'pkgFilters' => [
                'category' => $pkgCategory,
                'status' => $pkgStatus,
                'q' => $pkgSearch,
                'show_archived' => $showArchivedPackages,
            ],

            // Roster & Events
            'memberTypes' => ServiceRosterMember::MEMBER_TYPES,
            'availabilityStatuses' => ServiceRosterMember::AVAILABILITY_STATUSES,
            'eventStatuses' => ServiceEventAssignment::STATUSES,
            'allActiveRoster' => $allActiveRoster,
            'rosterMembers' => $filteredRoster,
            'archivedRosterCount' => $archivedRosterCount,
            'rosterFilters' => [
                'q' => $rosterSearch,
                'status' => $rosterStatus,
                'type' => $rosterType,
                'show_archived' => $showArchivedRoster,
            ],
            'eventAssignments' => $eventAssignments,

            // Technical Rider & Schedules
            'techScope' => $techScope,
            'techScopeLabel' => $techScopeLabel,
            'scopePackageId' => $scopePackageId,
            'scopeEventId' => $scopeEventId,
            'technicalRequirement' => $technicalRequirement,
            'approvalStatuses' => ServiceTechnicalRequirement::APPROVAL_STATUSES,
            'audioChannels' => $audioChannels,
            'scheduleCues' => $scheduleCues,
            'cueCategories' => ServicePerformanceSchedule::CUE_CATEGORIES,
        ]);
    }

    // =========================================================================
    // PERFORMANCE PACKAGES CRUD (integrated with vendor_packages)
    // =========================================================================

    public function storePackage(Request $request): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        $validated = $this->validatePackageInput($request);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $this->storeUploadedImage($request->file('image'), 'service-packages');
        }

        $equipmentList = $this->parseLinesOrItems($validated['included_equipment_text'] ?? '');
        $status = $validated['package_status'] ?? 'active';
        $nextOrder = ((int) $vendor->packages()->max('sort_order')) + 1;

        DB::transaction(function () use ($vendor, $validated, $imagePath, $equipmentList, $status, $nextOrder, $request): void {
            $package = $vendor->packages()->create([
                'name' => trim($validated['name']),
                'service_category' => $validated['service_category'],
                'price' => (float) $validated['price'],
                'overtime_rate' => isset($validated['overtime_rate']) && $validated['overtime_rate'] !== '' ? (float) $validated['overtime_rate'] : null,
                'short_summary' => trim($validated['short_summary']),
                'image_path' => $imagePath,
                'artistes_count' => (int) ($validated['artistes_count'] ?? 1),
                'crew_count' => (int) ($validated['crew_count'] ?? 0),
                'duration_hours' => isset($validated['duration_hours']) && $validated['duration_hours'] !== '' ? (float) $validated['duration_hours'] : null,
                'duration_label' => isset($validated['duration_label']) && trim((string) $validated['duration_label']) !== ''
                    ? trim((string) $validated['duration_label'])
                    : (isset($validated['duration_hours']) ? number_format((float) $validated['duration_hours'], 1).' Hours' : null),
                'repertoire_type' => isset($validated['repertoire_type']) ? trim((string) $validated['repertoire_type']) : null,
                'pricing_unit' => 'per_event',
                'advance_amount' => isset($validated['advance_amount']) && $validated['advance_amount'] !== '' ? (float) $validated['advance_amount'] : 0,
                'deliverables' => $equipmentList !== [] ? $equipmentList : [trim($validated['short_summary'])],
                'included_equipment' => $equipmentList,
                'is_active' => $status === 'active',
                'package_status' => $status,
                'sort_order' => $nextOrder,
            ]);

            $this->syncOwnedRosterMembers($vendor, $package, (array) $request->input('roster_member_ids', []));
        });

        return redirect()
            ->route('vendor.services')
            ->with('status', "Created performance package \"{$validated['name']}\".");
    }

    public function updatePackage(Request $request, VendorPackage $package): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $package->vendor_id === (int) $vendor->id, 403);

        $validated = $this->validatePackageInput($request);
        $equipmentList = $this->parseLinesOrItems($validated['included_equipment_text'] ?? '');
        $status = $validated['package_status'] ?? $package->effectiveStatus();

        $imagePath = $package->image_path;
        if ($request->hasFile('image')) {
            if ($imagePath && ! str_starts_with($imagePath, 'images/')) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $this->storeUploadedImage($request->file('image'), 'service-packages');
        }

        DB::transaction(function () use ($vendor, $package, $validated, $imagePath, $equipmentList, $status, $request): void {
            $package->update([
                'name' => trim($validated['name']),
                'service_category' => $validated['service_category'],
                'price' => (float) $validated['price'],
                'overtime_rate' => isset($validated['overtime_rate']) && $validated['overtime_rate'] !== '' ? (float) $validated['overtime_rate'] : null,
                'short_summary' => trim($validated['short_summary']),
                'image_path' => $imagePath,
                'artistes_count' => (int) ($validated['artistes_count'] ?? 1),
                'crew_count' => (int) ($validated['crew_count'] ?? 0),
                'duration_hours' => isset($validated['duration_hours']) && $validated['duration_hours'] !== '' ? (float) $validated['duration_hours'] : null,
                'duration_label' => isset($validated['duration_label']) && trim((string) $validated['duration_label']) !== ''
                    ? trim((string) $validated['duration_label'])
                    : (isset($validated['duration_hours']) ? number_format((float) $validated['duration_hours'], 1).' Hours' : null),
                'repertoire_type' => isset($validated['repertoire_type']) ? trim((string) $validated['repertoire_type']) : null,
                'advance_amount' => isset($validated['advance_amount']) && $validated['advance_amount'] !== '' ? (float) $validated['advance_amount'] : 0,
                'deliverables' => $equipmentList !== [] ? $equipmentList : [trim($validated['short_summary'])],
                'included_equipment' => $equipmentList,
                'is_active' => $status === 'active',
                'package_status' => $status,
            ]);

            if ($request->has('roster_member_ids_present')) {
                $this->syncOwnedRosterMembers($vendor, $package, (array) $request->input('roster_member_ids', []));
            }
        });

        return redirect()
            ->route('vendor.services')
            ->with('status', "Updated performance package \"{$package->name}\".");
    }

    public function updatePackageStatus(Request $request, VendorPackage $package): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $package->vendor_id === (int) $vendor->id, 403);

        $validated = $request->validate([
            'package_status' => ['required', 'string', Rule::in(array_keys(VendorPackage::PACKAGE_STATUSES))],
        ]);

        $status = $validated['package_status'];
        $package->update([
            'package_status' => $status,
            'is_active' => $status === 'active',
        ]);

        $label = VendorPackage::PACKAGE_STATUSES[$status] ?? ucfirst($status);

        return redirect()
            ->route('vendor.services')
            ->with('status', "Package \"{$package->name}\" set to {$label}.");
    }

    public function updatePackageSetlist(Request $request, VendorPackage $package): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $package->vendor_id === (int) $vendor->id, 403);

        $validated = $request->validate([
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.title' => ['required_with:items', 'string', 'max:160'],
            'items.*.cue_time' => ['nullable', 'string', 'max:40'],
            'items.*.duration' => ['nullable', 'string', 'max:40'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $cleanItems = [];
        foreach ((array) ($validated['items'] ?? []) as $entry) {
            $title = trim((string) ($entry['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $cleanItems[] = [
                'title' => $title,
                'cue_time' => trim((string) ($entry['cue_time'] ?? '')),
                'duration' => trim((string) ($entry['duration'] ?? '')),
                'notes' => trim((string) ($entry['notes'] ?? '')),
            ];
        }

        $package->update(['setlist' => $cleanItems]);

        return redirect()
            ->route('vendor.services')
            ->with('status', "Saved setlist / run-of-show for \"{$package->name}\" (".count($cleanItems).' cues).');
    }

    public function restorePackage(Request $request, VendorPackage $package): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $package->vendor_id === (int) $vendor->id, 403);

        $package->update([
            'is_archived' => false,
            'archived_at' => null,
        ]);

        return redirect()
            ->route('vendor.services')
            ->with('status', "Restored package \"{$package->name}\" to active catalog.");
    }

    public function destroyPackage(Request $request, VendorPackage $package): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $package->vendor_id === (int) $vendor->id, 403);

        $hasHistory = $package->eventAssignments()->exists();
        $mode = (string) $request->input('mode', 'archive');
        $name = $package->name;

        if ($mode === 'delete' && ! $hasHistory) {
            if ($package->image_path && ! str_starts_with($package->image_path, 'images/')) {
                Storage::disk('public')->delete($package->image_path);
            }
            $package->delete();

            return redirect()
                ->route('vendor.services')
                ->with('status', "Deleted performance package \"{$name}\".");
        }

        $package->update([
            'is_archived' => true,
            'archived_at' => now(),
            'is_active' => false,
            'package_status' => 'inactive',
        ]);

        return redirect()
            ->route('vendor.services')
            ->with('status', "Archived package \"{$name}\" (preserved historical booking records).");
    }

    // =========================================================================
    // ARTISTE & CREW ROSTER CRUD
    // =========================================================================

    public function storeRosterMember(Request $request): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        $validated = $this->validateRosterInput($request);

        $backupId = $this->resolveOwnedBackupId($vendor, $validated['default_backup_member_id'] ?? null);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $this->storeUploadedImage($request->file('photo'), 'service-roster');
        }

        $member = ServiceRosterMember::create([
            'vendor_id' => $vendor->id,
            'name' => trim($validated['name']),
            'primary_discipline' => trim($validated['primary_discipline']),
            'member_type' => $validated['member_type'],
            'experience_years' => (int) ($validated['experience_years'] ?? 0),
            'credentials' => isset($validated['credentials']) ? trim((string) $validated['credentials']) : null,
            'email' => isset($validated['email']) ? trim((string) $validated['email']) : null,
            'phone' => isset($validated['phone']) ? trim((string) $validated['phone']) : null,
            'photo_path' => $photoPath,
            'availability_status' => $validated['availability_status'],
            'default_backup_member_id' => $backupId,
            'notes' => isset($validated['notes']) ? trim((string) $validated['notes']) : null,
        ]);

        $this->syncOwnedPackagesForMember($vendor, $member, (array) $request->input('package_ids', []));

        return redirect()
            ->route('vendor.services')
            ->with('status', "Added \"{$member->name}\" to your ensemble roster.");
    }

    public function updateRosterMember(Request $request, ServiceRosterMember $member): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $member->vendor_id === (int) $vendor->id, 403);

        $validated = $this->validateRosterInput($request);
        $backupId = $this->resolveOwnedBackupId($vendor, $validated['default_backup_member_id'] ?? null, (int) $member->id);

        $photoPath = $member->photo_path;
        if ($request->hasFile('photo')) {
            if ($photoPath && ! str_starts_with($photoPath, 'images/')) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = $this->storeUploadedImage($request->file('photo'), 'service-roster');
        }

        $member->update([
            'name' => trim($validated['name']),
            'primary_discipline' => trim($validated['primary_discipline']),
            'member_type' => $validated['member_type'],
            'experience_years' => (int) ($validated['experience_years'] ?? 0),
            'credentials' => isset($validated['credentials']) ? trim((string) $validated['credentials']) : null,
            'email' => isset($validated['email']) ? trim((string) $validated['email']) : null,
            'phone' => isset($validated['phone']) ? trim((string) $validated['phone']) : null,
            'photo_path' => $photoPath,
            'availability_status' => $validated['availability_status'],
            'default_backup_member_id' => $backupId,
            'notes' => isset($validated['notes']) ? trim((string) $validated['notes']) : null,
        ]);

        if ($request->has('package_ids_present')) {
            $this->syncOwnedPackagesForMember($vendor, $member, (array) $request->input('package_ids', []));
        }

        return redirect()
            ->route('vendor.services')
            ->with('status', "Updated roster profile for \"{$member->name}\".");
    }

    public function updateRosterAvailability(Request $request, ServiceRosterMember $member): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $member->vendor_id === (int) $vendor->id, 403);

        $validated = $request->validate([
            'availability_status' => ['required', 'string', Rule::in(array_keys(ServiceRosterMember::AVAILABILITY_STATUSES))],
        ]);

        $member->update(['availability_status' => $validated['availability_status']]);

        return redirect()
            ->route('vendor.services')
            ->with('status', "{$member->name} marked as {$member->availabilityLabel()}.");
    }

    public function restoreRosterMember(Request $request, ServiceRosterMember $member): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $member->vendor_id === (int) $vendor->id, 403);

        $member->update([
            'is_archived' => false,
            'archived_at' => null,
        ]);

        return redirect()
            ->route('vendor.services')
            ->with('status', "Restored \"{$member->name}\" to active roster.");
    }

    public function destroyRosterMember(Request $request, ServiceRosterMember $member): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $member->vendor_id === (int) $vendor->id, 403);

        $hasHistory = $member->eventPerformances()->exists();
        $mode = (string) $request->input('mode', 'archive');
        $name = $member->name;

        if ($mode === 'delete' && ! $hasHistory) {
            if ($member->photo_path && ! str_starts_with($member->photo_path, 'images/')) {
                Storage::disk('public')->delete($member->photo_path);
            }
            $member->delete();

            return redirect()
                ->route('vendor.services')
                ->with('status', "Removed \"{$name}\" from roster.");
        }

        $member->update([
            'is_archived' => true,
            'archived_at' => now(),
            'availability_status' => 'unavailable',
        ]);

        return redirect()
            ->route('vendor.services')
            ->with('status', "Archived \"{$name}\" (preserved historical assignment records).");
    }

    // =========================================================================
    // EVENT ASSIGNMENTS, OVERLAP PREVENTION & BACKUP REPLACEMENTS
    // =========================================================================

    public function storeEventAssignment(Request $request): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);

        $validated = $request->validate([
            'event_name' => ['required', 'string', 'max:160'],
            'client_name' => ['nullable', 'string', 'max:140'],
            'venue' => ['nullable', 'string', 'max:180'],
            'vendor_inquiry_id' => ['nullable', 'integer'],
            'vendor_package_id' => ['nullable', 'integer'],
            'event_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'status' => ['required', 'string', Rule::in(['assigned', 'confirmed', 'on_standby'])],
            'overtime_hours' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'sync_calendar' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'performers' => ['required', 'array', 'min:1'],
            'performers.*.member_id' => ['required', 'integer'],
            'performers.*.backup_member_id' => ['nullable', 'integer'],
            'performers.*.role' => ['nullable', 'string', 'max:120'],
        ], [
            'performers.required' => 'Assign at least one artiste or crew member to this event.',
            'end_time.after' => 'Event end time must be later than the start time.',
        ]);

        $inquiry = ! empty($validated['vendor_inquiry_id'])
            ? VendorInquiry::query()->where('vendor_id', $vendor->id)->find((int) $validated['vendor_inquiry_id'])
            : null;

        $package = ! empty($validated['vendor_package_id'])
            ? VendorPackage::query()->where('vendor_id', $vendor->id)->find((int) $validated['vendor_package_id'])
            : null;

        $performerRows = $this->normalizePerformerRows($validated['performers']);
        $memberIds = array_column($performerRows, 'member_id');

        $assignment = DB::transaction(function () use ($vendor, $validated, $inquiry, $package, $performerRows, $memberIds, $request): ServiceEventAssignment {
            // Atomic overlap check with row locking
            $this->rosterService->assertPerformersAvailable(
                $vendor->id,
                $memberIds,
                $validated['event_date'],
                $validated['start_time'],
                $validated['end_time']
            );

            // Validate each optional backup performer
            foreach ($performerRows as $row) {
                if ($row['backup_member_id'] !== null) {
                    $this->rosterService->assertBackupPerformerEligible(
                        $vendor->id,
                        $row['member_id'],
                        $row['backup_member_id'],
                        $validated['event_date'],
                        $validated['start_time'],
                        $validated['end_time']
                    );
                }
            }

            $pricing = $this->rosterService->calculateEventPricing(
                $package,
                (float) ($validated['overtime_hours'] ?? 0)
            );

            $ev = ServiceEventAssignment::create([
                'vendor_id' => $vendor->id,
                'vendor_inquiry_id' => $inquiry?->id,
                'vendor_package_id' => $package?->id,
                'booking_reference' => 'WS-SV-TMP-'.uniqid(),
                'event_name' => trim($validated['event_name']),
                'client_name' => isset($validated['client_name']) && trim((string) $validated['client_name']) !== ''
                    ? trim((string) $validated['client_name'])
                    : $inquiry?->couple_name,
                'venue' => isset($validated['venue']) && trim((string) $validated['venue']) !== ''
                    ? trim((string) $validated['venue'])
                    : $inquiry?->event_venue,
                'event_date' => $validated['event_date'],
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'status' => $validated['status'],
                'booked_package_name' => $pricing['booked_package_name'],
                'booked_package_price' => $pricing['booked_package_price'],
                'booked_overtime_rate' => $pricing['booked_overtime_rate'],
                'overtime_hours' => $pricing['overtime_hours'],
                'overtime_total' => $pricing['overtime_total'],
                'total_price' => $pricing['total_price'],
                'notes' => isset($validated['notes']) ? trim((string) $validated['notes']) : null,
            ]);

            $ev->booking_reference = sprintf('WS-SV-%04d', 4100 + $ev->id);
            $ev->save();

            $perfStatus = $validated['status'] === 'confirmed' ? 'confirmed' : ($validated['status'] === 'on_standby' ? 'on_standby' : 'assigned');

            foreach ($performerRows as $row) {
                ServiceEventPerformer::create([
                    'service_event_assignment_id' => $ev->id,
                    'service_roster_member_id' => $row['member_id'],
                    'backup_member_id' => $row['backup_member_id'],
                    'assignment_role' => $row['role'],
                    'status' => $perfStatus,
                ]);
            }

            if ($ev->status === 'confirmed' && $request->boolean('sync_calendar', true)) {
                $this->rosterService->syncCalendarBlock($ev, true);
            }

            return $ev;
        });

        return redirect()
            ->route('vendor.services')
            ->with('status', "Scheduled \"{$assignment->event_name}\" ({$assignment->booking_reference}) — Total LKR ".number_format((float) $assignment->total_price).'.');
    }

    public function updateEventAssignment(Request $request, ServiceEventAssignment $assignment): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $assignment->vendor_id === (int) $vendor->id, 403);

        $validated = $request->validate([
            'event_name' => ['required', 'string', 'max:160'],
            'client_name' => ['nullable', 'string', 'max:140'],
            'venue' => ['nullable', 'string', 'max:180'],
            'vendor_package_id' => ['nullable', 'integer'],
            'event_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'status' => ['required', 'string', Rule::in(array_keys(ServiceEventAssignment::STATUSES))],
            'overtime_hours' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'sync_calendar' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $newPackageId = ! empty($validated['vendor_package_id']) ? (int) $validated['vendor_package_id'] : null;
        $packageChanged = $newPackageId !== ($assignment->vendor_package_id ? (int) $assignment->vendor_package_id : null);
        $package = $newPackageId ? VendorPackage::query()->where('vendor_id', $vendor->id)->find($newPackageId) : null;

        DB::transaction(function () use ($vendor, $assignment, $validated, $package, $packageChanged, $request): void {
            if ($validated['status'] !== 'cancelled') {
                $activeMemberIds = $assignment->performers()
                    ->whereNotIn('status', ['replaced', 'unavailable'])
                    ->pluck('service_roster_member_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $this->rosterService->assertPerformersAvailable(
                    $vendor->id,
                    $activeMemberIds,
                    $validated['event_date'],
                    $validated['start_time'],
                    $validated['end_time'],
                    $assignment->id
                );
            }

            // Preserve historical booked prices unless the package itself was explicitly switched
            $pricing = $packageChanged
                ? $this->rosterService->calculateEventPricing($package, (float) ($validated['overtime_hours'] ?? 0))
                : $this->rosterService->calculateEventPricing(
                    $package,
                    (float) ($validated['overtime_hours'] ?? 0),
                    (float) $assignment->booked_package_price,
                    (float) $assignment->booked_overtime_rate,
                    $assignment->booked_package_name
                );

            $this->rosterService->syncCalendarBlock($assignment, false);

            $assignment->update([
                'vendor_package_id' => $package?->id,
                'event_name' => trim($validated['event_name']),
                'client_name' => isset($validated['client_name']) ? trim((string) $validated['client_name']) : null,
                'venue' => isset($validated['venue']) ? trim((string) $validated['venue']) : null,
                'event_date' => $validated['event_date'],
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'status' => $validated['status'],
                'booked_package_name' => $pricing['booked_package_name'],
                'booked_package_price' => $pricing['booked_package_price'],
                'booked_overtime_rate' => $pricing['booked_overtime_rate'],
                'overtime_hours' => $pricing['overtime_hours'],
                'overtime_total' => $pricing['overtime_total'],
                'total_price' => $pricing['total_price'],
                'notes' => isset($validated['notes']) ? trim((string) $validated['notes']) : null,
            ]);

            if ($assignment->status === 'confirmed' && $request->boolean('sync_calendar', true)) {
                $this->rosterService->syncCalendarBlock($assignment, true);
            }
        });

        return redirect()
            ->route('vendor.services')
            ->with('status', "Updated event assignment {$assignment->booking_reference}.");
    }

    public function updateEventAssignmentStatus(Request $request, ServiceEventAssignment $assignment): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $assignment->vendor_id === (int) $vendor->id, 403);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(ServiceEventAssignment::STATUSES))],
        ]);

        $newStatus = $validated['status'];

        DB::transaction(function () use ($vendor, $assignment, $newStatus): void {
            if (in_array($newStatus, ['assigned', 'confirmed'], true) && $assignment->status === 'cancelled') {
                $memberIds = $assignment->performers()
                    ->whereNotIn('status', ['replaced', 'unavailable'])
                    ->pluck('service_roster_member_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $this->rosterService->assertPerformersAvailable(
                    $vendor->id,
                    $memberIds,
                    $assignment->event_date->toDateString(),
                    $assignment->start_time,
                    $assignment->end_time,
                    $assignment->id
                );
            }

            $assignment->update(['status' => $newStatus]);

            if ($newStatus === 'confirmed') {
                $this->rosterService->syncCalendarBlock($assignment, true);
                $assignment->performers()->whereIn('status', ['assigned', 'on_standby'])->update(['status' => 'confirmed']);
            } elseif ($newStatus === 'cancelled') {
                $this->rosterService->syncCalendarBlock($assignment, false);
            }
        });

        return redirect()
            ->route('vendor.services')
            ->with('status', "Event {$assignment->booking_reference} marked as {$assignment->fresh()->statusLabel()}.");
    }

    /**
     * Replace an unavailable performer with a verified available backup performer, preserving full history.
     */
    public function replaceEventPerformer(Request $request, ServiceEventPerformer $eventPerformer): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        $eventPerformer->loadMissing(['eventAssignment', 'member']);
        $assignment = $eventPerformer->eventAssignment;

        abort_unless($assignment && (int) $assignment->vendor_id === (int) $vendor->id, 403);

        $validated = $request->validate([
            'replacement_member_id' => ['required', 'integer'],
            'replacement_reason' => ['required', 'string', 'max:255'],
        ]);

        $replacementId = (int) $validated['replacement_member_id'];
        $originalName = $eventPerformer->member?->name ?? 'Performer';

        $replacementMember = DB::transaction(function () use ($vendor, $assignment, $eventPerformer, $replacementId, $validated): ServiceRosterMember {
            $backup = $this->rosterService->assertBackupPerformerEligible(
                $vendor->id,
                (int) $eventPerformer->service_roster_member_id,
                $replacementId,
                $assignment->event_date->toDateString(),
                $assignment->start_time,
                $assignment->end_time,
                $assignment->id,
                'replacement_member_id'
            );

            // Prevent assigning someone who is already active on this same event
            $alreadyOnEvent = ServiceEventPerformer::query()
                ->where('service_event_assignment_id', $assignment->id)
                ->where('service_roster_member_id', $backup->id)
                ->whereNotIn('status', ['replaced'])
                ->exists();

            if ($alreadyOnEvent) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'replacement_member_id' => "{$backup->name} is already assigned to this event.",
                ]);
            }

            // Record history on original performer assignment
            $eventPerformer->update([
                'status' => 'replaced',
                'backup_member_id' => $backup->id,
                'replacement_reason' => trim($validated['replacement_reason']),
                'replaced_at' => now(),
            ]);

            // Create confirmed replacement performer entry linked back to replaced member
            ServiceEventPerformer::create([
                'service_event_assignment_id' => $assignment->id,
                'service_roster_member_id' => $backup->id,
                'backup_member_id' => $backup->default_backup_member_id,
                'replaced_member_id' => $eventPerformer->service_roster_member_id,
                'assignment_role' => $eventPerformer->assignment_role ?: $backup->primary_discipline,
                'status' => $assignment->status === 'confirmed' ? 'confirmed' : 'assigned',
                'replacement_reason' => trim($validated['replacement_reason']),
                'replaced_at' => now(),
            ]);

            return $backup;
        });

        return redirect()
            ->route('vendor.services')
            ->with('status', "Replaced {$originalName} with standby performer {$replacementMember->name} for {$assignment->booking_reference}.");
    }

    // =========================================================================
    // TECHNICAL REQUIREMENTS, AUDIO PATCH & PORUWA SCHEDULE
    // =========================================================================

    public function saveTechnicalRequirement(Request $request): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);

        $validated = $request->validate([
            'tech_scope' => ['nullable', 'string', 'max:40'],
            'title' => ['nullable', 'string', 'max:140'],
            'stage_dimensions' => ['nullable', 'string', 'max:255'],
            'power_requirements' => ['nullable', 'string', 'max:255'],
            'dressing_room_requirements' => ['nullable', 'string', 'max:255'],
            'green_room_facilities' => ['nullable', 'string', 'max:255'],
            'hospitality_requirements' => ['nullable', 'string', 'max:255'],
            'venue_approval_status' => ['required', 'string', Rule::in(array_keys(ServiceTechnicalRequirement::APPROVAL_STATUSES))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $scope = (string) ($validated['tech_scope'] ?? 'default');
        [$packageId, $eventId] = $this->parseOwnedTechScope($vendor, $scope);

        ServiceTechnicalRequirement::query()->updateOrCreate(
            [
                'vendor_id' => $vendor->id,
                'vendor_package_id' => $packageId,
                'service_event_assignment_id' => $eventId,
            ],
            [
                'title' => trim((string) ($validated['title'] ?? '')) ?: 'Stage & Green Room Specifications',
                'stage_dimensions' => isset($validated['stage_dimensions']) ? trim((string) $validated['stage_dimensions']) : null,
                'power_requirements' => isset($validated['power_requirements']) ? trim((string) $validated['power_requirements']) : null,
                'dressing_room_requirements' => isset($validated['dressing_room_requirements']) ? trim((string) $validated['dressing_room_requirements']) : null,
                'green_room_facilities' => isset($validated['green_room_facilities']) ? trim((string) $validated['green_room_facilities']) : null,
                'hospitality_requirements' => isset($validated['hospitality_requirements']) ? trim((string) $validated['hospitality_requirements']) : null,
                'venue_approval_status' => $validated['venue_approval_status'],
                'notes' => isset($validated['notes']) ? trim((string) $validated['notes']) : null,
            ]
        );

        return redirect()
            ->route('vendor.services', ['tech_scope' => $scope])
            ->with('status', 'Saved Stage & Green Room technical requirements.');
    }

    public function storeAudioChannel(Request $request): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);

        $validated = $request->validate([
            'tech_scope' => ['nullable', 'string', 'max:40'],
            'channel_number' => ['required', 'integer', 'min:1', 'max:128'],
            'instrument_source' => ['required', 'string', 'max:140'],
            'microphone_requirement' => ['required', 'string', 'max:160'],
            'wireless_rf_details' => ['nullable', 'string', 'max:160'],
            'monitor_mix' => ['nullable', 'string', 'max:140'],
            'technical_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $scope = (string) ($validated['tech_scope'] ?? 'default');
        [$packageId, $eventId] = $this->parseOwnedTechScope($vendor, $scope);

        ServiceAudioChannel::create([
            'vendor_id' => $vendor->id,
            'vendor_package_id' => $packageId,
            'service_event_assignment_id' => $eventId,
            'channel_number' => (int) $validated['channel_number'],
            'instrument_source' => trim($validated['instrument_source']),
            'microphone_requirement' => trim($validated['microphone_requirement']),
            'wireless_rf_details' => isset($validated['wireless_rf_details']) ? trim((string) $validated['wireless_rf_details']) : null,
            'monitor_mix' => isset($validated['monitor_mix']) ? trim((string) $validated['monitor_mix']) : null,
            'technical_notes' => isset($validated['technical_notes']) ? trim((string) $validated['technical_notes']) : null,
        ]);

        return redirect()
            ->route('vendor.services', ['tech_scope' => $scope])
            ->with('status', "Added audio channel {$validated['channel_number']} ({$validated['instrument_source']}).");
    }

    public function updateAudioChannel(Request $request, ServiceAudioChannel $channel): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $channel->vendor_id === (int) $vendor->id, 403);

        $validated = $request->validate([
            'channel_number' => ['required', 'integer', 'min:1', 'max:128'],
            'instrument_source' => ['required', 'string', 'max:140'],
            'microphone_requirement' => ['required', 'string', 'max:160'],
            'wireless_rf_details' => ['nullable', 'string', 'max:160'],
            'monitor_mix' => ['nullable', 'string', 'max:140'],
            'technical_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $channel->update([
            'channel_number' => (int) $validated['channel_number'],
            'instrument_source' => trim($validated['instrument_source']),
            'microphone_requirement' => trim($validated['microphone_requirement']),
            'wireless_rf_details' => isset($validated['wireless_rf_details']) ? trim((string) $validated['wireless_rf_details']) : null,
            'monitor_mix' => isset($validated['monitor_mix']) ? trim((string) $validated['monitor_mix']) : null,
            'technical_notes' => isset($validated['technical_notes']) ? trim((string) $validated['technical_notes']) : null,
        ]);

        return redirect()
            ->route('vendor.services', ['tech_scope' => $request->input('tech_scope', 'default')])
            ->with('status', "Updated audio channel {$channel->channel_number}.");
    }

    public function destroyAudioChannel(Request $request, ServiceAudioChannel $channel): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $channel->vendor_id === (int) $vendor->id, 403);

        $label = $channel->instrument_source;
        $channel->delete();

        return redirect()
            ->route('vendor.services', ['tech_scope' => $request->input('tech_scope', 'default')])
            ->with('status', "Removed audio channel \"{$label}\".");
    }

    public function storeScheduleCue(Request $request): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);

        $validated = $request->validate([
            'tech_scope' => ['nullable', 'string', 'max:40'],
            'sequence_order' => ['nullable', 'integer', 'min:1', 'max:500'],
            'timing_label' => ['required', 'string', 'max:60'],
            'cue_title' => ['required', 'string', 'max:160'],
            'cue_category' => ['required', 'string', Rule::in(array_keys(ServicePerformanceSchedule::CUE_CATEGORIES))],
            'instructions' => ['nullable', 'string', 'max:1500'],
        ]);

        $scope = (string) ($validated['tech_scope'] ?? 'default');
        [$packageId, $eventId] = $this->parseOwnedTechScope($vendor, $scope);

        $nextSeq = isset($validated['sequence_order'])
            ? (int) $validated['sequence_order']
            : ((int) $vendor->servicePerformanceSchedules()
                ->where('vendor_package_id', $packageId)
                ->where('service_event_assignment_id', $eventId)
                ->max('sequence_order')) + 1;

        ServicePerformanceSchedule::create([
            'vendor_id' => $vendor->id,
            'vendor_package_id' => $packageId,
            'service_event_assignment_id' => $eventId,
            'sequence_order' => $nextSeq,
            'timing_label' => trim($validated['timing_label']),
            'cue_title' => trim($validated['cue_title']),
            'cue_category' => $validated['cue_category'],
            'instructions' => isset($validated['instructions']) ? trim((string) $validated['instructions']) : null,
        ]);

        return redirect()
            ->route('vendor.services', ['tech_scope' => $scope])
            ->with('status', "Added schedule cue \"{$validated['cue_title']}\".");
    }

    public function updateScheduleCue(Request $request, ServicePerformanceSchedule $schedule): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $schedule->vendor_id === (int) $vendor->id, 403);

        $validated = $request->validate([
            'sequence_order' => ['nullable', 'integer', 'min:1', 'max:500'],
            'timing_label' => ['required', 'string', 'max:60'],
            'cue_title' => ['required', 'string', 'max:160'],
            'cue_category' => ['required', 'string', Rule::in(array_keys(ServicePerformanceSchedule::CUE_CATEGORIES))],
            'instructions' => ['nullable', 'string', 'max:1500'],
        ]);

        $schedule->update([
            'sequence_order' => (int) ($validated['sequence_order'] ?? $schedule->sequence_order),
            'timing_label' => trim($validated['timing_label']),
            'cue_title' => trim($validated['cue_title']),
            'cue_category' => $validated['cue_category'],
            'instructions' => isset($validated['instructions']) ? trim((string) $validated['instructions']) : null,
        ]);

        return redirect()
            ->route('vendor.services', ['tech_scope' => $request->input('tech_scope', 'default')])
            ->with('status', "Updated schedule cue \"{$schedule->cue_title}\".");
    }

    public function destroyScheduleCue(Request $request, ServicePerformanceSchedule $schedule): RedirectResponse
    {
        $vendor = $this->resolveVendor($request);
        abort_unless((int) $schedule->vendor_id === (int) $vendor->id, 403);

        $title = $schedule->cue_title;
        $schedule->delete();

        return redirect()
            ->route('vendor.services', ['tech_scope' => $request->input('tech_scope', 'default')])
            ->with('status', "Removed schedule cue \"{$title}\".");
    }

    // =========================================================================
    // EXPORT TECHNICAL RIDER (Printable HTML Rider or CSV — no PDF dependency)
    // =========================================================================

    public function exportTechnicalRider(Request $request): Response|StreamedResponse
    {
        $vendor = $this->resolveVendor($request);
        $format = (string) $request->query('format', 'html');
        $techScope = (string) $request->query('tech_scope', 'default');

        $packages = $vendor->packages()->where('is_archived', false)->get();
        $roster = $vendor->serviceRosterMembers()->with('defaultBackup:id,name')->where('is_archived', false)->orderBy('name')->get();
        $events = $vendor->serviceEventAssignments()->orderBy('event_date')->get();

        [$scopePackageId, $scopeEventId, $scopeLabel] = $this->resolveTechScope($vendor, $techScope, $packages, $events);

        $requirement = $vendor->serviceTechnicalRequirements()
            ->where('vendor_package_id', $scopePackageId)
            ->where('service_event_assignment_id', $scopeEventId)
            ->first();

        $channels = $vendor->serviceAudioChannels()
            ->where('vendor_package_id', $scopePackageId)
            ->where('service_event_assignment_id', $scopeEventId)
            ->orderBy('channel_number')
            ->get();

        $schedules = $vendor->servicePerformanceSchedules()
            ->where('vendor_package_id', $scopePackageId)
            ->where('service_event_assignment_id', $scopeEventId)
            ->orderBy('sequence_order')
            ->get();

        if ($format === 'csv') {
            $filename = sprintf('weddingsphere-technical-rider-%s.csv', now()->format('Y-m-d'));

            return response()->streamDownload(function () use ($vendor, $scopeLabel, $requirement, $channels, $schedules): void {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['WeddingSphere Technical Rider', $vendor->business_name, $scopeLabel]);
                fputcsv($out, []);
                fputcsv($out, ['SECTION: STAGE & GREEN ROOM SPECIFICATIONS']);
                fputcsv($out, ['Stage Dimensions', $requirement?->stage_dimensions ?? 'Not specified']);
                fputcsv($out, ['Electrical Power', $requirement?->power_requirements ?? 'Not specified']);
                fputcsv($out, ['Dressing Room', $requirement?->dressing_room_requirements ?? 'Not specified']);
                fputcsv($out, ['Green Room Facilities', $requirement?->green_room_facilities ?? 'Not specified']);
                fputcsv($out, ['Hospitality', $requirement?->hospitality_requirements ?? 'Not specified']);
                fputcsv($out, ['Venue Approval Status', $requirement?->approvalLabel() ?? 'Pending']);
                fputcsv($out, []);
                fputcsv($out, ['SECTION: AUDIO PATCH & RF CHANNEL LIST']);
                fputcsv($out, ['Channel', 'Instrument / Source', 'Microphone / DI', 'Wireless RF', 'Monitor Mix', 'Notes']);
                foreach ($channels as $ch) {
                    fputcsv($out, [$ch->channel_number, $ch->instrument_source, $ch->microphone_requirement, $ch->wireless_rf_details ?? '', $ch->monitor_mix ?? '', $ch->technical_notes ?? '']);
                }
                fputcsv($out, []);
                fputcsv($out, ['SECTION: PORUWA & NEKATH PERFORMANCE SCHEDULE']);
                fputcsv($out, ['Order', 'Timing', 'Category', 'Cue Title', 'Instructions']);
                foreach ($schedules as $sc) {
                    fputcsv($out, [$sc->sequence_order, $sc->timing_label, $sc->cueCategoryLabel(), $sc->cue_title, $sc->instructions ?? '']);
                }
                fclose($out);
            }, $filename, [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $html = view('vendor.services-rider-export', [
            'vendor' => $vendor,
            'scopeLabel' => $scopeLabel,
            'packages' => $packages,
            'roster' => $roster,
            'requirement' => $requirement,
            'channels' => $channels,
            'schedules' => $schedules,
            'generatedAt' => now(),
        ])->render();

        $filename = sprintf('weddingsphere-technical-rider-%s.html', now()->format('Y-m-d'));

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    // =========================================================================
    // INTERNAL HELPERS
    // =========================================================================

    private function resolveVendor(Request $request): Vendor
    {
        $user = $request->user();
        abort_unless($user && self::isAuthorizedUser($user), 403);

        $vendor = $user->vendor;
        if (! $vendor) {
            $vendor = Vendor::create([
                'user_id' => $user->id,
                'business_name' => $user->name ?: 'WeddingSphere Performance Ensemble',
                'slug' => Str::slug(($user->name ?: 'service-ensemble').'-'.$user->id),
                'vendor_type' => 'service',
                'category' => 'music-bands',
                'location' => 'kandy',
                'island_wide' => true,
                'description' => 'Performance packages and artiste ensemble management.',
                'starting_price' => 0,
                'verification_status' => 'approved',
                'activation_status' => 'active',
            ]);
        }

        return $vendor;
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePackageInput(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'service_category' => ['required', 'string', Rule::in(array_keys(VendorPackage::SERVICE_CATEGORIES))],
            'package_status' => ['nullable', 'string', Rule::in(array_keys(VendorPackage::PACKAGE_STATUSES))],
            'short_summary' => ['required', 'string', 'max:280'],
            'artistes_count' => ['required', 'integer', 'min:1', 'max:200'],
            'crew_count' => ['nullable', 'integer', 'min:0', 'max:100'],
            'duration_hours' => ['nullable', 'numeric', 'min:0.5', 'max:48'],
            'duration_label' => ['nullable', 'string', 'max:100'],
            'repertoire_type' => ['nullable', 'string', 'max:160'],
            'price' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'overtime_rate' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'advance_amount' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'included_equipment_text' => ['nullable', 'string', 'max:3000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'roster_member_ids' => ['nullable', 'array'],
            'roster_member_ids.*' => ['integer'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRosterInput(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'primary_discipline' => ['required', 'string', 'max:160'],
            'member_type' => ['required', 'string', Rule::in(array_keys(ServiceRosterMember::MEMBER_TYPES))],
            'experience_years' => ['required', 'integer', 'min:0', 'max:80'],
            'credentials' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'availability_status' => ['required', 'string', Rule::in(array_keys(ServiceRosterMember::AVAILABILITY_STATUSES))],
            'default_backup_member_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:1500'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'package_ids' => ['nullable', 'array'],
            'package_ids.*' => ['integer'],
        ]);
    }

    private function storeUploadedImage(\Illuminate\Http\UploadedFile $file, string $folder): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }

        return $file->storeAs($folder, Str::uuid()->toString().'.'.$ext, 'public');
    }

    /**
     * @return list<string>
     */
    private function parseLinesOrItems(?string $raw): array
    {
        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }

        $parts = preg_split('/[\r\n,]+/', $raw) ?: [];

        return array_values(array_filter(array_map('trim', $parts), fn (string $v) => $v !== ''));
    }

    /**
     * @param  array<int, mixed>  $memberIds
     */
    private function syncOwnedRosterMembers(Vendor $vendor, VendorPackage $package, array $memberIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $memberIds), fn (int $id) => $id > 0)));
        $validIds = $vendor->serviceRosterMembers()->whereIn('id', $ids)->pluck('id')->all();
        $package->rosterMembers()->sync($validIds);
    }

    /**
     * @param  array<int, mixed>  $packageIds
     */
    private function syncOwnedPackagesForMember(Vendor $vendor, ServiceRosterMember $member, array $packageIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $packageIds), fn (int $id) => $id > 0)));
        $validIds = $vendor->packages()->whereIn('id', $ids)->pluck('id')->all();
        $member->packages()->sync($validIds);
    }

    private function resolveOwnedBackupId(Vendor $vendor, mixed $rawId, ?int $selfId = null): ?int
    {
        $id = (int) $rawId;
        if ($id <= 0 || ($selfId !== null && $id === $selfId)) {
            return null;
        }

        return $vendor->serviceRosterMembers()->where('id', $id)->value('id') ? $id : null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawPerformers
     * @return list<array{member_id: int, backup_member_id: int|null, role: string|null}>
     */
    private function normalizePerformerRows(array $rawPerformers): array
    {
        $byMember = [];
        foreach ($rawPerformers as $row) {
            $memberId = (int) ($row['member_id'] ?? 0);
            if ($memberId <= 0) {
                continue;
            }
            $backupId = isset($row['backup_member_id']) && (int) $row['backup_member_id'] > 0
                ? (int) $row['backup_member_id']
                : null;
            $role = isset($row['role']) && trim((string) $row['role']) !== '' ? trim((string) $row['role']) : null;
            $byMember[$memberId] = [
                'member_id' => $memberId,
                'backup_member_id' => $backupId,
                'role' => $role,
            ];
        }

        return array_values($byMember);
    }

    /**
     * @return array{0: int|null, 1: int|null}
     */
    private function parseOwnedTechScope(Vendor $vendor, string $scope): array
    {
        if (str_starts_with($scope, 'package:')) {
            $pkgId = (int) substr($scope, 8);
            $owned = $vendor->packages()->where('id', $pkgId)->exists();

            return $owned ? [$pkgId, null] : [null, null];
        }

        if (str_starts_with($scope, 'event:')) {
            $evId = (int) substr($scope, 6);
            $owned = $vendor->serviceEventAssignments()->where('id', $evId)->exists();

            return $owned ? [null, $evId] : [null, null];
        }

        return [null, null];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, VendorPackage>  $packages
     * @param  \Illuminate\Support\Collection<int, ServiceEventAssignment>  $events
     * @return array{0: int|null, 1: int|null, 2: string}
     */
    private function resolveTechScope(Vendor $vendor, string $scope, \Illuminate\Support\Collection $packages, \Illuminate\Support\Collection $events): array
    {
        [$pkgId, $evId] = $this->parseOwnedTechScope($vendor, $scope);
        if ($pkgId !== null) {
            $pkg = $packages->firstWhere('id', $pkgId);

            return [$pkgId, null, 'Package: '.($pkg?->name ?? '#'.$pkgId)];
        }
        if ($evId !== null) {
            $ev = $events->firstWhere('id', $evId);

            return [null, $evId, 'Event: '.($ev?->event_name ?? '#'.$evId)];
        }

        return [null, null, 'Vendor Standard Rider (Default)'];
    }
}
