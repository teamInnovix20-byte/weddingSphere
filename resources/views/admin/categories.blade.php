@extends('layouts.admin')

@section('title', 'Nuptial Category & Taxonomy Hierarchy - WeddingSphere Admin')

@section('content')

{{-- ============================================================
     FRONTEND-ONLY PAGE: all categories / subcategories are hard-coded
     sample data inside the script at the bottom of this file. Nothing
     is read from or written to a database, controller or API.
     ============================================================ --}}
@php
    // icons the script clones when it draws lists (real <svg>s from the shared admin icon set)
    $bankIcons = [
        'building', 'video', 'pagoda', 'shirt', 'flower', 'utensils', 'sparkles', 'camera', 'music', 'cake', 'car', 'gem', 'heart',
        'armchair', 'presentation', 'plane', 'map-pin', 'star', 'scroll', 'file-text', 'clipboard-check', 'award', 'castle', 'users',
        'shield-alert', 'shield-check', 'shield', 'clock', 'badge-check', 'id-card', 'volume', 'umbrella', 'mountain', 'wine',
        'cloud-check', 'grip-vertical', 'pen', 'x', 'plus', 'chevron-right', 'trash', 'history', 'check', 'scale', 'receipt',
    ];
    $iconChoices = [
        'building' => 'Venue / Estate', 'video' => 'Cinematography', 'pagoda' => 'Ceremony & Culture', 'shirt' => 'Attire & Couture',
        'flower' => 'Floral & Decor', 'utensils' => 'Catering', 'sparkles' => 'Astrology & Effects', 'camera' => 'Photography',
        'music' => 'Music & Entertainment', 'cake' => 'Cakes & Patisserie', 'car' => 'Transport', 'gem' => 'Jewellery',
        'heart' => 'Beauty & Makeup', 'armchair' => 'Furniture & Rentals', 'presentation' => 'AV & Staging', 'plane' => 'Travel',
        'map-pin' => 'Location Services', 'star' => 'Gifts & Favours', 'scroll' => 'Stationery', 'file-text' => 'Legal & Registration',
        'clipboard-check' => 'Planning', 'award' => 'Specialty',
    ];
@endphp

{{-- ================= Page header band (full width, white) ================= --}}
<div class="-mx-4 -mt-5 border-b border-line/50 bg-white px-4 pb-3.5 pt-[18px] sm:-mx-6 sm:px-6">
    <div class="mx-auto max-w-[1040px]">
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-[10.5px] text-muted">
            <a href="{{ route('admin.overview') }}" class="transition hover:text-wine">Admin Console</a>
            <x-admin.icon name="chevron-right" :size="10" class="text-muted-2" />
            <a href="#" data-toast="Directory &amp; Governance - this section index is built in a later feature." class="transition hover:text-wine">Directory &amp; Governance</a>
            <x-admin.icon name="chevron-right" :size="10" class="text-muted-2" />
            <strong class="font-semibold text-wine-dark">Categories &amp; Subcategories</strong>
        </nav>

        <div class="mt-1 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0 lg:flex-1">
                <h1 class="font-serif text-[24px] font-semibold leading-[1.15] text-wine-dark sm:text-[26px] lg:whitespace-nowrap lg:text-[26px]">Nuptial Category &amp; Taxonomy Hierarchy</h1>
                <p class="mt-1.5 text-[12.5px] leading-[1.55] text-[#4d4044] lg:max-w-[560px]">Configure and manage Sri Lanka's <span id="hdrCatCount">22</span> bespoke wedding service categories, subcategory specializations, platform commission rates, and mandatory artisan qualification rules.</p>
            </div>

            <div class="flex flex-wrap items-center gap-1 lg:shrink-0 lg:pt-1.5">
                <button type="button" id="btnExport" class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f2ede5] px-4 text-[12px] font-medium text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
                    <x-admin.icon name="download" :size="13" class="text-muted" /> Export Schema (JSON)
                </button>
                <button type="button" id="btnReorder" aria-pressed="false" class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f2ede5] px-4 text-[12px] font-medium text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9] aria-pressed:bg-gold-bg aria-pressed:text-gold-ink">
                    <x-admin.icon name="arrow-up-down" :size="13" class="text-muted" /> Reorder Display
                </button>
                <button type="button" id="btnCreate" class="inline-flex h-9 items-center gap-2 rounded-lg bg-wine-dark px-4 text-[12px] font-medium text-white transition hover:-translate-y-0.5 hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
                    <x-admin.icon name="circle-plus" :size="14" /> Create New Category
                </button>
            </div>
        </div>
    </div>
</div>

