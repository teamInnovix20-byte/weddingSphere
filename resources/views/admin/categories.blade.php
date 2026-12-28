@extends('layouts.admin')

@section('title', 'Categories - WeddingSphere Admin')

@section('content')

{{-- ============================================================
     DATA-BACKED PAGE: categories directory, counts, search,
     classification tabs, status filters, sorting, pagination,
     ordering, status changes, creation, editing and CSV export
     are served by App\Http\Controllers\Admin\CategoryController.
     ============================================================ --}}
@php
    $tabs = [
        ['all', 'All Categories', $tabCounts['all']],
        ['portfolio', 'Portfolio', $tabCounts['portfolio']],
        ['service', 'Service', $tabCounts['service']],
        ['rental', 'Rental', $tabCounts['rental']],
    ];

    $classificationStyles = [
        'portfolio' => 'bg-chip text-wine-dark',
        'service' => 'bg-gold-bg text-gold-ink',
        'rental' => 'bg-[#e8eff3] text-[#355a6e]',
    ];

    $exportQuery = array_filter([
        'q' => $filters['q'] !== '' ? $filters['q'] : null,
        'classification' => $filters['classification'] !== 'all' ? $filters['classification'] : null,
        'status' => $filters['status'] !== 'all' ? $filters['status'] : null,
        'sort' => $filters['sort'] !== 'order' ? $filters['sort'] : null,
    ], fn ($value) => $value !== null && $value !== '');

    $hasActiveFilters = $filters['q'] !== ''
        || $filters['classification'] !== 'all'
        || $filters['status'] !== 'all';

    $openCreateOnError = $errors->any() && old('_form_action') === 'create';
    $openEditOnError = $errors->any() && old('_form_action') === 'edit';
@endphp

