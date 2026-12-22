@extends('layouts.vendor-dashboard')

@section('title', 'Portfolio & Gallery Showcase — '.$vendor->business_name.' | WeddingSphere')
@section('nav', 'Portfolio & Gallery')

@section('content')
@php
    $firstMedia = $galleryItems[0] ?? null;
    $unassignedCount = collect($galleryItems)->where('collection', '')->count();
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="portfolio-showcase-app">

    @if (session('status'))
        <div role="status" data-auto-dismiss="5000"
             class="flex items-center justify-between gap-3 rounded-2xl border border-success-ink/20 bg-success-bg px-5 py-3.5 text-[12.5px] font-semibold text-success-ink">
            <span class="flex items-center gap-2">
                <x-ws.icon name="check" :size="16" /> {{ session('status') }}
            </span>
            <button type="button" data-dismiss-banner class="rounded-lg p-1 text-success-ink/70 hover:bg-white/60 hover:text-success-ink cursor-pointer" aria-label="Dismiss notification">
                <x-ws.icon name="x" :size="14" />
            </button>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-2xl border border-[#f5c2c7] bg-[#fde3e3] px-5 py-3.5 text-[12px] font-medium text-[#b3303f]">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- ================================================================
         1. HEADER CARD (ARTISAN CURATORIAL VAULT + REAL CDN METER + ACTIONS)
         ================================================================ --}}
    <x-ws.card class="p-6">
        <div class="flex flex-col justify-between gap-5 lg:flex-row lg:items-center">
            <div class="max-w-[560px]">
                <x-ws.badge tone="gold" icon="images">Artisan Curatorial Vault</x-ws.badge>
                <h1 class="mt-3 font-serif text-[30px] font-bold leading-tight text-ink sm:text-[34px]">
                    Portfolio &amp; Gallery Showcase
                </h1>
                <p class="mt-1.5 text-[12.5px] leading-relaxed text-muted">
                    Upload your own photographs, organize them into collections, edit every caption and tag, and manually choose your public storefront cover and featured slots.
                </p>
            </div>

            <div class="flex flex-col gap-3 sm:items-end">
                {{-- Actual Storage Meter --}}
                <div class="w-full min-w-[240px] rounded-xl border border-line/70 bg-bg-soft/80 px-3.5 py-2.5 sm:w-[275px]">
                    <div class="flex items-center justify-between text-[10.5px]">
                        <span class="font-semibold text-ink">CDN Vault</span>
                        <span class="font-bold text-wine-dark" data-vault-usage>{{ $vaultUsage['used_label'] }} / {{ $vaultUsage['quota_label'] }}</span>
                    </div>
                    <x-ws.progress :value="$vaultUsage['percent_used']" tone="wine" class="mt-1.5" />
                    <div class="mt-1 flex items-center justify-between text-[9.5px] text-muted-2">
                        <span>{{ $vaultUsage['file_count'] }} {{ $vaultUsage['file_count'] === 1 ? 'file' : 'files' }} stored</span>
                        <span>{{ $vaultUsage['percent_available'] }}% Available</span>
                    </div>
                </div>

                {{-- Top Action Buttons --}}
                <div class="flex flex-wrap items-center gap-2">
                    <x-ws.btn variant="outline" size="md" id="toggleCollectionPanelBtn" icon="plus">
                        Collection
                    </x-ws.btn>
                    <x-ws.btn variant="outline" size="md" href="{{ $isPubliclyVisible ? route('vendors.show', $vendor) : route('vendors.explore') }}" icon="eye">
                        Preview Profile
                    </x-ws.btn>
                    <x-ws.btn variant="primary" size="md" id="toggleUploadDrawerBtn" icon="upload">
                        Upload Media
                    </x-ws.btn>
                </div>
            </div>
        </div>

        {{-- Create Collection Drawer --}}
        <div id="createCollectionPanel" class="mt-5 hidden rounded-xl border border-line bg-bg-soft/75 p-4">
            <form method="POST" action="{{ route('vendor.portfolio.collections.store') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <div class="min-w-0 flex-1">
                    <label for="newCollectionLabel" class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">
                        New Collection Name
                    </label>
                    <input id="newCollectionLabel" name="label" type="text" maxlength="50" required
                           placeholder="e.g. Kandyan Poruwa, Bridal Dressing, Reception Florals"
                           class="mt-1.5 h-9 w-full rounded-lg border border-line bg-white px-3 text-[12.5px] text-ink outline-none focus:border-wine">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-wine-dark px-4 text-[12px] font-semibold text-white transition hover:bg-wine cursor-pointer">
                        <x-ws.icon name="plus" :size="13" /> Save Collection
                    </button>
                    <button type="button" id="closeCollectionPanelBtn" class="inline-flex h-9 items-center rounded-lg border border-line bg-white px-3 text-[12px] font-semibold text-muted hover:text-ink cursor-pointer">
                        Cancel
                    </button>
                </div>
            </form>
        </div>

        {{-- Detailed Upload Drawer (optional metadata entered ONLY by user) --}}
        <div id="uploadMediaPanel" class="mt-5 hidden rounded-xl border border-wine/20 bg-bg-soft/80 p-5">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="font-serif text-[17px] font-bold text-ink">Upload Portfolio Media</h2>
                    <p class="text-[11px] text-muted">Uploading adds photos to your gallery without automatically overwriting your storefront cover photo.</p>
                </div>
                <button type="button" id="closeUploadPanelBtn" class="rounded-lg p-1.5 text-muted hover:bg-white cursor-pointer" aria-label="Close upload form">
                    <x-ws.icon name="x" :size="16" />
                </button>
            </div>

            <form method="POST" action="{{ route('vendor.portfolio.upload') }}" enctype="multipart/form-data" class="mt-4 grid grid-cols-1 gap-3.5 md:grid-cols-2 lg:grid-cols-3">
                @csrf
                <div class="md:col-span-2 lg:col-span-3">
                    <label for="drawerSamplesInput" class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">
                        Image Files (1&ndash;5 JPG, PNG, or WEBP, max 5 MB each)
                    </label>
                    <input id="drawerSamplesInput" name="samples[]" type="file" multiple required accept="image/png,image/jpeg,image/webp"
                           class="mt-1.5 block w-full cursor-pointer rounded-lg border border-line bg-white px-3 py-2 text-[12px] text-ink file:mr-3 file:rounded-md file:border-0 file:bg-chip file:px-3 file:py-1.5 file:text-[11px] file:font-semibold file:text-wine-dark">
                </div>

                <div>
                    <label for="uploadTitle" class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">Title (optional)</label>
                    <input id="uploadTitle" name="title" type="text" maxlength="120" placeholder="Leave blank to use filename"
                           class="mt-1.5 h-9 w-full rounded-lg border border-line bg-white px-3 text-[12px] text-ink outline-none focus:border-wine">
                </div>

                <div>
                    <label for="uploadCollection" class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">Collection (optional)</label>
                    <select id="uploadCollection" name="collection" class="mt-1.5 h-9 w-full rounded-lg border border-line bg-white px-3 text-[12px] text-ink outline-none focus:border-wine">
                        <option value="">Uncategorized</option>
                        @foreach ($collections as $col)
                            <option value="{{ $col['slug'] }}">{{ $col['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="uploadTags" class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">Tags (optional, comma-separated)</label>
                    <input id="uploadTags" name="tags" type="text" maxlength="255" placeholder="e.g. Poruwa, Outdoor, Floral"
                           class="mt-1.5 h-9 w-full rounded-lg border border-line bg-white px-3 text-[12px] text-ink outline-none focus:border-wine">
                </div>

                <div>
                    <label for="uploadCaption" class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">Caption / Venue Note (optional)</label>
                    <input id="uploadCaption" name="caption" type="text" maxlength="255" placeholder="Optional ceremony or couple note"
                           class="mt-1.5 h-9 w-full rounded-lg border border-line bg-white px-3 text-[12px] text-ink outline-none focus:border-wine">
                </div>

                <div>
                    <label for="uploadGear" class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">Equipment / Medium Note (optional)</label>
                    <input id="uploadGear" name="gear_note" type="text" maxlength="120" placeholder="Optional gear, style, or finish note"
                           class="mt-1.5 h-9 w-full rounded-lg border border-line bg-white px-3 text-[12px] text-ink outline-none focus:border-wine">
                </div>

                <div class="flex items-end">
                    <button type="submit" class="inline-flex h-9 w-full items-center justify-center gap-2 rounded-lg bg-wine-dark px-4 text-[12px] font-semibold text-white transition hover:bg-wine cursor-pointer">
                        <x-ws.icon name="upload" :size="14" /> Upload to Gallery
                    </button>
                </div>
            </form>
        </div>
    </x-ws.card>

    {{-- ================================================================
         2. PROFILE HERO & GRAND STAGE SHOWCASE (EXPLICIT MANUAL SLOTS 01–03)
         ================================================================ --}}
    <x-ws.card class="p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-serif text-[19px] font-bold text-ink">Profile Hero &amp; Grand Stage Showcase</h2>
                <p class="text-[11.5px] text-muted">Manually assign your Primary Cover Photo (Slot 01) and optional featured highlights (Slots 02 &amp; 03) from your uploaded gallery.</p>
            </div>
            @if ($vendor->cover_image_path)
                <form method="POST" action="{{ route('vendor.portfolio.cover.clear') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-3 py-1 text-[10.5px] font-semibold text-muted transition hover:border-[#b3303f]/40 hover:text-[#b3303f] cursor-pointer">
                        <x-ws.icon name="x" :size="11" /> Clear Primary Cover
                    </button>
                </form>
            @endif
        </div>

        <div class="mt-4 grid grid-cols-1 gap-3.5 lg:grid-cols-[minmax(0,1.45fr)_minmax(0,.9fr)_minmax(0,.9fr)]">
            @foreach ([1 => 'Slot 01 • Primary Cover', 2 => 'Slot 02 • Featured', 3 => 'Slot 03 • Highlight'] as $slotNum => $slotLabel)
                @php
                    $slotItem = $heroSlots[$slotNum] ?? null;
                @endphp
                <article class="flex flex-col overflow-hidden rounded-xl border border-line/80 bg-white shadow-2xs">
                    <div class="relative h-[195px] bg-bg-soft sm:h-[210px]">
                        @if ($slotItem)
                            <img src="{{ $slotItem['src'] }}" alt="{{ $slotItem['title'] }}" class="size-full object-cover">
                            <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(180deg,rgba(42,26,31,.2)_0%,rgba(42,26,31,.82)_100%)]"></div>
                            <div class="absolute inset-x-3 top-3 flex items-center justify-between gap-2">
                                <x-ws.badge :tone="$slotNum === 1 ? 'gold' : 'gray'">{{ $slotLabel }}</x-ws.badge>
                                <form method="POST" action="{{ route('vendor.portfolio.hero-slot.update') }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="slot" value="{{ $slotNum }}">
                                    <input type="hidden" name="path" value="">
                                    <button type="submit" class="rounded-full bg-ink/75 px-2.5 py-0.5 text-[9.5px] font-semibold text-white hover:bg-[#b3303f] transition cursor-pointer" title="Clear this slot">
                                        Remove
                                    </button>
                                </form>
                            </div>
                            <div class="absolute inset-x-3.5 bottom-3.5 text-white">
                                @if (! empty($slotItem['collection_label']))
                                    <span class="block text-[9px] font-bold uppercase tracking-[.08em] text-gold-bg">{{ $slotItem['collection_label'] }}</span>
                                @endif
                                <h3 class="mt-0.5 truncate font-serif text-[16px] font-semibold leading-snug">{{ $slotItem['title'] }}</h3>
                                @if (! empty($slotItem['caption']))
                                    <p class="mt-0.5 truncate text-[10.5px] text-white/80">{{ $slotItem['caption'] }}</p>
                                @endif
                            </div>
                        @else
                            <div class="flex h-full flex-col items-center justify-center p-5 text-center">
                                <span class="rounded-full bg-white px-2.5 py-0.5 text-[9.5px] font-bold uppercase tracking-[.06em] text-muted shadow-2xs">
                                    {{ $slotLabel }}
                                </span>
                                <p class="mt-2.5 text-[12px] font-semibold text-ink">No photo assigned</p>
                                <p class="mt-1 text-[10.5px] text-muted">
                                    {{ $slotNum === 1 ? 'Upload photos below and choose your storefront cover manually.' : 'Optional featured slot from your gallery.' }}
                                </p>
                            </div>
                        @endif
                    </div>

                    @if (count($galleryItems) > 0)
                        <form method="POST" action="{{ route('vendor.portfolio.hero-slot.update') }}" class="flex items-center gap-2 border-t border-line/60 bg-bg-soft/60 px-3 py-2">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="slot" value="{{ $slotNum }}">
                            <select name="path" aria-label="Assign photo to {{ $slotLabel }}"
                                    class="h-7 min-w-0 flex-1 rounded-md border border-line bg-white px-2 text-[11px] text-ink outline-none focus:border-wine">
                                <option value="">— None —</option>
                                @foreach ($galleryItems as $optionItem)
                                    <option value="{{ $optionItem['path'] }}" @selected(($slotItem['path'] ?? '') === $optionItem['path'])>
                                        {{ $optionItem['title'] }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" class="h-7 shrink-0 rounded-md bg-wine-dark px-2.5 text-[10.5px] font-semibold text-white hover:bg-wine transition cursor-pointer">
                                Save
                            </button>
                        </form>
                    @endif
                </article>
            @endforeach
        </div>
    </x-ws.card>

    {{-- ================================================================
         3. COLLECTION FILTER BAR & SEARCH
         ================================================================ --}}
    <x-ws.card class="p-3.5">
        <div class="flex flex-col justify-between gap-3 lg:flex-row lg:items-center">
            <div class="flex flex-wrap items-center gap-1.5" id="portfolioFilterTabs">
                <button type="button" data-collection-filter="all"
                        class="rounded-full bg-wine px-3 py-1.5 text-[11px] font-semibold text-white shadow-xs transition cursor-pointer">
                    All Media ({{ count($galleryItems) }})
                </button>

                @foreach ($collections as $col)
                    <div class="inline-flex items-center rounded-full bg-bg-soft text-[#4a3a3f]">
                        <button type="button" data-collection-filter="{{ $col['slug'] }}"
                                class="rounded-l-full py-1.5 pl-3 pr-1.5 text-[11px] font-semibold hover:text-wine transition cursor-pointer">
                            {{ $col['label'] }}
                        </button>
                        <form method="POST" action="{{ route('vendor.portfolio.collections.destroy') }}" class="inline-flex pr-1.5">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="slug" value="{{ $col['slug'] }}">
                            <button type="submit" class="rounded-full p-1 text-muted-2 hover:bg-[#fde3e3] hover:text-[#b3303f] cursor-pointer" title="Delete collection {{ $col['label'] }}" aria-label="Delete collection {{ $col['label'] }}">
                                <x-ws.icon name="x" :size="10" />
                            </button>
                        </form>
                    </div>
                @endforeach

                @if ($unassignedCount > 0 && count($collections) > 0)
                    <button type="button" data-collection-filter="__none__"
                            class="rounded-full bg-bg-soft px-3 py-1.5 text-[11px] font-semibold text-[#4a3a3f] hover:bg-chip hover:text-wine transition cursor-pointer">
                        Uncategorized ({{ $unassignedCount }})
                    </button>
                @endif
            </div>

            <div class="flex h-9 items-center gap-2 rounded-lg border border-line bg-field px-3 focus-within:border-wine focus-within:bg-white lg:w-[270px]">
                <x-ws.icon name="search" :size="14" class="text-muted" />
                <input id="portfolioSearchInput" type="search" placeholder="Search title, tag, or caption..."
                       class="min-w-0 flex-1 border-0 bg-transparent text-[12px] text-ink outline-none placeholder:text-muted-2">
            </div>
        </div>
    </x-ws.card>

    {{-- ================================================================
         4. MAIN 2-COLUMN CURATORIAL WORKSPACE (MEDIA GRID + EDIT INSPECTOR)
         ================================================================ --}}
    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1.55fr)_360px]">

        {{-- LEFT: BATCH ACTION BAR + GALLERY GRID + QUICK DROPZONE --}}
        <div class="space-y-4">
            {{-- Dark-Wine Batch Action Form --}}
            <form method="POST" action="{{ route('vendor.portfolio.batch') }}" id="batchActionBar"
                  class="hidden flex-wrap items-center justify-between gap-3 rounded-xl bg-wine-dark px-4 py-3 text-white shadow-lg">
                @csrf
                @method('PATCH')
                <div id="batchHiddenPaths"></div>

                <div class="flex items-center gap-2.5 text-[12px]">
                    <span id="batchSelectedCount" class="inline-flex size-6 items-center justify-center rounded-full bg-gold-bg text-[11px] font-bold text-ink">0</span>
                    <span><strong>Selected</strong></span>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                    @if (count($collections) > 0)
                        <select name="collection" aria-label="Move selected to collection"
                                class="h-8 rounded-lg border border-white/25 bg-white/15 px-2.5 text-[11px] text-white outline-none">
                            <option value="" class="text-ink">Uncategorized</option>
                            @foreach ($collections as $col)
                                <option value="{{ $col['slug'] }}" class="text-ink">{{ $col['label'] }}</option>
                            @endforeach
                        </select>
                        <button type="submit" name="action" value="assign_collection"
                                class="h-8 rounded-lg bg-white/20 px-3 hover:bg-white/30 cursor-pointer">
                            Apply Collection
                        </button>
                    @endif

                    <button type="submit" name="action" value="delete"
                            class="h-8 rounded-lg bg-[#c43d4b] px-3 text-white hover:bg-[#a92f3c] cursor-pointer">
                        Delete Selected
                    </button>

                    <button type="button" id="batchClearSelection"
                            class="h-8 rounded-lg bg-white/10 px-2.5 text-white/90 hover:bg-white/20 cursor-pointer">
                        Clear
                    </button>
                </div>
            </form>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3" id="portfolioMediaGrid">
                @forelse ($galleryItems as $idx => $item)
                    <article class="group flex flex-col overflow-hidden rounded-xl border bg-white shadow-2xs transition hover:-translate-y-0.5 hover:shadow-md cursor-pointer
                                    {{ $idx === 0 ? 'border-wine ring-2 ring-wine/15' : 'border-line/80 hover:border-wine/40' }}"
                             data-media-card
                             data-collection="{{ $item['collection'] !== '' ? $item['collection'] : '__none__' }}"
                             data-search="{{ strtolower($item['title'].' '.$item['caption'].' '.$item['collection_label'].' '.implode(' ', $item['tags']).' '.$item['gear_note'].' '.$item['original_name']) }}"
                             data-payload='@json($item)'>

                        <div class="relative h-[160px] overflow-hidden bg-bg-soft">
                            <img src="{{ $item['src'] }}" alt="{{ $item['title'] }}"
                                 class="size-full object-cover transition duration-500 group-hover:scale-105">
                            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/55 via-transparent to-ink/20"></div>

                            <div class="absolute inset-x-2.5 top-2.5 flex items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1">
                                    @if ($item['is_cover'])
                                        <x-ws.badge tone="gold">Primary Cover</x-ws.badge>
                                    @elseif (in_array(2, $item['hero_slots'], true))
                                        <x-ws.badge tone="wine">Slot 02</x-ws.badge>
                                    @elseif (in_array(3, $item['hero_slots'], true))
                                        <x-ws.badge tone="wine">Slot 03</x-ws.badge>
                                    @elseif ($item['collection_label'] !== '')
                                        <x-ws.badge tone="gray">{{ $item['collection_label'] }}</x-ws.badge>
                                    @endif
                                </div>

                                <input type="checkbox" data-media-select value="{{ $item['path'] }}"
                                       class="size-4 rounded border-white/80 accent-wine-dark cursor-pointer"
                                       aria-label="Select {{ $item['title'] }}">
                            </div>

                            <span class="absolute bottom-2 right-2.5 rounded-full bg-ink/70 px-2 py-0.5 text-[10px] font-medium text-white backdrop-blur-xs">
                                {{ $item['file_size_label'] }}
                            </span>
                        </div>

                        <div class="flex flex-1 flex-col p-3.5">
                            <span class="truncate text-[10px] font-medium text-muted">
                                {{ $item['collection_label'] !== '' ? $item['collection_label'] : 'Uncategorized' }}
                                @if ($item['caption'] !== '')
                                    &bull; {{ $item['caption'] }}
                                @endif
                            </span>
                            <h3 class="mt-0.5 line-clamp-1 text-[13px] font-bold text-ink group-hover:text-wine-dark">
                                {{ $item['title'] }}
                            </h3>

                            @if (! empty($item['tags']))
                                <div class="mt-2 flex flex-wrap gap-1">
                                    @foreach (array_slice($item['tags'], 0, 3) as $tag)
                                        <span class="rounded-full bg-chip px-2 py-0.5 text-[9.5px] font-semibold text-wine-dark">{{ $tag }}</span>
                                    @endforeach
                                </div>
                            @endif

                            <div class="mt-auto flex items-center justify-between gap-2 border-t border-line/60 pt-2.5 mt-3 text-[10.5px] text-muted-2">
                                <span class="truncate font-mono text-[10px]">{{ $item['original_name'] }}</span>

                                <div class="flex shrink-0 items-center gap-1.5" data-stop-card-click>
                                    @if (! $item['is_cover'])
                                        <form method="POST" action="{{ route('vendor.portfolio.cover') }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="path" value="{{ $item['path'] }}">
                                            <button type="submit" class="rounded bg-chip px-2 py-0.5 text-[9.5px] font-semibold text-wine-dark hover:bg-wine hover:text-white transition cursor-pointer" title="Set as primary cover photo">
                                                Set Cover
                                            </button>
                                        </form>
                                    @endif

                                    <form method="POST" action="{{ route('vendor.portfolio.sample.destroy') }}">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="path" value="{{ $item['path'] }}">
                                        <button type="submit" class="rounded p-1 text-muted hover:bg-[#fde3e3] hover:text-[#b3303f] transition cursor-pointer" title="Delete uploaded photo" aria-label="Delete uploaded photo">
                                            <x-ws.icon name="trash" :size="12" />
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="sm:col-span-2 flex flex-col items-center justify-center rounded-xl border border-dashed border-line bg-white px-6 py-10 text-center">
                        <span class="inline-flex size-11 items-center justify-center rounded-full bg-chip text-wine">
                            <x-ws.icon name="images" :size="20" />
                        </span>
                        <h3 class="mt-3 font-serif text-[18px] font-bold text-ink">Your portfolio gallery is empty</h3>
                        <p class="mt-1 max-w-[380px] text-[12px] text-muted">
                            Upload your own wedding photographs or showcase work using the Quick Dropzone. You decide the title, collection, tags, and which photo becomes your storefront cover.
                        </p>
                    </div>
                @endforelse

                {{-- Quick Dropzone Upload Card --}}
                <form method="POST"
                      action="{{ route('vendor.portfolio.upload') }}"
                      enctype="multipart/form-data"
                      id="portfolioUploadForm"
                      class="flex min-h-[240px]">
                    @csrf
                    <label for="portfolioSamplesInput"
                           class="flex w-full cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-wine/30 bg-bg-soft/75 p-5 text-center transition hover:border-wine hover:bg-bg-soft">
                        <span class="inline-flex size-10 items-center justify-center rounded-xl bg-white text-wine shadow-2xs">
                            <x-ws.icon name="images" :size="19" />
                        </span>
                        <strong class="mt-3 text-[13px] font-bold text-ink">Quick Dropzone</strong>
                        <span class="mt-1 text-[10.5px] leading-snug text-muted">
                            Upload 1&ndash;5 JPG, PNG, or WEBP photos (up to 5 MB each)
                        </span>
                        <span class="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-1.5 text-[11px] font-semibold text-wine-dark shadow-2xs">
                            <x-ws.icon name="upload" :size="12" /> Browse Files
                        </span>
                        <input id="portfolioSamplesInput" type="file" name="samples[]" multiple accept="image/png,image/jpeg,image/webp" class="sr-only">
                    </label>
                </form>
            </div>
        </div>

        {{-- RIGHT: STICKY PERSISTENT MEDIA INSPECTOR --}}
        <aside class="xl:sticky xl:top-20">
            <x-ws.card class="p-5" id="mediaInspector">
                <div class="flex items-center justify-between">
                    <h2 class="flex items-center gap-2 text-[14px] font-bold text-ink">
                        <x-ws.icon name="sliders" :size="15" class="text-wine" /> Media Inspector
                    </h2>
                    @if ($firstMedia)
                        <span class="rounded-full bg-bg-soft px-2.5 py-0.5 text-[10px] font-semibold text-muted" id="inspectorFileSizeBadge">
                            {{ $firstMedia['file_size_label'] }}
                        </span>
                    @endif
                </div>

                @if ($firstMedia)
                    <div class="relative mt-4 h-[155px] overflow-hidden rounded-xl border border-line bg-bg-soft">
                        <img id="inspectorPreviewImg" src="{{ $firstMedia['src'] }}" alt="{{ $firstMedia['title'] }}" class="size-full object-cover">
                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/75 via-transparent to-transparent"></div>
                        <div class="absolute inset-x-3 bottom-2.5 flex items-center justify-between gap-2 text-[10px] font-medium text-white">
                            <span id="inspectorFilename" class="truncate font-mono">{{ $firstMedia['original_name'] }}</span>
                            <span id="inspectorFileSize" class="shrink-0">{{ $firstMedia['file_size_label'] }}</span>
                        </div>
                    </div>

                    {{-- Real Database Update Form --}}
                    <form method="POST" action="{{ route('vendor.portfolio.item.update') }}" class="mt-4 space-y-3.5" id="inspectorEditForm">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="path" id="inspectorPathInput" value="{{ $firstMedia['path'] }}">

                        <div>
                            <label for="inspectorTitleInput" class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">
                                Display Title
                            </label>
                            <input id="inspectorTitleInput" name="title" type="text" required maxlength="120" value="{{ $firstMedia['title'] }}"
                                   class="mt-1 h-9 w-full rounded-lg border border-line bg-field px-3 text-[12px] font-medium text-ink outline-none transition focus:border-wine focus:bg-white">
                        </div>

                        <div>
                            <label for="inspectorCollectionSelect" class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">
                                Collection
                            </label>
                            <select id="inspectorCollectionSelect" name="collection"
                                    class="mt-1 h-9 w-full rounded-lg border border-line bg-field px-3 text-[12px] text-ink outline-none transition focus:border-wine focus:bg-white">
                                <option value="">Uncategorized</option>
                                @foreach ($collections as $col)
                                    <option value="{{ $col['slug'] }}" @selected($firstMedia['collection'] === $col['slug'])>{{ $col['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="inspectorCaptionInput" class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">
                                Subtitle / Venue or Couple Note
                            </label>
                            <input id="inspectorCaptionInput" name="caption" type="text" maxlength="255" value="{{ $firstMedia['caption'] }}"
                                   placeholder="Optional description or venue credit"
                                   class="mt-1 h-9 w-full rounded-lg border border-line bg-field px-3 text-[12px] text-ink outline-none transition focus:border-wine focus:bg-white">
                        </div>

                        <div>
                            <label for="inspectorTagsInput" class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">
                                Tags (comma-separated)
                            </label>
                            <input id="inspectorTagsInput" name="tags" type="text" maxlength="255" value="{{ implode(', ', $firstMedia['tags']) }}"
                                   placeholder="e.g. Kandyan Poruwa, Natural Light"
                                   class="mt-1 h-9 w-full rounded-lg border border-line bg-field px-3 text-[12px] text-ink outline-none transition focus:border-wine focus:bg-white">
                        </div>

                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div>
                                <label for="inspectorGearInput" class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">
                                    Equipment / Medium
                                </label>
                                <input id="inspectorGearInput" name="gear_note" type="text" maxlength="120" value="{{ $firstMedia['gear_note'] }}"
                                       placeholder="Optional note"
                                       class="mt-1 h-8.5 w-full rounded-lg border border-line bg-field px-2.5 text-[11.5px] text-ink outline-none transition focus:border-wine focus:bg-white">
                            </div>
                            <div>
                                <label for="inspectorSpecsInput" class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">
                                    Specs / Details
                                </label>
                                <input id="inspectorSpecsInput" name="specs_note" type="text" maxlength="120" value="{{ $firstMedia['specs_note'] }}"
                                       placeholder="Optional note"
                                       class="mt-1 h-8.5 w-full rounded-lg border border-line bg-field px-2.5 text-[11.5px] text-ink outline-none transition focus:border-wine focus:bg-white">
                            </div>
                        </div>

                        <div>
                            <label for="inspectorPackageInput" class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">
                                Associated Package Label
                            </label>
                            <input id="inspectorPackageInput" name="package_label" type="text" maxlength="120" value="{{ $firstMedia['package_label'] }}"
                                   placeholder="Optional package name"
                                   class="mt-1 h-9 w-full rounded-lg border border-line bg-field px-3 text-[12px] text-ink outline-none transition focus:border-wine focus:bg-white">
                        </div>

                        <button type="submit" class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-wine-dark px-4 text-[12.5px] font-semibold text-white transition hover:bg-wine cursor-pointer">
                            Save Media Details
                        </button>
                    </form>

                    {{-- Manual Cover & Hero Slot Actions --}}
                    <div class="mt-4 space-y-2 border-t border-line/60 pt-4">
                        <span class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">
                            Manual Storefront Placement
                        </span>
                        <div class="grid grid-cols-3 gap-1.5">
                            <form method="POST" action="{{ route('vendor.portfolio.cover') }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="path" id="inspectorCoverPath" value="{{ $firstMedia['path'] }}">
                                <button type="submit" class="h-8 w-full rounded-lg border border-line bg-bg-soft px-2 text-[10.5px] font-semibold text-wine-dark hover:bg-wine hover:text-white transition cursor-pointer">
                                    Set Cover
                                </button>
                            </form>

                            <form method="POST" action="{{ route('vendor.portfolio.hero-slot.update') }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="slot" value="2">
                                <input type="hidden" name="path" id="inspectorSlot2Path" value="{{ $firstMedia['path'] }}">
                                <button type="submit" class="h-8 w-full rounded-lg border border-line bg-bg-soft px-2 text-[10.5px] font-semibold text-ink hover:bg-chip transition cursor-pointer">
                                    Hero 02
                                </button>
                            </form>

                            <form method="POST" action="{{ route('vendor.portfolio.hero-slot.update') }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="slot" value="3">
                                <input type="hidden" name="path" id="inspectorSlot3Path" value="{{ $firstMedia['path'] }}">
                                <button type="submit" class="h-8 w-full rounded-lg border border-line bg-bg-soft px-2 text-[10.5px] font-semibold text-ink hover:bg-chip transition cursor-pointer">
                                    Hero 03
                                </button>
                            </form>
                        </div>

                        <form method="POST" action="{{ route('vendor.portfolio.sample.destroy') }}" class="pt-1">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="path" id="inspectorDeletePath" value="{{ $firstMedia['path'] }}">
                            <button type="submit" class="inline-flex h-8 w-full items-center justify-center gap-1.5 rounded-lg border border-[#f5c2c7] bg-[#fde3e3]/60 text-[11px] font-semibold text-[#b3303f] hover:bg-[#fde3e3] transition cursor-pointer">
                                <x-ws.icon name="trash" :size="12" /> Delete Photo
                            </button>
                        </form>
                    </div>
                @else
                    <div class="mt-4 rounded-xl border border-dashed border-line bg-bg-soft/75 p-5 text-center">
                        <p class="text-[12px] font-semibold text-ink">No media selected</p>
                        <p class="mt-1 text-[11px] leading-relaxed text-muted">
                            Upload a photo in the gallery to edit its title, collection, caption, tags, or assign it as your storefront cover.
                        </p>
                    </div>
                @endif
            </x-ws.card>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        // Quick Dropzone instant submit (files only, zero fabricated metadata)
        var uploadForm = document.getElementById('portfolioUploadForm');
        var uploadInput = document.getElementById('portfolioSamplesInput');
        if (uploadInput && uploadForm) {
            uploadInput.addEventListener('change', function () {
                if (uploadInput.files && uploadInput.files.length > 0) {
                    uploadForm.submit();
                }
            });
        }

        // Toggle Create Collection drawer
        var colBtn = document.getElementById('toggleCollectionPanelBtn');
        var colPanel = document.getElementById('createCollectionPanel');
        var colClose = document.getElementById('closeCollectionPanelBtn');
        var colInput = document.getElementById('newCollectionLabel');
        if (colBtn && colPanel) {
            colBtn.addEventListener('click', function () {
                colPanel.classList.toggle('hidden');
                if (!colPanel.classList.contains('hidden') && colInput) {
                    colInput.focus();
                }
            });
        }
        if (colClose && colPanel) {
            colClose.addEventListener('click', function () {
                colPanel.classList.add('hidden');
            });
        }

        // Toggle Upload Media drawer
        var upBtn = document.getElementById('toggleUploadDrawerBtn');
        var upPanel = document.getElementById('uploadMediaPanel');
        var upClose = document.getElementById('closeUploadPanelBtn');
        if (upBtn && upPanel) {
            upBtn.addEventListener('click', function () {
                upPanel.classList.toggle('hidden');
            });
        }
        if (upClose && upPanel) {
            upClose.addEventListener('click', function () {
                upPanel.classList.add('hidden');
            });
        }

        // Collection tabs + search filtering
        var activeCol = 'all';
        var searchInput = document.getElementById('portfolioSearchInput');
        var cards = Array.prototype.slice.call(document.querySelectorAll('[data-media-card]'));
        var filterBtns = Array.prototype.slice.call(document.querySelectorAll('[data-collection-filter]'));

        function applyFilters() {
            var q = (searchInput ? searchInput.value : '').trim().toLowerCase();
            cards.forEach(function (card) {
                var colOk = activeCol === 'all' || card.getAttribute('data-collection') === activeCol;
                var textOk = q === '' || (card.getAttribute('data-search') || '').indexOf(q) !== -1;
                card.classList.toggle('hidden', !(colOk && textOk));
            });
        }

        filterBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeCol = btn.getAttribute('data-collection-filter') || 'all';
                filterBtns.forEach(function (b) {
                    var on = b === btn;
                    var isInsidePill = b.parentElement && b.parentElement.classList.contains('rounded-full');
                    if (isInsidePill) {
                        b.parentElement.className = 'inline-flex items-center rounded-full ' + (on ? 'bg-wine text-white shadow-xs' : 'bg-bg-soft text-[#4a3a3f]');
                    } else {
                        b.className = 'rounded-full px-3 py-1.5 text-[11px] font-semibold transition cursor-pointer ' +
                            (on ? 'bg-wine text-white shadow-xs' : 'bg-bg-soft text-[#4a3a3f] hover:bg-chip hover:text-wine');
                    }
                });
                applyFilters();
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', applyFilters);
        }

        // Prevent form/checkbox clicks inside cards from switching inspector unexpectedly
        document.querySelectorAll('[data-stop-card-click], [data-media-select]').forEach(function (el) {
            el.addEventListener('click', function (e) {
                e.stopPropagation();
            });
        });

        // Media Inspector switching (populates real editable form inputs)
        var previewImg = document.getElementById('inspectorPreviewImg');
        var filenameEl = document.getElementById('inspectorFilename');
        var sizeEl = document.getElementById('inspectorFileSize');
        var sizeBadge = document.getElementById('inspectorFileSizeBadge');
        var pathInput = document.getElementById('inspectorPathInput');
        var titleInput = document.getElementById('inspectorTitleInput');
        var collectionSelect = document.getElementById('inspectorCollectionSelect');
        var captionInput = document.getElementById('inspectorCaptionInput');
        var tagsInput = document.getElementById('inspectorTagsInput');
        var gearInput = document.getElementById('inspectorGearInput');
        var specsInput = document.getElementById('inspectorSpecsInput');
        var packageInput = document.getElementById('inspectorPackageInput');
        var coverPathInput = document.getElementById('inspectorCoverPath');
        var slot2PathInput = document.getElementById('inspectorSlot2Path');
        var slot3PathInput = document.getElementById('inspectorSlot3Path');
        var deletePathInput = document.getElementById('inspectorDeletePath');

        cards.forEach(function (card) {
            card.addEventListener('click', function () {
                cards.forEach(function (c) {
                    c.classList.remove('border-wine', 'ring-2', 'ring-wine/15');
                    c.classList.add('border-line/80');
                });
                card.classList.remove('border-line/80');
                card.classList.add('border-wine', 'ring-2', 'ring-wine/15');

                var data = JSON.parse(card.getAttribute('data-payload') || '{}');
                if (previewImg && data.src) previewImg.src = data.src;
                if (filenameEl) filenameEl.textContent = data.original_name || '';
                if (sizeEl) sizeEl.textContent = data.file_size_label || '';
                if (sizeBadge) sizeBadge.textContent = data.file_size_label || '';
                if (pathInput) pathInput.value = data.path || '';
                if (titleInput) titleInput.value = data.title || '';
                if (collectionSelect) collectionSelect.value = data.collection || '';
                if (captionInput) captionInput.value = data.caption || '';
                if (tagsInput) tagsInput.value = Array.isArray(data.tags) ? data.tags.join(', ') : '';
                if (gearInput) gearInput.value = data.gear_note || '';
                if (specsInput) specsInput.value = data.specs_note || '';
                if (packageInput) packageInput.value = data.package_label || '';
                if (coverPathInput) coverPathInput.value = data.path || '';
                if (slot2PathInput) slot2PathInput.value = data.path || '';
                if (slot3PathInput) slot3PathInput.value = data.path || '';
                if (deletePathInput) deletePathInput.value = data.path || '';
            });
        });

        // Batch selection bar with real hidden inputs
        var checkboxes = Array.prototype.slice.call(document.querySelectorAll('[data-media-select]'));
        var batchBar = document.getElementById('batchActionBar');
        var batchCount = document.getElementById('batchSelectedCount');
        var batchHidden = document.getElementById('batchHiddenPaths');
        var clearBtn = document.getElementById('batchClearSelection');

        function syncBatchBar() {
            var selected = checkboxes.filter(function (cb) { return cb.checked; });
            if (batchCount) batchCount.textContent = String(selected.length);
            if (batchHidden) {
                batchHidden.innerHTML = '';
                selected.forEach(function (cb) {
                    var input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'paths[]';
                    input.value = cb.value;
                    batchHidden.appendChild(input);
                });
            }
            if (batchBar) {
                batchBar.classList.toggle('hidden', selected.length === 0);
                batchBar.classList.toggle('flex', selected.length > 0);
            }
        }

        checkboxes.forEach(function (cb) {
            cb.addEventListener('change', syncBatchBar);
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                checkboxes.forEach(function (cb) { cb.checked = false; });
                syncBatchBar();
            });
        }
    })();
</script>
@endpush
