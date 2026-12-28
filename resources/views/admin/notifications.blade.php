@extends('layouts.admin')

@section('title', 'Notifications - WeddingSphere Admin')

@section('content')
@php
    $toneBorder = [
        'gold' => 'border-l-[#c08628]',
        'red' => 'border-l-[#c43d4b]',
        'wine' => 'border-l-wine-dark',
        'green' => 'border-l-[#2f7544]',
    ];
    $toneIconBg = [
        'gold' => 'bg-[#fdebc9] text-[#8a6410]',
        'red' => 'bg-[#fde0e0] text-[#c43d4b]',
        'wine' => 'bg-[#f6e3e0] text-wine',
        'green' => 'bg-[#e0efe2] text-[#2f7544]',
    ];
    $toneBadge = ['gold' => 'gold', 'red' => 'red', 'wine' => 'wine', 'green' => 'green'];
    $filterUrl = fn (string $cat, bool $unread = false) => route('admin.notifications', array_filter([
        'category' => $cat !== 'all' ? $cat : null,
        'unread' => $unread ? 1 : null,
    ]));
    $readCount = $counts['all']['total'] - $counts['all']['unread'];
@endphp

<div class="space-y-5" data-admin-async>
    <x-admin.page-header
        crumb="Notifications"
        title="Notifications"
        description="New vendor applications and verification document uploads that need an administrator review.">
        @if ($counts['all']['unread'] > 0)
            <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                @csrf
                <button type="submit" class="inline-flex h-8 cursor-pointer items-center gap-2 rounded-lg bg-wine-dark px-3.5 text-[11px] font-semibold text-white transition hover:bg-wine">
                    <x-ws.icon name="check-check" :size="13" /> Mark all as read
                </button>
            </form>
        @endif
        <a href="{{ route('admin.vendor-applications') }}"
           class="inline-flex h-8 items-center gap-2 rounded-lg bg-[#f2ede5] px-3.5 text-[11px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            <x-ws.icon name="clipboard-clock" :size="13" class="text-muted" /> Vendor applications
        </a>
    </x-admin.page-header>

    @if (session('status'))
        <div role="status" data-async-flash class="rounded-xl border border-[#cfe3d1] bg-[#e8efe9] px-4 py-3 text-[11.5px] font-medium text-[#2f7544]">
            {{ session('status') }}
        </div>
    @endif

    <section class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Notification statistics">
        <x-ws.stat-card
            label="Unread"
            :value="$counts['all']['unread']"
            icon="bell"
            iconTone="red"
            :sub="$counts['all']['unread'] > 0 ? 'Waiting for review' : 'You are all caught up'"
            :subTone="$counts['all']['unread'] > 0 ? 'red' : 'green'" />
        <x-ws.stat-card
            label="Applications"
            :value="$counts['application']['total']"
            icon="file-text"
            iconTone="gold"
            valueTone="ink"
            sub="New applications and document uploads"
            subTone="muted" />
        <x-ws.stat-card
            label="Read"
            :value="$readCount"
            icon="check-check"
            iconTone="green"
            valueTone="ink"
            sub="Alerts you have already opened"
            subTone="muted" />
        <x-ws.stat-card
            label="Total Alerts"
            :value="$counts['all']['total']"
            icon="mail"
            iconTone="gray"
            valueTone="ink"
            sub="All notifications in your inbox"
            subTone="muted" />
    </section>

    <div class="grid items-start gap-5 xl:grid-cols-[1fr_340px]">
        {{-- Feed --}}
        <div class="space-y-4" data-async-region="feed" data-async-links>
            <div class="flex flex-col justify-between gap-3 rounded-xl border border-line/70 bg-white px-4 py-3 lg:flex-row lg:items-center">
                <div class="flex flex-wrap gap-2" aria-label="Notification categories">
                    @foreach ($visibleCategories as $tab)
                        <x-ws.pill :active="$category === $tab" :href="$filterUrl($tab, $unreadOnly)">
                            {{ $categoryLabels[$tab] }} ({{ $counts[$tab]['total'] }})
                        </x-ws.pill>
                    @endforeach
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-ws.pill :active="$unreadOnly" :href="$filterUrl($category, ! $unreadOnly)">
                        Unread only ({{ $counts['all']['unread'] }})
                    </x-ws.pill>
                    @if ($category !== 'all' || $unreadOnly)
                        <a href="{{ route('admin.notifications') }}" class="text-[11px] font-medium text-muted underline underline-offset-2 hover:text-wine">Clear filters</a>
                    @endif
                </div>
            </div>

            <div class="space-y-3" id="admin-notif-feed">
                @forelse ($notifications as $notification)
                    @php
                        $data = $notification->data;
                        $tone = in_array($data['tone'] ?? 'wine', ['gold', 'red', 'wine', 'green'], true) ? $data['tone'] : 'wine';
                        $isUnread = $notification->read_at === null;
                        $icon = $data['icon'] ?? 'bell';
                    @endphp
                    <article class="rounded-xl border border-line/70 border-l-4 bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition hover:shadow-sm {{ $isUnread ? ($toneBorder[$tone] ?? 'border-l-wine-dark') : 'border-l-transparent' }}">
                        <div class="flex gap-3.5">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $toneIconBg[$tone] ?? $toneIconBg['wine'] }}">
                                <x-ws.icon :name="$icon" :size="18" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="flex flex-wrap items-center gap-2">
                                        <x-ws.badge :tone="$toneBadge[$tone] ?? 'gray'" class="normal-case">{{ $data['tag'] ?? 'Update' }}</x-ws.badge>
                                        <span class="inline-flex items-center gap-1 text-[10.5px] font-medium text-muted">
                                            @if ($isUnread)<span class="size-1.5 rounded-full bg-wine" aria-label="Unread"></span>@endif
                                            {{ $data['reference'] ?? '' }}
                                        </span>
                                    </p>
                                    <time class="text-[10.5px] text-muted" datetime="{{ $notification->created_at?->toIso8601String() }}" title="{{ $notification->created_at?->format('M j, Y g:i A') }}">
                                        {{ $notification->created_at?->diffForHumans() }}
                                    </time>
                                </div>
                                <h3 class="mt-1.5 text-[14px] font-bold text-ink">{{ $data['title'] ?? 'Notification' }}</h3>
                                <p class="mt-1 whitespace-pre-line text-[12px] leading-relaxed text-muted">{{ $data['body'] ?? '' }}</p>
                                <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if (! empty($data['action_url']))
                                            <form method="POST" action="{{ route('admin.notifications.open', $notification->id) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex cursor-pointer items-center gap-1.5 rounded-md px-3 py-1.5 text-[11px] font-semibold transition {{ $isUnread ? 'bg-wine-dark text-white hover:bg-wine' : 'bg-chip text-[#4e3c42] hover:bg-[#ecdcd9]' }}">
                                                    <x-ws.icon name="arrow-right" :size="12" />
                                                    {{ $data['action_label'] ?? 'Open' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                    @if ($isUnread)
                                        <form method="POST" action="{{ route('admin.notifications.read', $notification->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="inline-flex cursor-pointer items-center gap-1 text-[10.5px] text-muted hover:text-wine">
                                                <x-ws.icon name="check" :size="11" /> Mark as read
                                            </button>
                                        </form>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[10.5px] text-[#2f7544]">
                                            <x-ws.icon name="check" :size="11" /> Read
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-line bg-white px-4 py-12 text-center">
                        <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-[#f6e3e0] text-wine"><x-ws.icon name="bell" :size="20" /></span>
                        <p class="mt-3 text-[13.5px] font-semibold text-ink">
                            {{ ($category !== 'all' || $unreadOnly) ? 'No notifications match this filter.' : 'You are all caught up.' }}
                        </p>
                        <p class="mt-1 text-[11.5px] text-muted">
                            {{ ($category !== 'all' || $unreadOnly) ? 'Try another category or clear the filters.' : 'New vendor applications and verification document uploads will show up here.' }}
                        </p>
                    </div>
                @endforelse
            </div>

            @if ($notifications->isNotEmpty())
                <div class="flex flex-col items-center justify-between gap-3 rounded-xl border border-line/70 bg-white px-4 py-3 text-[11px] text-muted sm:flex-row">
                    <span>
                        Showing <b class="text-ink">{{ $notifications->firstItem() }}-{{ $notifications->lastItem() }}</b>
                        of <b class="text-ink">{{ $notifications->total() }}</b>
                    </span>
                    {{ $notifications->links('vendor.pagination.ws') }}
                </div>
            @endif
        </div>

        {{-- Side column --}}
        <div class="space-y-4">
            <x-ws.card class="p-5">
                <h2 class="inline-flex items-center gap-2 font-serif text-[18px] font-semibold text-wine-dark">
                    <x-ws.icon name="link" :size="16" /> Quick links
                </h2>
                <p class="mt-1 text-[11px] text-muted">Jump to the pages where these updates come from.</p>
                <ul class="mt-4 space-y-2">
                    @foreach ([
                        ['clipboard-clock', 'Vendor applications', 'Review new applications and documents', route('admin.vendor-applications')],
                        ['history', 'Audit log', 'Check the recorded administrative history', route('admin.audit')],
                        ['layout-grid', 'Admin overview', 'Return to the admin console home', route('admin.overview')],
                    ] as [$icon, $title, $hint, $url])
                        <li>
                            <a href="{{ $url }}" class="flex items-center gap-3 rounded-xl bg-[#fbf3f1] px-3.5 py-3 transition hover:bg-[#f6e7e3]">
                                <x-ws.icon :name="$icon" :size="16" class="shrink-0 text-wine" />
                                <span class="min-w-0 flex-1">
                                    <span class="block text-[12px] font-bold text-ink">{{ $title }}</span>
                                    <span class="block text-[10.5px] text-muted">{{ $hint }}</span>
                                </span>
                                <x-ws.icon name="chevron-right" :size="12" class="text-muted" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </x-ws.card>

            <x-ws.card class="p-5">
                <h2 class="inline-flex items-center gap-2 font-serif text-[18px] font-semibold text-wine-dark">
                    <x-ws.icon name="bell" :size="16" /> What triggers alerts
                </h2>
                <ul class="mt-3 space-y-2.5 text-[11.5px] text-muted">
                    <li class="flex gap-2">
                        <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-[#c08628]"></span>
                        <span><b class="font-semibold text-ink">New vendor applications.</b> A vendor completes registration and submits a live application for review.</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-[#c08628]"></span>
                        <span><b class="font-semibold text-ink">Verification document uploads.</b> A vendor uploads or replaces a document on a live application.</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-[#c08628]"></span>
                        <span><b class="font-semibold text-ink">Decision replies go to vendors.</b> Approval, rejection and document review alerts are sent to the vendor notification center.</span>
                    </li>
                </ul>
            </x-ws.card>
        </div>
    </div>
</div>
@endsection
