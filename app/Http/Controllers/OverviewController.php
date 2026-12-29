<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWeddingTaskRequest;
use App\Models\Booking;
use App\Models\Guest;
use App\Models\User;
use App\Models\VendorInquiry;
use App\Models\Wedding;
use App\Models\WeddingTask;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OverviewController extends Controller
{
    /**
     * Display the authenticated couple's central planning overview powered by real DB records.
     */
    public function index(Request $request, ChatService $chat): View
    {
        $user = $this->user($request);

        $weddings = $user->weddings()
            ->orderByDesc('wedding_date')
            ->orderByDesc('id')
            ->get();

        $selectedId = (int) $request->query('wedding_id', 0);
        $wedding = $selectedId > 0
            ? ($weddings->firstWhere('id', $selectedId) ?? $weddings->first())
            : $weddings->first();

        $coupleLabel = $this->coupleLabel($user, $wedding);
        $countdown = $this->buildCountdown($wedding);

        // Guests & RSVP analytics
        $rsvp = [
            'total' => 0,
            'attending' => 0,
            'pending' => 0,
            'declined' => 0,
            'return_pct' => 0,
            'attending_pct' => 0,
            'pending_pct' => 0,
            'declined_pct' => 0,
            'households' => 0,
        ];
        $dietary = [];

        // Budget summary & category allocation bars
        $budget = [
            'currency' => $wedding?->currency ?: 'LKR',
            'total' => (float) ($wedding?->total_budget ?? 0),
            'committed' => 0.0,
            'paid' => 0.0,
            'remaining' => (float) ($wedding?->total_budget ?? 0),
            'spent_pct' => 0,
            'categories' => collect(),
        ];

        // Tasks summary & preview list
        $tasks = collect();
        $taskStats = ['total' => 0, 'done' => 0, 'pending' => 0, 'pct' => 0];

        if ($wedding) {
            $rsvpCounts = $wedding->guests()
                ->selectRaw('rsvp_status, count(*) as aggregate')
                ->groupBy('rsvp_status')
                ->pluck('aggregate', 'rsvp_status');

            $attending = (int) ($rsvpCounts['attending'] ?? 0);
            $pending = (int) ($rsvpCounts['pending'] ?? 0);
            $declined = (int) ($rsvpCounts['declined'] ?? 0);
            $totalGuests = $attending + $pending + $declined;
            $responded = $attending + $declined;

            $rsvp = [
                'total' => $totalGuests,
                'attending' => $attending,
                'pending' => $pending,
                'declined' => $declined,
                'return_pct' => $totalGuests > 0 ? (int) round(($responded / $totalGuests) * 100) : 0,
                'attending_pct' => $totalGuests > 0 ? round(($attending / $totalGuests) * 100, 1) : 0,
                'pending_pct' => $totalGuests > 0 ? round(($pending / $totalGuests) * 100, 1) : 0,
                'declined_pct' => $totalGuests > 0 ? round(($declined / $totalGuests) * 100, 1) : 0,
                'households' => $wedding->guestParties()->count(),
            ];

            $dietaryMap = [];
            foreach ($wedding->guests()->whereNotNull('dietary_requirements')->pluck('dietary_requirements') as $tags) {
                if (! is_array($tags)) {
                    continue;
                }
                foreach ($tags as $tag) {
                    if ($tag === 'standard_non_veg' || ! is_string($tag)) {
                        continue;
                    }
                    $label = Guest::DIETARY_OPTIONS[$tag] ?? ucfirst(str_replace('_', ' ', $tag));
                    $dietaryMap[$label] = ($dietaryMap[$label] ?? 0) + 1;
                }
            }
            arsort($dietaryMap);
            $dietary = array_slice($dietaryMap, 0, 4, true);

            // Budget data
            $categories = $wedding->budgetCategories()
                ->withSum('expenses as spent_amount', 'amount')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->take(5)
                ->get();

            $committed = (float) $wedding->budgetExpenses()->sum('amount');
            $paid = (float) $wedding->budgetExpenses()->where('status', 'paid')->sum('amount');
            $ceiling = (float) $wedding->total_budget;

            $budget = [
                'currency' => $wedding->currency ?: 'LKR',
                'total' => $ceiling,
                'committed' => $committed,
                'paid' => $paid,
                'remaining' => $ceiling - $committed,
                'spent_pct' => $ceiling > 0 ? min(100, (int) round(($committed / $ceiling) * 100)) : 0,
                'categories' => $categories,
            ];

            // Tasks data
            $allTaskCount = $wedding->tasks()->count();
            $doneTaskCount = $wedding->tasks()->where('is_completed', true)->count();
            $taskStats = [
                'total' => $allTaskCount,
                'done' => $doneTaskCount,
                'pending' => $allTaskCount - $doneTaskCount,
                'pct' => $allTaskCount > 0 ? (int) round(($doneTaskCount / $allTaskCount) * 100) : 0,
            ];

            $tasks = $wedding->tasks()
                ->orderBy('is_completed')
                ->orderByRaw('due_date IS NULL')
                ->orderBy('due_date')
                ->orderByDesc('id')
                ->limit(6)
                ->get();
        }

        // Vendor inquiries (guest/legacy requests) + real couple bookings
        $inquiries = VendorInquiry::query()
            ->with('vendor:id,business_name,slug,category,location')
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->limit(5)
            ->get();

        $vendorStats = [
            'saved' => $user->savedVendors()->count(),
            'inquiries_open' => VendorInquiry::query()->where('user_id', $user->id)->where('status', 'new')->count(),
            'inquiries_confirmed' => VendorInquiry::query()->where('user_id', $user->id)->where('status', 'confirmed')->count(),
            'bookings_total' => 0,
            'bookings_active' => 0,
        ];

        $vendorStats['bookings_total'] = Booking::query()->where('user_id', $user->id)->count();
        $vendorStats['bookings_active'] = Booking::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [Booking::STATUS_ACCEPTED, Booking::STATUS_DEPOSIT_PAID, Booking::STATUS_CONFIRMED])
            ->count();
        $vendorStats['bookings_pending'] = Booking::query()
            ->where('user_id', $user->id)
            ->where('status', Booking::STATUS_PENDING_APPROVAL)
            ->count();
        $vendorStats['bookings_awaiting_deposit'] = Booking::query()
            ->where('user_id', $user->id)
            ->where('status', Booking::STATUS_ACCEPTED)
            ->where('payment_status', Booking::PAYMENT_UNPAID)
            ->count();

        $recentBookings = Booking::query()
            ->where('user_id', $user->id)
            ->with('depositPayment')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        // Build honest event timeline from real weddings, due tasks, and due expenses
        $timeline = $this->buildTimeline($weddings, $wedding);

        // Live unread counts for communication card
        $unreadNotifications = $user->unreadNotifications()->count();
        $recentNotifications = $user->notifications()->latest()->limit(3)->get();
        $unreadMessages = $user->role === 'couple' ? $chat->unreadTotal($user) : 0;

        return view('workspace.overview', [
            'user' => $user,
            'weddings' => $weddings,
            'wedding' => $wedding,
            'coupleLabel' => $coupleLabel,
            'countdown' => $countdown,
            'rsvp' => $rsvp,
            'dietary' => $dietary,
            'budget' => $budget,
            'tasks' => $tasks,
            'taskStats' => $taskStats,
            'inquiries' => $inquiries,
            'recentBookings' => $recentBookings,
            'vendorStats' => $vendorStats,
            'timeline' => $timeline,
            'unreadNotifications' => $unreadNotifications,
            'recentNotifications' => $recentNotifications,
            'unreadMessages' => $unreadMessages,
        ]);
    }

    /**
     * Quick-add a task to the couple's wedding checklist from the Overview dashboard.
     */
    public function storeTask(StoreWeddingTaskRequest $request): JsonResponse|RedirectResponse
    {
        $user = $this->user($request);
        $validated = $request->validated();

        $wedding = ! empty($validated['wedding_id'])
            ? $user->weddings()->whereKey((int) $validated['wedding_id'])->first()
            : $user->weddings()->latest('wedding_date')->first();

        abort_unless($wedding !== null, 404, 'Please create your wedding profile before adding tasks.');

        $task = $wedding->tasks()->create([
            'title' => trim((string) $validated['title']),
            'category' => $this->nullableTrim($validated['category'] ?? null),
            'priority' => (string) ($validated['priority'] ?? 'medium'),
            'due_date' => $validated['due_date'] ?? null,
            'is_completed' => false,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $task->id,
                'title' => $task->title,
                'message' => 'Task added to your checklist.',
            ], 201);
        }

        return redirect()
            ->route('workspace.overview', ['wedding_id' => $wedding->id])
            ->with('status', 'Task added to your overview checklist.');
    }

    /**
     * Toggle completion state of an owned overview task.
     */
    public function toggleTask(Request $request, WeddingTask $task): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $task);

        $completed = ! $task->is_completed;
        $task->update([
            'is_completed' => $completed,
            'completed_at' => $completed ? now() : null,
        ]);

        $wedding = $task->wedding;
        $total = $wedding->tasks()->count();
        $done = $wedding->tasks()->where('is_completed', true)->count();

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $task->id,
                'is_completed' => $completed,
                'done' => $done,
                'total' => $total,
                'pct' => $total > 0 ? (int) round(($done / $total) * 100) : 0,
                'message' => $completed ? 'Task marked complete.' : 'Task reopened.',
            ]);
        }

        return redirect()
            ->route('workspace.overview', ['wedding_id' => $wedding->id])
            ->with('status', $completed ? 'Task marked complete.' : 'Task reopened.');
    }

    /**
     * Delete an owned task from the overview checklist.
     */
    public function destroyTask(Request $request, WeddingTask $task): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $task);

        $weddingId = $task->wedding_id;
        $task->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'deleted' => true,
                'message' => 'Task removed.',
            ]);
        }

        return redirect()
            ->route('workspace.overview', ['wedding_id' => $weddingId])
            ->with('status', 'Task removed.');
    }

    /**
     * @return array{has_date: bool, days_left: int|null, status: string, date_label: string, iso: string|null}
     */
    private function buildCountdown(?Wedding $wedding): array
    {
        if (! $wedding?->wedding_date) {
            return [
                'has_date' => false,
                'days_left' => null,
                'status' => 'Add your wedding date in Profile',
                'date_label' => 'Date not set',
                'iso' => null,
            ];
        }

        $date = $wedding->wedding_date->copy()->startOfDay();
        $today = today();
        $diff = (int) $today->diffInDays($date, false);

        $status = match (true) {
            $diff > 0 => 'Counting down to your big day',
            $diff === 0 => 'Today is your wedding day!',
            default => 'Celebration date passed',
        };

        return [
            'has_date' => true,
            'days_left' => max(0, $diff),
            'status' => $status,
            'date_label' => $date->format('F j, Y'),
            'iso' => $date->toIso8601String(),
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Wedding>  $weddings
     * @return list<array{state: string, title: string, sub: string, date: string, badge: array{0: string, 1: string}|null, sort: string}>
     */
    private function buildTimeline($weddings, ?Wedding $activeWedding): array
    {
        $events = [];

        foreach ($weddings as $w) {
            if (! $w->wedding_date) {
                continue;
            }
            $isPast = $w->wedding_date->isBefore(today());
            $events[] = [
                'state' => $isPast ? 'done' : 'big',
                'title' => $w->title ?: 'Wedding Celebration',
                'sub' => implode(' • ', array_filter([$w->venue_name, $w->location])),
                'date' => $w->wedding_date->format('M j, Y'),
                'badge' => $isPast ? ['green', 'Completed'] : ['wine', 'Wedding Day'],
                'sort' => $w->wedding_date->toDateString(),
            ];
        }

        if ($activeWedding) {
            $dueTasks = $activeWedding->tasks()
                ->where('is_completed', false)
                ->whereNotNull('due_date')
                ->orderBy('due_date')
                ->limit(3)
                ->get();

            foreach ($dueTasks as $task) {
                $events[] = [
                    'state' => $task->due_date->isBefore(today()) ? 'next' : 'later',
                    'title' => $task->title,
                    'sub' => $task->category ? 'Task • '.$task->category : 'Checklist task',
                    'date' => $task->due_date->format('M j, Y'),
                    'badge' => $task->priority === 'high' ? ['red', 'High Priority'] : ['gold', 'Task Due'],
                    'sort' => $task->due_date->toDateString(),
                ];
            }

            $dueExpenses = $activeWedding->budgetExpenses()
                ->where('status', 'pending')
                ->whereNotNull('due_date')
                ->orderBy('due_date')
                ->limit(2)
                ->get();

            foreach ($dueExpenses as $exp) {
                $events[] = [
                    'state' => 'next',
                    'title' => $exp->description,
                    'sub' => 'Budget payment • '.($activeWedding->currency ?: 'LKR').' '.number_format((float) $exp->amount),
                    'date' => $exp->due_date->format('M j, Y'),
                    'badge' => ['gold', 'Payment Due'],
                    'sort' => $exp->due_date->toDateString(),
                ];
            }
        }

        usort($events, fn (array $a, array $b): int => strcmp($a['sort'], $b['sort']));

        return array_slice($events, 0, 6);
    }

    private function coupleLabel(User $user, ?Wedding $wedding): string
    {
        if ($wedding) {
            $names = array_values(array_filter([
                trim((string) $wedding->bride_name),
                trim((string) $wedding->groom_name),
            ]));
            if ($names !== []) {
                return implode(' & ', $names);
            }
        }

        return (string) $user->name;
    }

    private function nullableTrim(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
