<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWeddingTaskRequest;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingTask;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Database-backed Wedding Planning Checklist for the Couple Workspace.
 */
class ChecklistController extends Controller
{
    /**
     * Standard Sri Lankan wedding planning categories.
     *
     * @var list<string>
     */
    public const CATEGORIES = [
        'Venue & Decor',
        'Attire & MUA',
        'Poruwa & Rituals',
        'Photography & Cinema',
        'Catering & Cake',
        'Guest Management',
        'Legal',
        'Transport',
    ];

    /**
     * Render /workspace/checklist with live database tasks and KPI calculations.
     */
    public function index(Request $request): View
    {
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        $wedding = $this->resolveWedding($user, $request);

        /** @var Collection<int, WeddingTask> $tasks */
        $tasks = $wedding
            ? $wedding->tasks()
                ->orderBy('is_completed')
                ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('due_date')
                ->orderByRaw("CASE priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END ASC")
                ->orderByDesc('id')
                ->get()
            : collect();

        $stats = $this->computeStats($tasks);
        $today = CarbonImmutable::today();
        $in14Days = $today->addDays(14);

        $immediateTasks = $tasks->filter(function (WeddingTask $task) use ($in14Days): bool {
            if ($task->is_completed) {
                return false;
            }

            if ($task->due_date !== null) {
                return $task->due_date->lte($in14Days);
            }

            return $task->priority === 'high';
        })->values();

        $immediateIds = $immediateTasks->pluck('id')->all();

        $upcomingTasks = $tasks->filter(function (WeddingTask $task) use ($immediateIds): bool {
            return ! $task->is_completed && ! in_array($task->id, $immediateIds, true);
        })->values();

        $completedTasks = $tasks->filter(fn (WeddingTask $task): bool => (bool) $task->is_completed)->values();

        $groups = [
            [
                'key' => 'immediate',
                'title' => 'Immediate Priorities',
                'range' => 'Due Within 14 Days & High Priority',
                'dot' => 'bg-[#e0a030]',
                'sub' => 'Time-sensitive tasks due soon, overdue items, and urgent priorities',
                'default_due_date' => $today->addDays(7)->toDateString(),
                'default_priority' => 'high',
                'tasks' => $immediateTasks,
            ],
            [
                'key' => 'upcoming',
                'title' => 'Scheduled Milestones',
                'range' => '15+ Days Out & Ongoing Planning',
                'dot' => 'bg-[#2f7544]',
                'sub' => 'Upcoming bookings, fittings, guest coordination, and logistics',
                'default_due_date' => $today->addDays(30)->toDateString(),
                'default_priority' => 'medium',
                'tasks' => $upcomingTasks,
            ],
            [
                'key' => 'completed',
                'title' => 'Completed Milestones',
                'range' => 'Finished Tasks',
                'dot' => 'bg-[#8a5a1d]',
                'sub' => 'Milestones already signed off and locked in for your celebration',
                'default_due_date' => null,
                'default_priority' => 'medium',
                'tasks' => $completedTasks,
            ],
        ];

        $categories = collect(self::CATEGORIES)
            ->merge($tasks->pluck('category')->filter())
            ->unique()
            ->values()
            ->all();

        return view('workspace.checklist', [
            'wedding' => $wedding,
            'tasks' => $tasks,
            'groups' => $groups,
            'stats' => $stats,
            'categories' => $categories,
        ]);
    }

