<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBudgetExpenseRequest;
use App\Http\Requests\UpdateBudgetAllocationsRequest;
use App\Http\Requests\UpdateBudgetExpenseRequest;
use App\Models\BudgetCategory;
use App\Models\BudgetExpense;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Models\Wedding;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BudgetController extends Controller
{
    /**
     * Core vendor categories used on the budget-based recommendations page.
     *
     * @var list<array{slug: string, label: string, share: float, icon: string}>
     */
    private const RECOMMENDATION_PILLARS = [
        ['slug' => 'wedding-halls', 'label' => 'Venue & Banqueting', 'share' => 0.45, 'icon' => 'building'],
        ['slug' => 'photography', 'label' => 'Photo & Cinema', 'share' => 0.18, 'icon' => 'camera'],
        ['slug' => 'floral-decorations', 'label' => 'Poruwa & Floral', 'share' => 0.14, 'icon' => 'flower'],
        ['slug' => 'bridal-dressing', 'label' => 'Bridal & MUA', 'share' => 0.10, 'icon' => 'sparkles'],
        ['slug' => 'music-bands', 'label' => 'Music & Rituals', 'share' => 0.08, 'icon' => 'music'],
    ];

    /**
     * Display the authenticated couple's real budget & expenses hub.
     */
    public function index(Request $request): View
    {
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        $wedding = $this->activeWedding();

        if (! $wedding) {
            return view('workspace.budget.hub', [
                'wedding' => null,
                'coupleLabel' => $user->name,
                'categories' => collect(),
                'expenses' => collect(),
                'milestones' => collect(),
                'vendors' => collect(),
                'confirmedInquiriesCount' => 0,
                'stats' => [
                    'total_budget' => 0.0,
                    'allocated_total' => 0.0,
                    'committed_total' => 0.0,
                    'paid_total' => 0.0,
                    'escrow_total' => 0.0,
                    'pending_total' => 0.0,
                    'remaining_unallocated' => 0.0,
                    'remaining_budget' => 0.0,
                    'committed_pct' => 0,
                    'paid_pct' => 0,
                    'expense_count' => 0,
                ],
                'statusCounts' => ['all' => 0, 'paid' => 0, 'pending' => 0, 'escrow' => 0],
                'activeTab' => 'all',
            ]);
        }

        $categories = $wedding->budgetCategories()
            ->withSum('expenses as spent_amount', 'amount')
            ->withCount('expenses')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $allExpenses = $wedding->budgetExpenses()
            ->with(['category', 'vendor'])
            ->latest('created_at')
            ->latest('id')
            ->get();

        $statusCounts = [
            'all' => $allExpenses->count(),
            'paid' => $allExpenses->where('status', BudgetExpense::STATUS_PAID)->count(),
            'pending' => $allExpenses->where('status', BudgetExpense::STATUS_PENDING)->count(),
            'escrow' => $allExpenses->where('status', BudgetExpense::STATUS_ESCROW)->count(),
        ];

        $totalBudget = (float) $wedding->total_budget;
        $allocatedTotal = (float) $categories->sum('allocated_amount');
        $committedTotal = (float) $allExpenses->sum('amount');
        $paidTotal = (float) $allExpenses->where('status', BudgetExpense::STATUS_PAID)->sum('amount');
        $escrowTotal = (float) $allExpenses->where('status', BudgetExpense::STATUS_ESCROW)->sum('amount');
        $pendingTotal = (float) $allExpenses->where('status', BudgetExpense::STATUS_PENDING)->sum('amount');

        $stats = [
            'total_budget' => $totalBudget,
            'allocated_total' => $allocatedTotal,
            'committed_total' => $committedTotal,
            'paid_total' => $paidTotal,
            'escrow_total' => $escrowTotal,
            'pending_total' => $pendingTotal,
            'remaining_unallocated' => max(0.0, $totalBudget - $allocatedTotal),
            'remaining_budget' => $totalBudget - $committedTotal,
            'committed_pct' => $totalBudget > 0 ? min(100, (int) round(($committedTotal / $totalBudget) * 100)) : 0,
            'paid_pct' => $committedTotal > 0 ? min(100, (int) round(($paidTotal / $committedTotal) * 100)) : 0,
            'expense_count' => $allExpenses->count(),
        ];

        $milestones = $allExpenses
            ->whereIn('status', [BudgetExpense::STATUS_PENDING, BudgetExpense::STATUS_ESCROW])
            ->sortBy(fn (BudgetExpense $expense): string => $expense->due_date?->toDateString() ?? '9999-12-31')
            ->take(5)
            ->values();

        $confirmedInquiriesCount = VendorInquiry::query()
            ->where('user_id', $user->id)
            ->where('status', 'confirmed')
            ->count();

        $vendors = Vendor::query()
            ->approved()
            ->orderBy('business_name')
            ->get(['id', 'business_name', 'category']);

        $activeTab = (string) $request->query('tab', 'all');
        if (! in_array($activeTab, ['all', 'paid', 'pending', 'escrow'], true)) {
            $activeTab = 'all';
        }

        return view('workspace.budget.hub', [
            'wedding' => $wedding,
            'coupleLabel' => $this->coupleLabel($wedding, $user->name),
            'categories' => $categories,
            'expenses' => $allExpenses,
            'milestones' => $milestones,
            'vendors' => $vendors,
            'confirmedInquiriesCount' => $confirmedInquiriesCount,
            'stats' => $stats,
            'statusCounts' => $statusCounts,
            'activeTab' => $activeTab,
        ]);
    }

    /**
     * Store a new expense row in the authenticated user's wedding ledger.
     */
    public function storeExpense(StoreBudgetExpenseRequest $request): JsonResponse|RedirectResponse
    {
        $wedding = $this->requireWedding();
        $validated = $request->validated();

        $vendorName = $this->resolveVendorName(
            $validated['vendor_id'] ?? null,
            $validated['vendor_name'] ?? null,
        );

        $receiptPath = null;
        if ($request->hasFile('receipt')) {
            $receiptPath = $request->file('receipt')->store(
                'budget-receipts/'.$wedding->id,
                'local',
            );
        }

        $status = (string) $validated['status'];
        $paidAt = $validated['paid_at'] ?? ($status === BudgetExpense::STATUS_PAID ? now()->toDateString() : null);

        $expense = $wedding->budgetExpenses()->create([
            'budget_category_id' => $validated['budget_category_id'] ?? null,
            'vendor_id' => $validated['vendor_id'] ?? null,
            'description' => trim((string) $validated['description']),
            'reference' => $this->nullableTrim($validated['reference'] ?? null),
            'vendor_name' => $vendorName,
            'amount' => $validated['amount'],
            'status' => $status,
            'due_date' => $validated['due_date'] ?? null,
            'paid_at' => $paidAt,
            'receipt_path' => $receiptPath,
            'notes' => $this->nullableTrim($validated['notes'] ?? null),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $expense->id,
                'message' => 'Expense added to your budget ledger.',
            ], 201);
        }

        return redirect()
            ->route('workspace.budget')
            ->with('status', 'Expense added to your budget ledger.');
    }

    /**
     * Update an existing expense owned by the signed-in user's wedding.
     */
    public function updateExpense(UpdateBudgetExpenseRequest $request, BudgetExpense $expense): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $expense);

        $validated = $request->validated();
        $vendorName = $this->resolveVendorName(
            $validated['vendor_id'] ?? null,
            $validated['vendor_name'] ?? null,
        );

        $receiptPath = $expense->receipt_path;
        if ($request->hasFile('receipt')) {
            if ($receiptPath) {
                Storage::disk('local')->delete($receiptPath);
            }
            $receiptPath = $request->file('receipt')->store(
                'budget-receipts/'.$expense->wedding_id,
                'local',
            );
        }

        $status = (string) $validated['status'];
        $paidAt = $validated['paid_at'] ?? ($status === BudgetExpense::STATUS_PAID ? ($expense->paid_at?->toDateString() ?? now()->toDateString()) : null);

        $expense->update([
            'budget_category_id' => $validated['budget_category_id'] ?? null,
            'vendor_id' => $validated['vendor_id'] ?? null,
            'description' => trim((string) $validated['description']),
            'reference' => $this->nullableTrim($validated['reference'] ?? null),
            'vendor_name' => $vendorName,
            'amount' => $validated['amount'],
            'status' => $status,
            'due_date' => $validated['due_date'] ?? null,
            'paid_at' => $paidAt,
            'receipt_path' => $receiptPath,
            'notes' => $this->nullableTrim($validated['notes'] ?? null),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $expense->id,
                'message' => 'Expense updated.',
            ]);
        }

        return redirect()
            ->route('workspace.budget')
            ->with('status', 'Expense updated.');
    }

    /**
     * Mark an owned expense as paid today.
     */
    public function markPaid(Request $request, BudgetExpense $expense): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $expense);

        $expense->update([
            'status' => BudgetExpense::STATUS_PAID,
            'paid_at' => $expense->paid_at ?? now()->toDateString(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $expense->id,
                'status' => $expense->status,
                'paid_at' => $expense->paid_at?->toDateString(),
                'message' => 'Expense marked as paid.',
            ]);
        }

        return redirect()
            ->route('workspace.budget')
            ->with('status', 'Expense marked as paid.');
    }

    /**
     * Delete an owned expense and any attached receipt file.
     */
    public function destroyExpense(Request $request, BudgetExpense $expense): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $expense);

        $description = $expense->description;
        if ($expense->receipt_path) {
            Storage::disk('local')->delete($expense->receipt_path);
        }

        $expense->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'deleted' => true,
                'message' => 'Removed "'.$description.'" from your ledger.',
            ]);
        }

        return redirect()
            ->route('workspace.budget')
            ->with('status', 'Removed "'.$description.'" from your ledger.');
    }

    /**
     * Stream an owned expense's uploaded receipt from private local storage.
     */
    public function receipt(BudgetExpense $expense): StreamedResponse
    {
        Gate::authorize('view', $expense);

        abort_unless(
            $expense->receipt_path && Storage::disk('local')->exists($expense->receipt_path),
            404,
        );

        return Storage::disk('local')->download($expense->receipt_path);
    }

    /**
     * Update the wedding's total budget ceiling and category caps inside a transaction.
     */
    public function updateAllocations(UpdateBudgetAllocationsRequest $request): RedirectResponse
    {
        $wedding = $this->requireWedding();
        $validated = $request->validated();

        DB::transaction(function () use ($wedding, $validated): void {
            $wedding->update([
                'total_budget' => $validated['total_budget'],
            ]);

            $submitted = $validated['categories'] ?? [];
            $keptIds = [];

            foreach (array_values($submitted) as $index => $row) {
                $name = trim((string) $row['name']);
                $slug = $this->uniqueSlug($wedding, $name, isset($row['id']) ? (int) $row['id'] : null);
                $color = $row['color'] ?? BudgetCategory::COLOR_OPTIONS[$index % count(BudgetCategory::COLOR_OPTIONS)];
                $icon = $row['icon'] ?? 'tag';

                if (! empty($row['id'])) {
                    $category = $wedding->budgetCategories()->whereKey((int) $row['id'])->first();
                    if ($category) {
                        $category->update([
                            'name' => $name,
                            'slug' => $slug,
                            'allocated_amount' => $row['allocated_amount'],
                            'icon' => $icon,
                            'color' => $color,
                            'vendor_note' => $this->nullableTrim($row['vendor_note'] ?? null),
                            'sort_order' => $index,
                        ]);
                        $keptIds[] = $category->id;
                        continue;
                    }
                }

                $created = $wedding->budgetCategories()->create([
                    'name' => $name,
                    'slug' => $slug,
                    'allocated_amount' => $row['allocated_amount'],
                    'icon' => $icon,
                    'color' => $color,
                    'vendor_note' => $this->nullableTrim($row['vendor_note'] ?? null),
                    'sort_order' => $index,
                ]);
                $keptIds[] = $created->id;
            }

            if ($submitted !== []) {
                $wedding->budgetCategories()
                    ->whereNotIn('id', $keptIds)
                    ->delete();
            }
        });

        return redirect()
            ->route('workspace.budget')
            ->with('status', 'Budget ceiling and category allocations saved.');
    }

    /**
     * Explicitly populate the 5 standard Sri Lankan wedding categories when a user clicks the starter button.
     */
    public function seedDefaultCategories(): RedirectResponse
    {
        $wedding = $this->requireWedding();

        if ($wedding->budgetCategories()->exists()) {
            return redirect()
                ->route('workspace.budget')
                ->with('status', 'Your budget already has categories configured.');
        }

        $totalBudget = (float) $wedding->total_budget;

        DB::transaction(function () use ($wedding, $totalBudget): void {
            foreach (BudgetCategory::DEFAULT_TEMPLATES as $index => $tpl) {
                $wedding->budgetCategories()->create([
                    'name' => $tpl['name'],
                    'slug' => $tpl['slug'],
                    'icon' => $tpl['icon'],
                    'color' => $tpl['color'],
                    'allocated_amount' => $totalBudget > 0 ? round($totalBudget * $tpl['share'], 2) : 0,
                    'sort_order' => $index,
                ]);
            }
        });

        return redirect()
            ->route('workspace.budget')
            ->with('status', 'Starter budget categories added. You can customize them anytime.');
    }

    /**
     * Stream a CSV report of the active wedding's categories and expenses.
     */
    public function export(): StreamedResponse
    {
        $wedding = $this->requireWedding();

        $categories = $wedding->budgetCategories()
            ->withSum('expenses as spent_amount', 'amount')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $expenses = $wedding->budgetExpenses()
            ->with('category')
            ->latest('created_at')
            ->latest('id')
            ->get();

        $filename = 'weddingsphere-budget-'.$wedding->id.'.csv';

        return response()->streamDownload(function () use ($wedding, $categories, $expenses): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, ['Wedding Budget Summary', $wedding->title, 'Currency', $wedding->currency ?: 'LKR']);
            fputcsv($out, ['Total Budget', number_format((float) $wedding->total_budget, 2, '.', '')]);
            fputcsv($out, []);

            fputcsv($out, ['Category', 'Allocated (LKR)', 'Spent/Committed (LKR)', 'Remaining (LKR)']);
            foreach ($categories as $category) {
                $allocated = (float) $category->allocated_amount;
                $spent = (float) ($category->spent_amount ?? 0);
                fputcsv($out, [
                    $category->name,
                    number_format($allocated, 2, '.', ''),
                    number_format($spent, 2, '.', ''),
                    number_format($allocated - $spent, 2, '.', ''),
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Description', 'Category', 'Vendor', 'Reference', 'Status', 'Due Date', 'Paid Date', 'Amount (LKR)', 'Notes']);
            foreach ($expenses as $expense) {
                fputcsv($out, [
                    $expense->description,
                    $expense->category?->name ?? 'Uncategorized',
                    $expense->vendor_name ?? '',
                    $expense->reference ?? '',
                    ucfirst($expense->status),
                    $expense->due_date?->toDateString() ?? '',
                    $expense->paid_at?->toDateString() ?? '',
                    number_format((float) $expense->amount, 2, '.', ''),
                    $expense->notes ?? '',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Display real vendor recommendations matched to the wedding's budget ceiling.
     */
    public function recommendations(): View
    {
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        $wedding = $this->activeWedding();
        $totalBudget = (float) ($wedding?->total_budget ?? 0);
        $savedVendorIds = $user->savedVendors()->pluck('vendors.id')->all();

        $pillars = [];
        $recommendedSum = 0.0;

        foreach (self::RECOMMENDATION_PILLARS as $pillar) {
            $pool = $totalBudget > 0 ? round($totalBudget * $pillar['share'], 2) : 0.0;

            $query = Vendor::query()
                ->approved()
                ->where('category', $pillar['slug']);

            $matchingVendors = (clone $query)
                ->when($pool > 0, fn ($q) => $q->where('starting_price', '<=', $pool))
                ->orderByDesc('rating')
                ->orderBy('starting_price')
                ->take(2)
                ->get();

            if ($matchingVendors->isEmpty()) {
                $matchingVendors = $query
                    ->orderBy('starting_price')
                    ->orderByDesc('rating')
                    ->take(2)
                    ->get();
            }

            $primary = $matchingVendors->first();
            $alternative = $matchingVendors->get(1);

            if ($primary) {
                $recommendedSum += (float) ($primary->starting_price ?? 0);
            }

            $pillars[] = [
                'slug' => $pillar['slug'],
                'label' => $pillar['label'],
                'share_pct' => (int) round($pillar['share'] * 100),
                'icon' => $pillar['icon'],
                'pool' => $pool,
                'primary' => $primary,
                'alternative' => $alternative,
                'within_budget' => $primary && $pool > 0
                    ? (float) ($primary->starting_price ?? 0) <= $pool
                    : null,
            ];
        }

        return view('workspace.budget.recommendations', [
            'wedding' => $wedding,
            'coupleLabel' => $wedding ? $this->coupleLabel($wedding, $user->name) : $user->name,
            'totalBudget' => $totalBudget,
            'recommendedSum' => $recommendedSum,
            'buffer' => $totalBudget > 0 ? $totalBudget - $recommendedSum : 0.0,
            'pillars' => $pillars,
            'savedVendorIds' => $savedVendorIds,
        ]);
    }

    private function requireWedding(): Wedding
    {
        $wedding = $this->activeWedding();
        abort_unless($wedding !== null, 404, 'Please create your wedding profile before managing your budget.');

        return $wedding;
    }

    private function coupleLabel(Wedding $wedding, string $fallback): string
    {
        $names = array_values(array_filter([
            trim((string) $wedding->bride_name),
            trim((string) $wedding->groom_name),
        ]));

        return $names !== [] ? implode(' & ', $names) : ($wedding->title ?: $fallback);
    }

    private function resolveVendorName(mixed $vendorId, mixed $vendorName): ?string
    {
        $trimmed = $this->nullableTrim($vendorName);
        if ($trimmed !== null) {
            return $trimmed;
        }

        if ($vendorId) {
            return Vendor::query()->whereKey((int) $vendorId)->value('business_name');
        }

        return null;
    }

    private function uniqueSlug(Wedding $wedding, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $counter = 2;

        while (
            $wedding->budgetCategories()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    private function nullableTrim(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