<div class="mx-auto max-w-[1040px]">

    {{-- ================= Stat cards ================= --}}
    <section class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Taxonomy summary">
        <article class="relative overflow-hidden rounded-xl bg-white px-[13px] pb-3 pt-[19px] shadow-[0_1px_3px_rgba(92,19,46,.06)]">
            <span class="pointer-events-none absolute -bottom-5 -right-3 size-[58px] rounded-full bg-[#f2edef]"></span>
            <span class="absolute right-3.5 top-3.5 inline-flex size-[30px] items-center justify-center rounded-lg bg-[#f8e9e8] text-wine-dark"><x-admin.icon name="workflow" :size="15" /></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Master Categories</p>
            <p class="mt-1.5 flex items-baseline gap-2">
                <span id="statMaster" class="font-serif text-[26px] font-semibold leading-none text-wine-dark">22</span>
                <span class="inline-flex items-center gap-1 text-[10px] font-bold text-[#3b7a52]"><x-admin.icon name="circle-check" :size="11" /> 100% Active</span>
            </p>
            <p class="mt-2 text-[10.5px] text-muted">Tier-1 catalog taxonomy coverage</p>
        </article>

        <article class="relative overflow-hidden rounded-xl bg-white px-[13px] pb-3 pt-[19px] shadow-[0_1px_3px_rgba(92,19,46,.06)]">
            <span class="pointer-events-none absolute -bottom-5 -right-3 size-[58px] rounded-full bg-[#f2edef]"></span>
            <span class="absolute right-3.5 top-3.5 inline-flex size-[30px] items-center justify-center rounded-lg bg-gold-bg text-gold-ink"><x-admin.icon name="nodes" :size="15" /></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Specialized Subcategories</p>
            <p class="mt-1.5 flex items-baseline gap-2">
                <span id="statSubs" class="font-serif text-[26px] font-semibold leading-none text-gold-ink">148</span>
                <span class="text-[10px] text-muted">Across 9 provinces</span>
            </p>
            <p class="mt-2 text-[10.5px] text-muted">+6 added this fiscal quarter</p>
        </article>

        <article class="relative overflow-hidden rounded-xl bg-white px-[13px] pb-3 pt-[19px] shadow-[0_1px_3px_rgba(92,19,46,.06)]">
            <span class="pointer-events-none absolute -bottom-5 -right-3 size-[58px] rounded-full bg-[#f2edef]"></span>
            <span class="absolute right-3.5 top-3.5 inline-flex size-[30px] items-center justify-center rounded-lg bg-[#f8e9e8] text-wine-dark"><x-admin.icon name="percent" :size="15" /></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Active Commission Corridor</p>
            <p class="mt-1 flex items-baseline gap-1.5 font-serif font-semibold leading-none text-ink">
                <span id="statMin" class="text-[29px]">8.0%</span>
                <span class="font-sans text-[10px] font-normal text-muted">to</span>
                <span id="statMax" class="text-[29px]">12.0%</span>
            </p>
            <p class="mt-1.5 text-[10.5px] text-muted">Weighted platform yield: 9.42%</p>
        </article>

        <article class="relative overflow-hidden rounded-xl bg-white px-[13px] pb-3 pt-[19px] shadow-[0_1px_3px_rgba(92,19,46,.06)]">
            <span class="pointer-events-none absolute -bottom-5 -right-3 size-[58px] rounded-full bg-[#fdf4df]"></span>
            <span class="absolute right-3.5 top-3.5 inline-flex size-[30px] items-center justify-center rounded-lg bg-[#fbeee6] text-[#c8872a]"><x-admin.icon name="shield-check" :size="15" /></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Mandatory Vetting Rules</p>
            <p class="mt-1.5 flex items-center gap-2">
                <span class="font-serif text-[26px] font-semibold leading-none text-[#d0902c]">18</span>
                <span class="rounded bg-gold-bg px-1.5 py-[2px] text-[9px] font-bold text-gold-ink">DRC / CAA</span>
            </p>
            <p class="mt-2 text-[10.5px] text-muted">82% categories require state licensure</p>
        </article>
    </section>

    {{-- ================= Directory + editor ================= --}}
    <div class="mt-5 grid items-start gap-5 xl:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">

        {{-- ---------- LEFT COLUMN ---------- --}}
        <div class="min-w-0">
            <section class="rounded-2xl bg-white p-3.5 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Master directory">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="flex flex-wrap items-center gap-2 font-serif text-[19px] font-medium leading-none text-wine-dark">
                        Master Directory
                        <span id="dirBadge" class="rounded-full bg-[#f6ebd2] px-2 py-[3px] font-sans text-[9.5px] font-bold text-gold-ink">22 Categories</span>
                    </h2>
                    <span class="text-[10.5px] font-semibold text-muted">Drag to re-rank</span>
                </div>

                <label class="mt-3 flex h-8 items-center gap-2.5 rounded-lg bg-field px-3 ring-1 ring-line/60 transition focus-within:bg-white focus-within:ring-[3px] focus-within:ring-wine/15">
                    <x-admin.icon name="search" :size="13" class="text-muted" />
                    <input id="dirSearch" type="search" autocomplete="off" placeholder="Filter by category, compliance rule, tag..."
                           class="min-w-0 flex-1 border-0 bg-transparent text-[11px] text-ink outline-none placeholder:text-muted-2">
                </label>

                <div id="dirList" class="mt-2.5 space-y-1 rounded-xl transition"></div>

                <div id="dirEmpty" hidden class="px-4 py-10 text-center">
                    <p class="font-serif text-[16px] font-medium text-wine-dark">No categories match</p>
                    <p class="mt-1 text-[11px] text-muted">Try another name, compliance rule or facet tag.</p>
                </div>

                <div class="mt-3 flex items-center justify-between gap-3 px-0.5 text-[10.5px]">
                    <span id="dirShowing" class="text-muted">Showing 7 of 22 Categories</span>
                    <button type="button" id="dirToggle" class="inline-flex items-center gap-1 font-bold text-wine-dark transition hover:text-wine">
                        <span id="dirToggleLabel">View All 22 Categories</span> <x-admin.icon name="arrow-right" :size="12" />
                    </button>
                </div>
            </section>

            <section class="mt-3 rounded-2xl bg-white p-3.5 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Regional compliance breakdown">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="text-[13.5px] font-semibold text-wine-dark">Regional Compliance Breakdown</h2>
                    <x-admin.icon name="shield-check" :size="15" class="text-gold-ink" />
                </div>
                <p class="mt-1.5 text-[10.5px] leading-relaxed text-muted">Cross-verifying 481 artisans registered in Western, Southern &amp; Central provinces against Sri Lanka Tourism Development Authority (SLTDA) registries.</p>
                <div class="mt-2.5 flex h-[7px] overflow-hidden rounded-full bg-chip">
                    <span class="bg-[#2f7a55]" style="width:78%"></span>
                    <span class="bg-[#d9962b]" style="width:14%"></span>
                    <span class="bg-[#c8434b]" style="width:8%"></span>
                </div>
                <div class="mt-2.5 flex items-center justify-between gap-2 text-[10px] font-semibold text-muted">
                    <span class="inline-flex items-center gap-1.5"><i class="size-[6px] rounded-full bg-[#2f7a55]"></i> 78% Verified</span>
                    <span class="inline-flex items-center gap-1.5"><i class="size-[6px] rounded-full bg-[#d9962b]"></i> 14% In Review</span>
                    <span class="inline-flex items-center gap-1.5"><i class="size-[6px] rounded-full bg-[#c8434b]"></i> 8% Flagged</span>
                </div>
            </section>
        </div>

        {{-- ---------- RIGHT COLUMN: category editor ---------- --}}
        <section class="min-w-0 rounded-2xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-[18px]" aria-label="Category editor">

            {{-- header --}}
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                <span id="edIcon" class="inline-flex size-[38px] shrink-0 items-center justify-center rounded-xl bg-wine-dark text-white sm:mt-[3px]"></span>

                <div class="min-w-0 flex-1">
                    <div class="flex items-start justify-between gap-3">
                        <h2 id="edTitle" class="max-w-[240px] font-serif text-[22px] font-semibold leading-[1.15] text-wine-dark sm:text-[23px]">Heritage Venues &amp; Luxury Estates</h2>
                        <span class="mt-1 w-[66px] shrink-0 rounded-2xl bg-[#e1ede5] px-2 py-1 text-[9.5px] font-bold leading-[1.2] text-[#3b7a52]"><span id="edStatus">Active</span><br>Tier-1</span>
                    </div>
                    <div class="mt-1 flex items-start gap-2.5 text-[9px] leading-[1.3]">
                        <span id="edSlug" class="w-[88px] break-words font-mono font-bold text-gold-ink">slug: heritage-venues</span>
                        <i class="mt-1.5 size-[3px] shrink-0 rounded-full bg-muted-2"></i>
                        <span id="edSid" class="w-[84px] break-words font-medium text-muted">System ID: #WSL-CAT-001</span>
                        <i class="mt-1.5 size-[3px] shrink-0 rounded-full bg-muted-2"></i>
                        <span class="w-[92px] font-semibold text-[#3b7a52]">Synced with Escrow Node</span>
                    </div>
                </div>

                <div role="tablist" class="flex w-full shrink-0 items-stretch gap-1 rounded-xl bg-[#f2ede5] p-1.5 sm:w-[166px]">
                    <button type="button" role="tab" id="tabConfig" aria-selected="true" class="min-w-0 rounded-lg px-1.5 text-center text-[12px] leading-[1.2] text-muted transition aria-selected:bg-white aria-selected:px-3 aria-selected:py-2 aria-selected:text-[10.5px] aria-selected:font-semibold aria-selected:text-ink aria-selected:shadow-sm">Configuration</button>
                    <button type="button" role="tab" id="tabHistory" aria-selected="false" class="min-w-0 flex-1 rounded-lg px-1.5 text-center text-[13px] leading-[1.2] text-muted transition aria-selected:bg-white aria-selected:px-3 aria-selected:py-2 aria-selected:text-[10.5px] aria-selected:font-semibold aria-selected:text-ink aria-selected:shadow-sm">Audit History</button>
                </div>
            </div>

            {{-- ============ CONFIGURATION PANE ============ --}}
            <div id="paneConfig">

                {{-- core fields --}}
                <div class="mt-5 grid gap-x-3.5 gap-y-3 rounded-xl bg-[#fcf6f3] p-3 sm:grid-cols-2">
                    <div>
                        <label for="fName" class="block text-[10.5px] font-semibold text-ink">Category Name (English) <span class="text-[#c43d4b]">*</span></label>
                        <input id="fName" type="text" autocomplete="off" class="mt-1.5 h-[30px] w-full rounded-md border-0 bg-white px-3 text-[12px] text-ink outline-none ring-1 ring-transparent transition focus:ring-2 focus:ring-wine/25 aria-invalid:ring-2 aria-invalid:ring-[#c43d4b]/50">
                        <p class="mt-1.5 text-[10px] text-muted">Primary display across international booking interfaces</p>
                    </div>
                    <div>
                        <label for="fSinhala" class="block text-[10.5px] font-semibold text-ink">Category Name (Sinhala Display)</label>
                        <input id="fSinhala" type="text" autocomplete="off" lang="si" class="mt-1.5 h-[30px] w-full rounded-md border-0 bg-white px-3 text-[12px] text-ink outline-none ring-1 ring-transparent transition focus:ring-2 focus:ring-wine/25">
                        <p class="mt-1.5 text-[10px] text-muted">Rendered for local couple concierge portals</p>
                    </div>
                    <div>
                        <div class="flex items-baseline justify-between gap-2">
                            <label for="fComm" class="text-[10.5px] font-semibold text-ink">Default Platform Commission Rate</label>
                            <span class="text-[8.5px] font-bold text-gold-ink">Category Standard</span>
                        </div>
                        <div class="relative mt-1.5">
                            <input id="fComm" type="number" min="0" max="30" step="0.5" inputmode="decimal" class="h-[30px] w-full rounded-md border-0 bg-white pl-3 pr-8 text-[12.5px] font-semibold text-ink outline-none ring-1 ring-transparent transition focus:ring-2 focus:ring-wine/25 aria-invalid:ring-2 aria-invalid:ring-[#c43d4b]/50 [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
                            <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-bold text-ink">%</span>
                        </div>
                        <p class="mt-1.5 text-[10px] text-muted">Auto-deducted at post-event milestone clearance</p>
                    </div>
                    <div>
                        <label for="fMile" class="block text-[10.5px] font-semibold text-ink">Escrow Settlement Milestone</label>
                        <div class="relative mt-1.5 flex h-[30px] items-center justify-between gap-2 rounded-md bg-white px-3 ring-1 ring-transparent transition focus-within:ring-2 focus-within:ring-wine/25">
                            <span id="mileName" class="truncate text-[10.5px] font-bold text-ink">SafeHaven 3-Step Milestone</span>
                            <span id="mileChip" class="shrink-0 rounded bg-gold-bg px-2 py-[2px] text-[9.5px] font-bold text-gold-ink">40% / 40% / 20%</span>
                            <select id="fMile" aria-label="Escrow settlement milestone" class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
                                <option value="3">SafeHaven 3-Step Milestone</option>
                                <option value="2">SafeHaven 2-Step Milestone</option>
                                <option value="1">SafeHaven Single Release</option>
                            </select>
                        </div>
                        <p id="mileNote" class="mt-1.5 text-[10px] text-muted">Deposit 40% &bull; 30d Prior 40% &bull; Post-Event 20%</p>
                    </div>
                </div>

                {{-- mandatory qualification gates --}}
                <div class="mt-6 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <h3 class="font-serif text-[20px] font-medium leading-tight text-wine-dark">Mandatory Qualification Gates</h3>
                        <p class="mt-0.5 max-w-[360px] text-[10.5px] leading-snug text-muted">Vendors cannot submit listings under this master category without passing these regulatory checks.</p>
                    </div>
                    <span class="inline-flex w-[148px] shrink-0 items-center gap-1.5 rounded-xl bg-gold-bg px-2.5 py-1.5 text-[9px] font-bold uppercase leading-[1.25] tracking-[.06em] text-[#b0701a]">
                        <x-admin.icon name="gavel" :size="11" class="shrink-0" /> <span>Mandatory<br>Enforcement</span>
                    </span>
                </div>
                <div id="edGates" class="mt-2.5 grid gap-2 sm:grid-cols-3"></div>

                {{-- specialized subcategories --}}
                <div class="mt-6 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="font-serif text-[20px] font-medium leading-tight text-wine-dark">Specialized Subcategories</h3>
                        <p id="subCaption" class="mt-0.5 text-[10.5px] text-muted">4 active specializations driving bespoke client matching and targeted SEO.</p>
                    </div>
                    <button type="button" id="btnAddSub" class="inline-flex h-[30px] shrink-0 items-center gap-1.5 rounded-lg bg-[#f2ede5] px-3.5 text-[12px] font-medium text-wine-dark transition hover:bg-[#ebe4d9]">
                        <x-admin.icon name="plus" :size="13" /> Add Subcategory
                    </button>
                </div>
                <div id="edSubs" class="mt-2 space-y-[5px]"></div>
                <div id="edSubsEmpty" hidden class="mt-2 rounded-lg bg-[#fdf1ee] px-4 py-6 text-center text-[11px] text-muted">No subcategories yet. Use <strong class="text-wine-dark">Add Subcategory</strong> to create the first specialization.</div>

                {{-- facet tags --}}
                <div class="mt-6 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="font-serif text-[20px] font-medium leading-tight text-wine-dark">Custom Attribute Tags for Directory Search</h3>
                        <p class="mt-0.5 text-[10.5px] text-muted">Taxonomy facets presented to couples in frontend filters for this category.</p>
                    </div>
                    <button type="button" id="btnFacetSchema" class="mt-1 inline-flex shrink-0 items-center gap-1.5 text-[12.5px] font-semibold text-gold-ink transition hover:text-wine">
                        <x-admin.icon name="sliders-h" :size="13" /> Manage Facet Schema
                    </button>
                </div>
                <div id="edTags" class="mt-3 flex flex-wrap gap-x-2 gap-y-1.5"></div>

                {{-- footer actions --}}
                <div class="mt-5 flex flex-col gap-3 rounded-xl bg-[#fcf6f3] p-3 sm:flex-row sm:items-center sm:justify-between">
                    <button type="button" id="btnArchive" class="inline-flex items-center gap-2 px-2 text-[12.5px] font-medium text-[#c43d4b] transition hover:text-[#a32f3d]">
                        <x-admin.icon name="archive" :size="14" /> Archive Category
                    </button>
                    <div class="flex flex-wrap items-center gap-1 sm:ml-auto sm:gap-[5px]">
                        <button type="button" id="btnDiscard" class="inline-flex h-[34px] items-center rounded-lg bg-[#f2ede5] px-4 text-[12.5px] font-medium text-ink transition hover:bg-[#ebe4d9]">Discard Changes</button>
                        <button type="button" id="btnSave" class="inline-flex h-[34px] items-center gap-2 rounded-lg bg-wine-dark px-5 text-[12.5px] font-medium text-white transition hover:-translate-y-0.5 hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
                            <x-admin.icon name="save" :size="14" /> Save Category Hierarchy
                        </button>
                    </div>
                </div>
            </div>

            {{-- ============ AUDIT HISTORY PANE ============ --}}
            <div id="paneHistory" hidden class="mt-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-serif text-[20px] font-medium leading-tight text-wine-dark">Change History</h3>
                        <p class="mt-0.5 text-[10.5px] text-muted">Append-only record of configuration changes to this category.</p>
                    </div>
                    <a href="{{ route('admin.audit') }}" class="mt-1 inline-flex shrink-0 items-center gap-1.5 text-[11.5px] font-semibold text-gold-ink transition hover:text-wine">Open full Audit Log <x-admin.icon name="arrow-right" :size="12" /></a>
                </div>
                <ol id="histList" class="mt-3 space-y-2"></ol>
            </div>
        </section>
    </div>
