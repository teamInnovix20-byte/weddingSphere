@extends('layouts.admin')

@section('title', 'Reviews & Reports - WeddingSphere Admin')

@section('content')
@php
    $isReviews = $activeTab === 'reviews';

    $reviewBadges = [
        'published' => ['label' => 'Published', 'cls' => 'bg-[#e4efe6] text-[#2f7544]'],
        'flagged' => ['label' => 'Flagged', 'cls' => 'bg-gold-bg text-gold-ink'],
        'hidden' => ['label' => 'Hidden', 'cls' => 'bg-[#fde3e3] text-[#b3303f]'],
    ];

    $reportStatusBadges = [
        'open' => ['label' => 'Open', 'cls' => 'bg-[#fde3e3] text-[#b3303f]'],
        'investigating' => ['label' => 'Investigating', 'cls' => 'bg-gold-bg text-gold-ink'],
        'resolved' => ['label' => 'Resolved', 'cls' => 'bg-[#e4efe6] text-[#2f7544]'],
        'dismissed' => ['label' => 'Dismissed', 'cls' => 'bg-chip text-muted'],
    ];

    $severityBadges = [
        'high' => 'bg-[#fde3e3] text-[#b3303f]',
        'medium' => 'bg-gold-bg text-gold-ink',
        'low' => 'bg-chip text-muted',
    ];
@endphp

