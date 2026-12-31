{{-- Admin sidebar: fixed on desktop (lg+), slide-in drawer on tablet / phone --}}
@php
    // Resolve a named route, or fall back to "#" while that page is not built yet.
    // Later admin features only need to register a route with the name shown below
    // and the sidebar link becomes live automatically (no sidebar edit needed).
    $to = fn (?string $name, array|string|null $params = null) => ($name && \Illuminate\Support\Facades\Route::has($name)) ? route($name, $params ?? []) : '#';

    $reviewsReportsOpenCount = 0;
    $vendorApplicationsPendingCount = 0;
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('moderation_reports')) {
            $reviewsReportsOpenCount += \App\Models\ModerationReport::query()
                ->whereIn('status', [\App\Models\ModerationReport::STATUS_OPEN, \App\Models\ModerationReport::STATUS_INVESTIGATING])
                ->count();
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('vendor_reviews') && \Illuminate\Support\Facades\Schema::hasColumn('vendor_reviews', 'moderation_status')) {
            $reviewsReportsOpenCount += \App\Models\VendorReview::query()
                ->where('moderation_status', \App\Models\VendorReview::STATUS_FLAGGED)
                ->count();
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('vendor_applications')) {
            $vendorApplicationsPendingCount = \App\Models\VendorApplication::query()
                ->whereIn('record_origin', array_keys(\App\Models\VendorApplication::ORIGINS))
                ->whereIn('status', ['pending', 'documents_requested'])
                ->count();
        }
    } catch (\Throwable) {
        $reviewsReportsOpenCount = 0;
        $vendorApplicationsPendingCount = 0;
    }

    $nav = [
        ['title' => 'Core', 'items' => [
            ['label' => 'Overview', 'icon' => 'layout-grid', 'route' => 'admin.overview'],
            ['label' => 'Analytics & Intelligence', 'icon' => 'trending-up', 'route' => 'admin.analytics'],
        ]],
        ['title' => 'Directory & Governance', 'items' => [
            ['label' => 'Couple Management', 'icon' => 'heart', 'route' => 'admin.couples'],
            array_filter([
                'label' => 'Vendor Applications',
                'icon' => 'user-check',
                'route' => 'admin.vendor-applications',
                'badge' => $vendorApplicationsPendingCount > 0 ? (string) $vendorApplicationsPendingCount : null,
                'badgeTone' => 'gold',
            ], fn ($v) => $v !== null),
            ['label' => 'Vendor Management', 'icon' => 'store', 'route' => 'admin.vendors'],
            ['label' => 'Categories', 'icon' => 'shapes', 'route' => 'admin.categories'],
        ]],
        ['title' => 'Commerce & Transactions', 'items' => [
            ['label' => 'Bookings Oversight', 'icon' => 'calendar-check', 'route' => 'admin.bookings'],
            ['label' => 'Payment Management', 'icon' => 'landmark', 'route' => 'admin.payments'],
            ['label' => 'Tax Invoices & Payouts', 'icon' => 'receipt', 'route' => 'admin.invoices-payouts'],
        ]],
        ['title' => 'Integrity & Compliance', 'items' => [
            array_filter([
                'label' => 'Reviews & Reports',
                'icon' => 'message-alert',
                'route' => 'admin.reviews-reports',
                'badge' => $reviewsReportsOpenCount > 0 ? (string) $reviewsReportsOpenCount : null,
                'badgeTone' => 'red',
            ], fn ($v) => $v !== null),
            ['label' => 'Document Vault', 'icon' => 'shield-check', 'route' => 'admin.document-vault'],
            ['label' => 'System Activity & Audit Logs', 'icon' => 'history', 'route' => 'admin.audit'],
        ]],
        ['title' => 'System', 'items' => [
            ['label' => 'Platform Settings & Fee Rules', 'icon' => 'settings', 'route' => 'admin.platform-settings'],
        ]],
    ];

    // add href + active state to every item
    foreach ($nav as $g => $group) {
        foreach ($group['items'] as $i => $item) {
            $name = $item['route'] ?? null;
            $patterns = $item['match'] ?? ($name ? [$name, $name.'.*'] : []);
            $nav[$g]['items'][$i]['href'] = $to($name, $item['params'] ?? null);
            $nav[$g]['items'][$i]['active'] = $patterns !== [] && request()->routeIs(...$patterns);
        }
    }
@endphp

