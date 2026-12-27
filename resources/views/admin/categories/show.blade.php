@extends('layouts.admin')

@section('title', $category->name.' - Categories - WeddingSphere Admin')

@section('content')
@php
    $clsStyles = [
        'portfolio' => 'bg-chip text-wine-dark',
        'service' => 'bg-gold-bg text-gold-ink',
        'rental' => 'bg-[#e8eff3] text-[#355a6e]',
    ];
    $clsStyle = $clsStyles[$category->classification] ?? 'bg-chip text-muted';
    $districtLabels = \App\Models\Vendor::LOCATIONS;
@endphp

<div>
    {{-- ============ Local breadcrumb + header ============ --}}
    <section class="rounded-xl border border-line/70 bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5">
        <nav aria-label="Breadcrumb" class="flex min-w-0 flex-wrap items-center gap-1.5 text-[10.5px] text-muted">
            <a href="{{ route('admin.overview') }}" class="transition hover:text-wine">Admin</a>
            <x-admin.icon name="chevron-right" :size="10" class="text-muted-2" />
            <a href="{{ route('admin.categories') }}" class="transition hover:text-wine">Categories</a>
            <x-admin.icon name="chevron-right" :size="10" class="text-muted-2" />
            <strong class="min-w-0 break-words font-semibold text-wine-dark">{{ $category->name }}</strong>
        </nav>

        <div class="mt-3 flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
            <div class="flex min-w-0 items-start gap-3.5">
                <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-xl bg-chip text-wine">
                    <x-admin.icon :name="$category->icon ?: 'shapes'" :size="22" />
                </span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="font-serif text-[24px] font-semibold leading-tight text-wine-dark sm:text-[26px]">{{ $category->name }}</h1>
                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[9.5px] font-bold {{ $clsStyle }}">{{ $category->classificationLabel() }}</span>
                        @if ($category->is_active)
                            <span class="inline-flex items-center gap-1 rounded-full bg-[#e4efe6] px-2.5 py-1 text-[9.5px] font-bold text-[#3b7a52]">
                                <x-admin.icon name="circle-check" :size="11" /> Active
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full bg-chip px-2.5 py-1 text-[9.5px] font-bold text-muted">
                                <x-admin.icon name="archive" :size="11" /> Inactive
                            </span>
                        @endif
                    </div>
                    <p class="mt-1 text-[11.5px] text-muted">
                        <span title="Stable machine-readable identifier used in URLs and existing records">Slug:</span> <code class="rounded bg-bg-soft px-1.5 py-0.5 font-mono text-ink">{{ $category->slug }}</code>
                        &middot; <span title="Lower numbers appear earlier in category listings">Display order:</span> <strong class="font-semibold text-ink">{{ $category->sort_order }}</strong>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 xl:shrink-0 xl:flex-nowrap" role="group" aria-label="Category actions">
                <a href="{{ route('admin.categories') }}"
                   class="inline-flex h-9 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
                    <x-admin.icon name="chevron-left" :size="14" class="text-muted" /> Back to Categories
                </a>
                <button type="button" data-edit-open
                        class="inline-flex h-9 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
                    <x-admin.icon name="pen" :size="13" class="text-muted" /> Edit
                </button>
                @if ($category->is_active)
                    <button type="button" data-status-open
                            class="inline-flex h-9 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg bg-white px-3.5 text-[11.5px] font-semibold text-[#b3303f] ring-1 ring-line/70 transition hover:bg-[#fddcdc]">
                        Deactivate
                    </button>
                @else
                    <button type="button" data-status-open
                            class="inline-flex h-9 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg bg-wine-dark px-3.5 text-[11.5px] font-semibold text-white transition hover:bg-wine">
                        Activate
                    </button>
                @endif
            </div>
        </div>
    </section>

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

    {{-- ============ Main 2-column grid ============ --}}
    <div class="mt-5 grid items-start gap-4 xl:grid-cols-[minmax(0,1.75fr)_minmax(0,1fr)] xl:gap-5">

        {{-- Left column --}}
        <div class="min-w-0 space-y-4">
            {{-- Category metadata --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5">
                <h2 class="font-serif text-[18px] font-semibold text-wine-dark">Category Details</h2>
                <dl class="mt-4 grid gap-x-6 gap-y-3.5 sm:grid-cols-2">
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Category Name</dt>
                        <dd class="mt-0.5 text-[12px] font-medium text-ink">{{ $category->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Stable Slug</dt>
                        <dd class="mt-0.5 font-mono text-[11.5px] text-ink">{{ $category->slug }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Classification</dt>
                        <dd class="mt-0.5 text-[12px] font-medium text-ink">{{ $category->classificationLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Icon Key</dt>
                        <dd class="mt-0.5 inline-flex items-center gap-1.5 text-[11.5px] text-ink">
                            <x-admin.icon :name="$category->icon ?: 'shapes'" :size="14" class="text-wine" />
                            <span>{{ $iconChoices[$category->icon] ?? ($category->icon ?: 'Default') }}</span>
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Description</dt>
                        <dd class="mt-0.5 text-[12px] leading-relaxed text-ink">
                            {{ filled($category->description) ? $category->description : 'No description provided.' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Created</dt>
                        <dd class="mt-0.5 text-[11.5px] text-muted">{{ $category->created_at?->format('M j, Y g:i A') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Last Updated</dt>
                        <dd class="mt-0.5 text-[11.5px] text-muted">{{ $category->updated_at?->format('M j, Y g:i A') ?? '—' }}</dd>
                    </div>
                </dl>
            </section>

            {{-- Usage statistics --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5">
                <h2 class="font-serif text-[18px] font-semibold text-wine-dark">Usage Statistics</h2>

                <p class="mt-3 text-[9.5px] font-bold uppercase tracking-[.1em] text-muted-2">Vendor Listings</p>
                <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="rounded-lg bg-field p-3 ring-1 ring-line/60">
                        <p class="text-[9.5px] font-semibold text-muted">Total</p>
                        <p class="mt-1 font-serif text-[26px] font-semibold leading-none text-wine-dark">{{ $vendorStats['total'] }}</p>
                    </div>
                    <div class="rounded-lg bg-field p-3 ring-1 ring-line/60">
                        <p class="text-[9.5px] font-semibold text-muted">Approved</p>
                        <p class="mt-1 font-serif text-[26px] font-semibold leading-none text-ink">{{ $vendorStats['approved'] }}</p>
                    </div>
                    <div class="rounded-lg bg-field p-3 ring-1 ring-line/60">
                        <p class="text-[9.5px] font-semibold text-muted">Publicly Visible</p>
                        <p class="mt-1 font-serif text-[26px] font-semibold leading-none text-[#3b7a52]">{{ $vendorStats['public'] }}</p>
                    </div>
                    <div class="rounded-lg bg-field p-3 ring-1 ring-line/60">
                        <p class="text-[9.5px] font-semibold text-muted">Pending</p>
                        <p class="mt-1 font-serif text-[26px] font-semibold leading-none text-gold-ink">{{ $vendorStats['pending'] }}</p>
                    </div>
                </div>

                <p class="mt-5 text-[9.5px] font-bold uppercase tracking-[.1em] text-muted-2">Vendor Applications</p>
                <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-5">
                    <div class="rounded-lg bg-field p-3 ring-1 ring-line/60">
                        <p class="text-[9.5px] font-semibold text-muted">Total</p>
                        <p class="mt-1 font-serif text-[22px] font-semibold leading-none text-ink">{{ $applicationStats['total'] }}</p>
                    </div>
                    <div class="rounded-lg bg-field p-3 ring-1 ring-line/60">
                        <p class="text-[9.5px] font-semibold text-muted">Pending</p>
                        <p class="mt-1 font-serif text-[22px] font-semibold leading-none text-gold-ink">{{ $applicationStats['pending'] }}</p>
                    </div>
                    <div class="rounded-lg bg-field p-3 ring-1 ring-line/60">
                        <p class="text-[9.5px] font-semibold text-muted">Docs Req.</p>
                        <p class="mt-1 font-serif text-[22px] font-semibold leading-none text-ink">{{ $applicationStats['documents_requested'] }}</p>
                    </div>
                    <div class="rounded-lg bg-field p-3 ring-1 ring-line/60">
                        <p class="text-[9.5px] font-semibold text-muted">Approved</p>
                        <p class="mt-1 font-serif text-[22px] font-semibold leading-none text-[#3b7a52]">{{ $applicationStats['approved'] }}</p>
                    </div>
                    <div class="rounded-lg bg-field p-3 ring-1 ring-line/60">
                        <p class="text-[9.5px] font-semibold text-muted">Rejected</p>
                        <p class="mt-1 font-serif text-[22px] font-semibold leading-none text-[#b3303f]">{{ $applicationStats['rejected'] }}</p>
                    </div>
                </div>
            </section>

            {{-- Recent related vendor listings --}}
            <section class="overflow-hidden rounded-xl bg-white shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <div class="flex items-center justify-between gap-2 px-4 pt-4 sm:px-5 sm:pt-5">
                    <h2 class="font-serif text-[18px] font-semibold text-wine-dark">Recent Vendor Listings</h2>
                    <span class="text-[10px] text-muted">Up to 10 most recent</span>
                </div>

                @if ($recentVendors->isEmpty())
                    <p class="px-4 pb-6 pt-3 text-[12px] text-muted sm:px-5">No vendor listings are currently assigned to this category.</p>
                @else
                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full min-w-[540px] border-collapse text-left">
                            <thead>
                                <tr class="border-y border-line/70 bg-bg-soft/60 text-[9.5px] font-bold uppercase tracking-[.1em] text-[#6c5f63]">
                                    <th class="px-4 py-2.5 sm:px-5">Business Name</th>
                                    <th class="px-4 py-2.5">District</th>
                                    <th class="px-4 py-2.5">Verification</th>
                                    <th class="px-4 py-2.5 text-right sm:px-5">Account</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line/70 text-[11.5px]">
                                @foreach ($recentVendors as $vendor)
                                    <tr>
                                        <td class="px-4 py-3 font-semibold text-ink sm:px-5">{{ $vendor->business_name }}</td>
                                        <td class="px-4 py-3 text-muted">{{ $districtLabels[$vendor->location] ?? ucwords(str_replace('-', ' ', (string) $vendor->location)) }}</td>
                                        <td class="px-4 py-3">
                                            <span class="rounded-full px-2 py-0.5 text-[9px] font-bold {{ $vendor->verification_status === 'approved' ? 'bg-[#e4efe6] text-[#3b7a52]' : 'bg-gold-bg text-gold-ink' }}">
                                                {{ ucfirst((string) $vendor->verification_status) }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right sm:px-5">
                                            @if ($vendor->user_id && \Illuminate\Support\Facades\Route::has('admin.vendors.show'))
                                                <a href="{{ route('admin.vendors.show', $vendor->user_id) }}" class="text-[10.5px] font-semibold text-wine hover:underline">View Vendor</a>
                                            @else
                                                <span class="text-muted-2">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        {{-- Right column --}}
        <aside class="min-w-0 space-y-4">
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5">
                <h2 class="font-serif text-[18px] font-semibold text-wine-dark">Display Order</h2>
                <p class="mt-1 text-[11px] leading-relaxed text-muted">Controls where this category appears in dropdowns and browsing lists.</p>
                <form method="POST" action="{{ route('admin.categories.order.update', $category->getKey()) }}" class="mt-3 flex items-center gap-2">
                    @csrf
                    <input type="number" name="sort_order" min="0" max="99999" required value="{{ $category->sort_order }}"
                           aria-label="Display order"
                           class="h-9 w-full min-w-0 rounded-lg bg-field px-3 text-[12px] text-ink outline-none ring-1 ring-line/70 focus:bg-white focus:ring-2 focus:ring-wine/30">
                    <button type="submit" class="inline-flex h-9 shrink-0 items-center justify-center rounded-lg bg-wine-dark px-3.5 text-[11px] font-semibold text-white transition hover:bg-wine">
                        Save Order
                    </button>
                </form>
            </section>

            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5">
                <h2 class="font-serif text-[18px] font-semibold text-wine-dark">Lifecycle &amp; Safety</h2>
                <ul class="mt-3 space-y-2.5 text-[11px] leading-relaxed text-muted">
                    <li class="flex items-start gap-2">
                        <x-admin.icon name="lock" :size="13" class="mt-0.5 shrink-0 text-gold-ink" />
                        <span>The slug (<code class="font-mono text-ink">{{ $category->slug }}</code>) and classification are locked to protect existing records.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <x-admin.icon name="shield-check" :size="13" class="mt-0.5 shrink-0 text-[#3b7a52]" />
                        <span>Deactivating hides this category from new vendor onboarding while keeping all existing vendor listings intact.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <x-admin.icon name="history" :size="13" class="mt-0.5 shrink-0 text-wine" />
                        <span>Changes are recorded in the central Admin audit log.</span>
                    </li>
                </ul>
            </section>
        </aside>
    </div>
</div>

{{-- Edit dialog --}}
<x-admin.dialog id="editDetailDialog" title="Edit Category" description="Update display metadata. Slug and classification remain locked." :width="520">
    <x-slot:body>
        <form id="editDetailForm" method="POST" action="{{ route('admin.categories.update', $category->getKey()) }}" class="space-y-3.5">
            @csrf
            @method('PUT')

            <div>
                <label for="detailCatName" class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-muted-2">Category Name <span class="text-[#c43d4b]">*</span></label>
                <input id="detailCatName" name="name" type="text" required maxlength="120" value="{{ old('name', $category->name) }}"
                       class="mt-1 h-9 w-full rounded-lg bg-field px-3 text-[12px] text-ink outline-none ring-1 ring-line/70 focus:bg-white focus:ring-2 focus:ring-wine/30">
            </div>

            <div>
                <label for="detailCatDescription" class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-muted-2">Description</label>
                <textarea id="detailCatDescription" name="description" rows="3" maxlength="600"
                          class="mt-1 w-full resize-y rounded-lg bg-field px-3 py-2 text-[12px] text-ink outline-none ring-1 ring-line/70 focus:bg-white focus:ring-2 focus:ring-wine/30">{{ old('description', $category->description) }}</textarea>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="detailCatIcon" class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-muted-2">Icon</label>
                    <select id="detailCatIcon" name="icon"
                            class="mt-1 h-9 w-full rounded-lg bg-field px-3 text-[12px] text-ink outline-none ring-1 ring-line/70 focus:bg-white focus:ring-2 focus:ring-wine/30">
                        @foreach ($iconChoices as $iconKey => $iconLabel)
                            <option value="{{ $iconKey }}" @selected(old('icon', $category->icon ?: 'shapes') === $iconKey)>{{ $iconLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="detailCatOrder" class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-muted-2">Display Order</label>
                    <input id="detailCatOrder" name="sort_order" type="number" min="0" max="99999" required value="{{ old('sort_order', $category->sort_order) }}"
                           class="mt-1 h-9 w-full rounded-lg bg-field px-3 text-[12px] text-ink outline-none ring-1 ring-line/70 focus:bg-white focus:ring-2 focus:ring-wine/30">
                </div>
            </div>
        </form>
    </x-slot:body>
    <x-slot:actions>
        <button type="button" data-dialog-close class="inline-flex h-9 items-center justify-center rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink hover:bg-[#ebe4d9]">Cancel</button>
        <button type="submit" form="editDetailForm" class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white hover:bg-wine">Save Changes</button>
    </x-slot:actions>
</x-admin.dialog>

{{-- Status confirmation dialog --}}
<x-admin.dialog
    id="statusDetailDialog"
    :title="$category->is_active ? 'Deactivate category?' : 'Activate category?'"
    :description="$category->is_active ? 'Existing vendor listings and historical records will be preserved.' : 'Make this category available again for new selections.'"
    :width="440">
    <x-slot:body>
        <form id="statusDetailForm" method="POST" action="{{ route('admin.categories.status.update', $category->getKey()) }}">
            @csrf
            <input type="hidden" name="status" value="{{ $category->is_active ? 'inactive' : 'active' }}">
            <p class="rounded-lg bg-field px-3.5 py-3 text-[11.5px] leading-relaxed text-muted ring-1 ring-line/60">
                @if ($category->is_active)
                    <strong class="font-semibold text-ink">{{ $category->name }}</strong> will be removed from new vendor onboarding choices. Its {{ $vendorStats['total'] }} existing vendor listing(s) will remain untouched.
                @else
                    <strong class="font-semibold text-ink">{{ $category->name }}</strong> will become active and selectable for new vendors again.
                @endif
            </p>
        </form>
    </x-slot:body>
    <x-slot:actions>
        <button type="button" data-dialog-close class="inline-flex h-9 items-center justify-center rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink hover:bg-[#ebe4d9]">Cancel</button>
        <button type="submit" form="statusDetailForm"
                class="inline-flex h-9 items-center justify-center rounded-lg px-4 text-[11.5px] font-semibold text-white {{ $category->is_active ? 'bg-[#b3303f] hover:bg-[#992734]' : 'bg-wine-dark hover:bg-wine' }}">
            {{ $category->is_active ? 'Deactivate Category' : 'Activate Category' }}
        </button>
    </x-slot:actions>
</x-admin.dialog>
@endsection

@push('scripts')
<script>
(function () {
    document.addEventListener('click', function (event) {
        var closer = event.target.closest('[data-dialog-close]');
        if (closer) {
            var dlg = closer.closest('dialog');
            if (dlg && dlg.open) dlg.close();
        }
    });

    function wire(openSelector, dialogId) {
        var dlg = document.getElementById(dialogId);
        if (!dlg) return;
        dlg.addEventListener('click', function (event) {
            if (event.target === dlg) dlg.close();
        });
        document.querySelectorAll(openSelector).forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (!dlg.open) dlg.showModal();
            });
        });
    }

    wire('[data-edit-open]', 'editDetailDialog');
    wire('[data-status-open]', 'statusDetailDialog');
})();
</script>
@endpush
