@extends('layouts.dashboard')

@section('title', 'Wedding Budget & Expense Hub — WeddingSphere')
@section('nav')
Budget & Expenses
@endsection

@section('content')
@php
    $currency = $wedding?->currency ?: 'LKR';
    $lkr = fn (float|int|string|null $n) => number_format((float) ($n ?? 0));
    $statusMeta = \App\Models\BudgetExpense::STATUS_META;
    $categoryIconOptions = \App\Models\BudgetCategory::ICON_OPTIONS;
    $categoryColorOptions = \App\Models\BudgetCategory::COLOR_OPTIONS;
    $hasWedding = $wedding !== null;
    $remainingNegative = $stats['remaining_budget'] < 0;
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="budget-hub">

    <p class="flex flex-wrap items-center gap-2 text-[10px] font-bold uppercase tracking-[.1em] text-gold-ink">
        <x-ws.icon name="landmark" :size="11" /> Financial Ledger &amp; Budget Controls ({{ $currency }})
        @if ($wedding)
            <span class="font-medium normal-case tracking-normal text-muted">• {{ $coupleLabel }}</span>
        @endif
    </p>

    <x-ws.page-header title="Wedding Budget & Expense Hub"
        subtitle="Track your wedding budget ceiling, category limits, vendor payments, and receipts in {{ $currency }}.">
        @if ($hasWedding)
            <x-ws.btn icon="download" :href="route('workspace.budget.export')">Export CSV Report</x-ws.btn>
        @endif
        <x-ws.btn variant="gold" icon="sparkles" :href="route('workspace.budget.recommendations')">Recommendations</x-ws.btn>
        @if ($hasWedding)
            <x-ws.btn icon="sliders" id="open-allocations">Edit Allocations</x-ws.btn>
            <x-ws.btn variant="primary" icon="plus" size="lg" id="open-expense">Add New Expense</x-ws.btn>
        @endif
    </x-ws.page-header>

    {{-- Flash messages & validation errors --}}
    @if (session('status'))
        <div data-auto-dismiss="5000" role="status"
             class="flex items-center justify-between gap-3 rounded-xl border border-[#c7e2cc] bg-[#f2f9f3] px-4 py-2.5 text-[12px] font-medium text-[#1f5a2c]">
            <span class="inline-flex items-center gap-2">
                <x-ws.icon name="circle-check" :size="15" />
                <span>{{ session('status') }}</span>
            </span>
            <button type="button" data-dismiss-banner class="text-[#1f5a2c]/70 hover:text-[#1f5a2c] cursor-pointer" aria-label="Dismiss">
                <x-ws.icon name="x" :size="14" />
            </button>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert"
             class="flex items-start gap-2 rounded-xl border border-[#f2c6c9] bg-[#fdeef0] px-4 py-2.5 text-[12px] font-medium text-[#9c2b2e]">
            <x-ws.icon name="circle-alert" :size="15" class="mt-0.5 shrink-0" />
            <div>{{ $errors->first() }}</div>
        </div>
    @endif

    @if (! $hasWedding)
        <x-ws.card class="mx-auto max-w-xl px-6 py-12 text-center">
            <span class="mx-auto inline-flex size-14 items-center justify-center rounded-full bg-[#fae8e6] text-wine">
                <x-ws.icon name="wallet" :size="24" />
            </span>
            <h2 class="mt-4 font-serif text-[24px] font-semibold text-wine-dark">No Wedding Profile Found</h2>
            <p class="mx-auto mt-2 max-w-md text-[12.5px] leading-relaxed text-muted">
                Set up your wedding details first so we can link your budget ceiling, categories, and expense ledger to your celebration.
            </p>
            <div class="mt-6 flex justify-center gap-2.5">
                <x-ws.btn variant="primary" size="md" :href="route('profile.show')">Set Up Wedding Profile</x-ws.btn>
                <x-ws.btn variant="outline" size="md" :href="route('workspace.budget.recommendations')">Browse Recommendations</x-ws.btn>
            </div>
        </x-ws.card>
    @else
        {{-- KPI row --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ws.stat-card label="Total Budget Ceiling" :prefix="$currency" :value="$lkr($stats['total_budget'])" icon="banknote" iconTone="gold"
                :progress="$stats['committed_pct']"
                :sub="$stats['total_budget'] > 0 ? $stats['committed_pct'].'% committed across ledger' : 'Set your budget in Edit Allocations'" />

            <x-ws.stat-card label="Committed Expenses" :prefix="$currency" :value="$lkr($stats['committed_total'])" icon="tag" iconTone="rose" valueTone="ink">
                <x-ws.badge tone="gold" class="mt-2 normal-case">{{ $stats['expense_count'] }} {{ \Illuminate\Support\Str::plural('Ledger Entry', $stats['expense_count']) }}</x-ws.badge>
                <p class="mt-1.5 text-[10.5px] text-muted">
                    {{ $confirmedInquiriesCount }} confirmed {{ \Illuminate\Support\Str::plural('vendor inquiry', $confirmedInquiriesCount) }}
                </p>
            </x-ws.stat-card>

            <x-ws.stat-card label="Actual Payments Cleared" :prefix="$currency" :value="$lkr($stats['paid_total'])" icon="circle-check" iconTone="green" valueTone="green"
                :progress="$stats['paid_pct']" progressTone="green"
                :sub="$stats['escrow_total'] > 0 ? $currency.' '.$lkr($stats['escrow_total']).' recorded as escrow held' : 'Marked as paid in your ledger'" />

            <x-ws.stat-card label="Remaining Budget" :prefix="$currency" :value="$lkr(abs($stats['remaining_budget']))" icon="wallet"
                :iconTone="$remainingNegative ? 'rose' : 'gold'"
                :valueTone="$remainingNegative ? 'ink' : 'gold'">
                <x-ws.badge :tone="$remainingNegative ? 'red' : 'green'" class="mt-2 normal-case">
                    {{ $remainingNegative ? 'Over Budget' : ($stats['total_budget'] > 0 ? 'Within Ceiling' : 'Set Budget Ceiling') }}
                </x-ws.badge>
                <p class="mt-1.5 text-[10.5px] text-muted">
                    {{ $currency }} {{ $lkr($stats['remaining_unallocated']) }} unallocated across categories
                </p>
            </x-ws.stat-card>
        </div>

        {{-- Allocation + milestones --}}
        <div class="grid gap-5 lg:grid-cols-[1.65fr_1fr]">
            <x-ws.card class="p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <x-ws.section-title bar title="Category Allocation & Cap Limits" sub="Target category caps vs logged expenses" />
                    <x-ws.badge tone="gold" class="normal-case">{{ $categories->count() }} {{ \Illuminate\Support\Str::plural('Category', $categories->count()) }}</x-ws.badge>
                </div>

                @if ($categories->isEmpty())
                    <div class="mt-5 rounded-xl border border-dashed border-line bg-[#fbf3f1]/60 px-5 py-8 text-center">
                        <p class="text-[13px] font-semibold text-ink">No budget categories yet</p>
                        <p class="mx-auto mt-1 max-w-md text-[11.5px] text-muted">
                            Add your own categories in <strong>Edit Allocations</strong>, or start with the 5 standard wedding planning domains.
                        </p>
                        <div class="mt-4 flex flex-wrap justify-center gap-2">
                            <form method="POST" action="{{ route('workspace.budget.categories.defaults') }}">
                                @csrf
                                <x-ws.btn variant="primary" size="sm" type="submit" icon="sparkles">Add 5 Starter Categories</x-ws.btn>
                            </form>
                            <x-ws.btn variant="outline" size="sm" type="button" data-open-allocations>Create Custom</x-ws.btn>
                        </div>
                    </div>
                @else
                    <div class="mt-5 space-y-5">
                        @foreach ($categories as $c)
                            @php
                                $cap = (float) $c->allocated_amount;
                                $spent = (float) ($c->spent_amount ?? 0);
                                $pct = $cap > 0 ? min(100, (int) round(($spent / $cap) * 100)) : ($spent > 0 ? 100 : 0);
                                $diff = $cap - $spent;
                                $over = $cap > 0 && $diff < 0;
                                $noteTone = $over ? 'text-[#b3262f]' : ($cap > 0 && $diff > 0 ? 'text-[#2f7544]' : 'text-muted');
                                $noteText = $cap <= 0
                                    ? 'No cap set yet'
                                    : ($over
                                        ? $currency.' '.$lkr(abs($diff)).' Over Cap'
                                        : ($diff > 0 ? $currency.' '.$lkr($diff).' Remaining' : 'Fully Allocated'));
                            @endphp
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2 text-[12px]">
                                    <p class="flex items-center gap-2 font-semibold text-ink">
                                        <x-ws.icon :name="$c->icon ?: 'tag'" :size="13" class="text-wine" />
                                        {{ $c->name }}
                                        <x-ws.badge tone="gray" class="normal-case font-medium">{{ $pct }}% used</x-ws.badge>
                                    </p>
                                    <p class="font-semibold text-wine-dark">
                                        {{ $currency }} {{ $lkr($spent) }}
                                        <span class="font-normal text-muted">/ {{ $lkr($cap) }}</span>
                                    </p>
                                </div>
                                <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-[#f1e4e1]">
                                    <div class="h-full rounded-full {{ $over ? 'bg-[#b3262f]' : ($c->color ?: 'bg-wine') }}" style="width: {{ $pct }}%"></div>
                                </div>
                                <div class="mt-1 flex items-center justify-between text-[10.5px]">
                                    <span class="text-muted">{{ $c->vendor_note ?: ($c->expenses_count.' '.(\Illuminate\Support\Str::plural('expense', $c->expenses_count))) }}</span>
                                    <span class="font-medium {{ $noteTone }}">{{ $noteText }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-5 flex flex-wrap items-center justify-between gap-2 rounded-lg bg-[#fbf3f1] px-4 py-2.5 text-[11px]">
                        <span class="inline-flex items-center gap-2 font-semibold text-ink">
                            <x-ws.icon name="wallet" :size="13" class="text-[#a77a1f]" />
                            Total category caps: {{ $currency }} {{ $lkr($stats['allocated_total']) }}
                        </span>
                        <span class="font-semibold text-wine-dark">
                            {{ $stats['total_budget'] > 0 ? $currency.' '.$lkr($stats['remaining_unallocated']).' unallocated' : 'Set ceiling in Edit Allocations' }}
                        </span>
                    </div>
                @endif
            </x-ws.card>

            <x-ws.card class="p-5 sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <x-ws.section-title bar title="Upcoming Payment Milestones" sub="Pending and escrow-held entries by due date" />
                    <x-ws.icon name="calendar" :size="16" class="text-muted" />
                </div>

                @if ($milestones->isEmpty())
                    <div class="mt-5 rounded-xl bg-[#fbf3f1] px-4 py-8 text-center">
                        <p class="text-[12.5px] font-semibold text-ink">No upcoming dues</p>
                        <p class="mt-1 text-[11px] text-muted">Pending or escrow-held expenses with due dates will appear here.</p>
                    </div>
                @else
                    <div class="mt-5 space-y-3">
                        @foreach ($milestones as $m)
                            @php
                                $overdue = $m->isOverdue();
                                $dueSoon = $m->isDueSoon();
                                $dueText = $m->due_date
                                    ? ($overdue ? 'Overdue • '.$m->due_date->format('M j, Y') : 'Due '.$m->due_date->format('M j, Y'))
                                    : 'No due date set';
                                $dueTone = $overdue ? 'text-[#b3262f]' : ($dueSoon ? 'text-[#c47a14]' : 'text-muted');
                                $mBadge = $m->status === 'escrow'
                                    ? ['gold', 'Escrow Held']
                                    : ($overdue ? ['red', 'Overdue'] : ['gray', 'Pending Due']);
                            @endphp
                            <div class="flex items-center gap-3 rounded-xl bg-[#fbf3f1] p-3">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-white text-[#8a6410]">
                                    <x-ws.icon :name="$m->status === 'escrow' ? 'lock' : 'clock'" :size="14" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-[12px] font-semibold text-ink">{{ $m->description }}</p>
                                    <p class="truncate text-[10.5px] text-muted">{{ $m->vendor_name ?: ($m->category?->name ?? 'General Expense') }}</p>
                                    <p class="text-[10.5px] font-medium {{ $dueTone }}">{{ $dueText }}</p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="text-[13px] font-bold text-wine-dark">{{ $currency }} {{ $lkr($m->amount) }}</p>
                                    <x-ws.badge :tone="$mBadge[0]" class="mt-1 normal-case">{{ $mBadge[1] }}</x-ws.badge>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <p class="mt-5 flex items-center gap-2 border-t border-line/60 pt-3 text-[10.5px] text-muted">
                    <x-ws.icon name="info" :size="12" class="text-[#a77a1f]" />
                    Manual ledger tracking — online escrow payments will connect once configured.
                </p>
            </x-ws.card>
        </div>

        {{-- Ledger --}}
        <x-ws.card class="overflow-hidden">
            <div class="space-y-4 p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <x-ws.section-title title="Expenses & Receipts Ledger" sub="Your saved wedding expenses, payment status, and uploaded receipts" />
                    <div class="inline-flex flex-wrap rounded-lg bg-chip p-1 text-[11px] font-medium" id="ledger-tabs">
                        @foreach (['all' => 'All Records', 'paid' => 'Paid Cleared', 'pending' => 'Pending Due', 'escrow' => 'Escrow Held'] as $k => $label)
                            <button type="button" data-ledger-tab="{{ $k }}" class="rounded-md px-3 py-1.5 transition cursor-pointer {{ $k === $activeTab ? 'bg-white text-ink shadow-2xs' : 'text-muted hover:text-wine' }}">{{ $label }} (<span data-count="{{ $k }}">{{ $statusCounts[$k] }}</span>)</button>
                        @endforeach
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-[1fr_auto_auto_auto]">
                    <label class="relative"><span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2"><x-ws.icon name="search" :size="14" /></span>
                        <input id="ledger-search" type="search" placeholder="Search by description, vendor, or reference..." class="h-10 w-full rounded-lg border border-transparent bg-field pl-9 pr-3 text-[12px] outline-none placeholder:text-muted-2 focus:border-wine/40 focus:bg-white"></label>
                    <select id="ledger-category" class="h-10 rounded-lg bg-field px-3 text-[11.5px] outline-none sm:min-w-44">
                        <option value="">All Categories</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                        <option value="uncategorized">Uncategorized</option>
                    </select>
                    <select id="ledger-status" class="h-10 rounded-lg bg-field px-3 text-[11.5px] outline-none sm:min-w-32">
                        <option value="">All Statuses</option>
                        <option value="paid">Paid Cleared</option>
                        <option value="pending">Pending Due</option>
                        <option value="escrow">Escrow Held</option>
                    </select>
                    <button type="button" id="ledger-reset" class="inline-flex h-10 items-center gap-1.5 px-2 text-[11px] font-medium text-wine-dark hover:underline cursor-pointer"><x-ws.icon name="rotate" :size="12" /> Reset Filters</button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[960px] text-left text-[12px]">
                    <thead class="bg-[#fbf1ef] text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">
                        <tr>
                            <th class="px-6 py-3">Expense Description</th>
                            <th class="px-3 py-3">Category</th>
                            <th class="px-3 py-3">Vendor</th>
                            <th class="px-3 py-3">Date</th>
                            <th class="px-3 py-3 text-right">Amount ({{ $currency }})</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-3 py-3 text-center">Receipt</th>
                            <th class="px-6 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="ledger-body" class="divide-y divide-line/60">
                        @foreach ($expenses as $expense)
                            @php
                                $meta = $statusMeta[$expense->status] ?? $statusMeta['pending'];
                                $dateLabel = $expense->status === 'paid' && $expense->paid_at
                                    ? $expense->paid_at->format('M j, Y')
                                    : ($expense->due_date ? $expense->due_date->format('M j, Y') : 'Not scheduled');
                                $overdue = $expense->isOverdue();
                                $payload = [
                                    'id' => $expense->id,
                                    'description' => $expense->description,
                                    'budget_category_id' => $expense->budget_category_id,
                                    'vendor_id' => $expense->vendor_id,
                                    'vendor_name' => $expense->vendor_name ?? '',
                                    'reference' => $expense->reference ?? '',
                                    'amount' => (float) $expense->amount,
                                    'status' => $expense->status,
                                    'due_date' => $expense->due_date?->toDateString() ?? '',
                                    'paid_at' => $expense->paid_at?->toDateString() ?? '',
                                    'notes' => $expense->notes ?? '',
                                    'update_url' => route('workspace.budget.expenses.update', $expense),
                                ];
                            @endphp
                            <tr data-status="{{ $expense->status }}"
                                data-cat="{{ $expense->budget_category_id ?: 'uncategorized' }}"
                                data-amount="{{ (float) $expense->amount }}"
                                class="transition hover:bg-[#fff8f6]">
                                <td class="px-6 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <x-ws.icon :name="$expense->category?->icon ?: 'receipt'" :size="15" class="shrink-0 text-[#8a6410]" />
                                        <div>
                                            <p class="font-semibold text-ink">{{ $expense->description }}</p>
                                            <p class="text-[10.5px] text-muted">
                                                {{ $expense->reference ? 'Ref: '.$expense->reference : ($expense->notes ? \Illuminate\Support\Str::limit($expense->notes, 60) : 'Manual entry') }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3">
                                    <x-ws.badge :tone="$expense->status === 'escrow' ? 'gold' : 'gray'" class="normal-case font-medium">
                                        {{ $expense->category?->name ?? 'Uncategorized' }}
                                    </x-ws.badge>
                                </td>
                                <td class="px-3 font-medium text-ink">{{ $expense->vendor_name ?: '—' }}</td>
                                <td class="px-3 {{ $overdue ? 'font-semibold text-[#b3262f]' : 'text-muted' }}">{{ $dateLabel }}</td>
                                <td class="px-3 text-right font-bold text-wine-dark">{{ $currency }} {{ $lkr($expense->amount) }}</td>
                                <td class="px-3"><x-ws.badge :tone="$meta['tone']" :icon="$meta['icon']" class="normal-case">{{ $meta['label'] }}</x-ws.badge></td>
                                <td class="px-3 text-center">
                                    @if ($expense->receipt_path)
                                        <a href="{{ route('workspace.budget.expenses.receipt', $expense) }}"
                                           class="inline-flex rounded-md p-1.5 text-wine hover:bg-chip"
                                           title="Download receipt">
                                            <x-ws.icon name="receipt" :size="14" />
                                        </a>
                                    @else
                                        <span class="text-[10.5px] text-muted-2">—</span>
                                    @endif
                                </td>
                                <td class="px-6 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        @if ($expense->status === 'pending')
                                            <form method="POST" action="{{ route('workspace.budget.expenses.mark-paid', $expense) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="rounded-md bg-wine-dark px-2.5 py-1.5 text-[11px] font-semibold text-white hover:bg-wine-hover cursor-pointer">
                                                    Mark Paid
                                                </button>
                                            </form>
                                        @endif
                                        <button type="button"
                                                class="edit-expense-btn rounded-md p-1.5 text-muted hover:bg-chip hover:text-wine cursor-pointer"
                                                data-expense="{{ json_encode($payload) }}"
                                                title="Edit expense" aria-label="Edit {{ $expense->description }}">
                                            <x-ws.icon name="pen" :size="14" />
                                        </button>
                                        <button type="button"
                                                class="delete-expense-btn rounded-md p-1.5 text-muted hover:bg-[#fde3e3] hover:text-[#b3262f] cursor-pointer"
                                                data-name="{{ $expense->description }}"
                                                data-url="{{ route('workspace.budget.expenses.destroy', $expense) }}"
                                                title="Delete expense" aria-label="Delete {{ $expense->description }}">
                                            <x-ws.icon name="trash" :size="14" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        <tr id="ledger-empty" class="{{ $expenses->isEmpty() ? '' : 'hidden' }}">
                            <td colspan="8" class="px-6 py-10 text-center text-[12px] text-muted">
                                {{ $expenses->isEmpty() ? 'No expenses recorded yet. Click "Add New Expense" to log your first payment or due item.' : 'No transactions match your current filters.' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col items-center justify-between gap-3 bg-[#fbf1ef] px-6 py-3 text-[11px] text-muted sm:flex-row">
                <span class="inline-flex flex-wrap items-center gap-x-1">
                    <span id="ledger-showing">Showing 0 of {{ $expenses->count() }} ledger transactions</span>
                    <span id="ledger-sum-wrap"><span class="mx-1">•</span>Sum of matching rows: <b class="text-ink" id="ledger-sum">{{ $currency }} {{ $lkr($stats['committed_total']) }}</b></span>
                </span>
                <nav class="flex items-center gap-1 text-[11.5px]" aria-label="Ledger pagination">
                    <button type="button" id="ledger-prev" class="rounded-md px-2.5 py-1 font-medium text-muted hover:bg-chip disabled:opacity-60 cursor-pointer">Previous</button>
                    <span id="ledger-pages" class="flex items-center gap-1"></span>
                    <button type="button" id="ledger-next" class="rounded-md px-2.5 py-1 font-medium text-ink hover:bg-chip disabled:opacity-60 cursor-pointer">Next</button>
                </nav>
            </div>
        </x-ws.card>

        {{-- Add / Edit Expense Modal --}}
        <div id="expense-modal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/40 p-4 backdrop-blur-xs">
            <form id="expense-form" method="POST" action="{{ route('workspace.budget.expenses.store') }}" enctype="multipart/form-data"
                  class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-line bg-white p-6 shadow-2xl">
                @csrf
                <input type="hidden" name="_method" id="expense-method" value="POST">
                <div class="mb-4 flex items-center justify-between">
                    <h3 id="expense-modal-title" class="font-serif text-xl font-semibold text-wine-dark">Add New Expense</h3>
                    <button type="button" data-close-expense class="rounded-full p-1.5 text-muted hover:bg-chip cursor-pointer"><x-ws.icon name="x" :size="16" /></button>
                </div>
                <div class="space-y-3 text-[12px]">
                    <label class="block"><span class="mb-1 block font-semibold text-ink">Description *</span>
                        <input required name="description" id="exp-desc" class="h-10 w-full rounded-lg border border-line/60 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white" placeholder="e.g. Bridal bouquet deposit">
                    </label>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="block"><span class="mb-1 block font-semibold text-ink">Category</span>
                            <select name="budget_category_id" id="exp-category" class="h-10 w-full rounded-lg border border-line/60 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                                <option value="">Uncategorized</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block"><span class="mb-1 block font-semibold text-ink">Status *</span>
                            <select required name="status" id="exp-status" class="h-10 w-full rounded-lg border border-line/60 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                                <option value="pending">Pending Due</option>
                                <option value="paid">Paid Cleared</option>
                                <option value="escrow">Escrow Held</option>
                            </select>
                        </label>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="block"><span class="mb-1 block font-semibold text-ink">Amount ({{ $currency }}) *</span>
                            <input required name="amount" id="exp-amount" type="number" step="0.01" min="0.01" class="h-10 w-full rounded-lg border border-line/60 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                        </label>
                        <label class="block"><span class="mb-1 block font-semibold text-ink">Reference / Invoice #</span>
                            <input name="reference" id="exp-reference" class="h-10 w-full rounded-lg border border-line/60 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white" placeholder="Optional">
                        </label>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="block"><span class="mb-1 block font-semibold text-ink">Linked Vendor</span>
                            <select name="vendor_id" id="exp-vendor-id" class="h-10 w-full rounded-lg border border-line/60 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                                <option value="">None / Custom Vendor</option>
                                @foreach ($vendors as $v)
                                    <option value="{{ $v->id }}">{{ $v->business_name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block"><span class="mb-1 block font-semibold text-ink">Vendor Name</span>
                            <input name="vendor_name" id="exp-vendor-name" class="h-10 w-full rounded-lg border border-line/60 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white" placeholder="Optional custom name">
                        </label>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="block"><span class="mb-1 block font-semibold text-ink">Due Date</span>
                            <input name="due_date" id="exp-due" type="date" class="h-10 w-full rounded-lg border border-line/60 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                        </label>
                        <label class="block"><span class="mb-1 block font-semibold text-ink">Paid Date</span>
                            <input name="paid_at" id="exp-paid" type="date" class="h-10 w-full rounded-lg border border-line/60 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                        </label>
                    </div>
                    <label class="block"><span class="mb-1 block font-semibold text-ink">Receipt (PDF, JPG, PNG, WebP — max 4 MB)</span>
                        <input name="receipt" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="block w-full rounded-lg border border-line/60 bg-field px-3 py-2 text-[11.5px] file:mr-3 file:rounded-md file:border-0 file:bg-chip file:px-2.5 file:py-1 file:text-[11px] file:font-semibold file:text-wine-dark">
                    </label>
                    <label class="block"><span class="mb-1 block font-semibold text-ink">Notes</span>
                        <textarea name="notes" id="exp-notes" rows="2" maxlength="1000" class="w-full rounded-lg border border-line/60 bg-field px-3 py-2 outline-none focus:border-wine/40 focus:bg-white" placeholder="Optional payment notes"></textarea>
                    </label>
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <x-ws.btn variant="soft" type="button" data-close-expense>Cancel</x-ws.btn>
                    <x-ws.btn variant="primary" type="submit" id="expense-submit-btn">Save Expense</x-ws.btn>
                </div>
            </form>
        </div>

        {{-- Edit Allocations Modal --}}
        <div id="allocations-modal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/40 p-4 backdrop-blur-xs">
            <form method="POST" action="{{ route('workspace.budget.allocations.update') }}"
                  class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-line bg-white p-6 shadow-2xl">
                @csrf
                @method('PUT')
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h3 class="font-serif text-xl font-semibold text-wine-dark">Edit Budget Allocations</h3>
                        <p class="text-[11.5px] text-muted">Set your total wedding ceiling and cap limits per category.</p>
                    </div>
                    <button type="button" data-close-allocations class="rounded-full p-1.5 text-muted hover:bg-chip cursor-pointer"><x-ws.icon name="x" :size="16" /></button>
                </div>

                <label class="mb-4 block text-[12px]">
                    <span class="mb-1 block font-semibold text-ink">Total Wedding Budget Ceiling ({{ $currency }}) *</span>
                    <input required name="total_budget" type="number" step="0.01" min="0" value="{{ number_format((float) $stats['total_budget'], 2, '.', '') }}"
                           class="h-10 w-full rounded-lg border border-line/60 bg-field px-3 font-semibold text-wine-dark outline-none focus:border-wine/40 focus:bg-white">
                </label>

                <div class="space-y-2.5" id="alloc-rows">
                    @foreach ($categories as $idx => $cat)
                        <div class="alloc-row grid grid-cols-1 gap-2 rounded-xl bg-[#fbf3f1] p-3 sm:grid-cols-[1.4fr_1fr_auto]">
                            <input type="hidden" name="categories[{{ $idx }}][id]" value="{{ $cat->id }}">
                            <input type="hidden" name="categories[{{ $idx }}][icon]" value="{{ $cat->icon }}">
                            <input type="hidden" name="categories[{{ $idx }}][color]" value="{{ $cat->color }}">
                            <input required name="categories[{{ $idx }}][name]" value="{{ $cat->name }}" placeholder="Category name"
                                   class="h-9 rounded-lg border border-line/60 bg-white px-3 text-[12px] outline-none focus:border-wine/40">
                            <input required name="categories[{{ $idx }}][allocated_amount]" type="number" step="0.01" min="0" value="{{ number_format((float) $cat->allocated_amount, 2, '.', '') }}" placeholder="Cap ({{ $currency }})"
                                   class="h-9 rounded-lg border border-line/60 bg-white px-3 text-[12px] outline-none focus:border-wine/40">
                            <button type="button" class="remove-alloc-row inline-flex h-9 items-center justify-center rounded-lg px-2.5 text-muted hover:bg-[#fde3e3] hover:text-[#b3262f] cursor-pointer" title="Remove category">
                                <x-ws.icon name="trash" :size="14" />
                            </button>
                        </div>
                    @endforeach
                </div>

                <div class="mt-3">
                    <button type="button" id="add-alloc-row" class="inline-flex items-center gap-1.5 text-[12px] font-semibold text-wine hover:underline cursor-pointer">
                        <x-ws.icon name="plus" :size="13" /> Add Category
                    </button>
                </div>

                <div class="mt-5 flex justify-end gap-2">
                    <x-ws.btn variant="soft" type="button" data-close-allocations>Cancel</x-ws.btn>
                    <x-ws.btn variant="primary" type="submit">Save Allocations</x-ws.btn>
                </div>
            </form>
        </div>

        {{-- Delete Expense Confirmation Modal --}}
        <div id="delete-expense-modal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/40 p-4 backdrop-blur-xs">
            <form id="delete-expense-form" method="POST" action="" class="w-full max-w-md rounded-2xl border border-line bg-white p-6 shadow-2xl">
                @csrf
                @method('DELETE')
                <h3 class="font-serif text-xl font-semibold text-wine-dark">Delete Expense?</h3>
                <p class="mt-2 text-[12px] text-muted">Remove <strong id="delete-expense-name" class="text-ink"></strong> from your budget ledger? Any attached receipt will also be removed.</p>
                <div class="mt-5 flex justify-end gap-2">
                    <x-ws.btn variant="soft" type="button" data-close-delete>Cancel</x-ws.btn>
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-[#b3262f] px-4 py-2 text-[12px] font-semibold text-white hover:bg-[#97202e] cursor-pointer">
                        <x-ws.icon name="trash" :size="13" /> Delete
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection

@if ($hasWedding)
@push('scripts')
<script>
(() => {
    const currency = @json($currency);
    const storeUrl = @json(route('workspace.budget.expenses.store'));
    const root = document.getElementById('budget-hub');
    const tbody = document.getElementById('ledger-body');
    const search = document.getElementById('ledger-search');
    const categoryFilter = document.getElementById('ledger-category');
    const statusFilter = document.getElementById('ledger-status');
    const emptyRow = document.getElementById('ledger-empty');
    const showing = document.getElementById('ledger-showing');
    const sumWrap = document.getElementById('ledger-sum-wrap');
    const sumEl = document.getElementById('ledger-sum');
    const pagesWrap = document.getElementById('ledger-pages');
    const prevBtn = document.getElementById('ledger-prev');
    const nextBtn = document.getElementById('ledger-next');
    const perPage = 8;
    const state = { tab: @json($activeTab), page: 1 };

    const rows = () => tbody ? [...tbody.querySelectorAll('tr[data-status]')] : [];
    const lkr = (n) => currency + ' ' + Number(n || 0).toLocaleString('en-US');

    function matches(r) {
        const q = (search?.value || '').trim().toLowerCase();
        if (state.tab !== 'all' && r.dataset.status !== state.tab) return false;
        if (categoryFilter?.value && r.dataset.cat !== categoryFilter.value) return false;
        if (statusFilter?.value && r.dataset.status !== statusFilter.value) return false;
        if (q && !r.textContent.toLowerCase().includes(q)) return false;
        return true;
    }

    function renderPagination(pages) {
        if (!pagesWrap || !prevBtn || !nextBtn) return;
        pagesWrap.innerHTML = '';
        for (let i = 1; i <= pages; i++) {
            const b = document.createElement('button');
            b.type = 'button';
            b.textContent = i;
            b.className = 'size-7 rounded-md font-medium cursor-pointer ' + (i === state.page ? 'bg-wine-dark text-white' : 'text-ink hover:bg-chip');
            b.addEventListener('click', () => { state.page = i; apply(); });
            pagesWrap.appendChild(b);
        }
        prevBtn.disabled = state.page <= 1;
        nextBtn.disabled = state.page >= pages;
    }

    function apply() {
        const all = rows();
        const filtered = all.filter(matches);
        const pages = Math.max(1, Math.ceil(filtered.length / perPage));
        state.page = Math.min(Math.max(1, state.page), pages);
        const start = (state.page - 1) * perPage;
        const shown = new Set(filtered.slice(start, start + perPage));
        all.forEach(r => r.classList.toggle('hidden', !shown.has(r)));
        emptyRow?.classList.toggle('hidden', filtered.length > 0);
        renderPagination(pages);

        if (!filtered.length) {
            if (showing) showing.textContent = all.length === 0 ? 'No expenses recorded yet.' : 'No transactions match your current filters.';
            sumWrap?.classList.add('hidden');
        } else {
            const from = start + 1;
            const to = Math.min(start + perPage, filtered.length);
            if (showing) showing.textContent = `Showing ${from}–${to} of ${filtered.length} ledger transactions`;
            sumWrap?.classList.remove('hidden');
            if (sumEl) sumEl.textContent = lkr(filtered.reduce((t, r) => t + (Number(r.dataset.amount) || 0), 0));
        }
    }

    function setTab(tab) {
        state.tab = tab;
        state.page = 1;
        root?.querySelectorAll('[data-ledger-tab]').forEach(x => {
            const active = x.dataset.ledgerTab === tab;
            x.classList.toggle('bg-white', active);
            x.classList.toggle('text-ink', active);
            x.classList.toggle('shadow-2xs', active);
            x.classList.toggle('text-muted', !active);
        });
        apply();
    }

    root?.querySelectorAll('[data-ledger-tab]').forEach(b => b.addEventListener('click', () => setTab(b.dataset.ledgerTab)));
    search?.addEventListener('input', () => { state.page = 1; apply(); });
    categoryFilter?.addEventListener('change', () => { state.page = 1; apply(); });
    statusFilter?.addEventListener('change', () => { state.page = 1; apply(); });
    prevBtn?.addEventListener('click', () => { if (state.page > 1) { state.page--; apply(); } });
    nextBtn?.addEventListener('click', () => { state.page++; apply(); });
    document.getElementById('ledger-reset')?.addEventListener('click', () => {
        if (search) search.value = '';
        if (categoryFilter) categoryFilter.value = '';
        if (statusFilter) statusFilter.value = '';
        setTab('all');
    });

    // Add / Edit Expense Modal
    const expModal = document.getElementById('expense-modal');
    const expForm = document.getElementById('expense-form');
    const expMethod = document.getElementById('expense-method');
    const expTitle = document.getElementById('expense-modal-title');
    const expSubmit = document.getElementById('expense-submit-btn');
    const toggleExp = (open) => { expModal?.classList.toggle('hidden', !open); expModal?.classList.toggle('flex', open); };

    document.getElementById('open-expense')?.addEventListener('click', () => {
        expForm.action = storeUrl;
        expMethod.value = 'POST';
        expTitle.textContent = 'Add New Expense';
        expSubmit.textContent = 'Save Expense';
        expForm.reset();
        toggleExp(true);
        document.getElementById('exp-desc')?.focus();
    });

    document.querySelectorAll('.edit-expense-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const data = JSON.parse(btn.dataset.expense || '{}');
            expForm.action = data.update_url || storeUrl;
            expMethod.value = 'PUT';
            expTitle.textContent = 'Edit Expense';
            expSubmit.textContent = 'Update Expense';
            document.getElementById('exp-desc').value = data.description || '';
            document.getElementById('exp-category').value = data.budget_category_id || '';
            document.getElementById('exp-status').value = data.status || 'pending';
            document.getElementById('exp-amount').value = data.amount ?? '';
            document.getElementById('exp-reference').value = data.reference || '';
            document.getElementById('exp-vendor-id').value = data.vendor_id || '';
            document.getElementById('exp-vendor-name').value = data.vendor_name || '';
            document.getElementById('exp-due').value = data.due_date || '';
            document.getElementById('exp-paid').value = data.paid_at || '';
            document.getElementById('exp-notes').value = data.notes || '';
            toggleExp(true);
        });
    });

    expModal?.querySelectorAll('[data-close-expense]').forEach(b => b.addEventListener('click', () => toggleExp(false)));
    expModal?.addEventListener('click', (e) => e.target === expModal && toggleExp(false));

    // Edit Allocations Modal
    const allocModal = document.getElementById('allocations-modal');
    const allocRows = document.getElementById('alloc-rows');
    const toggleAlloc = (open) => { allocModal?.classList.toggle('hidden', !open); allocModal?.classList.toggle('flex', open); };
    document.getElementById('open-allocations')?.addEventListener('click', () => toggleAlloc(true));
    document.querySelectorAll('[data-open-allocations]').forEach(b => b.addEventListener('click', () => toggleAlloc(true)));
    allocModal?.querySelectorAll('[data-close-allocations]').forEach(b => b.addEventListener('click', () => toggleAlloc(false)));
    allocModal?.addEventListener('click', (e) => e.target === allocModal && toggleAlloc(false));

    let nextIndex = allocRows ? allocRows.querySelectorAll('.alloc-row').length : 0;
    document.getElementById('add-alloc-row')?.addEventListener('click', () => {
        if (!allocRows) return;
        const row = document.createElement('div');
        row.className = 'alloc-row grid grid-cols-1 gap-2 rounded-xl bg-[#fbf3f1] p-3 sm:grid-cols-[1.4fr_1fr_auto]';
        row.innerHTML = `
            <input required name="categories[${nextIndex}][name]" placeholder="Category name" class="h-9 rounded-lg border border-line/60 bg-white px-3 text-[12px] outline-none focus:border-wine/40">
            <input required name="categories[${nextIndex}][allocated_amount]" type="number" step="0.01" min="0" value="0" placeholder="Cap (${currency})" class="h-9 rounded-lg border border-line/60 bg-white px-3 text-[12px] outline-none focus:border-wine/40">
            <button type="button" class="remove-alloc-row inline-flex h-9 items-center justify-center rounded-lg px-2.5 text-muted hover:bg-[#fde3e3] hover:text-[#b3262f] cursor-pointer" title="Remove category">✕</button>
        `;
        allocRows.appendChild(row);
        nextIndex++;
    });

    allocRows?.addEventListener('click', (e) => {
        const rm = e.target.closest('.remove-alloc-row');
        if (rm) rm.closest('.alloc-row')?.remove();
    });

    // Delete Expense Modal
    const delModal = document.getElementById('delete-expense-modal');
    const delForm = document.getElementById('delete-expense-form');
    const delName = document.getElementById('delete-expense-name');
    const toggleDel = (open) => { delModal?.classList.toggle('hidden', !open); delModal?.classList.toggle('flex', open); };
    document.querySelectorAll('.delete-expense-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            delForm.action = btn.dataset.url || '';
            delName.textContent = btn.dataset.name || 'this expense';
            toggleDel(true);
        });
    });
    delModal?.querySelectorAll('[data-close-delete]').forEach(b => b.addEventListener('click', () => toggleDel(false)));
    delModal?.addEventListener('click', (e) => e.target === delModal && toggleDel(false));

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            toggleExp(false);
            toggleAlloc(false);
            toggleDel(false);
        }
    });

    apply();
})();
</script>
@endpush
@endif