<aside id="adminSidebar"
       class="fixed inset-y-0 left-0 z-50 flex w-[272px] -translate-x-full flex-col border-r border-line/70 bg-white transition-transform duration-300 lg:w-[252px] lg:translate-x-0">

    {{-- Operations centre switcher --}}
    <div class="flex items-start justify-between bg-bg-soft px-4 pb-3 pt-3.5">
        <div class="min-w-0">
            <span class="block text-[9.5px] font-bold uppercase tracking-[.08em] text-wine-dark/80">Operations Center</span>
            <span class="mt-1 flex items-center gap-2 text-[14px] font-semibold text-wine-dark">
                <x-admin.icon name="nodes" :size="16" class="text-wine" /> WeddingSphere Admin
            </span>
        </div>
        <div class="flex items-center gap-2 pt-0.5">
            <button type="button" class="text-muted-2 lg:hidden" data-admin-menu-close aria-label="Close menu"><x-admin.icon name="x" :size="16" /></button>
        </div>
    </div>

    {{-- Navigation --}}
    <nav class="flex-1 overflow-y-auto px-2.5 pb-3 pt-4" aria-label="Admin navigation">
        @foreach ($nav as $group)
            <p class="{{ $loop->first ? '' : 'mt-4' }} px-2 pb-1.5 text-[9.5px] font-semibold uppercase tracking-[.1em] text-muted-2">{{ $group['title'] }}</p>
            <ul class="space-y-0.5">
                @foreach ($group['items'] as $item)
                    @php $active = $item['active'] ?? false; @endphp
                    <li>
                        <a href="{{ $item['href'] }}" @if($active) aria-current="page" @endif
                           @if($item['href'] === '#') data-soon title="This page is built in a later feature" @endif
                           class="flex min-h-[36px] items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-[12px] leading-snug transition
                                  {{ $active ? 'bg-wine font-medium text-white shadow-[0_4px_10px_rgba(115,47,70,.25)]' : 'text-[#4a3a3f] hover:bg-chip hover:text-wine' }}">
                            <x-admin.icon :name="$item['icon']" :size="15" class="shrink-0" />
                            <span class="min-w-0 flex-1 break-words">{{ $item['label'] }}</span>
                            @isset($item['badge'])
                                <span class="inline-flex min-w-[18px] shrink-0 items-center justify-center rounded-full px-1.5 py-px text-[9.5px] font-bold
                                             {{ ($item['badgeTone'] ?? '') === 'gold' ? 'bg-gold-bg text-gold-ink' : 'bg-[#fde0e0] text-[#c43d4b]' }}">{{ $item['badge'] }}</span>
                            @endisset
                        </a>
                    </li>
                @endforeach
                @if ($group['title'] === 'System')
                    <li>
                        <x-settings.sidebar-group variant="admin" label="Account Settings" />
                    </li>
                @endif
            </ul>
        @endforeach
    </nav>

    {{-- Signed-in administrator / session footer --}}
    @php
        $admin = auth()->user();
    @endphp
    <div class="bg-bg-soft px-3 pb-3 pt-3">
        <div class="flex items-center gap-1.5 rounded-md bg-white px-2.5 py-1.5 text-[9.5px] text-muted">
            <x-admin.icon name="shield-check" :size="11" class="shrink-0" /> Authenticated Admin session
        </div>
        <div class="mt-2.5 flex items-end justify-between gap-2 px-0.5">
            <div class="min-w-0 text-[9.5px] leading-snug text-muted">
                <strong class="block truncate text-[10.5px] font-semibold text-ink">{{ $admin?->name ?? 'Administrator' }}</strong>
                <span class="block truncate">{{ $admin?->email ?? 'Admin account' }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                @csrf
                <button type="submit" class="inline-flex cursor-pointer items-center gap-1 text-[10.5px] font-semibold text-ink transition hover:text-wine">
                    <x-admin.icon name="log-out" :size="12" /> Exit
                </button>
            </form>
        </div>
    </div>
</aside>

{{-- Placeholder links (pages not built yet) show a small notice instead of jumping to the top --}}
<script>
    (function () {
        var timer, note;
        document.querySelectorAll('#adminSidebar a[data-soon]').forEach(function (a) {
            a.addEventListener('click', function (e) {
                e.preventDefault();
                if (!note) {
                    note = document.createElement('div');
                    note.setAttribute('role', 'status');
                    note.className = 'pointer-events-none fixed bottom-4 left-1/2 z-[70] -translate-x-1/2 rounded-lg bg-wine-dark px-4 py-2.5 text-[12px] font-medium text-white shadow-xl transition-opacity duration-300';
                    document.body.appendChild(note);
                }
                note.textContent = a.textContent.trim().replace(/\s+\d+$/, '') + ' - this page is built in a later feature.';
                note.style.opacity = '1';
                clearTimeout(timer);
                timer = setTimeout(function () { note.style.opacity = '0'; }, 2600);
            });
        });
    })();
</script>