</div>

{{-- ================= Dialogs (frontend only) ================= --}}
<dialog id="catDialog" class="m-auto w-[min(92vw,440px)] rounded-2xl bg-white p-0 text-ink shadow-[0_24px_60px_rgba(92,19,46,.30)] backdrop:bg-ink/40 backdrop:backdrop-blur-[2px]">
    <form id="catForm" novalidate class="p-5">
        <h3 class="font-serif text-[20px] font-semibold text-wine-dark">Create New Category</h3>
        <p class="mt-1 text-[11.5px] text-muted">Adds a Tier-1 master category to the directory (browser only, not saved).</p>
        <div class="mt-4 space-y-3">
            <div>
                <label for="ncName" class="block text-[11px] font-semibold">Category Name (English) <span class="text-[#c43d4b]">*</span></label>
                <input id="ncName" type="text" autocomplete="off" class="mt-1.5 h-9 w-full rounded-lg bg-field px-3 text-[12px] outline-none ring-1 ring-line/70 focus:bg-white focus:ring-2 focus:ring-wine/25 aria-invalid:ring-2 aria-invalid:ring-[#c43d4b]/50" placeholder="e.g. Bridal Spa & Wellness Retreats">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="ncComm" class="block text-[11px] font-semibold">Commission Rate (%)</label>
                    <input id="ncComm" type="number" min="0" max="30" step="0.5" value="10" class="mt-1.5 h-9 w-full rounded-lg bg-field px-3 text-[12px] outline-none ring-1 ring-line/70 focus:bg-white focus:ring-2 focus:ring-wine/25">
                </div>
                <div>
                    <label for="ncIcon" class="block text-[11px] font-semibold">Icon</label>
                    <select id="ncIcon" class="mt-1.5 h-9 w-full rounded-lg bg-field px-2.5 text-[12px] outline-none ring-1 ring-line/70 focus:bg-white focus:ring-2 focus:ring-wine/25">
                        @foreach ($iconChoices as $k => $v) <option value="{{ $k }}">{{ $v }}</option> @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" data-close class="h-9 rounded-lg bg-[#f2ede5] px-4 text-[12px] font-medium transition hover:bg-[#ebe4d9]">Cancel</button>
            <button type="submit" class="h-9 rounded-lg bg-wine-dark px-4 text-[12px] font-medium text-white transition hover:bg-wine">Create Category</button>
        </div>
    </form>
</dialog>

<dialog id="subDialog" class="m-auto w-[min(92vw,440px)] rounded-2xl bg-white p-0 text-ink shadow-[0_24px_60px_rgba(92,19,46,.30)] backdrop:bg-ink/40 backdrop:backdrop-blur-[2px]">
    <form id="subForm" novalidate class="p-5">
        <h3 id="subDlgTitle" class="font-serif text-[20px] font-semibold text-wine-dark">Add Subcategory</h3>
        <p class="mt-1 text-[11.5px] text-muted">Specialization under <strong id="subDlgParent" class="text-ink"></strong>. Applied when you save the category.</p>
        <div class="mt-4 space-y-3">
            <div>
                <label for="sbName" class="block text-[11px] font-semibold">Subcategory Name <span class="text-[#c43d4b]">*</span></label>
                <input id="sbName" type="text" autocomplete="off" class="mt-1.5 h-9 w-full rounded-lg bg-field px-3 text-[12px] outline-none ring-1 ring-line/70 focus:bg-white focus:ring-2 focus:ring-wine/25 aria-invalid:ring-2 aria-invalid:ring-[#c43d4b]/50">
            </div>
            <div>
                <label for="sbCount" class="block text-[11px] font-semibold">Listed Vendors / Venues</label>
                <input id="sbCount" type="number" min="0" max="999" value="0" class="mt-1.5 h-9 w-full rounded-lg bg-field px-3 text-[12px] outline-none ring-1 ring-line/70 focus:bg-white focus:ring-2 focus:ring-wine/25">
            </div>
            <div>
                <label for="sbDesc" class="block text-[11px] font-semibold">Short Description</label>
                <textarea id="sbDesc" rows="2" class="mt-1.5 w-full resize-none rounded-lg bg-field px-3 py-2 text-[12px] outline-none ring-1 ring-line/70 focus:bg-white focus:ring-2 focus:ring-wine/25" placeholder="Regions, styles or services covered"></textarea>
            </div>
        </div>
        <div class="mt-5 flex items-center justify-between gap-2">
            <button type="button" id="sbDelete" class="inline-flex h-9 items-center gap-1.5 rounded-lg px-2 text-[12px] font-medium text-[#c43d4b] transition hover:bg-[#fde9e9]"><x-admin.icon name="trash" :size="13" /> Delete</button>
            <div class="flex gap-2">
                <button type="button" data-close class="h-9 rounded-lg bg-[#f2ede5] px-4 text-[12px] font-medium transition hover:bg-[#ebe4d9]">Cancel</button>
                <button type="submit" id="sbSubmit" class="h-9 rounded-lg bg-wine-dark px-4 text-[12px] font-medium text-white transition hover:bg-wine">Save Subcategory</button>
            </div>
        </div>
    </form>
</dialog>

<dialog id="tagDialog" class="m-auto w-[min(92vw,380px)] rounded-2xl bg-white p-0 text-ink shadow-[0_24px_60px_rgba(92,19,46,.30)] backdrop:bg-ink/40 backdrop:backdrop-blur-[2px]">
    <form id="tagForm" novalidate class="p-5">
        <h3 class="font-serif text-[20px] font-semibold text-wine-dark">Add Facet Tag</h3>
        <p class="mt-1 text-[11.5px] text-muted">A filter facet couples can use when searching this category.</p>
        <label for="tgName" class="mt-4 block text-[11px] font-semibold">Facet Label <span class="text-[#c43d4b]">*</span></label>
        <input id="tgName" type="text" autocomplete="off" class="mt-1.5 h-9 w-full rounded-lg bg-field px-3 text-[12px] outline-none ring-1 ring-line/70 focus:bg-white focus:ring-2 focus:ring-wine/25 aria-invalid:ring-2 aria-invalid:ring-[#c43d4b]/50" placeholder="e.g. Rooftop Terrace Available">
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" data-close class="h-9 rounded-lg bg-[#f2ede5] px-4 text-[12px] font-medium transition hover:bg-[#ebe4d9]">Cancel</button>
            <button type="submit" class="h-9 rounded-lg bg-wine-dark px-4 text-[12px] font-medium text-white transition hover:bg-wine">Add Tag</button>
        </div>
    </form>
</dialog>

<dialog id="confirmDialog" class="m-auto w-[min(92vw,400px)] rounded-2xl bg-white p-0 text-ink shadow-[0_24px_60px_rgba(92,19,46,.30)] backdrop:bg-ink/40 backdrop:backdrop-blur-[2px]">
    <div class="p-5">
        <h3 id="cfTitle" class="font-serif text-[20px] font-semibold text-wine-dark">Are you sure?</h3>
        <p id="cfText" class="mt-2 text-[12px] leading-relaxed text-muted"></p>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" id="cfCancel" class="h-9 rounded-lg bg-[#f2ede5] px-4 text-[12px] font-medium transition hover:bg-[#ebe4d9]">Cancel</button>
            <button type="button" id="cfOk" class="h-9 rounded-lg bg-wine-dark px-4 text-[12px] font-medium text-white transition hover:bg-wine">Confirm</button>
        </div>
    </div>
</dialog>

{{-- icon bank --}}
<div id="iconBank" hidden aria-hidden="true">
    @foreach ($bankIcons as $ic)
        <x-admin.icon :name="$ic" :size="12" data-ico="{{ $ic }}" />
    @endforeach
</div>

<div id="toast" role="status" aria-live="polite"
     class="pointer-events-none fixed bottom-4 left-1/2 z-[60] max-w-[92vw] -translate-x-1/2 translate-y-3 rounded-lg bg-wine-dark px-4 py-2.5 text-[12px] font-medium text-white opacity-0 shadow-xl shadow-wine/30 transition duration-300"></div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    /* ======================================================================
       SAMPLE DATA (frontend only, lives in the browser, resets on refresh)
       ====================================================================== */
    var SUB_BASE = 148;   // platform-wide subcategory count shown on the stat card at load
    var uid = 100;
    function nid(p) { uid += 1; return p + uid; }
    function slugify(s) { return s.toLowerCase().replace(/&/g, ' ').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').split('-').slice(0, 3).join('-'); }
    function pc(n) { return (Math.round(n * 10) / 10).toFixed(1); }

    var RULES = {
        caa:  { t: 'CAA Rule Enforced',        i: 'shield-alert', c: 'text-[#c43d4b]' },
        nek:  { t: 'Astrological Nekath Rule', i: 'clock',        c: 'text-[#d0902c]' },
        phi:  { t: 'PHI Audit Rule',           i: 'shield-check', c: 'text-[#d0902c]' },
        expl: { t: 'Explosives Licence Rule',  i: 'shield-alert', c: 'text-[#c43d4b]' },
        reg:  { t: 'Registrar General Rule',   i: 'shield-check', c: 'text-[#d0902c]' }
    };
    var MILESTONES = {
        '3': { name: 'SafeHaven 3-Step Milestone', chip: '40% / 40% / 20%', note: 'Deposit 40% \u2022 30d Prior 40% \u2022 Post-Event 20%' },
        '2': { name: 'SafeHaven 2-Step Milestone', chip: '50% / 50%',       note: 'Deposit 50% \u2022 Post-Event 50%' },
        '1': { name: 'SafeHaven Single Release',   chip: '100%',            note: 'Full release on event completion' }
    };

    var G_STD = [
        { t: 'Business Registration (BR)', d: 'Valid Sri Lanka BR certificate and tax registration on file.', i: 'id-card', on: true },
        { t: 'Public Liability Insurance', d: 'Min. LKR 10M coverage against client property incidentals.', i: 'shield-check', on: true },
        { t: 'NIC / KYC Verification',     d: 'Owner identity verified through the KYC lead queue.', i: 'badge-check', on: true }
    ];
    var TAG_STD = [
        { t: 'Island-wide Travel Available', i: 'map-pin' },
        { t: 'Advance Booking Required', i: 'clock' },
        { t: 'Verified Portfolio Only', i: 'badge-check' }
    ];

    // [name, icon, noun, vendors, commission, rule, "sub|sub|sub"]
    var BASIC = [
        ['Wedding Photography & Albums',        'camera',          'Photographers', 276,  9.0, null, 'Candid & Documentary Photography|Traditional Portrait Studios|Premium Album & Print Design|Pre-Shoot Portraits'],
        ['Live Music & DJ Entertainment',       'music',           'Performers',    168, 11.0, null, 'Live Western Bands|Sri Lankan Baila Ensembles|Wedding DJs & Sound|String Quartets'],
        ['Bespoke Wedding Cakes & Patisserie',  'cake',            'Bakers',         96, 10.5, 'phi', 'Tiered Wedding Cakes|Dessert Tables|Traditional Sweetmeats (Kavum, Kokis)'],
        ['Bridal Transport & Vintage Fleet',    'car',             'Operators',      74,  9.5, null, 'Vintage Car Hire|Luxury Chauffeur Fleet|Guest Shuttle Coaches'],
        ['Jewellery & Bridal Gold',             'gem',             'Jewellers',      88, 12.0, null, 'Bridal Gold Sets|Diamond & Gemstone Rings|Jewellery Rentals|Custom Design Ateliers'],
        ['Invitations & Stationery',            'scroll',          'Designers',     110,  9.0, null, 'Letterpress Invitations|Sinhala & Tamil Calligraphy|Digital Invitations'],
        ['Henna & Bridal Makeup Artistry',      'heart',           'Artists',       205, 10.0, null, 'Bridal Makeup & Hair|Mehendi / Henna Artists|Dressing & Draping Teams|Groom Grooming'],
        ['Wedding Planners & Day Coordinators', 'clipboard-check', 'Planners',       64, 12.0, null, 'Full-Service Planners|Day-of Coordinators|Destination Planners'],
        ['Honeymoon & Destination Travel',      'plane',           'Agents',         58,  8.0, null, 'Beach Honeymoon Packages|Hill Country Escapes|International Packages'],
        ['Furniture & D\u00e9cor Rentals',      'armchair',        'Suppliers',     132,  9.5, null, 'Lounge & Furniture Hire|Tableware & Linen|Lighting & Chandeliers|Backdrop Panels'],
        ['AV, Lighting & Staging',              'presentation',    'Technicians',    91, 10.5, null, 'Stage & Truss|LED Walls & Projection|Intelligent Lighting'],
        ['Pre-Shoot & Location Scouting',       'map-pin',         'Scouts',         47,  9.0, null, 'Beach & Coastal Locations|Hill Country Locations|Heritage Fort Locations'],
        ['Return Gifts & Favours',              'star',            'Suppliers',      83,  9.0, null, 'Personalised Favours|Traditional Gift Boxes|Corporate Wedding Gifts'],
        ['Fireworks & Special Effects',         'sparkles',        'Operators',      29, 11.5, 'expl','Cold Spark Fountains|Pyrotechnic Displays|Fog & Lasers'],
        ['Legal & Marriage Registration',       'file-text',       'Registrars',     33,  8.0, 'reg', 'Marriage Registration Support|Notary & Legal Counsel|Cultural Ceremony Certification']
    ];

    function mkSubs(str, seed) {
        return str.split('|').map(function (n, k) {
            return { id: nid('s'), name: n, count: 18 + ((seed * 7 + k * 13) % 70), desc: 'Verified specialists \u2022 Island-wide coverage', on: true };
        });
    }
    function mkMain(name, icon, noun, vendors, comm, rule, subs, extra) {
        var c = { id: nid('c'), name: name, sinhala: '', slug: slugify(name), icon: icon, noun: noun, vendors: vendors, comm: comm, rule: rule, milestone: '3',
                  subs: subs, gates: G_STD.map(function (g) { return { t: g.t, d: g.d, i: g.i, on: g.on }; }), tags: TAG_STD.map(function (t) { return { t: t.t, i: t.i }; }) };
        for (var k in (extra || {})) c[k] = extra[k];
        return c;
    }

    var CATS = [
        mkMain('Heritage Venues & Luxury Estates', 'building', 'Venues', 250, 8.0, null, [
            { id: nid('s'), name: 'Grand Colonial Ballrooms & Heritage Mansions', icon: 'building', count: 85, desc: 'Mount Lavinia, Galle Face, Colombo 07 & Kandy heritage suites', on: true },
            { id: nid('s'), name: 'Beachfront & Coastal Nuptial Lawns',          icon: 'umbrella', count: 74, desc: 'Bentota, Galle Fort, Mirissa & Tangalle ocean-edge estates', on: true },
            { id: nid('s'), name: 'Highland Tea Estate & Mist Pavilions',        icon: 'mountain', count: 52, desc: 'Nuwara Eliya, Hatton, Kandy hills & Ella mountain panoramas', on: true },
            { id: nid('s'), name: 'Ancient Kingdom & Sacred Sanctuaries',        icon: 'castle', count: 39, desc: 'Cultural Triangle, Sigiriya eco-lodges & sacred lakeside vistas', on: true }
        ], {
            slug: 'heritage-venues',
            gates: [
                { t: 'SLTDA Tourist Board',        d: 'Official hotel & banquet registration certificate audit.', i: 'badge-check', on: true },
                { t: 'Civil Liability Insurance',  d: 'Min. LKR 25M coverage against property/guest incidentals.', i: 'shield-check', on: true },
                { t: 'Noise Ordinance Sign-off',   d: 'CEA Sri Lanka acoustic sound limit permits past 10:00 PM.', i: 'volume', on: true }
            ],
            tags: [
                { t: 'Guest Capacity (50 - 1500)', i: 'users' }, { t: 'Dedicated Poruwa Space', i: 'castle' }, { t: 'In-House Banqueting Only', i: 'utensils' },
                { t: 'Excise Alcohol Licensing Permitted', i: 'wine' }, { t: 'Pyrotechnics & Cold Spark Permitted', i: 'cloud-check' }
            ]
        }),
        mkMain('Nuptial Cinematography & Aerial Drone', 'video', 'Vendors', 312, 10.0, 'caa', mkSubs('Cinematic Wedding Films|Drone & Aerial Videography|Same-Day Edit Studios|Live Streaming & Hybrid Weddings|Documentary Style Coverage|Pre-Wedding Story Films', 2), {
            gates: [
                { t: 'CAA Drone Permit',           d: 'Civil Aviation Authority RPAS operator certificate.', i: 'plane', on: true },
                { t: 'Public Liability Insurance', d: 'Min. LKR 10M coverage for aerial operations.', i: 'shield-check', on: true },
                { t: 'DRC Location Clearance',     d: 'Defence restricted-zone clearance for fort & coastal shoots.', i: 'badge-check', on: true }
            ]
        }),
        mkMain('Traditional Poruwa & Magul Bera Ensembles', 'pagoda', 'Artisans', 184, 8.5, 'nek', mkSubs('Poruwa Ceremony Ensembles|Magul Bera Drummers|Jayamangala Gatha Chanters|Traditional Dancers (Ves & Udarata)|Kandyan Ceremonial Processions', 3)),
        mkMain('Kandyan & Western Bridal Haute Couture', 'shirt', 'Designers', 220, 10.0, null, mkSubs('Kandyan Osari Bridal Wear|Western Bridal Gowns|Groom Suits & Tailoring|Bridesmaid & Page Boy Attire|Saree Draping Artists|Bridal Alterations|Designer Rentals|Veils & Bespoke Accessories', 4)),
        mkMain('Floral Architecture & Bespoke Mandaps', 'flower', 'Stylists', 195, 10.0, null, mkSubs('Poruwa Floral Arches|Mandap Design & Build|Bridal Bouquets & Corsages|Aisle & Table Florals|Fresh Orchid Installations|Lotus & Water Features', 5)),
        mkMain('Luxury Nuptial Catering & Banqueting', 'utensils', 'Caterers', 140, 10.0, 'phi', mkSubs('Rice & Curry Banquets|Western Plated Dining|Live Cooking Stations|Beverage & Mocktail Bars|Halal & Vegetarian Menus|Dessert & Pastry Stations|Late-Night Street Food Carts', 6), {
            gates: [
                { t: 'PHI Food Safety Audit',      d: 'Public Health Inspector kitchen certification, renewed yearly.', i: 'shield-check', on: true },
                { t: 'Food Handler Medical Cards', d: 'Valid medical certificates for all service staff.', i: 'badge-check', on: true },
                { t: 'Civil Liability Insurance',  d: 'Min. LKR 15M coverage against food-borne incidents.', i: 'shield-check', on: true }
            ]
        }),
        mkMain('Astrological Nekath & Poruwa Gurunnanse', 'sparkles', 'Astrologers', 82, 8.0, null, mkSubs('Horoscope Matching (Porondam)|Auspicious Nekath Selection|Ceremony Gurunnanse Services', 7))
    ];
    BASIC.forEach(function (b, k) {
        CATS.push(mkMain(b[0], b[1], b[2], b[3], b[4], b[5], mkSubs(b[6], k + 8)));
    });

    /* ======================================================================
       State + helpers
       ====================================================================== */
    var $ = function (s) { return document.querySelector(s); };
    var els = {
        list: $('#dirList'), empty: $('#dirEmpty'), search: $('#dirSearch'), showing: $('#dirShowing'), toggle: $('#dirToggle'), toggleLabel: $('#dirToggleLabel'), badge: $('#dirBadge'),
        gates: $('#edGates'), subs: $('#edSubs'), subsEmpty: $('#edSubsEmpty'), subCaption: $('#subCaption'), tags: $('#edTags'), hist: $('#histList'),
        name: $('#fName'), sinhala: $('#fSinhala'), comm: $('#fComm'), mile: $('#fMile'), toast: $('#toast')
    };
    var state = { sel: CATS[0].id, draft: null, dirty: false, showAll: false, q: '', reorder: false, editSub: null };

    function esc(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
    function clone(o) { return JSON.parse(JSON.stringify(o)); }
    function byId(id) { return CATS.filter(function (c) { return c.id === id; })[0]; }
    function idxOf(id) { for (var i = 0; i < CATS.length; i++) if (CATS[i].id === id) return i; return -1; }

    var toastTimer;
    function toast(msg) {
        els.toast.textContent = msg;
        els.toast.classList.remove('opacity-0', 'translate-y-3');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { els.toast.classList.add('opacity-0', 'translate-y-3'); }, 2800);
    }

    var bank = {};
    document.querySelectorAll('#iconBank [data-ico]').forEach(function (s) { bank[s.dataset.ico] = s; });
    function ico(name, size, cls) {
        var s = bank[name] || bank['star']; if (!s) return '';
        var c = s.cloneNode(true);
        c.setAttribute('width', size); c.setAttribute('height', size);
        c.setAttribute('class', 'shrink-0' + (cls ? ' ' + cls : ''));
        return c.outerHTML;
    }
    function tgl(on, attr, tone) {
        return '<button type="button" role="switch" aria-checked="' + on + '" ' + attr + ' class="relative inline-flex h-[17px] w-[30px] shrink-0 items-center rounded-full bg-[#d8ccce] transition-colors ' +
            (tone === 'green' ? 'aria-checked:bg-[#2f7a55]' : 'aria-checked:bg-wine-dark') +
            ' after:absolute after:left-[2px] after:size-[13px] after:rounded-full after:bg-white after:shadow after:transition-transform aria-checked:after:translate-x-[13px]"></button>';
    }

    // generic confirm dialog
    var confirmDlg = $('#confirmDialog'), confirmCb = null;
    function confirmBox(title, text, okLabel, danger, cb) {
        $('#cfTitle').textContent = title; $('#cfText').textContent = text;
        var ok = $('#cfOk'); ok.textContent = okLabel;
        ok.className = 'h-9 rounded-lg px-4 text-[12px] font-medium text-white transition ' + (danger ? 'bg-[#c43d4b] hover:bg-[#a32f3d]' : 'bg-wine-dark hover:bg-wine');
        confirmCb = cb; confirmDlg.showModal();
    }
    $('#cfCancel').addEventListener('click', function () { confirmCb = null; confirmDlg.close(); });
    $('#cfOk').addEventListener('click', function () { var f = confirmCb; confirmCb = null; confirmDlg.close(); if (f) f(); });
    document.querySelectorAll('dialog').forEach(function (d) {
        d.addEventListener('click', function (e) { if (e.target === d) d.close(); });
        d.querySelectorAll('[data-close]').forEach(function (b) { b.addEventListener('click', function () { d.close(); }); });
    });

    /* ======================================================================
       Stat cards + header count
       ====================================================================== */
    var BASE_TOTAL = CATS.reduce(function (n, c) { return n + c.subs.length; }, 0);
    function renderStats() {
        var total = CATS.reduce(function (n, c) { return n + c.subs.length; }, 0);
        var min = Math.min.apply(null, CATS.map(function (c) { return c.comm; }));
        var max = Math.max.apply(null, CATS.map(function (c) { return c.comm; }));
        var n = CATS.length;
        $('#statMaster').textContent = n; $('#hdrCatCount').textContent = n;
        $('#statSubs').textContent = SUB_BASE + (total - BASE_TOTAL);
        $('#statMin').textContent = pc(min) + '%'; $('#statMax').textContent = pc(max) + '%';
        els.badge.textContent = n + ' Categories';
    }

    /* ======================================================================
       Master directory (left)
       ====================================================================== */
    function matches(c, q) {
        if (!q) return true;
        var hay = [c.name, c.noun, c.rule ? RULES[c.rule].t : ''].concat(c.tags.map(function (t) { return t.t; }), c.subs.map(function (s) { return s.name; })).join(' ').toLowerCase();
        return hay.indexOf(q) > -1;
    }
    function rowHtml(c) {
        var sel = c.id === state.sel, r = c.rule ? RULES[c.rule] : null;
        return '<div data-cat="' + c.id + '" draggable="true" tabindex="0" role="button" aria-label="Edit ' + esc(c.name) + '" class="group flex cursor-pointer items-center gap-2 rounded-xl px-2 py-[7px] transition-colors hover:bg-[#f6ebe8] ' + (sel ? 'bg-[#f2eef0]' : 'bg-bg-soft') + '">' +
            '<span class="inline-flex w-3 shrink-0 cursor-grab justify-center text-[#cdbfc3] group-hover:text-muted-2">' + ico('grip-vertical', 12) + '</span>' +
            '<span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg ' + (sel ? 'bg-wine-dark text-white' : 'bg-white text-gold-ink shadow-[0_1px_2px_rgba(92,19,46,.08)]') + '">' + ico(c.icon, 15) + '</span>' +
            '<span class="min-w-0 flex-1">' +
                '<span class="flex items-center gap-1.5 text-[12.5px] font-semibold leading-tight ' + (sel ? 'text-wine-dark' : 'text-ink') + '"><span class="truncate">' + esc(c.name) + '</span>' + (sel ? '<i class="size-[5px] shrink-0 rounded-full bg-[#2f8f5b]"></i>' : '') + '</span>' +
                '<span class="mt-0.5 block text-[10px] leading-snug text-muted">' + c.subs.length + ' Subcategories <b class="mx-0.5 text-muted-2">&bull;</b> ' + c.vendors + ' ' + esc(c.noun) + ' <b class="mx-0.5 text-muted-2">&bull;</b> <b class="font-bold text-gold-ink">' + pc(c.comm) + '% Comm.</b></span>' +
                (r ? '<span class="mt-0.5 flex items-center gap-1 text-[10px] font-semibold ' + r.c + '">' + ico(r.i, 10) + r.t + '</span>' : '') +
            '</span>' +
            '<span class="shrink-0 rounded-full bg-[#dfe9e0] px-2.5 py-[3px] text-[9.5px] font-bold text-[#4f6f58]">Active</span>' +
            ico('chevron-right', 12, sel ? 'text-wine-dark' : 'text-muted-2') +
        '</div>';
    }
    function renderList() {
        var q = state.q, all = CATS.filter(function (c) { return matches(c, q); });
        var shown = (q || state.showAll) ? all : all.slice(0, 7);
        els.list.innerHTML = shown.map(rowHtml).join('');
        els.empty.hidden = shown.length > 0;
        els.showing.textContent = 'Showing ' + shown.length + ' of ' + CATS.length + ' Categories';
        var canToggle = !q && CATS.length > 7;
        els.toggle.style.display = canToggle ? '' : 'none';
        els.toggleLabel.textContent = state.showAll ? 'Show Fewer' : 'View All ' + CATS.length + ' Categories';
    }

    /* ======================================================================
       Editor (right)
       ====================================================================== */
    function setDirty(v) { state.dirty = v; }
    function renderHeader() {
        var d = state.draft;
        $('#edIcon').innerHTML = ico(d.icon, 19);
        $('#edTitle').textContent = d.name || 'Untitled Category';
        $('#edSlug').textContent = 'slug: ' + d.slug;
        $('#edSid').textContent = 'System ID: #WSL-CAT-' + ('00' + (idxOf(d.id) + 1)).slice(-3);
    }
    function renderMilestone() {
        var m = MILESTONES[state.draft.milestone];
        $('#mileName').textContent = m.name; $('#mileChip').textContent = m.chip; $('#mileNote').textContent = m.note;
        els.mile.value = state.draft.milestone;
    }
    function renderGates() {
        els.gates.innerHTML = state.draft.gates.map(function (g, i) {
            return '<div class="rounded-xl bg-[#fbefec] p-3">' +
                '<div class="flex items-start justify-between"><span class="inline-flex size-6 items-center justify-center rounded-full bg-white text-ink shadow-[0_1px_2px_rgba(92,19,46,.08)]">' + ico(g.i, 12) + '</span>' +
                tgl(g.on, 'data-gate="' + i + '" aria-label="Toggle ' + esc(g.t) + '"', 'wine') + '</div>' +
                '<p class="mt-2.5 text-[11px] font-bold leading-tight text-ink">' + esc(g.t) + '</p>' +
                '<p class="mt-0.5 text-[10px] leading-snug text-muted">' + esc(g.d) + '</p></div>';
        }).join('');
    }
    function renderSubs() {
        var subs = state.draft.subs, active = subs.filter(function (s) { return s.on; }).length;
        els.subCaption.textContent = active + ' active specialization' + (active === 1 ? '' : 's') + ' driving bespoke client matching and targeted SEO.';
        els.subsEmpty.hidden = subs.length > 0;
        els.subs.innerHTML = subs.map(function (s) {
            return '<div data-sub="' + s.id + '" draggable="true" class="group flex items-center gap-2 rounded-lg bg-[#fdf1ee] px-2 py-[6px]">' +
                '<span class="inline-flex w-3 shrink-0 cursor-grab justify-center text-[#cdbfc3] group-hover:text-muted-2">' + ico('grip-vertical', 12) + '</span>' +
                '<span class="inline-flex size-7 shrink-0 items-center justify-center rounded-md bg-white text-gold-ink shadow-[0_1px_2px_rgba(92,19,46,.08)]">' + ico(s.icon || state.draft.icon, 13) + '</span>' +
                '<span class="min-w-0 flex-1">' +
                    '<span class="flex flex-wrap items-center gap-x-2"><span class="text-[11.5px] font-bold leading-tight text-ink ' + (s.on ? '' : 'opacity-50') + '">' + esc(s.name) + '</span><span class="rounded bg-white px-1.5 py-[1px] text-[9px] font-bold text-gold-ink">' + s.count + ' Venues</span></span>' +
                    '<span class="mt-0.5 block truncate text-[10px] text-muted">' + esc(s.desc) + '</span>' +
                '</span>' +
                '<button type="button" data-sub-edit="' + s.id + '" aria-label="Edit ' + esc(s.name) + '" class="inline-flex size-6 shrink-0 items-center justify-center rounded-md text-muted transition hover:bg-white hover:text-wine">' + ico('pen', 13) + '</button>' +
                tgl(s.on, 'data-sub-toggle="' + s.id + '" aria-label="Toggle ' + esc(s.name) + '"', 'green') +
            '</div>';
        }).join('');
    }
    function renderTags() {
        els.tags.innerHTML = state.draft.tags.map(function (t, i) {
            return '<span class="inline-flex h-[26px] items-center gap-2 rounded-lg bg-bg-soft px-3 text-[10.5px] font-medium text-ink">' + ico(t.i, 12, 'text-muted') + esc(t.t) +
                '<button type="button" data-tag-del="' + i + '" aria-label="Remove ' + esc(t.t) + '" class="text-muted-2 transition hover:text-[#c43d4b]">' + ico('x', 11) + '</button></span>';
        }).join('') +
        '<button type="button" id="btnAddTag" class="inline-flex h-[26px] items-center gap-1.5 rounded-lg bg-gold-bg px-3 text-[10.5px] font-bold text-gold-ink transition hover:bg-[#fbe0a8]">' + ico('plus', 11) + 'Add Facet Tag</button>';
    }
    var HIST_USERS = ['Dr. Lasantha Alwis', 'S. Perera', 'Nirmani Jayawardena', 'M. Fernando'];
    function renderHistory() {
        var d = state.draft, m = MILESTONES[d.milestone];
        var rows = [
            ['Oct 18, 2025 \u2022 08:12:40', 'Commission rate confirmed at ' + pc(d.comm) + '%', HIST_USERS[0], 'AUD-98230'],
            ['Oct 16, 2025 \u2022 14:03:11', 'Settlement milestone set to ' + m.name, HIST_USERS[3], 'AUD-98104'],
            ['Oct 12, 2025 \u2022 11:47:25', 'Qualification gate re-validated: ' + d.gates[0].t, HIST_USERS[1], 'AUD-97788'],
            ['Oct 09, 2025 \u2022 16:20:02', 'Subcategory list reviewed (' + d.subs.length + ' active specializations)', HIST_USERS[2], 'AUD-97412'],
            ['Sep 28, 2025 \u2022 09:30:55', 'Category created and synced with Escrow Node', HIST_USERS[0], 'AUD-96001']
        ];
        els.hist.innerHTML = rows.map(function (r) {
            return '<li class="flex items-start gap-3 rounded-xl bg-[#fcf6f3] px-3.5 py-3"><span class="mt-0.5 inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-white text-wine-dark shadow-sm">' + ico('history', 12) + '</span>' +
                '<div class="min-w-0 flex-1"><p class="text-[11.5px] font-semibold text-ink">' + esc(r[1]) + '</p><p class="mt-0.5 text-[10px] text-muted">' + r[0] + ' UTC+05:30 \u2022 ' + esc(r[2]) + '</p></div>' +
                '<span class="shrink-0 rounded bg-white px-2 py-[2px] font-mono text-[9px] font-bold text-wine-dark">' + r[3] + '</span></li>';
        }).join('');
    }
    function renderEditor() {
        var d = state.draft;
        renderHeader();
        els.name.value = d.name; els.sinhala.value = d.sinhala; els.comm.value = pc(d.comm);
        els.name.removeAttribute('aria-invalid'); els.comm.removeAttribute('aria-invalid');
        renderMilestone(); renderGates(); renderSubs(); renderTags(); renderHistory();
    }
    function selectCat(id) {
        state.sel = id; state.draft = clone(byId(id)); setDirty(false);
        renderEditor(); renderList();
    }
    function trySelect(id) {
        if (id === state.sel) return;
        if (!state.dirty) return selectCat(id);
        confirmBox('Discard unsaved changes?', 'You have unsaved edits to "' + state.draft.name + '". Switching categories will discard them.', 'Discard & Switch', true, function () { selectCat(id); });
    }

    /* ---- tabs ---- */
    function setTab(history) {
        $('#paneConfig').hidden = history; $('#paneHistory').hidden = !history;
        $('#tabConfig').setAttribute('aria-selected', String(!history)); $('#tabHistory').setAttribute('aria-selected', String(history));
    }
    $('#tabConfig').addEventListener('click', function () { setTab(false); });
    $('#tabHistory').addEventListener('click', function () { setTab(true); });

    /* ---- master directory events ---- */
    els.list.addEventListener('click', function (e) { var r = e.target.closest('[data-cat]'); if (r) trySelect(r.dataset.cat); });
    els.list.addEventListener('keydown', function (e) { if ((e.key === 'Enter' || e.key === ' ') && e.target.matches('[data-cat]')) { e.preventDefault(); trySelect(e.target.dataset.cat); } });
    var st;
    els.search.addEventListener('input', function () { clearTimeout(st); st = setTimeout(function () { state.q = els.search.value.trim().toLowerCase(); renderList(); }, 120); });
    els.toggle.addEventListener('click', function () { state.showAll = !state.showAll; renderList(); });

    /* ---- generic drag & drop reorder ---- */
    var drag = null;
    function move(arr, fromId, toId) {
        var f = -1, t = -1, i;
        for (i = 0; i < arr.length; i++) { if (arr[i].id === fromId) f = i; if (arr[i].id === toId) t = i; }
        if (f < 0 || t < 0 || f === t) return false;
        arr.splice(t, 0, arr.splice(f, 1)[0]); return true;
    }
    function wireDrag(container, attr, onDrop) {
        container.addEventListener('dragstart', function (e) {
            var r = e.target.closest('[' + attr + ']');
            if (!r || (attr === 'data-cat' && state.q)) { e.preventDefault(); return; }
            drag = { attr: attr, id: r.getAttribute(attr) };
            e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', drag.id);
            setTimeout(function () { r.classList.add('opacity-40'); }, 0);
        });
        container.addEventListener('dragover', function (e) { if (drag && drag.attr === attr) { e.preventDefault(); e.dataTransfer.dropEffect = 'move'; } });
        container.addEventListener('drop', function (e) {
            if (!drag || drag.attr !== attr) return;
            e.preventDefault();
            var r = e.target.closest('[' + attr + ']');
            if (r) onDrop(drag.id, r.getAttribute(attr));
            drag = null;
        });
        container.addEventListener('dragend', function () { drag = null; container.querySelectorAll('.opacity-40').forEach(function (n) { n.classList.remove('opacity-40'); }); });
    }
    wireDrag(els.list, 'data-cat', function (from, to) {
        if (move(CATS, from, to)) { renderList(); renderEditor(); toast('Display order updated - category re-ranked.'); return true; }
    });
    wireDrag(els.subs, 'data-sub', function (from, to) {
        if (move(state.draft.subs, from, to)) { setDirty(true); renderSubs(); toast('Subcategory order changed (save to apply).'); return true; }
    });

    /* ---- editor form inputs ---- */
    els.name.addEventListener('input', function () { state.draft.name = els.name.value; setDirty(true); els.name.removeAttribute('aria-invalid'); $('#edTitle').textContent = els.name.value || 'Untitled Category'; });
    els.sinhala.addEventListener('input', function () { state.draft.sinhala = els.sinhala.value; setDirty(true); });
    els.comm.addEventListener('input', function () { state.draft.comm = parseFloat(els.comm.value) || 0; setDirty(true); els.comm.removeAttribute('aria-invalid'); });
    els.mile.addEventListener('change', function () { state.draft.milestone = els.mile.value; setDirty(true); renderMilestone(); renderHistory(); });

    /* ---- gates / subcategory toggles / tags ---- */
    els.gates.addEventListener('click', function (e) {
        var b = e.target.closest('[data-gate]'); if (!b) return;
        var g = state.draft.gates[+b.dataset.gate]; g.on = !g.on; setDirty(true); renderGates();
        if (!g.on) toast('"' + g.t + '" will no longer be enforced for new listings.');
    });
    els.subs.addEventListener('click', function (e) {
        var t = e.target.closest('[data-sub-toggle]');
        if (t) { var s = state.draft.subs.filter(function (x) { return x.id === t.dataset.subToggle; })[0]; s.on = !s.on; setDirty(true); renderSubs(); return; }
        var ed = e.target.closest('[data-sub-edit]');
        if (ed) openSub(ed.dataset.subEdit);
    });
    els.tags.addEventListener('click', function (e) {
        var d = e.target.closest('[data-tag-del]');
        if (d) { var t = state.draft.tags.splice(+d.dataset.tagDel, 1)[0]; setDirty(true); renderTags(); toast('Removed facet "' + t.t + '".'); return; }
        if (e.target.closest('#btnAddTag')) { $('#tgName').value = ''; $('#tgName').removeAttribute('aria-invalid'); $('#tagDialog').showModal(); $('#tgName').focus(); }
    });
    $('#tagForm').addEventListener('submit', function (e) {
        e.preventDefault();
        var v = $('#tgName').value.trim();
        if (!v) { $('#tgName').setAttribute('aria-invalid', 'true'); return; }
        state.draft.tags.push({ t: v, i: 'badge-check' }); setDirty(true); renderTags(); $('#tagDialog').close(); toast('Facet "' + v + '" added.');
    });
    $('#btnFacetSchema').addEventListener('click', function () { toast('Facet schema manager - built in a later feature.'); });

    /* ---- subcategory modal (add / edit / delete) ---- */
    var subDlg = $('#subDialog');
    function openSub(id) {
        state.editSub = id || null;
        var s = id ? state.draft.subs.filter(function (x) { return x.id === id; })[0] : null;
        $('#subDlgTitle').textContent = s ? 'Edit Subcategory' : 'Add Subcategory';
        $('#subDlgParent').textContent = state.draft.name || 'this category';
        $('#sbName').value = s ? s.name : ''; $('#sbCount').value = s ? s.count : 0; $('#sbDesc').value = s ? s.desc : '';
        $('#sbName').removeAttribute('aria-invalid');
        $('#sbDelete').style.display = s ? '' : 'none'; $('#sbSubmit').textContent = s ? 'Save Subcategory' : 'Add Subcategory';
        subDlg.showModal(); $('#sbName').focus();
    }
    $('#btnAddSub').addEventListener('click', function () { openSub(null); });
    $('#subForm').addEventListener('submit', function (e) {
        e.preventDefault();
        var name = $('#sbName').value.trim();
        if (!name) { $('#sbName').setAttribute('aria-invalid', 'true'); return; }
        var count = Math.max(0, parseInt($('#sbCount').value, 10) || 0), desc = $('#sbDesc').value.trim() || 'Verified specialists \u2022 Island-wide coverage';
        if (state.editSub) {
            var s = state.draft.subs.filter(function (x) { return x.id === state.editSub; })[0]; s.name = name; s.count = count; s.desc = desc; toast('Subcategory updated (save to apply).');
        } else {
            state.draft.subs.push({ id: nid('s'), name: name, count: count, desc: desc, on: true }); toast('Subcategory "' + name + '" added (save to apply).');
        }
        setDirty(true); renderSubs(); subDlg.close();
    });
    $('#sbDelete').addEventListener('click', function () {
        var id = state.editSub, s = state.draft.subs.filter(function (x) { return x.id === id; })[0]; subDlg.close();
        confirmBox('Delete subcategory?', '"' + s.name + '" will be removed from ' + state.draft.name + ' once you save the category.', 'Delete', true, function () {
            state.draft.subs = state.draft.subs.filter(function (x) { return x.id !== id; }); setDirty(true); renderSubs(); toast('Subcategory deleted (save to apply).');
        });
    });

    /* ---- save / discard / archive ---- */
    $('#btnSave').addEventListener('click', function () {
        var d = state.draft, bad = false;
        if (!d.name.trim()) { els.name.setAttribute('aria-invalid', 'true'); bad = true; }
        if (isNaN(d.comm) || d.comm < 0 || d.comm > 30) { els.comm.setAttribute('aria-invalid', 'true'); bad = true; }
        if (bad) { toast('Please fix the highlighted fields (name required, commission 0 - 30%).'); return; }
        d.name = d.name.trim(); d.slug = slugify(d.name) || d.slug;
        CATS[idxOf(d.id)] = clone(d); setDirty(false);
        renderHeader(); renderList(); renderStats(); renderHistory();
        toast('Category hierarchy saved (browser only).');
    });
    $('#btnDiscard').addEventListener('click', function () {
        if (!state.dirty) { toast('No unsaved changes.'); return; }
        selectCat(state.sel); toast('Changes discarded.');
    });
    $('#btnArchive').addEventListener('click', function () {
        if (CATS.length <= 1) { toast('At least one category must remain.'); return; }
        var c = byId(state.sel);
        confirmBox('Archive "' + c.name + '"?', 'The category and its ' + c.subs.length + ' subcategories are removed from the live directory. Existing bookings are not affected. (Demo only.)', 'Archive Category', true, function () {
            var i = idxOf(c.id); CATS.splice(i, 1);
            selectCat(CATS[Math.min(i, CATS.length - 1)].id); renderStats(); toast('"' + c.name + '" archived.');
        });
    });

    /* ---- header buttons ---- */
    $('#btnExport').addEventListener('click', function () {
        var out = { schema: 'weddingsphere.taxonomy.v1', exported_at: '2025-10-18T10:42:47+05:30', categories: CATS.map(function (c, i) {
            return { rank: i + 1, name: c.name, slug: c.slug, commission_pct: c.comm, escrow_milestone: MILESTONES[c.milestone].name, compliance_rule: c.rule ? RULES[c.rule].t : null,
                     qualification_gates: c.gates.map(function (g) { return { gate: g.t, enforced: g.on }; }), facets: c.tags.map(function (t) { return t.t; }),
                     subcategories: c.subs.map(function (s) { return { name: s.name, listed: s.count, active: s.on }; }) };
        }) };
        var a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob([JSON.stringify(out, null, 2)], { type: 'application/json' }));
        a.download = 'weddingsphere-taxonomy-schema-sample.json';
        document.body.appendChild(a); a.click(); a.remove();
        toast('Exported ' + CATS.length + ' categories as JSON.');
    });
    $('#btnReorder').addEventListener('click', function () {
        state.reorder = !state.reorder;
        this.setAttribute('aria-pressed', String(state.reorder));
        els.list.classList.toggle('ring-2', state.reorder); els.list.classList.toggle('ring-gold-bg', state.reorder); els.list.classList.toggle('p-1', state.reorder);
        if (state.reorder) { els.search.value = ''; state.q = ''; renderList(); els.list.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
        toast(state.reorder ? 'Reorder mode on - drag the grip handles in the Master Directory.' : 'Reorder mode off.');
    });

    var catDlg = $('#catDialog');
    $('#btnCreate').addEventListener('click', function () {
        $('#ncName').value = ''; $('#ncComm').value = '10'; $('#ncName').removeAttribute('aria-invalid'); catDlg.showModal(); $('#ncName').focus();
    });
    $('#catForm').addEventListener('submit', function (e) {
        e.preventDefault();
        var name = $('#ncName').value.trim(), comm = parseFloat($('#ncComm').value);
        if (!name) { $('#ncName').setAttribute('aria-invalid', 'true'); return; }
        if (isNaN(comm) || comm < 0 || comm > 30) comm = 10;
        var c = mkMain(name, $('#ncIcon').value, 'Vendors', 0, comm, null, []);
        c.gates = G_STD.map(function (g) { return { t: g.t, d: g.d, i: g.i, on: g.on }; });
        var go = function () {
            CATS.unshift(c); state.q = ''; els.search.value = ''; catDlg.close();
            selectCat(c.id); renderStats(); toast('Category "' + name + '" created (browser only).');
        };
        if (state.dirty) { catDlg.close(); confirmBox('Discard unsaved changes?', 'Creating a category will discard unsaved edits to "' + state.draft.name + '".', 'Discard & Create', true, go); }
        else go();
    });

    document.querySelectorAll('[data-toast]').forEach(function (a) {
        a.addEventListener('click', function (e) { e.preventDefault(); toast(a.dataset.toast); });
    });

    /* ---- go ---- */
    renderStats();
    selectCat(CATS[0].id);
})();
</script>
@endpush