<div data-admin-async>

    {{-- ============ Page header ============ --}}
    <x-admin.page-header
        crumb="Categories"
        title="Vendor Categories"
        description="Manage vendor classifications and categories across WeddingSphere.">
        <a href="{{ route('admin.categories.export', $exportQuery) }}"
           data-export-link
           data-async-sync="export"
           data-export-base="{{ route('admin.categories.export') }}"
           class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            <x-admin.icon name="download" :size="14" class="text-muted" /> Export CSV
        </a>
        <button type="button" data-create-category-open
                class="inline-flex h-9 items-center gap-2 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
            <x-admin.icon name="circle-plus" :size="14" /> Add Category
        </button>
    </x-admin.page-header>

    <div data-order-feedback-slot></div>

    @if (session('status'))
        <div role="status" data-async-flash class="mt-4 rounded-xl border border-[#cfe3d4] bg-[#e8efe9] px-4 py-3 text-[11.5px] font-medium text-[#2f7544]">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" data-async-flash class="mt-4 rounded-xl border border-[#f5c2c7] bg-[#fde3e3] px-4 py-3 text-[11.5px] font-medium text-[#b3303f]">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- ============ Summary cards (global totals) ============ --}}
    <section class="mt-5 grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Category summary">
        <article class="relative min-h-[112px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-chip"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Total Categories</p>
            <div class="mt-3 flex items-baseline gap-1.5">
                <span class="font-serif text-[40px] font-semibold leading-none text-wine-dark">{{ $summary['total'] }}</span>
            </div>
            <p class="mt-2 text-[10px] text-muted">Global registry total</p>
            <span class="absolute right-4 top-1/2 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="shapes" :size="17" /></span>
        </article>

        <article class="relative min-h-[112px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <span class="pointer-events-none absolute -bottom-3 right-0 h-11 w-28 rounded-tl-[70px] bg-[#e4ece6]"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Active Categories</p>
            <div class="mt-3 flex items-baseline gap-1.5">
                <span class="font-serif text-[40px] font-semibold leading-none text-ink">{{ $summary['active'] }}</span>
            </div>
            <p class="mt-2 text-[10px] font-medium text-[#3b7a52]">Available for new vendor selection</p>
            <span class="absolute right-4 top-1/2 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-full bg-[#e4efe6] text-[#3b7a52]"><x-admin.icon name="circle-check" :size="17" /></span>
        </article>

        <article class="relative min-h-[112px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-gold-bg/70"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Classifications</p>
            <div class="mt-3 flex items-baseline gap-1.5">
                <span class="font-serif text-[40px] font-semibold leading-none text-[#735a22]">{{ $summary['classifications'] }}</span>
            </div>
            <p class="mt-2 text-[10px] text-muted">Portfolio, Service &amp; Rental</p>
            <span class="absolute right-4 top-1/2 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-full bg-gold-bg text-gold-ink"><x-admin.icon name="workflow" :size="17" /></span>
        </article>

        <article class="relative min-h-[112px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Vendor Listings</p>
            <div class="mt-3 flex items-baseline gap-1.5">
                <span class="font-serif text-[40px] font-semibold leading-none text-ink">{{ $summary['vendor_listings'] }}</span>
            </div>
            <p class="mt-2 text-[10px] text-muted">Total listings across categories</p>
            <span class="absolute right-4 top-1/2 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-full bg-bg-soft text-wine"><x-admin.icon name="store" :size="17" /></span>
        </article>
    </section>

    {{-- ============ Classification tabs ============ --}}
    <div data-async-region="tabs" data-async-links class="mt-5 flex gap-1 overflow-x-auto rounded-xl bg-white p-2 shadow-[0_1px_3px_rgba(92,19,46,.06)] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" role="tablist" aria-label="Category classification">
        @foreach ($tabs as [$key, $label, $count])
            @php
                $tabQuery = array_filter([
                    'q' => $filters['q'] !== '' ? $filters['q'] : null,
                    'status' => $filters['status'] !== 'all' ? $filters['status'] : null,
                    'sort' => $filters['sort'] !== 'order' ? $filters['sort'] : null,
                    'classification' => $key !== 'all' ? $key : null,
                ], fn ($value) => $value !== null && $value !== '');
            @endphp
            <a href="{{ route('admin.categories', $tabQuery) }}"
               role="tab"
               data-tab="{{ $key }}"
               aria-selected="{{ $filters['classification'] === $key ? 'true' : 'false' }}"
               class="group inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-3.5 py-2 text-[12px] font-medium text-[#4a3a3f] transition
                      hover:bg-chip aria-selected:bg-wine-dark aria-selected:font-semibold aria-selected:text-white aria-selected:shadow-md aria-selected:shadow-wine/20 aria-selected:hover:bg-wine-dark">
                {{ $label }}
                <span class="rounded-full bg-chip px-1.5 py-px text-[9.5px] font-bold text-muted group-aria-selected:bg-gold-bg group-aria-selected:text-gold-ink">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    {{-- ============ Search + filters ============ --}}
    <form id="catFilters" method="GET" action="{{ route('admin.categories') }}" data-async-form data-async-autosubmit
          class="mt-4 flex flex-col gap-2.5 rounded-xl bg-white p-3 shadow-[0_1px_3px_rgba(92,19,46,.06)] lg:flex-row lg:items-center">
        <span data-async-region="classification-input" class="hidden">
            @if ($filters['classification'] !== 'all')
                <input type="hidden" name="classification" value="{{ $filters['classification'] }}">
            @endif
        </span>

        <label class="flex h-10 min-w-0 flex-1 items-center gap-2.5 rounded-lg bg-[#f6f3ec] px-3 transition focus-within:bg-white focus-within:ring-[3px] focus-within:ring-wine/10">
            <x-admin.icon name="search" :size="15" class="text-muted" />
            <input id="catSearch" name="q" value="{{ $filters['q'] }}" type="search" data-async-debounce="500"
                   placeholder="Search by category name, slug, or description..."
                   class="min-w-0 flex-1 border-0 bg-transparent text-[12px] text-ink outline-none placeholder:text-muted-2">
        </label>

        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-[1fr_1fr_auto] lg:flex lg:items-center">
            <div class="relative lg:w-[148px]">
                <select id="catStatus" name="status" aria-label="Filter by status"
                        class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                    <option value="all" @selected($filters['status'] === 'all')>All Statuses</option>
                    <option value="active" @selected($filters['status'] === 'active')>Active</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>Inactive</option>
                </select>
                <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>

            <div class="relative lg:w-[192px]">
                <select id="catSort" name="sort" aria-label="Sort categories"
                        class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-9 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                    @foreach ($sortOptions as $sortValue => $sortLabel)
                        <option value="{{ $sortValue }}" @selected($filters['sort'] === $sortValue)>{{ $sortLabel }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="list-filter" :size="14" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>

            <a href="{{ route('admin.categories') }}" data-async-link data-async-reset aria-label="Reset filters" title="Reset filters"
               class="inline-flex size-10 items-center justify-center rounded-lg bg-[#f6f3ec] text-[#4a3a3f] transition hover:bg-[#f1ece3] hover:text-wine">
                <x-admin.icon name="rotate" :size="15" />
            </a>
            <button type="submit" class="sr-only">Apply filters</button>
        </div>
    </form>

    {{-- ============ Categories table ============ --}}
    <section data-async-region="results" data-async-links class="mt-4 overflow-hidden rounded-2xl bg-bg-soft shadow-[0_1px_3px_rgba(92,19,46,.05)]" aria-label="Vendor categories directory">
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
            <p class="text-[11px] font-semibold text-ink">
                {{ $categories->total() }} {{ $categories->total() === 1 ? 'category' : 'categories' }}
                @if ($hasActiveFilters)
                    <span class="font-normal text-muted">matching current filters</span>
                @endif
            </p>
            <p class="text-[10px] text-muted">Slugs and classifications stay locked after creation to protect existing vendor records.</p>
        </div>

        <div class="overflow-x-auto bg-white">
            <table class="w-full min-w-[760px] border-collapse text-left">
                <thead>
                    <tr class="border-b border-line/70 bg-bg-soft/60 text-[9.5px] font-bold uppercase tracking-[.1em] text-[#6c5f63]">
                        <th class="px-4 py-3">Category</th>
                        <th class="px-4 py-3">Classification</th>
                        <th class="px-4 py-3" title="Stable identifier used in URLs and vendor records (locked after creation)">Slug</th>
                        <th class="px-4 py-3 text-right">Vendor Listings</th>
                        <th class="px-4 py-3 text-center" title="Lower numbers appear first in category listings">Order</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line/70">
                    @forelse ($categories as $category)
                        @php
                            $listingCount = (int) ($vendorCounts[$category->slug] ?? 0);
                            $clsStyle = $classificationStyles[$category->classification] ?? 'bg-chip text-muted';
                            $clsLabel = ucfirst($category->classification);
                        @endphp
                        <tr data-category-row="{{ $category->getKey() }}" data-sort-order="{{ $category->sort_order }}" class="transition-colors hover:bg-[#fffaf8]">
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-chip text-wine">
                                        <x-admin.icon :name="$category->icon ?: 'shapes'" :size="16" />
                                    </span>
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.categories.show', $category->getKey()) }}"
                                           class="block text-[12px] font-semibold text-ink transition hover:text-wine">
                                            {{ $category->name }}
                                        </a>
                                        @if (filled($category->description))
                                            <p class="mt-0.5 max-w-[260px] truncate text-[10px] text-muted">{{ $category->description }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[9.5px] font-bold {{ $clsStyle }}">
                                    {{ $clsLabel }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <code class="rounded bg-bg-soft px-2 py-0.5 font-mono text-[10.5px] text-[#4a3a3f]">{{ $category->slug }}</code>
                            </td>
                            <td class="px-4 py-3.5 text-right font-semibold text-ink">
                                {{ $listingCount }}
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center justify-center gap-1">
                                    <span data-category-order class="min-w-[28px] text-center text-[11px] font-medium text-muted">{{ $category->sort_order }}</span>
                                    <form method="POST" action="{{ route('admin.categories.order.update', $category->getKey()) }}" data-async-order-form class="inline">
                                        @csrf
                                        <input type="hidden" name="direction" value="up">
                                        <button type="submit" aria-label="Move {{ $category->name }} up" title="Move up"
                                                class="inline-flex size-6 items-center justify-center rounded bg-bg-soft text-muted transition hover:bg-chip hover:text-wine-dark">
                                            <x-admin.icon name="arrow-up" :size="11" />
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.categories.order.update', $category->getKey()) }}" data-async-order-form class="inline">
                                        @csrf
                                        <input type="hidden" name="direction" value="down">
                                        <button type="submit" aria-label="Move {{ $category->name }} down" title="Move down"
                                                class="inline-flex size-6 items-center justify-center rounded bg-bg-soft text-muted transition hover:bg-chip hover:text-wine-dark">
                                            <x-admin.icon name="chevron-down" :size="11" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                @if ($category->is_active)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#e4efe6] px-2.5 py-1 text-[9.5px] font-bold text-[#3b7a52]">
                                        <x-admin.icon name="circle-check" :size="11" /> Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-chip px-2.5 py-1 text-[9.5px] font-bold text-muted">
                                        <x-admin.icon name="archive" :size="11" /> Inactive
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.categories.show', $category->getKey()) }}"
                                       class="inline-flex h-7 items-center gap-1 rounded-md bg-white px-2.5 text-[10px] font-bold text-wine-dark shadow-[0_1px_2px_rgba(92,19,46,.10)] ring-1 ring-line/60 transition hover:bg-chip">
                                        View
                                    </a>
                                    <button type="button"
                                            data-edit-category-open
                                            data-update-url="{{ route('admin.categories.update', $category->getKey()) }}"
                                            data-id="{{ $category->getKey() }}"
                                            data-name="{{ $category->name }}"
                                            data-slug="{{ $category->slug }}"
                                            data-classification="{{ $category->classificationLabel() }}"
                                            data-description="{{ $category->description ?? '' }}"
                                            data-icon="{{ $category->icon ?: 'shapes' }}"
                                            data-sort-order="{{ $category->sort_order }}"
                                            class="inline-flex h-7 items-center gap-1 rounded-md bg-[#f2ede5] px-2.5 text-[10px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
                                        Edit
                                    </button>
                                    @if ($category->is_active)
                                        <button type="button"
                                                data-status-category-open
                                                data-status-url="{{ route('admin.categories.status.update', $category->getKey()) }}"
                                                data-target-status="inactive"
                                                data-name="{{ $category->name }}"
                                                data-listings="{{ $listingCount }}"
                                                class="inline-flex h-7 items-center gap-1 rounded-md bg-white px-2.5 text-[10px] font-semibold text-[#b3303f] ring-1 ring-line/70 transition hover:bg-[#fddcdc]">
                                            Deactivate
                                        </button>
                                    @else
                                        <button type="button"
                                                data-status-category-open
                                                data-status-url="{{ route('admin.categories.status.update', $category->getKey()) }}"
                                                data-target-status="active"
                                                data-name="{{ $category->name }}"
                                                data-listings="{{ $listingCount }}"
                                                class="inline-flex h-7 items-center gap-1 rounded-md bg-[#e4efe6] px-2.5 text-[10px] font-semibold text-[#2f7544] transition hover:bg-[#d5e7d9]">
                                            Activate
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-14 text-center">
                                <span class="mx-auto inline-flex size-11 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="search" :size="18" /></span>
                                <h3 class="mt-3 font-serif text-[18px] font-semibold text-wine-dark">No categories found</h3>
                                <p class="mt-1 text-[12px] text-muted">
                                    {{ $hasActiveFilters ? 'Try a different search term or reset your filters.' : 'Add your first vendor category to get started.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer + pagination --}}
        <div class="flex flex-col gap-3 px-4 py-4 text-[10.5px] text-muted lg:flex-row lg:items-center lg:justify-between">
            <p class="flex items-start gap-2">
                <x-admin.icon name="shield" :size="13" class="mt-px shrink-0 text-gold-ink" />
                <span>Deactivating a category removes it from new vendor selections without altering existing vendors or applications.</span>
            </p>
            <div class="flex flex-wrap items-center gap-3 sm:justify-between lg:justify-end">
                <span class="font-semibold">
                    @if ($categories->total() > 0)
                        Showing {{ $categories->firstItem() }}&ndash;{{ $categories->lastItem() }} of {{ $categories->total() }} categories
                    @else
                        Showing 0 of 0 categories
                    @endif
                </span>
                @if ($categories->lastPage() > 1)
                    <nav class="flex items-center gap-1.5" aria-label="Pagination">
                        @if ($categories->onFirstPage())
                            <span aria-disabled="true" class="inline-flex size-8 cursor-not-allowed items-center justify-center rounded-md text-muted-2/50"><x-admin.icon name="chevron-left" :size="13" /></span>
                        @else
                            <a href="{{ $categories->previousPageUrl() }}" aria-label="Previous page" class="inline-flex size-8 items-center justify-center rounded-md bg-white text-ink shadow-sm transition hover:bg-chip"><x-admin.icon name="chevron-left" :size="13" /></a>
                        @endif
                        @for ($page = 1; $page <= $categories->lastPage(); $page++)
                            @if ($page === $categories->currentPage())
                                <span aria-current="page" class="inline-flex size-8 items-center justify-center rounded-md bg-wine-dark text-[11.5px] font-semibold text-white shadow-md shadow-wine/25">{{ $page }}</span>
                            @else
                                <a href="{{ $categories->url($page) }}" class="inline-flex size-8 items-center justify-center rounded-md bg-white text-[11.5px] font-semibold text-ink shadow-sm transition hover:bg-chip">{{ $page }}</a>
                            @endif
                        @endfor
                        @if ($categories->hasMorePages())
                            <a href="{{ $categories->nextPageUrl() }}" aria-label="Next page" class="inline-flex size-8 items-center justify-center rounded-md bg-white text-ink shadow-sm transition hover:bg-chip"><x-admin.icon name="chevron-right" :size="13" /></a>
                        @else
                            <span aria-disabled="true" class="inline-flex size-8 cursor-not-allowed items-center justify-center rounded-md text-muted-2/50"><x-admin.icon name="chevron-right" :size="13" /></span>
                        @endif
                    </nav>
                @endif
            </div>
        </div>
    </section>
</div>

{{-- ============ Add Category dialog ============ --}}
<x-admin.dialog
    id="createCategoryDialog"
    title="Add Category"
    description="Create a new category in the central WeddingSphere taxonomy. Its unique slug is generated automatically and stays locked after creation."
    :width="520">
    <x-slot:body>
        <form id="createCategoryForm" method="POST" action="{{ route('admin.categories.store') }}" class="space-y-3.5">
            @csrf
            <input type="hidden" name="_form_action" value="create">

            <div>
                <label for="createCatName" class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-muted-2">Category Name <span class="text-[#c43d4b]">*</span></label>
                <input id="createCatName" name="name" type="text" required maxlength="120" value="{{ old('_form_action') === 'create' ? old('name') : '' }}"
                       placeholder="e.g. Live Wedding Painting"
                       class="mt-1 h-9 w-full rounded-lg bg-field px-3 text-[12px] text-ink outline-none ring-1 ring-line/70 transition focus:bg-white focus:ring-2 focus:ring-wine/30">
                <p class="mt-1 text-[10px] text-muted">Generated slug: <code id="createSlugPreview" class="rounded bg-bg-soft px-1.5 py-0.5 font-mono text-wine-dark">—</code></p>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="createCatClassification" class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-muted-2">Classification <span class="text-[#c43d4b]">*</span></label>
                    <select id="createCatClassification" name="classification" required
                            class="mt-1 h-9 w-full rounded-lg bg-field px-3 text-[12px] text-ink outline-none ring-1 ring-line/70 transition focus:bg-white focus:ring-2 focus:ring-wine/30">
                        @foreach ($classifications as $clsKey => $clsMeta)
                            <option value="{{ $clsKey }}" @selected(old('_form_action') === 'create' && old('classification') === $clsKey)>{{ $clsMeta['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="createCatIcon" class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-muted-2">Icon</label>
                    <select id="createCatIcon" name="icon"
                            class="mt-1 h-9 w-full rounded-lg bg-field px-3 text-[12px] text-ink outline-none ring-1 ring-line/70 transition focus:bg-white focus:ring-2 focus:ring-wine/30">
                        @foreach ($iconChoices as $iconKey => $iconLabel)
                            <option value="{{ $iconKey }}" @selected((old('_form_action') === 'create' ? old('icon') : 'award') === $iconKey)>{{ $iconLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="createCatDescription" class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-muted-2">Description (optional)</label>
                <textarea id="createCatDescription" name="description" rows="2" maxlength="600"
                          placeholder="Short description of services belonging to this category."
                          class="mt-1 w-full resize-y rounded-lg bg-field px-3 py-2 text-[12px] text-ink outline-none ring-1 ring-line/70 transition focus:bg-white focus:ring-2 focus:ring-wine/30">{{ old('_form_action') === 'create' ? old('description') : '' }}</textarea>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="createCatOrder" class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-muted-2">Display Order</label>
                    <input id="createCatOrder" name="sort_order" type="number" min="0" max="99999"
                           value="{{ old('_form_action') === 'create' ? old('sort_order', $nextSortOrder) : $nextSortOrder }}"
                           class="mt-1 h-9 w-full rounded-lg bg-field px-3 text-[12px] text-ink outline-none ring-1 ring-line/70 transition focus:bg-white focus:ring-2 focus:ring-wine/30">
                </div>

                <div>
                    <label for="createCatActive" class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-muted-2">Initial Status</label>
                    <select id="createCatActive" name="is_active"
                            class="mt-1 h-9 w-full rounded-lg bg-field px-3 text-[12px] text-ink outline-none ring-1 ring-line/70 transition focus:bg-white focus:ring-2 focus:ring-wine/30">
                        <option value="1" @selected(old('_form_action') !== 'create' || old('is_active', '1') === '1')>Active</option>
                        <option value="0" @selected(old('_form_action') === 'create' && old('is_active') === '0')>Inactive</option>
                    </select>
                </div>
            </div>
        </form>
    </x-slot:body>

    <x-slot:actions>
        <button type="button" data-dialog-close
                class="inline-flex h-9 items-center justify-center rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
            Cancel
        </button>
        <button type="submit" form="createCategoryForm"
                class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:bg-wine">
            <x-admin.icon name="check" :size="14" :stroke="2.5" /> Create Category
        </button>
    </x-slot:actions>
</x-admin.dialog>

{{-- ============ Edit Category dialog ============ --}}
<x-admin.dialog
    id="editCategoryDialog"
    title="Edit Category"
    description="Update display metadata. Slug and classification remain locked to preserve existing vendor and application references."
    :width="520">
    <x-slot:body>
        <form id="editCategoryForm" method="POST" action="#" class="space-y-3.5">
            @csrf
            @method('PUT')
            <input type="hidden" name="_form_action" value="edit">

            <div class="grid gap-3 rounded-lg bg-field px-3.5 py-2.5 ring-1 ring-line/60 sm:grid-cols-2">
                <div>
                    <p class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Locked Slug</p>
                    <p id="editCatSlug" class="mt-0.5 font-mono text-[11px] font-semibold text-ink">—</p>
                </div>
                <div>
                    <p class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Locked Classification</p>
                    <p id="editCatClassification" class="mt-0.5 text-[11px] font-semibold text-ink">—</p>
                </div>
            </div>

            <div>
                <label for="editCatName" class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-muted-2">Category Name <span class="text-[#c43d4b]">*</span></label>
                <input id="editCatName" name="name" type="text" required maxlength="120"
                       class="mt-1 h-9 w-full rounded-lg bg-field px-3 text-[12px] text-ink outline-none ring-1 ring-line/70 transition focus:bg-white focus:ring-2 focus:ring-wine/30">
            </div>

            <div>
                <label for="editCatDescription" class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-muted-2">Description (optional)</label>
                <textarea id="editCatDescription" name="description" rows="2" maxlength="600"
                          class="mt-1 w-full resize-y rounded-lg bg-field px-3 py-2 text-[12px] text-ink outline-none ring-1 ring-line/70 transition focus:bg-white focus:ring-2 focus:ring-wine/30"></textarea>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="editCatIcon" class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-muted-2">Icon</label>
                    <select id="editCatIcon" name="icon"
                            class="mt-1 h-9 w-full rounded-lg bg-field px-3 text-[12px] text-ink outline-none ring-1 ring-line/70 transition focus:bg-white focus:ring-2 focus:ring-wine/30">
                        @foreach ($iconChoices as $iconKey => $iconLabel)
                            <option value="{{ $iconKey }}">{{ $iconLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="editCatOrder" class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-muted-2">Display Order <span class="text-[#c43d4b]">*</span></label>
                    <input id="editCatOrder" name="sort_order" type="number" min="0" max="99999" required
                           class="mt-1 h-9 w-full rounded-lg bg-field px-3 text-[12px] text-ink outline-none ring-1 ring-line/70 transition focus:bg-white focus:ring-2 focus:ring-wine/30">
                </div>
            </div>
        </form>
    </x-slot:body>

    <x-slot:actions>
        <button type="button" data-dialog-close
                class="inline-flex h-9 items-center justify-center rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
            Cancel
        </button>
        <button type="submit" form="editCategoryForm"
                class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:bg-wine">
            <x-admin.icon name="save" :size="14" /> Save Changes
        </button>
    </x-slot:actions>
</x-admin.dialog>

{{-- ============ Status confirmation dialog ============ --}}
<x-admin.dialog
    id="categoryStatusDialog"
    title="Update category status?"
    description="Confirm this category status change."
    :width="440">
    <x-slot:body>
        <form id="categoryStatusForm" method="POST" action="#">
            @csrf
            <input type="hidden" name="status" id="categoryStatusTarget" value="inactive">
            <div class="rounded-lg bg-field px-3.5 py-3 ring-1 ring-line/60">
                <p id="categoryStatusName" class="text-[12px] font-semibold text-ink">—</p>
                <p id="categoryStatusImpact" class="mt-1 text-[11px] leading-relaxed text-muted">—</p>
            </div>
        </form>
    </x-slot:body>

    <x-slot:actions>
        <button type="button" data-dialog-close
                class="inline-flex h-9 items-center justify-center rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
            Cancel
        </button>
        <button type="submit" form="categoryStatusForm" id="categoryStatusSubmit"
                class="inline-flex h-9 items-center justify-center rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:bg-wine">
            Confirm
        </button>
    </x-slot:actions>
</x-admin.dialog>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('catFilters');
    var exportLink = document.querySelector('[data-export-link]');

    function syncExportLink() {
        if (!exportLink || !form) return;
        var base = exportLink.dataset.exportBase;
        var params = new URLSearchParams();
        var q = (document.getElementById('catSearch')?.value || '').trim();
        var cls = form.querySelector('input[name="classification"]')?.value || '';
        var status = document.getElementById('catStatus')?.value || 'all';
        var sort = document.getElementById('catSort')?.value || 'order';

        if (q) params.set('q', q);
        if (cls && cls !== 'all') params.set('classification', cls);
        if (status && status !== 'all') params.set('status', status);
        if (sort && sort !== 'order') params.set('sort', sort);

        var qs = params.toString();
        exportLink.setAttribute('href', qs ? base + '?' + qs : base);
    }

    document.addEventListener('change', function (event) {
        if (event.target && event.target.closest && event.target.closest('#catFilters')) {
            syncExportLink();
        }
    });

    document.addEventListener('input', function (event) {
        if (!event.target) return;
        if (event.target.id === 'catSearch') syncExportLink();
        if (event.target.id === 'createCatName') updateSlugPreview();
    });

    document.addEventListener('search', function (event) {
        if (event.target && event.target.id === 'catSearch') syncExportLink();
    });

    document.addEventListener('click', function (event) {
        if (event.target && event.target.closest && event.target.closest('[data-export-link]')) {
            syncExportLink();
        }
    });

    document.addEventListener('admin:async:updated', syncExportLink);

    // Live slug preview for Add Category
    var createName = document.getElementById('createCatName');
    var slugPreview = document.getElementById('createSlugPreview');
    function updateSlugPreview() {
        if (!createName || !slugPreview) return;
        var slug = createName.value
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-')
            .replace(/^-|-$/g, '');
        slugPreview.textContent = slug || '—';
    }
    if (createName) {
        updateSlugPreview();
    }

    // Generic close handler for dialogs on this page
    document.addEventListener('click', function (event) {
        var closer = event.target.closest('[data-dialog-close]');
        if (closer) {
            var dlg = closer.closest('dialog');
            if (dlg && dlg.open) dlg.close();
        }
    });

    function wireBackdrop(dlg) {
        if (!dlg) return;
        dlg.addEventListener('click', function (event) {
            if (event.target === dlg) dlg.close();
        });
    }

    var createDialog = document.getElementById('createCategoryDialog');
    wireBackdrop(createDialog);
    document.addEventListener('click', function (event) {
        var createBtn = event.target.closest && event.target.closest('[data-create-category-open]');
        if (!createBtn || !createDialog) return;
        if (!createDialog.open) createDialog.showModal();
    });

    var editDialog = document.getElementById('editCategoryDialog');
    wireBackdrop(editDialog);
    document.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-edit-category-open]');
        if (!btn || !editDialog) return;
        document.getElementById('editCategoryForm').setAttribute('action', btn.dataset.updateUrl || '#');
        document.getElementById('editCatSlug').textContent = btn.dataset.slug || '—';
        document.getElementById('editCatClassification').textContent = btn.dataset.classification || '—';
        document.getElementById('editCatName').value = btn.dataset.name || '';
        document.getElementById('editCatDescription').value = btn.dataset.description || '';
        document.getElementById('editCatIcon').value = btn.dataset.icon || 'award';
        document.getElementById('editCatOrder').value = btn.dataset.sortOrder || '0';
        if (!editDialog.open) editDialog.showModal();
    });

    var statusDialog = document.getElementById('categoryStatusDialog');
    wireBackdrop(statusDialog);
    document.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-status-category-open]');
        if (!btn || !statusDialog) return;
        var target = btn.dataset.targetStatus;
        var listings = Number(btn.dataset.listings || 0);
        var name = btn.dataset.name || 'this category';

        document.getElementById('categoryStatusForm').setAttribute('action', btn.dataset.statusUrl || '#');
        document.getElementById('categoryStatusTarget').value = target;
        document.getElementById('categoryStatusName').textContent = name;

        var titleEl = document.getElementById('categoryStatusDialog-title');
        var impactEl = document.getElementById('categoryStatusImpact');
        var submitBtn = document.getElementById('categoryStatusSubmit');

        if (target === 'inactive') {
            if (titleEl) titleEl.textContent = 'Deactivate category?';
            impactEl.textContent = 'This removes "' + name + '" from new vendor selections. All ' + listings + ' existing vendor listing(s) and historical records remain intact and visible according to existing vendor rules.';
            submitBtn.textContent = 'Deactivate Category';
            submitBtn.className = 'inline-flex h-9 items-center justify-center rounded-lg bg-[#b3303f] px-4 text-[11.5px] font-semibold text-white transition hover:bg-[#992734]';
        } else {
            if (titleEl) titleEl.textContent = 'Activate category?';
            impactEl.textContent = 'This makes "' + name + '" available again for new vendor onboarding and public category browsing.';
            submitBtn.textContent = 'Activate Category';
            submitBtn.className = 'inline-flex h-9 items-center justify-center rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:bg-wine';
        }

        if (!statusDialog.open) statusDialog.showModal();
    });

    @if ($openCreateOnError)
        if (createDialog && !createDialog.open) createDialog.showModal();
    @endif
})();
</script>
@endpush