    /**
     * Create a new checklist task persisted to wedding_tasks.
     */
    public function store(StoreWeddingTaskRequest $request): JsonResponse|RedirectResponse
    {
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        $validated = $request->validated();
        $wedding = ! empty($validated['wedding_id'])
            ? $user->weddings()->whereKey((int) $validated['wedding_id'])->first()
            : $this->activeWedding();

        if (! $wedding) {
            return redirect()
                ->route('workspace.weddings')
                ->withErrors(['wedding' => 'Please create a wedding event before adding checklist tasks.']);
        }

        $task = $wedding->tasks()->create([
            'title' => trim((string) $validated['title']),
            'category' => filled($validated['category'] ?? null) ? trim((string) $validated['category']) : 'Poruwa & Rituals',
            'priority' => (string) ($validated['priority'] ?? 'medium'),
            'due_date' => filled($validated['due_date'] ?? null) ? $validated['due_date'] : null,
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
            ->route('workspace.checklist', ['wedding_id' => $wedding->id])
            ->with('status', 'Task "'.$task->title.'" added to your checklist.');
    }

    /**
     * Update an existing checklist task.
     */
    public function update(Request $request, WeddingTask $task): RedirectResponse
    {
        Gate::authorize('update', $task);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['nullable', 'string', 'max:80'],
            'priority' => ['required', 'string', Rule::in(WeddingTask::PRIORITIES)],
            'due_date' => ['nullable', 'date'],
        ]);

        $task->update([
            'title' => trim($validated['title']),
            'category' => filled($validated['category'] ?? null) ? trim((string) $validated['category']) : null,
            'priority' => $validated['priority'],
            'due_date' => filled($validated['due_date'] ?? null) ? $validated['due_date'] : null,
        ]);

        return redirect()
            ->route('workspace.checklist', ['wedding_id' => $task->wedding_id])
            ->with('status', 'Task updated.');
    }

