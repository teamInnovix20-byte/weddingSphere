<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Models\Wedding;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Couple "My Wedding Events" hub backed by real Wedding records & budget tracking.
 */
class MyWeddingsController extends Controller
{
    private const CEREMONY_LABELS = [
        'poruwa' => 'Traditional Poruwa Ceremony',
        'western' => 'Western Ceremony & Gala',
        'hindu' => 'Hindu / Kovil Ceremony',
        'nikah' => 'Nikah Ceremony',
        'fusion' => 'Multi-Day Cultural Fusion',
    ];

    public function index(): View
    {
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        $weddings = $user->weddings()
            ->with([
                'budgetCategories',
                'budgetExpenses',
                'bookings',
                'vendorInquiries',
                'tasks',
                'guests',
            ])
            ->orderByRaw('CASE WHEN wedding_date IS NULL THEN 1 ELSE 0 END, wedding_date ASC')
            ->orderBy('id')
            ->get();

        $primaryWedding = $weddings->first();
        $locationsMap = Vendor::LOCATIONS;

        $events = $weddings->map(function (Wedding $wedding, int $idx) use ($user, $locationsMap, $primaryWedding): array {
            $totalBudget = round((float) ($wedding->total_budget ?? 0), 2);
            $committedTotal = round((float) $wedding->budgetExpenses->sum('amount'), 2);
            $remainingBudget = round($totalBudget - $committedTotal, 2);
            $isOverBudget = $totalBudget > 0 && $committedTotal > $totalBudget;
            $overBudgetBy = $isOverBudget ? round($committedTotal - $totalBudget, 2) : 0.0;
            $committedPct = $totalBudget > 0
                ? (int) round(($committedTotal / $totalBudget) * 100)
                : ($committedTotal > 0 ? 100 : 0);

            $confirmedBookings = $wedding->bookings->whereIn('status', [
                Booking::STATUS_ACCEPTED,
                Booking::STATUS_DEPOSIT_PAID,
                Booking::STATUS_CONFIRMED,
            ]);
            $confirmedInquiries = $wedding->vendorInquiries->where('status', 'confirmed');

            // Legacy inquiries created before wedding_id existed attach to primary wedding
            if ($primaryWedding && $wedding->id === $primaryWedding->id) {
                $legacyConfirmed = VendorInquiry::query()
                    ->where('user_id', $user->id)
                    ->whereNull('wedding_id')
                    ->where('status', 'confirmed')
                    ->get();
                $confirmedInquiries = $confirmedInquiries->merge($legacyConfirmed);
            }

            $lockedLabels = $confirmedBookings->pluck('vendor_category_snapshot')
                ->merge($confirmedInquiries->pluck('package_name'))
                ->filter()
                ->unique()
                ->take(4)
                ->implode(', ');

            $confirmedVendorsCount = $confirmedBookings->count() + $confirmedInquiries->count();
            $guestTarget = (int) ($wedding->guest_count_target ?: $wedding->guests->count());
            $locationLabel = $locationsMap[$wedding->location] ?? Str::headline((string) ($wedding->location ?: 'Sri Lanka'));
            $place = $wedding->venue_name
                ? ($locationLabel && ! Str::contains(Str::lower($wedding->venue_name), Str::lower($locationLabel))
                    ? $wedding->venue_name.' • '.$locationLabel
                    : $wedding->venue_name)
                : $locationLabel;

            $status = in_array($wedding->status, ['active', 'planning', 'draft', 'completed'], true)
                ? $wedding->status
                : 'active';

            $statusLabel = match ($status) {
                'planning' => 'Planning in Progress',
                'draft' => 'Draft Setup',
                'completed' => 'Completed',
                default => 'Confirmed / Active',
            };

            $dateParts = $wedding->wedding_date
                ? [
                    strtoupper($wedding->wedding_date->format('M')),
                    $wedding->wedding_date->format('d'),
                    $wedding->wedding_date->format('Y'),
                ]
                : ['TBD', '--', now()->format('Y')];

            $daysLeft = 'Date TBD';
            if ($status === 'draft' && ! $wedding->wedding_date) {
                $daysLeft = 'Unpublished';
            } elseif ($wedding->wedding_date) {
                $diff = (int) now()->startOfDay()->diffInDays($wedding->wedding_date->copy()->startOfDay(), false);
                $daysLeft = match (true) {
                    $diff > 0 => $diff.' '.Str::plural('Day', $diff).' Left',
                    $diff === 0 => 'Today',
                    default => abs($diff).' '.Str::plural('Day', abs($diff)).' Ago',
                };
            }

            $gradients = [
                'from-[#c9a24a] to-[#5c3a1a]',
                'from-[#8a3a45] to-[#3d1620]',
                'from-[#7d8a96] to-[#3a4450]',
            ];

            $barTone = $isOverBudget ? 'rose' : ($status === 'planning' ? 'gold' : ($status === 'draft' ? 'gray' : 'wine'));
            $barText = $totalBudget > 0
                ? ($isOverBudget
                    ? 'Over limit by LKR '.number_format($overBudgetBy, 0)
                    : $committedPct.'% Committed (LKR '.number_format(max(0, $remainingBudget), 0).' left)')
                : 'Set a budget limit to track usage';

            return [
                'id' => $wedding->id,
                'status' => $status,
                'status_label' => $statusLabel,
                'date' => $dateParts,
                'iso' => $wedding->wedding_date?->toDateString() ?? '9999-12-31',
                'days_left' => $daysLeft,
                'img' => '',
                'grad' => $gradients[$idx % count($gradients)],
                'place' => $place,
                'time' => $wedding->nekath_time ? 'Nekath: '.$wedding->nekath_time : (self::CEREMONY_LABELS[$wedding->ceremony_type] ?? 'Ceremony'),
                'title' => $wedding->title ?: trim(($wedding->bride_name ?: '').' & '.($wedding->groom_name ?: '')),
                'desc' => $wedding->notes ?: ($wedding->theme ?: (self::CEREMONY_LABELS[$wedding->ceremony_type] ?? 'Wedding celebration plan.')),
                'stats' => [
                    ['Guests', (string) $guestTarget, 'ink'],
                    ['Booked Vendors', (string) $confirmedVendorsCount, $confirmedVendorsCount > 0 ? 'green' : 'ink'],
                    ['Budget Limit', 'LKR '.number_format($totalBudget, 0), $isOverBudget ? 'wine' : 'ink'],
                ],
                'bar' => [
                    'Budget Used (LKR '.number_format($committedTotal, 0).' committed)',
                    $barText,
                    min(100, max(0, $committedPct)),
                    $barTone,
                ],
                'locked' => $lockedLabels !== '' ? $lockedLabels : 'No vendors locked yet',
                'pending' => 'Remaining: LKR '.number_format($remainingBudget, 0),
                'is_over_budget' => $isOverBudget,
                'over_budget_by' => $overBudgetBy,
                'total_budget' => $totalBudget,
                'committed_total' => $committedTotal,
                'remaining_budget' => $remainingBudget,
                'workspace_url' => route('workspace.overview'),
                'edit_label' => 'Edit Budget Limit',
                'budget_update_url' => route('workspace.weddings.budget.update', $wedding),
                'delete_url' => route('workspace.weddings.destroy', $wedding),
            ];
        })->values();

        $totalBudgetLimit = round((float) $weddings->sum(fn (Wedding $w): float => (float) ($w->total_budget ?? 0)), 2);
        $totalCommitted = round((float) $weddings->sum(fn (Wedding $w): float => (float) $w->budgetExpenses->sum('amount')), 2);
        $totalRemaining = round($totalBudgetLimit - $totalCommitted, 2);
        $isOverBudgetOverall = $totalBudgetLimit > 0 && $totalCommitted > $totalBudgetLimit;
        $overBudgetByOverall = $isOverBudgetOverall ? round($totalCommitted - $totalBudgetLimit, 2) : 0.0;
        $committedPctOverall = $totalBudgetLimit > 0
            ? (int) round(($totalCommitted / $totalBudgetLimit) * 100)
            : ($totalCommitted > 0 ? 100 : 0);

        $distinctLocations = $weddings->pluck('location')
            ->filter()
            ->unique()
            ->map(fn (string $slug): string => $locationsMap[$slug] ?? Str::headline($slug))
            ->values();

        $expectedGuests = (int) $weddings->sum(fn (Wedding $w): int => (int) ($w->guest_count_target ?: 0));
        $attendingGuests = (int) $weddings->sum(
            fn (Wedding $w): int => $w->guests->where('rsvp_status', 'attending')->count()
        );

        $statusCounts = [
            'all' => $events->count(),
            'active' => $events->whereIn('status', ['active', 'planning'])->count(),
            'draft' => $events->where('status', 'draft')->count(),
            'completed' => $events->where('status', 'completed')->count(),
        ];

        $allocationColors = ['bg-wine-dark', 'bg-[#8a5a1d]', 'bg-[#2f7544]', 'bg-[#8a7a7e]'];
        $split = [];
        if ($weddings->count() > 1 && $totalBudgetLimit > 0) {
            foreach ($weddings->values() as $i => $w) {
                $pct = round((((float) ($w->total_budget ?? 0)) / $totalBudgetLimit) * 100, 1);
                $split[] = [$w->title, $pct, $allocationColors[$i % count($allocationColors)]];
            }
        } elseif ($primaryWedding && $primaryWedding->budgetCategories->isNotEmpty()) {
            $catTotal = (float) $primaryWedding->budgetCategories->sum('allocated_amount');
            if ($catTotal > 0) {
                foreach ($primaryWedding->budgetCategories->take(4)->values() as $i => $cat) {
                    $pct = round((((float) $cat->allocated_amount) / $catTotal) * 100, 1);
                    $split[] = [$cat->name, $pct, $allocationColors[$i % count($allocationColors)]];
                }
            }
        }

        $tasks = $primaryWedding ? $primaryWedding->tasks()->orderBy('due_date')->get() : collect();
        $completedTasksCount = $tasks->where('is_completed', true)->count();

        $coupleLabel = $primaryWedding && $primaryWedding->bride_name && $primaryWedding->groom_name
            ? Str::before($primaryWedding->bride_name, ' ').' & '.Str::before($primaryWedding->groom_name, ' ').'’s Wedding Journey'
            : $user->name.'’s Wedding Journey';

        return view('workspace.my-weddings', [
            'coupleLabel' => $coupleLabel,
            'primaryWedding' => $primaryWedding,
            'events' => $events,
            'statusCounts' => $statusCounts,
            'kpis' => [
                'events_count' => $events->count(),
                'locations_count' => $distinctLocations->count(),
                'locations_label' => $distinctLocations->isNotEmpty() ? $distinctLocations->implode(', ') : 'Sri Lanka',
                'total_budget_limit' => $totalBudgetLimit,
                'total_committed' => $totalCommitted,
                'total_remaining' => $totalRemaining,
                'is_over_budget' => $isOverBudgetOverall,
                'over_budget_by' => $overBudgetByOverall,
                'committed_pct' => $committedPctOverall,
                'expected_guests' => $expectedGuests,
                'attending_guests' => $attendingGuests,
            ],
            'split' => $split,
            'tasks' => $tasks->take(4),
            'totalTasksCount' => $tasks->count(),
            'completedTasksCount' => $completedTasksCount,
            'ceremonyLabels' => self::CEREMONY_LABELS,
            'locations' => $locationsMap,
        ]);
    }

