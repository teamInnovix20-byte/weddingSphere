{{--
    Curated Wedding Directory (Explore Vendors) - Database-backed Laravel View.
    All vendors, category counts, specialties, availability checks, saved shortlists,
    side-by-side comparisons, and quote inquiries are powered by ExploreVendorsController.
--}}
@extends('layouts.directory')

@section('title', 'Curated Wedding Directory - WeddingSphere')

@php
    $authUser = auth()->user();
    $formattedDate = $filters['date']
        ? \Carbon\Carbon::parse($filters['date'])->format('M d, Y')
        : null;
    $budgetReadoutText = $filters['max_budget'] >= $budgetMax
        ? 'Any Budget (Up to LKR '.number_format($budgetMax).'+)'
        : 'Up to LKR '.number_format($filters['max_budget']);
@endphp

@section('content')
<div data-directory
     data-base-url="{{ route('vendors.explore') }}"
     data-compare-url="{{ route('vendors.compare') }}"
     data-budget-max="{{ $budgetMax }}"
     data-user-name="{{ $authUser?->name ?? '' }}"
     data-user-email="{{ $authUser?->email ?? '' }}"
     data-user-phone="{{ $authUser?->phone ?? '' }}"
     class="bg-[#f8f6f1] pb-28 pt-8">
    <div class="ws-container">

        {{-- Page heading --}}
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-serif text-[30px] font-bold leading-tight text-wine-dark sm:text-[34px]">Find Wedding Vendors</h1>
                <p class="mt-1.5 text-[13.5px] text-muted">Search, filter, and compare verified wedding professionals across Sri Lanka.</p>
            </div>
            <p class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-[12px] font-semibold text-wine-dark shadow-sm">
                <x-icon name="shield-check" :size="14" class="text-gold-ink" />
                {{ number_format($totalApproved) }} Verified {{ \Illuminate\Support\Str::plural('Vendor', $totalApproved) }}
            </p>
        </div>

        {{-- Search & filter bar (GET form backed by ExploreVendorsController@index) --}}
        <form action="{{ route('vendors.explore') }}" method="GET" data-search-form
              class="mt-6 rounded-2xl bg-white p-5 shadow-[0_12px_32px_rgba(92,19,46,.07),0_1px_3px_rgba(92,19,46,.05)] sm:p-6">
            <input type="hidden" name="category" value="{{ $filters['category'] ?? '' }}" data-hidden-category>
            <input type="hidden" name="specialty" value="{{ $filters['specialty'] ?? '' }}" data-hidden-specialty>
            <input type="hidden" name="top_rated" value="{{ $filters['top_rated'] ? '1' : '' }}" data-hidden-top-rated>
            <input type="hidden" name="saved_only" value="{{ $filters['saved_only'] ? '1' : '' }}" data-hidden-saved-only>
            <input type="hidden" name="sort" value="{{ $filters['sort'] !== 'recommended' ? $filters['sort'] : '' }}" data-hidden-sort>

            <div class="grid items-end gap-4 sm:grid-cols-2 lg:grid-cols-[1.5fr_1.1fr_1.2fr_auto]">

                {{-- Keyword search --}}
                <div class="min-w-0">
                    <label for="vendor-search-q" class="mb-2 flex items-center gap-1.5 text-[12px] font-semibold text-ink">
                        <x-icon name="search" :size="13" class="text-gold-ink" /> Search by Name or Style
                    </label>
                    <div class="flex h-11 items-center gap-2 rounded-lg bg-[#f6f2ee] px-3 text-[13px] text-ink transition duration-200 focus-within:ring-[3px] focus-within:ring-wine/15 hover:bg-[#f1ebe6]">
                        <x-icon name="search" :size="15" class="shrink-0 text-muted" />
                        <input id="vendor-search-q" type="text" name="q" data-query-input value="{{ $filters['q'] }}"
                               placeholder="e.g. Kandyan, drone, ballroom, catering..."
                               class="w-full min-w-0 bg-transparent text-[13px] outline-none placeholder:text-muted-2">
                        <button type="button" data-query-clear @if ($filters['q'] === '') hidden @endif aria-label="Clear search"
                                class="inline-flex size-6 shrink-0 items-center justify-center rounded-full text-muted transition hover:bg-white hover:text-wine">
                            <x-icon name="x" :size="12" />
                        </button>
                    </div>
                </div>

                {{-- District / Region --}}
                <div class="min-w-0">
                    <label for="vendor-region" class="mb-2 flex items-center gap-1.5 text-[12px] font-semibold text-ink">
                        <x-icon name="map-pin" :size="13" class="text-gold-ink" /> District / Region
                    </label>
                    <div class="flex h-11 items-center gap-2 rounded-lg bg-[#f6f2ee] px-3 text-[13px] text-ink transition duration-200 focus-within:ring-[3px] focus-within:ring-wine/15 hover:bg-[#f1ebe6]">
                        <x-icon name="compass" :size="15" class="shrink-0 text-muted" />
                        <select id="vendor-region" name="location" data-region-select aria-label="District / Region"
                                class="w-full cursor-pointer appearance-none truncate bg-transparent pr-6 text-[13px] font-medium text-ink outline-none">
                            @foreach ($regions as $value => $label)
                                <option value="{{ $value }}" @selected($filters['location'] === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-icon name="chevron-down" :size="14" class="pointer-events-none -ml-6 shrink-0 text-muted" />
                    </div>
                </div>

                {{-- Wedding Date --}}
                <div class="min-w-0">
                    <label for="vendor-date" class="mb-2 flex items-center gap-1.5 text-[12px] font-semibold text-ink">
                        <x-icon name="calendar" :size="13" class="text-gold-ink" /> Wedding Date
                    </label>
                    <div class="flex h-11 items-center gap-2 rounded-lg bg-[#f6f2ee] px-3 text-[13px] text-ink transition duration-200 focus-within:ring-[3px] focus-within:ring-wine/15 hover:bg-[#f1ebe6]">
                        <input id="vendor-date" type="date" name="date" data-date-input
                               value="{{ $filters['date'] ?? '' }}" min="{{ now()->toDateString() }}"
                               aria-label="Wedding date"
                               class="min-w-0 flex-1 bg-transparent text-[13px] outline-none">
                    </div>
                </div>

                <button type="submit"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-wine-dark px-5 text-[13px] font-semibold text-white transition duration-200
                               hover:bg-wine hover:shadow-lg hover:shadow-wine/25 active:translate-y-px sm:col-span-2 lg:col-span-1">
                    <x-icon name="search" :size="14" /> Search Vendors
                </button>
            </div>

            {{-- Budget slider & availability toggle --}}
            <div class="mt-5 grid items-center gap-5 border-t border-line pt-5 lg:grid-cols-[minmax(0,1fr)_270px]">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="budget-range" class="text-[12px] font-semibold text-ink">Maximum Budget (LKR)</label>
                        <strong data-budget-readout class="whitespace-nowrap font-serif text-[16px] font-semibold text-wine-dark">{{ $budgetReadoutText }}</strong>
                    </div>
                    <div class="mt-2.5">
                        <input id="budget-range" type="range" name="max_budget" data-budget-slider class="ux-range"
                               min="{{ $budgetMin }}" max="{{ $budgetMax }}" step="25000" value="{{ $filters['max_budget'] }}"
                               aria-label="Maximum budget in LKR">
                    </div>
                    <div class="mt-2.5 flex flex-wrap items-center gap-2">
                        @foreach ($budgetPresets as $presetValue => $presetLabel)
                            <button type="button" class="ux-preset" data-budget-preset="{{ $presetValue }}"
                                    aria-pressed="{{ (int) $filters['max_budget'] === (int) $presetValue ? 'true' : 'false' }}">
                                {{ $presetLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div data-avail-toggle class="flex items-center gap-3 rounded-xl bg-[#f6f2ee] px-4 py-3.5">
                    <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                        <input type="checkbox" name="available_only" value="1" class="peer sr-only"
                               @checked($filters['available_only'])
                               aria-label="Only show vendors open on selected wedding date">
                        <span class="h-[22px] w-10 rounded-full bg-[#dccfcc] transition duration-200 hover:brightness-95
                                     peer-checked:bg-wine peer-focus-visible:ring-[3px] peer-focus-visible:ring-wine/25
                                     after:absolute after:left-[3px] after:top-[3px] after:size-4 after:rounded-full after:bg-white
                                     after:shadow after:transition after:duration-200 peer-checked:after:translate-x-[18px]"></span>
                    </label>
                    <span class="leading-snug">
                        <strong class="block text-[12px] font-semibold text-ink">
                            Open on <span data-date-label>{{ $formattedDate ?? 'Selected Date' }}</span>
                        </strong>
                        <span class="block text-[11px] text-muted">
                            {{ $formattedDate ? 'Hide vendors booked on this date' : 'Pick a date to check availability' }}
                        </span>
                    </span>
                </div>
            </div>
        </form>

        {{-- Browse by Category (all 22 canonical categories with live DB counts) --}}
        <section class="mt-9" aria-labelledby="cat-title">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 id="cat-title" class="font-serif text-[22px] font-semibold text-wine-dark">Browse by Category</h2>
                    <p class="mt-0.5 text-[12.5px] text-muted">Choose a wedding service to filter listings and specialties (click again to view all).</p>
                </div>
                <div class="flex items-center gap-2">
                    @if ($filters['category'])
                        <button type="button" data-cat="" class="inline-flex items-center gap-1.5 rounded-full bg-chip px-3.5 py-2 text-[12px] font-semibold text-wine-dark transition hover:bg-[#ebd9d5]">
                            All Categories ({{ $totalApproved }})
                        </button>
                    @endif
                    <button type="button" data-toggle-cats aria-expanded="{{ $expandExtraCategories ? 'true' : 'false' }}"
                            class="inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-2 text-[12px] font-semibold text-wine-dark shadow-sm transition hover:bg-chip">
                        <span data-toggle-cats-label>{{ $expandExtraCategories ? 'Show fewer categories' : 'Show all 22 categories' }}</span>
                        <x-icon name="chevron-down" :size="14" />
                    </button>
                </div>
            </div>

            <div class="ux-cat-grid mt-4">
                @foreach ($categories as $cat)
                    <button type="button"
                            data-cat="{{ $cat['slug'] }}"
                            @if ($cat['extra']) data-cat-extra @if (! $expandExtraCategories) hidden @endif @endif
                            aria-pressed="{{ $cat['active'] ? 'true' : 'false' }}"
                            class="ux-cat-tile">
                        <span class="ux-cat-icon"><x-icon :name="$cat['icon']" :size="17" /></span>
                        <span class="ux-cat-name">{{ $cat['label'] }}</span>
                        <span class="ux-cat-count">{{ $cat['count'] }} {{ $cat['noun'] }}</span>
                    </button>
                @endforeach
            </div>
        </section>

        {{-- Dynamic Specialties bar (derived from approved vendors in DB) --}}
        <div data-specialties-region>
            @if (count($availableSpecialties) > 0)
                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <span class="shrink-0 text-[11px] font-bold uppercase tracking-[.06em] text-muted">Specialties:</span>
                    <div class="flex min-w-0 flex-wrap gap-2" role="group" aria-label="Specialties">
                        <button type="button" data-spec="" aria-pressed="{{ $filters['specialty'] === null ? 'true' : 'false' }}"
                                class="h-9 shrink-0 whitespace-nowrap rounded-full bg-white px-4 text-[12px] font-semibold text-ink shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md aria-pressed:bg-wine-dark aria-pressed:text-white">
                            All {{ $selectedCategoryLabel }} ({{ $selectedCategoryCount }})
                        </button>
                        @foreach ($availableSpecialties as $tag)
                            <button type="button" data-spec="{{ $tag }}" aria-pressed="{{ $filters['specialty'] === $tag ? 'true' : 'false' }}"
                                    class="h-9 shrink-0 whitespace-nowrap rounded-full bg-white px-4 text-[12px] font-semibold text-ink shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md aria-pressed:bg-wine-dark aria-pressed:text-white">
                                {{ $tag }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Server-rendered results region (swapped cleanly on filter/search/pagination) --}}
        <div id="vendor-results" data-results-region>

            {{-- Results toolbar --}}
            <div class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-3 rounded-xl bg-white px-4 py-3.5 shadow-sm">
                <h2 data-result-title class="font-serif text-[18px] font-semibold text-wine-dark">
                    @if ($hasActiveFilters)
                        {{ $vendors->total() }} Matching {{ \Illuminate\Support\Str::plural('Vendor', $vendors->total()) }}
                    @elseif ($filters['category'])
                        {{ $vendors->total() }} {{ $selectedCategoryLabel }} {{ \Illuminate\Support\Str::plural('Vendor', $vendors->total()) }}
                    @else
                        {{ $vendors->total() }} Verified {{ \Illuminate\Support\Str::plural('Vendor', $vendors->total()) }}
                    @endif
                </h2>
                <span class="hidden h-5 w-px bg-line sm:block"></span>

                @if (count($activeChips) > 0)
                    <div class="flex flex-wrap items-center gap-2" data-chips>
                        @foreach ($activeChips as $chip)
                            <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[11px] font-semibold {{ $chip['gold'] ? 'bg-gold-bg text-gold-ink' : 'bg-[#f3efe9] text-ink' }}">
                                <span>{{ $chip['label'] }}</span>
                                <a href="{{ $chip['remove_url'] }}" data-chip-link aria-label="Remove {{ $chip['label'] }} filter" class="text-muted transition hover:text-wine">
                                    <x-icon name="x" :size="11" />
                                </a>
                            </span>
                        @endforeach
                        <a href="{{ route('vendors.explore') }}" data-reset-link
                           class="text-[11.5px] font-bold text-wine-dark underline underline-offset-2 transition hover:text-wine">
                            Clear all
                        </a>
                    </div>
                @endif

                <div class="ml-auto flex flex-wrap items-center gap-2.5">
                    <button type="button" data-rating-filter aria-pressed="{{ $filters['top_rated'] ? 'true' : 'false' }}"
                            class="ux-quick-pill" title="Show vendors rated 4.8 or higher">
                        <x-icon name="star" :size="12" class="fill-current text-[#d29b1f]" />
                        4.8+ Rated
                    </button>

                    <label class="flex items-center gap-2 text-[12px] text-muted">
                        <span class="hidden sm:inline">Sort:</span>
                        <span class="relative">
                            <select data-sort aria-label="Sort vendors"
                                    class="h-9 cursor-pointer appearance-none rounded-lg bg-[#f3efe9] pl-3 pr-8 text-[12px] font-semibold text-ink outline-none transition hover:bg-[#ebe4db] focus:ring-[3px] focus:ring-wine/15">
                                @foreach ($sortOptions as $sortValue => $sortLabel)
                                    <option value="{{ $sortValue }}" @selected($filters['sort'] === $sortValue)>{{ $sortLabel }}</option>
                                @endforeach
                            </select>
                            <x-icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                        </span>
                    </label>

                    <div class="flex gap-0.5 rounded-lg bg-[#f3efe9] p-0.5" role="group" aria-label="View layout">
                        <button type="button" data-view="grid" aria-pressed="true" aria-label="Grid view"
                                class="inline-flex size-8 items-center justify-center rounded-md text-muted transition aria-pressed:bg-white aria-pressed:text-wine-dark aria-pressed:shadow-sm">
                            <x-icon name="layout-grid" :size="15" />
                        </button>
                        <button type="button" data-view="list" aria-pressed="false" aria-label="List view"
                                class="inline-flex size-8 items-center justify-center rounded-md text-muted transition aria-pressed:bg-white aria-pressed:text-wine-dark aria-pressed:shadow-sm">
                            <x-icon name="list" :size="15" />
                        </button>
                    </div>
                </div>
            </div>

            {{-- Vendor cards grid (real database rows) --}}
            @if ($vendors->count() > 0)
                <div data-grid data-view="grid"
                     class="group/grid mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 sm:data-[view=list]:grid-cols-1 lg:data-[view=list]:grid-cols-1">
                    @foreach ($vendors as $vendor)
                        @php
                            $isSaved = in_array($vendor->id, $savedVendorIds, true);
                            $isBookedOnDate = $filters['date'] && ((int) ($vendor->blocked_on_date_count ?? 0) > 0);
                            $tags = array_slice($vendor->displayTags(), 0, 3);
                            $coverUrl = $vendor->cover_image_url;
                        @endphp
                        <article data-card data-vendor-id="{{ $vendor->id }}"
                                 class="group/card flex flex-col overflow-hidden rounded-2xl bg-white shadow-[0_10px_30px_rgba(92,19,46,.07),0_1px_3px_rgba(92,19,46,.05)]
                                        transition duration-300 hover:-translate-y-1 hover:shadow-[0_18px_44px_rgba(92,19,46,.14),0_1px_3px_rgba(92,19,46,.06)]
                                        group-data-[view=list]/grid:sm:flex-row">
                            <div class="relative h-[200px] shrink-0 overflow-hidden group-data-[view=list]/grid:sm:h-auto group-data-[view=list]/grid:sm:w-[270px]"
                                 style="background: {{ $vendor->card_gradient }}">
                                @if ($coverUrl)
                                    <img src="{{ $coverUrl }}"
                                         alt="{{ $vendor->business_name }}"
                                         loading="lazy"
                                         class="size-full object-cover object-center transition-transform duration-700 ease-out group-hover/card:scale-105"
                                         onerror="this.remove()">
                                @else
                                    <span class="pointer-events-none absolute inset-0 flex items-center justify-center text-white/25" aria-hidden="true">
                                        <x-icon :name="\App\Models\Vendor::DIRECTORY_CATEGORIES[$vendor->canonical_category]['icon'] ?? 'store'" :size="44" />
                                    </span>
                                @endif
                                {{-- Top scrim for badge legibility & soft bottom white blend into card body --}}
                                <div class="pointer-events-none absolute inset-x-0 top-0 h-16 bg-gradient-to-b from-black/40 via-black/10 to-transparent"></div>
                                <div class="pointer-events-none absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-white via-white/35 to-transparent group-data-[view=list]/grid:sm:hidden"></div>

                                <div class="absolute left-3 top-3 flex max-w-[calc(100%-64px)] flex-wrap items-center gap-1.5">
                                    @if ($filters['date'])
                                        @if ($isBookedOnDate)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-[#d99a2b] px-2.5 py-1 text-[10px] font-bold text-white shadow-sm">
                                                <x-icon name="clock" :size="11" /> Booked {{ $formattedDate }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-full bg-[#2f7544]/92 px-2.5 py-1 text-[10px] font-bold text-white shadow-sm backdrop-blur-xs">
                                                <x-icon name="check" :size="11" /> Available {{ $formattedDate }}
                                            </span>
                                        @endif
                                    @else
                                        <span class="rounded-full bg-white/92 px-2.5 py-1 text-[9.5px] font-bold uppercase tracking-[.05em] text-wine-dark shadow-xs backdrop-blur-xs">
                                            {{ $vendor->category_label }}
                                        </span>
                                    @endif

                                    @if ((float) $vendor->rating >= 4.9)
                                        <span class="rounded-full bg-ink/65 px-2.5 py-1 text-[9.5px] font-bold uppercase tracking-[.05em] text-white backdrop-blur-sm">
                                            Top Rated
                                        </span>
                                    @elseif ($vendor->is_featured)
                                        <span class="rounded-full bg-ink/65 px-2.5 py-1 text-[9.5px] font-bold uppercase tracking-[.05em] text-white backdrop-blur-sm">
                                            Featured
                                        </span>
                                    @endif
                                </div>

                                <button type="button"
                                        data-save
                                        data-save-url="{{ route('vendors.save.toggle', $vendor) }}"
                                        aria-pressed="{{ $isSaved ? 'true' : 'false' }}"
                                        aria-label="Save {{ $vendor->business_name }}"
                                        class="group absolute right-3 top-3 inline-flex size-9 items-center justify-center rounded-full bg-white/95 text-wine shadow-sm transition duration-200 hover:scale-110 hover:shadow-md aria-pressed:bg-wine aria-pressed:text-white">
                                    <x-icon name="heart" :size="15" class="group-aria-pressed:fill-current" />
                                </button>

                                <div class="absolute bottom-3 right-3 rounded-xl bg-white/95 px-3 py-1.5 text-right shadow-md backdrop-blur-xs group-data-[view=list]/grid:sm:bottom-3">
                                    <span class="block text-[10px] text-muted">Starting from</span>
                                    <strong class="block font-serif text-[17px] font-bold leading-tight text-wine-dark">LKR {{ number_format((float) $vendor->starting_price) }}</strong>
                                </div>
                            </div>

                            <div class="flex min-w-0 flex-1 flex-col p-5 pt-4">
                                <div class="flex items-center justify-between gap-2 text-[11.5px] text-muted">
                                    <span class="inline-flex min-w-0 items-center gap-1.5">
                                        <x-icon name="map-pin" :size="13" class="shrink-0 text-gold-ink" />
                                        <span class="truncate">{{ $vendor->location_label }}</span>
                                    </span>
                                    <span class="inline-flex shrink-0 items-center gap-1 rounded-md bg-gold-bg/60 px-2 py-1 text-[11.5px] font-bold text-ink">
                                        <x-icon name="star" :size="12" class="fill-current text-[#d29b1f]" />
                                        {{ number_format((float) $vendor->rating, 2) }}
                                        <span class="font-medium text-muted">({{ $vendor->reviews_count }})</span>
                                    </span>
                                </div>

                                <h3 class="mt-2.5 font-serif text-[18px] font-semibold leading-[1.25] text-wine-dark">{{ $vendor->business_name }}</h3>
                                <p class="mt-1.5 line-clamp-2 text-[12.5px] leading-[1.55] text-muted">{{ $vendor->description }}</p>

                                @if (count($tags) > 0)
                                    <ul class="mb-4 mt-3.5 flex flex-wrap gap-1.5">
                                        @foreach ($tags as $tag)
                                            <li class="rounded-md bg-[#f3efe9] px-2.5 py-1 text-[10.5px] font-medium text-[#5b4a4f]">{{ $tag }}</li>
                                        @endforeach
                                    </ul>
                                @else
                                    <div class="mb-4 mt-3.5"></div>
                                @endif

                                <div class="mt-auto flex items-center justify-between gap-3 border-t border-line pt-3.5">
                                    <label class="inline-flex cursor-pointer items-center gap-2 text-[12px] font-semibold text-muted transition hover:text-wine-dark">
                                        <input type="checkbox"
                                               data-compare="{{ $vendor->id }}"
                                               data-name="{{ $vendor->business_name }}"
                                               data-bg="{{ $vendor->card_gradient }}"
                                               class="peer sr-only">
                                        <span class="inline-flex size-4 items-center justify-center rounded-[4px] border-[1.5px] border-[#b9aaa7] bg-white text-white transition peer-checked:border-wine-dark peer-checked:bg-wine-dark peer-focus-visible:ring-[3px] peer-focus-visible:ring-wine/25 [&_svg]:opacity-0 peer-checked:[&_svg]:opacity-100">
                                            <x-icon name="check" :size="11" />
                                        </span>
                                        Compare
                                    </label>
                                    <button type="button"
                                            data-view-vendor
                                            data-detail-url="{{ route('vendors.show', $vendor) }}"
                                            class="ux-card-cta {{ $vendor->is_featured ? 'ux-card-cta--primary' : '' }}">
                                        View Packages
                                    </button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                {{-- Real Empty State --}}
                <div data-empty-state class="ux-empty">
                    <h3 class="font-serif text-[20px] font-semibold text-wine-dark">No vendors match your filters</h3>
                    <p class="mt-1.5 text-[13px] text-muted">Try widening your budget, selecting All Sri Lanka, choosing another category, or clearing your search keywords.</p>
                    <a href="{{ route('vendors.explore') }}" data-reset-link
                       class="mt-4 inline-flex h-10 items-center rounded-full bg-wine-dark px-5 text-[12.5px] font-semibold text-white transition hover:bg-wine">
                        Reset all filters
                    </a>
                </div>
            @endif

            {{-- Real Laravel Pagination --}}
            @if ($vendors->total() > 0)
                <div class="mt-8 flex flex-wrap items-center justify-between gap-3 text-[12px] text-muted">
                    <p>
                        Showing <strong class="text-ink">{{ $vendors->firstItem() }} &ndash; {{ $vendors->lastItem() }}</strong>
                        of <strong class="text-ink">{{ $vendors->total() }}</strong>
                        Verified {{ $filters['category'] ? $selectedCategoryLabel : '' }} {{ \Illuminate\Support\Str::plural('Partner', $vendors->total()) }}
                    </p>

                    @if ($vendors->hasPages())
                        <nav aria-label="Pagination" class="flex items-center gap-1.5" data-pager>
                            @if ($vendors->onFirstPage())
                                <span aria-disabled="true" class="inline-flex size-8 items-center justify-center rounded-lg bg-white text-muted opacity-40 shadow-sm">
                                    <x-icon name="chevron-left" :size="14" />
                                </span>
                            @else
                                <a href="{{ $vendors->previousPageUrl() }}" data-page-link aria-label="Previous page"
                                   class="inline-flex size-8 items-center justify-center rounded-lg bg-white text-ink shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                                    <x-icon name="chevron-left" :size="14" />
                                </a>
                            @endif

                            @for ($page = 1; $page <= $vendors->lastPage(); $page++)
                                @if ($page === $vendors->currentPage())
                                    <span aria-current="page"
                                          class="inline-flex size-8 items-center justify-center rounded-lg bg-wine-dark text-[12px] font-semibold text-white shadow-sm">
                                        {{ $page }}
                                    </span>
                                @else
                                    <a href="{{ $vendors->url($page) }}" data-page-link
                                       class="inline-flex size-8 items-center justify-center rounded-lg bg-white text-[12px] font-semibold text-ink shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                                        {{ $page }}
                                    </a>
                                @endif
                            @endfor

                            @if ($vendors->hasMorePages())
                                <a href="{{ $vendors->nextPageUrl() }}" data-page-link aria-label="Next page"
                                   class="inline-flex size-8 items-center justify-center rounded-lg bg-white text-ink shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                                    <x-icon name="chevron-right" :size="14" />
                                </a>
                            @else
                                <span aria-disabled="true" class="inline-flex size-8 items-center justify-center rounded-lg bg-white text-muted opacity-40 shadow-sm">
                                    <x-icon name="chevron-right" :size="14" />
                                </span>
                            @endif
                        </nav>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- Floating Compare Tray --}}
    <div data-compare-tray data-noun="Vendors" hidden role="region" aria-label="Compare selection"
         class="fixed inset-x-3 bottom-4 z-30 mx-auto flex max-w-[640px] items-center gap-3 rounded-2xl bg-white px-4 py-3
                shadow-[0_16px_44px_rgba(92,19,46,.22),0_1px_3px_rgba(92,19,46,.1)]">
        <div data-tray-avatars class="flex shrink-0 -space-x-2"></div>
        <div class="min-w-0 flex-1 leading-tight">
            <div class="flex min-w-0 items-center gap-2">
                <strong data-tray-title class="min-w-0 truncate font-serif text-[14px] font-semibold text-wine-dark"></strong>
                <span data-tray-count class="hidden rounded-full bg-gold-bg px-2 py-0.5 text-[10px] font-bold text-gold-ink sm:inline"></span>
            </div>
            <p data-tray-names class="mt-0.5 truncate text-[11px] font-medium text-muted"></p>
        </div>
        <button type="button" data-tray-clear class="hidden whitespace-nowrap text-[12px] font-medium text-muted transition hover:text-wine sm:block">Clear</button>
        <button type="button" data-tray-go
                class="inline-flex h-9 shrink-0 items-center gap-2 whitespace-nowrap rounded-lg bg-wine-dark px-4 text-[12px] font-semibold text-white transition duration-200
                       hover:bg-wine hover:shadow-md hover:shadow-wine/30 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:shadow-none">
            <x-icon name="scale" :size="13" />
            <span>Compare (<span data-tray-n>0</span>/4)</span>
        </button>
    </div>
</div>
@endsection

@section('modals')
    {{-- Compare Side-by-Side Modal (populated from GET /vendors/compare) --}}
    <div data-compare-modal hidden class="ux-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="compare-modal-title">
        <div class="ux-modal">
            <div class="flex items-center justify-between gap-3 border-b border-line pb-3">
                <div>
                    <h3 id="compare-modal-title" class="font-serif text-[21px] font-bold text-wine-dark">Compare Vendors Side-by-Side</h3>
                    <p class="text-[12px] text-muted">Review live pricing, ratings, coverage, availability, and specialties at a glance.</p>
                </div>
                <button type="button" data-modal-close aria-label="Close comparison" class="ux-modal-close ux-modal-close--static">
                    <x-icon name="x" :size="16" />
                </button>
            </div>
            <div data-compare-body class="mt-4"></div>
        </div>
    </div>

    {{-- Vendor Quick-View Packages & Real Quote Inquiry Modal (GET /vendors/{slug} + POST /vendors/{vendor}/inquire) --}}
    <div data-preview-modal hidden class="ux-modal-backdrop" role="dialog" aria-modal="true" aria-label="Vendor packages and inquiry">
        <div class="ux-modal ux-modal--narrow relative">
            <button type="button" data-modal-close aria-label="Close modal" class="ux-modal-close">
                <x-icon name="x" :size="16" />
            </button>
            <div data-preview-body class="pr-6"></div>
        </div>
    </div>

    {{-- Toast feedback --}}
    <div data-toast role="status" aria-live="polite" class="ux-toast"></div>
@endsection