<div>
    {{-- ============ Page Header ============ --}}
    <x-admin.page-header
        crumb="Reviews & Reports"
        title="Reviews &amp; Compliance Reports"
        description="Moderate couple reviews, preserve authentic storefront ratings, and resolve compliance or booking dispute reports.">
        <a href="{{ $isReviews ? route('admin.reviews-reports.reviews.export') : route('admin.reviews-reports.reports.export') }}"
           class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            <x-admin.icon name="download" :size="14" class="text-muted" />
            {{ $isReviews ? 'Export Reviews CSV' : 'Export Reports CSV' }}
        </a>
        <button type="button" data-open-new-report
                class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
            <x-admin.icon name="shield-alert" :size="14" /> Log Compliance Report
        </button>
    </x-admin.page-header>

    @if (session('status'))
        <div role="status" class="mt-4 rounded-xl border border-[#cfe3d4] bg-[#e8efe9] px-4 py-3 text-[11.5px] font-medium text-[#2f7544]">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mt-4 rounded-xl border border-[#f5c2c7] bg-[#fde3e3] px-4 py-3 text-[11.5px] font-medium text-[#b3303f]">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- ============ Tabs ============ --}}
    <div class="mt-5 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white p-2 shadow-[0_1px_3px_rgba(92,19,46,.06)]" role="tablist">
        <div class="flex gap-1.5 overflow-x-auto">
            <a href="{{ route('admin.reviews-reports', ['tab' => 'reviews']) }}"
               role="tab" aria-selected="{{ $isReviews ? 'true' : 'false' }}"
               class="group inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-4 py-2 text-[12px] font-medium text-[#4a3a3f] transition hover:bg-chip aria-selected:bg-wine-dark aria-selected:font-semibold aria-selected:text-white aria-selected:shadow-md aria-selected:shadow-wine/20">
                <x-admin.icon name="star" :size="14" />
                Reviews Moderation
                <span class="rounded-full bg-chip px-1.5 py-px text-[9.5px] font-bold text-muted group-aria-selected:bg-gold-bg group-aria-selected:text-gold-ink">{{ $kpis['review_total'] }}</span>
            </a>
            <a href="{{ route('admin.reviews-reports', ['tab' => 'reports']) }}"
               role="tab" aria-selected="{{ ! $isReviews ? 'true' : 'false' }}"
               class="group inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-4 py-2 text-[12px] font-medium text-[#4a3a3f] transition hover:bg-chip aria-selected:bg-wine-dark aria-selected:font-semibold aria-selected:text-white aria-selected:shadow-md aria-selected:shadow-wine/20">
                <x-admin.icon name="message-alert" :size="14" />
                Reports &amp; Disputes
                <span class="rounded-full {{ $kpis['open_reports'] > 0 ? 'bg-[#fde3e3] text-[#b3303f]' : 'bg-chip text-muted' }} px-1.5 py-px text-[9.5px] font-bold group-aria-selected:bg-gold-bg group-aria-selected:text-gold-ink">{{ $kpis['open_reports'] }} Open</span>
            </a>
        </div>

        <a href="{{ route('admin.audit', ['domain' => 'int']) }}" class="inline-flex items-center gap-1.5 px-2.5 text-[11px] font-semibold text-wine hover:text-wine-dark">
            Compliance Audit Logs <x-admin.icon name="arrow-right" :size="12" />
        </a>
    </div>

    {{-- ============ KPI Strip ============ --}}
    <section class="mt-4 grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Moderation summary">
        @if ($isReviews)
            <article class="relative min-h-[112px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-chip"></span>
                <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Total Reviews</p>
                <p class="mt-3 font-serif text-[36px] font-semibold leading-none text-wine-dark">{{ $kpis['review_total'] }}</p>
                <p class="mt-2 text-[10px] text-muted">All couple testimonials submitted</p>
                <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="star" :size="16" /></span>
            </article>

            <article class="relative min-h-[112px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <span class="pointer-events-none absolute -bottom-3 right-0 h-11 w-28 rounded-tl-[70px] bg-bg-soft"></span>
                <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Platform Avg Rating</p>
                <p class="mt-3 font-serif text-[36px] font-semibold leading-none text-ink">{{ number_format($kpis['avg_rating'], 2) }} <span class="text-lg text-[#c48b20]">★</span></p>
                <p class="mt-2 text-[10px] text-muted">Computed across published reviews</p>
                <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-gold-bg text-gold-ink"><x-admin.icon name="award" :size="16" /></span>
            </article>

            <article class="relative min-h-[112px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-[#e4ece6]"></span>
                <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Verified Reviews</p>
                <p class="mt-3 font-serif text-[36px] font-semibold leading-none text-[#2f7544]">{{ $kpis['verified_count'] }}</p>
                <p class="mt-2 text-[10px] text-muted">Confirmed couple booking badges</p>
                <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-[#e4efe6] text-[#2f7544]"><x-admin.icon name="badge-check" :size="16" /></span>
            </article>

            <article class="relative min-h-[112px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-[#fde3e3]/60"></span>
                <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Flagged / Hidden</p>
                <p class="mt-3 font-serif text-[36px] font-semibold leading-none text-[#b3303f]">{{ $kpis['flagged_hidden_count'] }}</p>
                <p class="mt-2 text-[10px] text-muted">{{ $kpis['flagged_count'] }} flagged &middot; {{ $kpis['hidden_count'] }} hidden</p>
                <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-[#fde3e3] text-[#b3303f]"><x-admin.icon name="shield-alert" :size="16" /></span>
            </article>
        @else
            <article class="relative min-h-[112px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-[#fde3e3]/60"></span>
                <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Active Queue</p>
                <p class="mt-3 font-serif text-[36px] font-semibold leading-none text-[#b3303f]">{{ $kpis['open_reports'] }}</p>
                <p class="mt-2 text-[10px] text-muted">Open &amp; under investigation</p>
                <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-[#fde3e3] text-[#b3303f]"><x-admin.icon name="message-alert" :size="16" /></span>
            </article>

            <article class="relative min-h-[112px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-gold-bg/70"></span>
                <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">High Severity Open</p>
                <p class="mt-3 font-serif text-[36px] font-semibold leading-none text-[#735a22]">{{ $kpis['high_severity_open'] }}</p>
                <p class="mt-2 text-[10px] text-muted">Priority compliance attention</p>
                <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-gold-bg text-gold-ink"><x-admin.icon name="triangle-alert" :size="16" /></span>
            </article>

            <article class="relative min-h-[112px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-[#e4ece6]"></span>
                <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Resolved Reports</p>
                <p class="mt-3 font-serif text-[36px] font-semibold leading-none text-[#2f7544]">{{ $kpis['resolved_reports'] }}</p>
                <p class="mt-2 text-[10px] text-muted">Action completed &amp; logged</p>
                <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-[#e4efe6] text-[#2f7544]"><x-admin.icon name="circle-check" :size="16" /></span>
            </article>

            <article class="relative min-h-[112px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-chip"></span>
                <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Dismissed</p>
                <p class="mt-3 font-serif text-[36px] font-semibold leading-none text-ink">{{ $kpis['dismissed_reports'] }}</p>
                <p class="mt-2 text-[10px] text-muted">{{ $kpis['report_total'] }} total logged reports</p>
                <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="gavel" :size="16" /></span>
            </article>
        @endif
    </section>

    {{-- ============ Main Table Panel ============ --}}
    <section class="mt-5 rounded-xl bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
        @if ($isReviews)
            <form method="GET" action="{{ route('admin.reviews-reports') }}" class="grid gap-3 md:grid-cols-[1fr_auto_auto_auto_auto]">
                <input type="hidden" name="tab" value="reviews">
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search vendor, couple name, review title or comment..."
                       class="h-9 rounded-lg border border-line/80 bg-[#fbf8f6] px-3 text-[11.5px] outline-none focus:border-wine focus:bg-white">
                <select name="status" class="h-9 rounded-lg border border-line/80 bg-[#fbf8f6] px-2.5 text-[11.5px] outline-none">
                    <option value="all" @selected($filters['status'] === 'all')>All Statuses</option>
                    @foreach (\App\Models\VendorReview::MODERATION_STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="verified" class="h-9 rounded-lg border border-line/80 bg-[#fbf8f6] px-2.5 text-[11.5px] outline-none">
                    <option value="all" @selected($filters['verified'] === 'all')>All Verification</option>
                    <option value="verified" @selected($filters['verified'] === 'verified')>Verified Only</option>
                    <option value="unverified" @selected($filters['verified'] === 'unverified')>Unverified Only</option>
                </select>
                <select name="rating" class="h-9 rounded-lg border border-line/80 bg-[#fbf8f6] px-2.5 text-[11.5px] outline-none">
                    <option value="all" @selected($filters['rating'] === 'all')>All Ratings</option>
                    <option value="low" @selected($filters['rating'] === 'low')>Low (1–2.5★)</option>
                    <option value="mid" @selected($filters['rating'] === 'mid')>Moderate (2.5–3.9★)</option>
                    <option value="high" @selected($filters['rating'] === 'high')>High (4–5★)</option>
                </select>
                <button type="submit" class="h-9 cursor-pointer rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white hover:bg-wine">Filter</button>
            </form>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[820px] border-collapse text-left text-[12px]">
                    <thead>
                        <tr class="border-b border-line/80 text-[10px] font-semibold uppercase tracking-[.08em] text-muted">
                            <th class="py-2.5 pr-4">Vendor &amp; Reviewer</th>
                            <th class="py-2.5 pr-4">Rating</th>
                            <th class="py-2.5 pr-4">Review Content</th>
                            <th class="py-2.5 pr-4">Status</th>
                            <th class="py-2.5 text-right">Moderation Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/50">
                        @forelse ($reviews as $review)
                            @php
                                $rStatus = $review->moderation_status ?: 'published';
                                $rBadge = $reviewBadges[$rStatus] ?? $reviewBadges['published'];
                            @endphp
                            <tr class="align-top hover:bg-[#fbf8f6]/70">
                                <td class="py-3 pr-4">
                                    <span class="block font-semibold text-ink">{{ $review->vendor?->business_name ?? 'Vendor #'.$review->vendor_id }}</span>
                                    <span class="block text-[11px] text-muted">By {{ $review->couple_name }}</span>
                                    @if ($review->event_meta)
                                        <span class="block text-[10px] text-muted-2">{{ $review->event_meta }}</span>
                                    @endif
                                </td>
                                <td class="py-3 pr-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-gold-bg px-2.5 py-0.5 text-[11px] font-bold text-gold-ink">
                                        {{ number_format((float) $review->rating, 1) }} ★
                                    </span>
                                    @if ($review->is_verified)
                                        <span class="mt-1 block text-[10px] font-semibold text-[#2f7544]">✓ Verified Couple</span>
                                    @else
                                        <span class="mt-1 block text-[10px] text-muted-2">Unverified</span>
                                    @endif
                                </td>
                                <td class="max-w-md py-3 pr-4">
                                    <p class="font-semibold text-ink">{{ $review->title }}</p>
                                    <p class="mt-0.5 text-[11.5px] leading-relaxed text-muted">{{ \Illuminate\Support\Str::limit($review->body, 150) }}</p>
                                    @if ($review->moderation_note)
                                        <p class="mt-1 rounded bg-chip px-2 py-1 text-[10.5px] text-wine-dark">
                                            <b>Admin Note:</b> {{ $review->moderation_note }}
                                        </p>
                                    @endif
                                </td>
                                <td class="py-3 pr-4 whitespace-nowrap">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $rBadge['cls'] }}">{{ $rBadge['label'] }}</span>
                                    <span class="mt-1 block text-[10px] text-muted-2">{{ $review->created_at?->format('M j, Y') }}</span>
                                </td>
                                <td class="py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex flex-wrap justify-end gap-1.5">
                                        <form method="POST" action="{{ route('admin.reviews-reports.reviews.moderate', $review) }}">
                                            @csrf
                                            <input type="hidden" name="action" value="{{ $review->is_verified ? 'unverify' : 'verify' }}">
                                            <button type="submit" class="h-7 cursor-pointer rounded-md bg-[#f2ede5] px-2.5 text-[10.5px] font-semibold text-ink hover:bg-chip">
                                                {{ $review->is_verified ? 'Unverify' : 'Verify' }}
                                            </button>
                                        </form>
                                        @if ($rStatus !== 'flagged')
                                            <button type="button"
                                                    data-moderate-review
                                                    data-action-url="{{ route('admin.reviews-reports.reviews.moderate', $review) }}"
                                                    data-mode="flag"
                                                    data-review-label="Flag Review #{{ $review->id }} by {{ $review->couple_name }}"
                                                    class="h-7 cursor-pointer rounded-md bg-gold-bg px-2.5 text-[10.5px] font-semibold text-gold-ink hover:opacity-85">
                                                Flag
                                            </button>
                                        @endif
                                        @if ($rStatus !== 'hidden')
                                            <button type="button"
                                                    data-moderate-review
                                                    data-action-url="{{ route('admin.reviews-reports.reviews.moderate', $review) }}"
                                                    data-mode="hide"
                                                    data-review-label="Hide Review #{{ $review->id }} by {{ $review->couple_name }}"
                                                    class="h-7 cursor-pointer rounded-md bg-[#fde3e3] px-2.5 text-[10.5px] font-semibold text-[#b3303f] hover:opacity-85">
                                                Hide
                                            </button>
                                        @else
                                            <form method="POST" action="{{ route('admin.reviews-reports.reviews.moderate', $review) }}">
                                                @csrf
                                                <input type="hidden" name="action" value="restore">
                                                <button type="submit" class="h-7 cursor-pointer rounded-md bg-[#e4efe6] px-2.5 text-[10.5px] font-semibold text-[#2f7544] hover:opacity-85">
                                                    Restore
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-[12px] text-muted">No vendor reviews matched your filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($reviews->hasPages())
                <div class="mt-4 border-t border-line/60 pt-3">{{ $reviews->links() }}</div>
            @endif
        @else
            <form method="GET" action="{{ route('admin.reviews-reports') }}" class="grid gap-3 md:grid-cols-[1fr_auto_auto_auto_auto]">
                <input type="hidden" name="tab" value="reports">
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search reference, title, vendor or description..."
                       class="h-9 rounded-lg border border-line/80 bg-[#fbf8f6] px-3 text-[11.5px] outline-none focus:border-wine focus:bg-white">
                <select name="report_status" class="h-9 rounded-lg border border-line/80 bg-[#fbf8f6] px-2.5 text-[11.5px] outline-none">
                    <option value="all" @selected($filters['report_status'] === 'all')>All Statuses</option>
                    @foreach (\App\Models\ModerationReport::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected($filters['report_status'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="severity" class="h-9 rounded-lg border border-line/80 bg-[#fbf8f6] px-2.5 text-[11.5px] outline-none">
                    <option value="all" @selected($filters['severity'] === 'all')>All Severities</option>
                    @foreach (\App\Models\ModerationReport::SEVERITIES as $key => $label)
                        <option value="{{ $key }}" @selected($filters['severity'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="category" class="h-9 rounded-lg border border-line/80 bg-[#fbf8f6] px-2.5 text-[11.5px] outline-none">
                    <option value="all" @selected($filters['category'] === 'all')>All Categories</option>
                    @foreach (\App\Models\ModerationReport::CATEGORIES as $key => $label)
                        <option value="{{ $key }}" @selected($filters['category'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="h-9 cursor-pointer rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white hover:bg-wine">Filter</button>
            </form>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[840px] border-collapse text-left text-[12px]">
                    <thead>
                        <tr class="border-b border-line/80 text-[10px] font-semibold uppercase tracking-[.08em] text-muted">
                            <th class="py-2.5 pr-4">Ref &amp; Severity</th>
                            <th class="py-2.5 pr-4">Category &amp; Target</th>
                            <th class="py-2.5 pr-4">Issue Details</th>
                            <th class="py-2.5 pr-4">Status</th>
                            <th class="py-2.5 text-right">Workflow Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/50">
                        @forelse ($reports as $report)
                            @php
                                $stBadge = $reportStatusBadges[$report->status] ?? $reportStatusBadges['open'];
                                $sevCls = $severityBadges[$report->severity] ?? $severityBadges['medium'];
                            @endphp
                            <tr class="align-top hover:bg-[#fbf8f6]/70">
                                <td class="py-3 pr-4 whitespace-nowrap">
                                    <span class="block font-mono text-[11.5px] font-bold text-wine-dark">{{ $report->reference_code }}</span>
                                    <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[9.5px] font-bold {{ $sevCls }}">{{ $report->severityLabel() }}</span>
                                </td>
                                <td class="py-3 pr-4">
                                    <span class="block font-semibold text-ink">{{ $report->categoryLabel() }}</span>
                                    <span class="block text-[10.5px] text-muted">
                                        {{ $report->targetTypeLabel() }}
                                        @if ($report->vendor)
                                            &middot; {{ $report->vendor->business_name }}
                                        @endif
                                    </span>
                                </td>
                                <td class="max-w-md py-3 pr-4">
                                    <p class="font-semibold text-ink">{{ $report->title }}</p>
                                    <p class="mt-0.5 text-[11.5px] text-muted">{{ \Illuminate\Support\Str::limit($report->description, 150) }}</p>
                                    @if ($report->resolution_note)
                                        <p class="mt-1 rounded bg-[#e8efe9] px-2 py-1 text-[10.5px] text-[#2f7544]">
                                            <b>Resolution{{ $report->resolutionActionLabel() ? ' ('.$report->resolutionActionLabel().')' : '' }}:</b>
                                            {{ $report->resolution_note }}
                                        </p>
                                    @endif
                                </td>
                                <td class="py-3 pr-4 whitespace-nowrap">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $stBadge['cls'] }}">{{ $stBadge['label'] }}</span>
                                    <span class="mt-1 block text-[10px] text-muted-2">{{ $report->created_at?->format('M j, Y') }}</span>
                                </td>
                                <td class="py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex flex-wrap justify-end gap-1.5">
                                        @if ($report->status === 'open')
                                            <form method="POST" action="{{ route('admin.reviews-reports.reports.update', $report) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="investigating">
                                                <button type="submit" class="h-7 cursor-pointer rounded-md bg-gold-bg px-2.5 text-[10.5px] font-semibold text-gold-ink hover:opacity-85">
                                                    Investigate
                                                </button>
                                            </form>
                                        @endif
                                        @if ($report->isActionable())
                                            <button type="button"
                                                    data-resolve-report
                                                    data-action-url="{{ route('admin.reviews-reports.reports.update', $report) }}"
                                                    data-report-ref="{{ $report->reference_code }}"
                                                    data-has-review="{{ $report->vendor_review_id ? '1' : '0' }}"
                                                    class="h-7 cursor-pointer rounded-md bg-wine-dark px-2.5 text-[10.5px] font-semibold text-white hover:bg-wine">
                                                Resolve / Dismiss
                                            </button>
                                        @elseif ($report->resolvedBy)
                                            <span class="text-[10.5px] text-muted">By {{ $report->resolvedBy->name }}</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-[12px] text-muted">No compliance reports logged yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($reports->hasPages())
                <div class="mt-4 border-t border-line/60 pt-3">{{ $reports->links() }}</div>
            @endif
        @endif
    </section>
</div>

{{-- Review Moderation Note Modal (Flag / Hide) --}}
<div id="review-moderate-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-[2px]">
    <div class="w-full max-w-md rounded-2xl border border-line bg-white p-6 shadow-xl">
        <div class="flex items-center justify-between gap-2">
            <h2 id="review-modal-title" class="font-serif text-[20px] font-semibold text-wine-dark">Moderate Review</h2>
            <button type="button" data-close-review-modal class="cursor-pointer rounded-lg p-1 text-muted hover:bg-chip"><x-admin.icon name="x" :size="16" /></button>
        </div>
        <p id="review-modal-sub" class="mt-1 text-[11.5px] text-muted"></p>

        <form id="review-modal-form" method="POST" action="#" class="mt-4 space-y-4">
            @csrf
            <input type="hidden" name="action" id="review-modal-action" value="flag">
            <label class="block text-[11.5px]">
                <span class="mb-1 block font-semibold text-ink">Moderation Note</span>
                <textarea name="moderation_note" rows="3" maxlength="500" placeholder="Reason for flagging or hiding this review (visible in Admin audit logs)..."
                          class="w-full rounded-lg border border-line/80 bg-[#fbf8f6] p-3 text-[12px] outline-none focus:border-wine focus:bg-white"></textarea>
            </label>
            <div class="flex justify-end gap-2">
                <button type="button" data-close-review-modal class="h-9 cursor-pointer rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink">Cancel</button>
                <button type="submit" id="review-modal-submit" class="h-9 cursor-pointer rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white hover:bg-wine">Confirm</button>
            </div>
        </form>
    </div>
</div>

{{-- Log New Compliance Report Modal --}}
<div id="new-report-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-[2px]">
    <div class="w-full max-w-lg rounded-2xl border border-line bg-white p-6 shadow-xl">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-serif text-[20px] font-semibold text-wine-dark">Log Compliance / Dispute Report</h2>
            <button type="button" data-close-new-report class="cursor-pointer rounded-lg p-1 text-muted hover:bg-chip"><x-admin.icon name="x" :size="16" /></button>
        </div>

        <form method="POST" action="{{ route('admin.reviews-reports.reports.store') }}" class="mt-4 space-y-3.5">
            @csrf
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="block text-[11.5px]">
                    <span class="mb-1 block font-semibold text-ink">Target Type *</span>
                    <select name="target_type" required class="h-9 w-full rounded-lg border border-line/80 bg-[#fbf8f6] px-2.5 outline-none focus:border-wine focus:bg-white">
                        @foreach (\App\Models\ModerationReport::TARGET_TYPES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-[11.5px]">
                    <span class="mb-1 block font-semibold text-ink">Severity *</span>
                    <select name="severity" required class="h-9 w-full rounded-lg border border-line/80 bg-[#fbf8f6] px-2.5 outline-none focus:border-wine focus:bg-white">
                        @foreach (\App\Models\ModerationReport::SEVERITIES as $key => $label)
                            <option value="{{ $key }}" @selected($key === 'medium')>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <label class="block text-[11.5px]">
                    <span class="mb-1 block font-semibold text-ink">Category *</span>
                    <select name="category" required class="h-9 w-full rounded-lg border border-line/80 bg-[#fbf8f6] px-2.5 outline-none focus:border-wine focus:bg-white">
                        @foreach (\App\Models\ModerationReport::CATEGORIES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-[11.5px]">
                    <span class="mb-1 block font-semibold text-ink">Linked Vendor (optional)</span>
                    <select name="vendor_id" class="h-9 w-full rounded-lg border border-line/80 bg-[#fbf8f6] px-2.5 outline-none focus:border-wine focus:bg-white">
                        <option value="">None / General</option>
                        @foreach ($vendorsList as $v)
                            <option value="{{ $v->id }}">{{ $v->business_name }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <label class="block text-[11.5px]">
                <span class="mb-1 block font-semibold text-ink">Linked Review (optional)</span>
                <select name="vendor_review_id" class="h-9 w-full rounded-lg border border-line/80 bg-[#fbf8f6] px-2.5 outline-none focus:border-wine focus:bg-white">
                    <option value="">None</option>
                    @foreach ($recentReviewsList as $rev)
                        <option value="{{ $rev->id }}">#{{ $rev->id }} — {{ $rev->vendor?->business_name }} ({{ $rev->couple_name }}, {{ number_format((float) $rev->rating, 1) }}★)</option>
                    @endforeach
                </select>
            </label>

            <label class="block text-[11.5px]">
                <span class="mb-1 block font-semibold text-ink">Report Summary Title *</span>
                <input type="text" name="title" required maxlength="180" placeholder="e.g. Suspected duplicate review or off-platform invoice dispute"
                       class="h-9 w-full rounded-lg border border-line/80 bg-[#fbf8f6] px-3 outline-none focus:border-wine focus:bg-white">
            </label>

            <label class="block text-[11.5px]">
                <span class="mb-1 block font-semibold text-ink">Investigation Notes &amp; Details *</span>
                <textarea name="description" rows="3" required maxlength="2000" placeholder="Record evidence, booking reference, or complaint summary..."
                          class="w-full rounded-lg border border-line/80 bg-[#fbf8f6] p-3 outline-none focus:border-wine focus:bg-white"></textarea>
            </label>

            <div class="flex justify-end gap-2 pt-1">
                <button type="button" data-close-new-report class="h-9 cursor-pointer rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink">Cancel</button>
                <button type="submit" class="h-9 cursor-pointer rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white hover:bg-wine">Create Report</button>
            </div>
        </form>
    </div>
</div>

{{-- Resolve / Dismiss Report Modal --}}
<div id="resolve-report-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-[2px]">
    <div class="w-full max-w-md rounded-2xl border border-line bg-white p-6 shadow-xl">
        <div class="flex items-center justify-between gap-2">
            <h2 id="resolve-modal-title" class="font-serif text-[20px] font-semibold text-wine-dark">Resolve Compliance Report</h2>
            <button type="button" data-close-resolve-report class="cursor-pointer rounded-lg p-1 text-muted hover:bg-chip"><x-admin.icon name="x" :size="16" /></button>
        </div>

        <form id="resolve-modal-form" method="POST" action="#" class="mt-4 space-y-3.5">
            @csrf
            @method('PATCH')
            <label class="block text-[11.5px]">
                <span class="mb-1 block font-semibold text-ink">Decision Status *</span>
                <select name="status" required class="h-9 w-full rounded-lg border border-line/80 bg-[#fbf8f6] px-2.5 outline-none focus:border-wine focus:bg-white">
                    <option value="resolved">Resolved (Action Taken / Completed)</option>
                    <option value="dismissed">Dismissed (No Violation Found)</option>
                </select>
            </label>
            <label class="block text-[11.5px]">
                <span class="mb-1 block font-semibold text-ink">Enforcement Outcome</span>
                <select name="resolution_action" id="resolve-action-select" class="h-9 w-full rounded-lg border border-line/80 bg-[#fbf8f6] px-2.5 outline-none focus:border-wine focus:bg-white">
                    @foreach (\App\Models\ModerationReport::RESOLUTION_ACTIONS as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-[11.5px]">
                <span class="mb-1 block font-semibold text-ink">Resolution Note</span>
                <textarea name="resolution_note" rows="3" maxlength="2000" placeholder="Document findings and actions taken..."
                          class="w-full rounded-lg border border-line/80 bg-[#fbf8f6] p-3 outline-none focus:border-wine focus:bg-white"></textarea>
            </label>
            <div class="flex justify-end gap-2 pt-1">
                <button type="button" data-close-resolve-report class="h-9 cursor-pointer rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink">Cancel</button>
                <button type="submit" class="h-9 cursor-pointer rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white hover:bg-wine">Save Decision</button>
            </div>
        </form>
    </div>
</div>

<script>
(() => {
    const revModal = document.getElementById('review-moderate-modal');
    const revForm = document.getElementById('review-modal-form');
    const revTitle = document.getElementById('review-modal-title');
    const revSub = document.getElementById('review-modal-sub');
    const revAction = document.getElementById('review-modal-action');

    document.querySelectorAll('[data-moderate-review]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!revModal || !revForm) return;
            const mode = btn.dataset.mode || 'flag';
            revForm.action = btn.dataset.actionUrl || '#';
            revAction.value = mode;
            revTitle.textContent = mode === 'hide' ? 'Hide Review from Storefront' : 'Flag Review for Compliance';
            revSub.textContent = btn.dataset.reviewLabel || '';
            revModal.classList.remove('hidden');
            revModal.classList.add('flex');
        });
    });

    revModal?.addEventListener('click', (e) => {
        if (e.target === revModal || e.target.closest('[data-close-review-modal]')) {
            revModal.classList.add('hidden');
            revModal.classList.remove('flex');
        }
    });

    const newRepModal = document.getElementById('new-report-modal');
    document.querySelectorAll('[data-open-new-report]').forEach((btn) => {
        btn.addEventListener('click', () => {
            newRepModal?.classList.remove('hidden');
            newRepModal?.classList.add('flex');
        });
    });
    newRepModal?.addEventListener('click', (e) => {
        if (e.target === newRepModal || e.target.closest('[data-close-new-report]')) {
            newRepModal.classList.add('hidden');
            newRepModal.classList.remove('flex');
        }
    });

    const resModal = document.getElementById('resolve-report-modal');
    const resForm = document.getElementById('resolve-modal-form');
    const resTitle = document.getElementById('resolve-modal-title');
    document.querySelectorAll('[data-resolve-report]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!resModal || !resForm) return;
            resForm.action = btn.dataset.actionUrl || '#';
            resTitle.textContent = 'Resolve ' + (btn.dataset.reportRef || 'Compliance Report');
            resModal.classList.remove('hidden');
            resModal.classList.add('flex');
        });
    });
    resModal?.addEventListener('click', (e) => {
        if (e.target === resModal || e.target.closest('[data-close-resolve-report]')) {
            resModal.classList.add('hidden');
            resModal.classList.remove('flex');
        }
    });
})();
</script>
@endsection