    /**
     * Create a new wedding event with an explicit budget limit.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'wedding_date' => ['nullable', 'date'],
            'ceremony_type' => ['required', Rule::in(array_keys(self::CEREMONY_LABELS))],
            'location' => ['required', Rule::in(array_keys(Vendor::LOCATIONS))],
            'venue_name' => ['nullable', 'string', 'max:160'],
            'nekath_time' => ['nullable', 'string', 'max:40'],
            'guest_count_target' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'total_budget' => ['required', 'numeric', 'min:0', 'max:500000000'],
            'status' => ['required', Rule::in(['active', 'planning', 'draft'])],
        ]);

        $primary = $user->weddings()->latest('id')->first();

        Wedding::create([
            'user_id' => $user->id,
            'title' => trim($validated['title']),
            'bride_name' => $primary?->bride_name ?: $user->name,
            'groom_name' => $primary?->groom_name ?: 'Partner',
            'wedding_date' => filled($validated['wedding_date'] ?? null) ? $validated['wedding_date'] : null,
            'nekath_time' => filled($validated['nekath_time'] ?? null) ? trim((string) $validated['nekath_time']) : null,
            'ceremony_type' => $validated['ceremony_type'],
            'venue_name' => filled($validated['venue_name'] ?? null) ? trim((string) $validated['venue_name']) : null,
            'location' => $validated['location'],
            'guest_count_target' => $validated['guest_count_target'] ?? 150,
            'total_budget' => round((float) $validated['total_budget'], 2),
            'currency' => $primary?->currency ?: 'LKR',
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('workspace.weddings')
            ->with('status', 'Wedding event created with budget limit LKR '.number_format((float) $validated['total_budget'], 0).'.');
    }

    /**
     * Set or update the wedding's total budget ceiling from /workspace/weddings.
     */
    public function updateBudgetLimit(Request $request, Wedding $wedding): RedirectResponse
    {
        $user = $this->activeUser();
        abort_unless($user !== null && (int) $wedding->user_id === (int) $user->id, 403);

        $validated = $request->validate([
            'total_budget' => ['required', 'numeric', 'min:0', 'max:500000000'],
        ], [
            'total_budget.required' => 'Please enter a budget limit in LKR.',
            'total_budget.min' => 'Budget limit cannot be negative.',
        ]);

        $limit = round((float) $validated['total_budget'], 2);
        $wedding->update(['total_budget' => $limit]);

        $committed = round((float) $wedding->budgetExpenses()->sum('amount'), 2);
        if ($limit > 0 && $committed > $limit) {
            $over = number_format($committed - $limit, 0);

            return redirect()
                ->route('workspace.weddings')
                ->with('budget_warning', "Budget limit updated to LKR ".number_format($limit, 0).", but your accepted bookings and expenses already exceed it by LKR {$over}.");
        }

        return redirect()
            ->route('workspace.weddings')
            ->with('status', 'Budget limit updated to LKR '.number_format($limit, 0).'.');
    }

    /**
     * Delete a draft wedding event owned by the signed-in couple.
     */
    public function destroy(Request $request, Wedding $wedding): RedirectResponse
    {
        $user = $this->activeUser();
        abort_unless($user !== null && (int) $wedding->user_id === (int) $user->id, 403);

        if ($wedding->status !== 'draft') {
            return redirect()
                ->route('workspace.weddings')
                ->withErrors(['wedding' => 'Only draft events can be deleted here.']);
        }

        $wedding->delete();

        return redirect()
            ->route('workspace.weddings')
            ->with('status', 'Draft event deleted.');
    }
}