    /**
     * Toggle completion state of a checklist task and return updated KPI stats.
     */
    public function toggle(Request $request, WeddingTask $task): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $task);

        $completed = ! $task->is_completed;
        $task->update([
            'is_completed' => $completed,
            'completed_at' => $completed ? now() : null,
        ]);

        $wedding = $task->wedding;
        $stats = $this->computeStats($wedding->tasks()->get());

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $task->id,
                'is_completed' => $completed,
                'stats' => $stats,
                'message' => $completed ? 'Task marked complete.' : 'Task reopened.',
            ]);
        }

        return redirect()
            ->route('workspace.checklist', ['wedding_id' => $wedding->id])
            ->with('status', $completed ? 'Task marked complete.' : 'Task reopened.');
    }

    /**
     * Delete an owned checklist task.
     */
    public function destroy(Request $request, WeddingTask $task): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $task);

        $wedding = $task->wedding;
        $task->delete();

        if ($request->expectsJson()) {
            $stats = $this->computeStats($wedding->tasks()->get());

            return response()->json([
                'deleted' => true,
                'stats' => $stats,
                'message' => 'Task removed.',
            ]);
        }

        return redirect()
            ->route('workspace.checklist', ['wedding_id' => $wedding->id])
            ->with('status', 'Task removed from checklist.');
    }

    /**
     * Seed starter Sri Lankan wedding milestones for an empty checklist.
     */
    public function seedDefaults(Request $request): RedirectResponse
    {
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        $wedding = $this->resolveWedding($user, $request);
        if (! $wedding) {
            return redirect()
                ->route('workspace.weddings')
                ->withErrors(['wedding' => 'Please create a wedding event before seeding checklist tasks.']);
        }

        if ($wedding->tasks()->exists()) {
            return redirect()
                ->route('workspace.checklist', ['wedding_id' => $wedding->id])
                ->with('status', 'Checklist already contains tasks.');
        }

        $today = CarbonImmutable::today();
        $starter = [
            [
                'title' => 'Confirm auspicious Nekath & Poruwa ceremony timings with Astrologer',
                'category' => 'Poruwa & Rituals',
                'priority' => 'high',
                'due_date' => $today->addDays(5)->toDateString(),
            ],
            [
                'title' => 'Finalize floral Poruwa & stage mockup with decorator',
                'category' => 'Venue & Decor',
                'priority' => 'high',
                'due_date' => $today->addDays(10)->toDateString(),
            ],
            [
                'title' => 'Schedule Kandyan Osariya / bridal fitting & jewellery trial',
                'category' => 'Attire & MUA',
                'priority' => 'high',
                'due_date' => $today->addDays(12)->toDateString(),
            ],
            [
                'title' => 'Lock cinematography & drone coverage shot list',
                'category' => 'Photography & Cinema',
                'priority' => 'medium',
                'due_date' => $today->addDays(25)->toDateString(),
            ],
            [
                'title' => 'Finalize VIP seating tables & dietary requirements',
                'category' => 'Guest Management',
                'priority' => 'medium',
                'due_date' => $today->addDays(35)->toDateString(),
            ],
            [
                'title' => 'Submit Marriage Registrar notice & identity documents',
                'category' => 'Legal',
                'priority' => 'high',
                'due_date' => $today->addDays(45)->toDateString(),
            ],
        ];

        foreach ($starter as $row) {
            $wedding->tasks()->create($row + ['is_completed' => false]);
        }

        return redirect()
            ->route('workspace.checklist', ['wedding_id' => $wedding->id])
            ->with('status', 'Starter Sri Lankan wedding checklist loaded (6 tasks).');
    }

    /**
     * Compute real backend KPI & tab statistics from persisted WeddingTask records.
     *
     * @param  Collection<int, WeddingTask>  $tasks
     * @return array<string, mixed>
     */
    private function computeStats(Collection $tasks): array
    {
        $today = CarbonImmutable::today();
        $in14Days = $today->addDays(14);

        $total = $tasks->count();
        $done = $tasks->where('is_completed', true)->count();
        $pending = $total - $done;
        $high = $tasks->where('priority', 'high')->count();
        $velocityPct = $total > 0 ? (int) round(($done / $total) * 100) : 0;

        $dueSoonTasks = $tasks->filter(function (WeddingTask $task) use ($today, $in14Days): bool {
            return ! $task->is_completed
                && $task->due_date !== null
                && $task->due_date->gte($today)
                && $task->due_date->lte($in14Days);
        });

        $overdueTasks = $tasks->filter(function (WeddingTask $task) use ($today): bool {
            return ! $task->is_completed
                && $task->due_date !== null
                && $task->due_date->lt($today);
        });

        $culturalTasks = $tasks->filter(fn (WeddingTask $task): bool => $this->isCulturalTask($task));
        $culturalTotal = $culturalTasks->count();
        $culturalDone = $culturalTasks->where('is_completed', true)->count();
        $culturalPct = $culturalTotal > 0 ? (int) round(($culturalDone / $culturalTotal) * 100) : 0;

        return [
            'total_count' => $total,
            'done_count' => $done,
            'pending_count' => $pending,
            'high_count' => $high,
            'velocity_pct' => $velocityPct,
            'due_soon_count' => $dueSoonTasks->count(),
            'due_soon_categories' => $dueSoonTasks->pluck('category')->filter()->unique()->take(2)->values()->all(),
            'overdue_count' => $overdueTasks->count(),
            'cultural_total' => $culturalTotal,
            'cultural_done' => $culturalDone,
            'cultural_pct' => $culturalPct,
            'tabs' => [
                'all' => $total,
                'high' => $high,
                'pending' => $pending,
                'done' => $done,
                'cultural' => $culturalTotal,
            ],
        ];
    }

    private function isCulturalTask(WeddingTask $task): bool
    {
        $haystack = mb_strtolower(trim((string) $task->category).' '.trim((string) $task->title));

        return str_contains($haystack, 'poruwa')
            || str_contains($haystack, 'cultural')
            || str_contains($haystack, 'ritual')
            || str_contains($haystack, 'nekath')
            || str_contains($haystack, 'ashtaka');
    }

    private function resolveWedding(User $user, Request $request): ?Wedding
    {
        $requestedId = (int) $request->query('wedding_id', 0);
        if ($requestedId > 0) {
            $owned = $user->weddings()->whereKey($requestedId)->first();
            if ($owned !== null) {
                return $owned;
            }
        }

        return $this->activeWedding();
    }
}
