@extends('layouts.app')

@section('title', 'Register Your Artisan Storefront - WeddingSphere')
@section('mode_badge', 'Vendor Onboarding')

@section('content')
@php
    $selectedType = old('vendor_type', 'portfolio');
    if (! array_key_exists($selectedType, $classifications)) {
        $selectedType = 'portfolio';
    }
    $selectedCategory = old('category', '');
    $selectedSpecialties = (array) old('specialties', []);

    $fieldWrap = 'flex h-[42px] items-center gap-2.5 rounded-lg border bg-field px-3 transition
                  focus-within:border-wine focus-within:bg-white focus-within:ring-[3px] focus-within:ring-wine/10
                  hover:border-wine/30';
    $inputCls  = 'min-w-0 flex-1 border-0 bg-transparent text-[12.5px] text-ink outline-none placeholder:text-[#a3979a]';
    $labelCls  = 'mb-[6px] flex items-baseline justify-between text-[11px] font-semibold text-ink';
    $errorCls  = 'mt-[5px] text-[10.5px] text-[#b3303f]';
    $cardCls   = 'rounded-[14px] border border-line/70 bg-white p-5 shadow-[0_12px_32px_rgba(92,19,46,.07),0_1px_3px_rgba(92,19,46,.05)] sm:p-6';
    $stepBadge = 'inline-flex size-6 shrink-0 items-center justify-center rounded-md bg-wine text-[11px] font-bold text-white';

    $portfolioTags = [
        'Kandyan Tradition',
        'Destination Weddings',
        'Candid Storytelling',
        'Luxury Heritage',
        'Poruwa Rituals',
        'Editorial 4K',
    ];
    $serviceTags = [
        'Live Music',
        'Full Catering',
        'Crowd Control',
        'Bilingual MC',
        'Custom Setlists',
        'Event Security',
    ];
@endphp

<section class="pb-16 pt-5 sm:pt-7">
    <div class="ws-container">

        {{-- Page header --}}
        <header class="mt-1 max-w-[680px]">
            <span class="inline-flex items-center gap-1.5 text-[9.5px] font-bold uppercase tracking-[.1em] text-wine-dark/80">
                WeddingSphere Collective &bull; Merchant Onboarding
            </span>
            <h1 class="mt-1.5 font-serif text-[30px] font-bold leading-[1.15] text-ink sm:text-[36px]">
                Register Your Artisan Storefront
            </h1>
            <p class="mt-2 text-[13px] leading-[1.6] text-muted">
                Showcase your high-end wedding services, manage real-time bookings, and connect with Sri Lanka's most discerning couples.
            </p>
        </header>

        {{-- Main 2-column grid --}}
        <div class="mt-7 grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_330px]">

            {{-- LEFT COLUMN: Multi-section vendor form --}}
            <form method="POST"
                  action="{{ route('vendor.register.store') }}"
                  enctype="multipart/form-data"
                  id="vendorRegistrationForm"
                  class="space-y-5"
                  novalidate>
                @csrf

                @if ($errors->any())
                    <div role="alert" class="rounded-xl border border-[#f5c2c7] bg-[#fde3e3] px-4 py-3 text-[12px] font-medium text-[#b3303f]">
                        Please review the highlighted fields below and correct any missing or invalid entries.
                    </div>
                @endif

                {{-- ============================================================
                     01. BUSINESS IDENTITY & CATEGORY
                     ============================================================ --}}
                <section class="{{ $cardCls }}">
                    <div class="flex flex-wrap items-start justify-between gap-2 border-b border-line/70 pb-4">
                        <div class="flex items-start gap-3">
                            <span class="{{ $stepBadge }}">01</span>
                            <div>
                                <h2 class="text-[14px] font-bold text-ink">Business Identity &amp; Category</h2>
                                <p class="text-[11px] text-muted">Establish how your creative venture appears in our directory</p>
                            </div>
                        </div>
                        <span class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted-2">Public Profile</span>
                    </div>

                    {{-- 3-Card Vendor Classification Selector --}}
                    <div class="mt-5">
                        <label class="{{ $labelCls }}">
                            <span>Vendor Classification <span class="text-[#c43d4b]">*</span></span>
                            <span class="text-[10px] font-normal text-muted-2">Determines your dashboard tools &amp; categories</span>
                        </label>
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3" id="vendorTypeCards">
                            @foreach ($classifications as $typeKey => $meta)
                                <label class="group relative flex cursor-pointer flex-col rounded-xl border p-3.5 transition
                                              {{ $selectedType === $typeKey ? 'border-wine bg-[#fbf1ef] ring-2 ring-wine/15' : 'border-line bg-field/60 hover:border-wine/40 hover:bg-white' }}"
                                       data-type-card="{{ $typeKey }}">
                                    <input type="radio"
                                           name="vendor_type"
                                           value="{{ $typeKey }}"
                                           class="sr-only"
                                           @checked($selectedType === $typeKey)>
                                    <span class="flex items-center justify-between gap-2">
                                        <span class="text-[12px] font-bold text-ink">{{ $meta['label'] }}</span>
                                        <span class="size-3.5 rounded-full border-2 transition
                                                     {{ $selectedType === $typeKey ? 'border-wine bg-wine shadow-[inset_0_0_0_2px_#fff]' : 'border-muted-2/60' }}"
                                              data-type-dot></span>
                                    </span>
                                    <span class="mt-1 text-[10.5px] leading-snug text-muted">{{ $meta['subtitle'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('vendor_type')
                            <p class="{{ $errorCls }}">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Brand Name --}}
                    <div class="mt-4">
                        <label for="business_name" class="{{ $labelCls }}">
                            <span>Registered Trade or Brand Name <span class="text-[#c43d4b]">*</span></span>
                        </label>
                        <div class="{{ $fieldWrap }} @error('business_name') border-[#c43d4b] @else border-transparent @enderror">
                            <x-icon name="store" :size="15" class="text-[#4a3a3f]" />
                            <input id="business_name" type="text" name="business_name" value="{{ old('business_name') }}"
                                   placeholder="e.g. Serendib Heritage Photography &amp; Cinema" required class="{{ $inputCls }}">
                        </div>
                        @error('business_name')
                            <p class="{{ $errorCls }}">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Owner Name & Dependent Primary Category --}}
                    <div class="mt-4 grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                        <div>
                            <label for="name" class="{{ $labelCls }}">
                                <span>Owner / Primary Contact Name <span class="text-[#c43d4b]">*</span></span>
                            </label>
                            <div class="{{ $fieldWrap }} @error('name') border-[#c43d4b] @else border-transparent @enderror">
                                <x-icon name="user" :size="15" class="text-[#4a3a3f]" />
                                <input id="name" type="text" name="name" value="{{ old('name') }}"
                                       placeholder="e.g. Kanishka Alahakoon" autocomplete="name" required class="{{ $inputCls }}">
                            </div>
                            @error('name')
                                <p class="{{ $errorCls }}">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="category" class="{{ $labelCls }}">
                                <span>Primary Category <span class="text-[#c43d4b]">*</span></span>
                            </label>
                            <div class="relative {{ $fieldWrap }} @error('category') border-[#c43d4b] @else border-transparent @enderror">
                                <x-icon name="sparkles" :size="15" class="text-[#4a3a3f]" />
                                <select id="category" name="category" required
                                        data-initial-category="{{ $selectedCategory }}"
                                        class="h-full min-w-0 flex-1 cursor-pointer appearance-none border-0 bg-transparent pr-6 text-[12.5px] text-ink outline-none">
                                    <option value="">Select primary specialty...</option>
                                    @foreach ($classifications[$selectedType]['categories'] as $slug => $label)
                                        <option value="{{ $slug }}" @selected($selectedCategory === $slug)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <x-icon name="chevron-down" :size="14" class="pointer-events-none absolute right-3 text-muted" />
                            </div>
                            @error('category')
                                <p class="{{ $errorCls }}">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Headquarters Location & Starting Price --}}
                    <div class="mt-4 grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                        <div>
                            <label for="location" class="{{ $labelCls }}">
                                <span>Headquarters &amp; Service Coverage <span class="text-[#c43d4b]">*</span></span>
                            </label>
                            <div class="relative {{ $fieldWrap }} @error('location') border-[#c43d4b] @else border-transparent @enderror">
                                <x-icon name="map-pin" :size="15" class="text-[#4a3a3f]" />
                                <select id="location" name="location" required
                                        class="h-full min-w-0 flex-1 cursor-pointer appearance-none border-0 bg-transparent pr-6 text-[12.5px] text-ink outline-none">
                                    <option value="">Select primary operating region</option>
                                    @foreach ($locations as $slug => $label)
                                        <option value="{{ $slug }}" @selected(old('location') === $slug)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <x-icon name="chevron-down" :size="14" class="pointer-events-none absolute right-3 text-muted" />
                            </div>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach (['colombo' => 'Colombo 07', 'kandy' => 'Kandy Valley', 'galle' => 'Galle Fort', 'kalutara' => 'Bentota Beach', 'islandwide' => 'Islandwide'] as $chipSlug => $chipLabel)
                                    <button type="button" data-location-chip="{{ $chipSlug }}"
                                            class="rounded-full bg-chip px-2.5 py-1 text-[10px] font-medium text-[#5d4a50] transition hover:bg-wine hover:text-white">
                                        {{ $chipLabel }}
                                    </button>
                                @endforeach
                            </div>
                            @error('location')
                                <p class="{{ $errorCls }}">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="price_min" class="{{ $labelCls }}">
                                <span>Starting Price (LKR) <span class="text-[#c43d4b]">*</span></span>
                                <span class="text-[10px] font-normal text-muted-2">Min package / rental rate</span>
                            </label>
                            <div class="{{ $fieldWrap }} @error('price_min') border-[#c43d4b] @else border-transparent @enderror">
                                <x-icon name="wallet" :size="15" class="text-[#4a3a3f]" />
                                <span class="text-[11px] font-bold text-muted">LKR</span>
                                <input id="price_min" type="number" name="price_min" min="0" step="500"
                                       value="{{ old('price_min') }}" placeholder="125000" required class="{{ $inputCls }}">
                            </div>
                            <p class="mt-1.5 text-[10px] text-muted-2">Displayed as &ldquo;Packages from LKR &hellip;&rdquo; on Explore Vendors.</p>
                            @error('price_min')
                                <p class="{{ $errorCls }}">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

                {{-- ============================================================
                     02. CONTACT & OFFICIAL VERIFICATION
                     ============================================================ --}}
                <section class="{{ $cardCls }}">
                    <div class="flex flex-wrap items-start justify-between gap-2 border-b border-line/70 pb-4">
                        <div class="flex items-start gap-3">
                            <span class="{{ $stepBadge }}">02</span>
                            <div>
                                <h2 class="text-[14px] font-bold text-ink">Contact &amp; Official Verification</h2>
                                <p class="text-[11px] text-muted">Business registration &amp; verification proof evaluated by our vetting concierge</p>
                            </div>
                        </div>
                        <span class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted-2">Secured</span>
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                        <div>
                            <label for="phone" class="{{ $labelCls }}">
                                <span>Business Phone / WhatsApp <span class="text-[#c43d4b]">*</span></span>
                            </label>
                            <div class="{{ $fieldWrap }} @error('phone') border-[#c43d4b] @else border-transparent @enderror">
                                <x-icon name="headset" :size="15" class="text-[#4a3a3f]" />
                                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}"
                                       placeholder="+94 77 123 4567" autocomplete="tel" required class="{{ $inputCls }}">
                            </div>
                            <p class="mt-1 text-[10px] text-muted-2">Preferred line for admin verification &amp; instant booking alerts.</p>
                            @error('phone')
                                <p class="{{ $errorCls }}">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="br_number" class="{{ $labelCls }}">
                                <span>Business Registration (BR) No. / NIC <span class="text-[#c43d4b]">*</span></span>
                            </label>
                            <div class="{{ $fieldWrap }} @error('br_number') border-[#c43d4b] @else border-transparent @enderror">
                                <x-icon name="file-text" :size="15" class="text-[#4a3a3f]" />
                                <input id="br_number" type="text" name="br_number" value="{{ old('br_number') }}"
                                       placeholder="PV 00293481 or 199412345678" required class="{{ $inputCls }}">
                            </div>
                            <p class="mt-1 text-[10px] text-muted-2">Speeds up administrative KYC approval.</p>
                            @error('br_number')
                                <p class="{{ $errorCls }}">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Optional verification proof document --}}
                    <div class="mt-4">
                        <label for="verification_doc" class="{{ $labelCls }}">
                            <span>BR Certificate / NIC Proof Document</span>
                            <span class="text-[10px] font-normal text-muted-2">Optional (PDF, JPG, PNG &bull; max 5MB)</span>
                        </label>
                        <label for="verification_doc"
                               class="flex cursor-pointer items-center justify-between gap-3 rounded-lg border border-dashed border-line bg-field/70 px-3.5 py-2.5 text-[11.5px] text-muted transition hover:border-wine/50 hover:bg-white">
                            <span class="inline-flex items-center gap-2 truncate">
                                <x-icon name="upload" :size="14" class="shrink-0 text-wine" />
                                <span id="verificationDocLabel" class="truncate">Attach BR copy or NIC scan (or complete inside your portal)</span>
                            </span>
                            <span class="shrink-0 rounded-md bg-chip px-2.5 py-1 text-[10.5px] font-semibold text-wine-dark">Browse</span>
                            <input id="verification_doc" type="file" name="verification_doc" accept=".pdf,image/png,image/jpeg" class="sr-only">
                        </label>
                        @error('verification_doc')
                            <p class="{{ $errorCls }}">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Starter Showcase Upload (for Portfolio-Based vendors) --}}
                    <div id="starterSamplesSection" class="mt-4 {{ $selectedType === 'portfolio' ? '' : 'hidden' }}">
                        <label for="starter_samples" class="{{ $labelCls }}">
                            <span>Starter Showcase Upload (1–5 JPG/PNG Images)</span>
                            <span class="text-[10px] font-normal text-muted-2">Optional &mdash; or upload after login in your Portfolio Studio</span>
                        </label>
                        <label for="starter_samples"
                               class="flex cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed border-wine/35 bg-bg-soft/80 px-4 py-5 text-center transition hover:border-wine hover:bg-bg-soft">
                            <span class="inline-flex size-9 items-center justify-center rounded-lg bg-white text-wine shadow-2xs">
                                <x-icon name="image" :size="18" />
                            </span>
                            <span class="mt-2 text-[12px] font-semibold text-ink" id="starterSamplesTitle">
                                Drop or select 3–5 starter work samples
                            </span>
                            <span class="mt-0.5 text-[10.5px] text-muted">
                                You will build and organize your full gallery inside your Vendor Portal.
                            </span>
                            <input id="starter_samples" type="file" name="starter_samples[]" multiple accept="image/png,image/jpeg" class="sr-only">
                        </label>
                        @error('starter_samples')
                            <p class="{{ $errorCls }}">{{ $message }}</p>
                        @enderror
                        @error('starter_samples.*')
                            <p class="{{ $errorCls }}">{{ $message }}</p>
                        @enderror
                    </div>
                </section>

                {{-- ============================================================
                     03. BUSINESS BIOGRAPHY & TYPE-SPECIFIC SPECS
                     ============================================================ --}}
                <section class="{{ $cardCls }}">
                    <div class="flex flex-wrap items-start justify-between gap-2 border-b border-line/70 pb-4">
                        <div class="flex items-start gap-3">
                            <span class="{{ $stepBadge }}">03</span>
                            <div>
                                <h2 class="text-[14px] font-bold text-ink">Artisan Biography &amp; Signature Pitch</h2>
                                <p class="text-[11px] text-muted">Tell your story, specialty tags, and operational capabilities</p>
                            </div>
                        </div>
                        <span id="bioCounter" class="text-[10px] font-semibold text-muted-2">{{ mb_strlen((string) old('description', '')) }} / 600 chars</span>
                    </div>

                    <div class="mt-5">
                        <label for="description" class="{{ $labelCls }}">
                            <span>Brief Business Pitch <span class="text-[#c43d4b]">*</span></span>
                        </label>
                        <textarea id="description" name="description" rows="4" maxlength="600" required
                                  placeholder="Highlight your years of experience, awards, traditional Poruwa or modern contemporary styles, high-profile nuptials executed, and signature aesthetics..."
                                  class="w-full rounded-lg border bg-field p-3 text-[12.5px] leading-relaxed text-ink outline-none transition placeholder:text-[#a3979a]
                                         focus:border-wine focus:bg-white focus:ring-[3px] focus:ring-wine/10 hover:border-wine/30
                                         @error('description') border-[#c43d4b] @else border-transparent @enderror">{{ old('description') }}</textarea>
                        @error('description')
                            <p class="{{ $errorCls }}">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Conditional 3.1: Portfolio-Based Specialty Tags --}}
                    <div id="specsPortfolio" class="mt-4 {{ $selectedType === 'portfolio' ? '' : 'hidden' }}">
                        <p class="{{ $labelCls }}">
                            <span>Specialty &amp; Cultural Tags</span>
                            <span class="text-[10px] font-normal text-muted-2">Select all that apply</span>
                        </p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($portfolioTags as $tag)
                                <label class="cursor-pointer">
                                    <input type="checkbox" name="specialties[]" value="{{ $tag }}"
                                           class="peer sr-only" @checked(in_array($tag, $selectedSpecialties, true))>
                                    <span class="inline-flex items-center rounded-full border border-line bg-field px-3 py-1.5 text-[11px] font-medium text-[#4a3a3f] transition
                                                 hover:border-wine/40 peer-checked:border-wine peer-checked:bg-wine peer-checked:text-white">
                                        {{ $tag }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Conditional 3.2: Performance & Service Style / Capacity --}}
                    <div id="specsService" class="mt-4 space-y-3 {{ $selectedType === 'service' ? '' : 'hidden' }}">
                        <div>
                            <label for="service_specs" class="{{ $labelCls }}">
                                <span>Service Style / Capacity</span>
                                <span class="text-[10px] font-normal text-muted-2">e.g. 5-Piece Live Band, 100–500 Pax Catering, Licensed Security</span>
                            </label>
                            <div class="{{ $fieldWrap }} @error('service_specs') border-[#c43d4b] @else border-transparent @enderror">
                                <x-icon name="music" :size="15" class="text-[#4a3a3f]" />
                                <input id="service_specs" type="text" name="service_specs" value="{{ old('service_specs') }}"
                                       placeholder="e.g. 6-piece live band + bilingual MC, up to 400 guests" class="{{ $inputCls }}">
                            </div>
                            @error('service_specs')
                                <p class="{{ $errorCls }}">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <p class="{{ $labelCls }}"><span>Performance &amp; Service Tags</span></p>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($serviceTags as $tag)
                                    <label class="cursor-pointer">
                                        <input type="checkbox" name="specialties[]" value="{{ $tag }}"
                                               class="peer sr-only" @checked(in_array($tag, $selectedSpecialties, true))>
                                        <span class="inline-flex items-center rounded-full border border-line bg-field px-3 py-1.5 text-[11px] font-medium text-[#4a3a3f] transition
                                                     hover:border-wine/40 peer-checked:border-wine peer-checked:bg-wine peer-checked:text-white">
                                            {{ $tag }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Conditional 3.3: Equipment & Rental Logistics Capabilities --}}
                    <div id="specsRental" class="mt-4 {{ $selectedType === 'rental' ? '' : 'hidden' }}">
                        <p class="{{ $labelCls }}">
                            <span>Logistics Capabilities</span>
                            <span class="text-[10px] font-normal text-muted-2">Shown on your rental equipment storefront</span>
                        </p>
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-line bg-field/70 p-3.5 transition hover:border-wine/40 hover:bg-white">
                                <input type="checkbox" name="delivery_available" value="1"
                                       class="size-4 accent-wine-dark" @checked(old('delivery_available'))>
                                <span class="inline-flex items-center gap-2 text-[12px] font-semibold text-ink">
                                    <x-icon name="truck" :size="15" class="text-wine" /> Delivery Available
                                </span>
                            </label>

                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-line bg-field/70 p-3.5 transition hover:border-wine/40 hover:bg-white">
                                <input type="checkbox" name="setup_included" value="1"
                                       class="size-4 accent-wine-dark" @checked(old('setup_included'))>
                                <span class="inline-flex items-center gap-2 text-[12px] font-semibold text-ink">
                                    <x-icon name="wrench" :size="15" class="text-wine" /> On-Site Setup &amp; Technician Included
                                </span>
                            </label>
                        </div>
                    </div>
                </section>

                {{-- ============================================================
                     04. ACCOUNT SECURITY & COMPLIANCE
                     ============================================================ --}}
                <section class="{{ $cardCls }}">
                    <div class="flex flex-wrap items-start justify-between gap-2 border-b border-line/70 pb-4">
                        <div class="flex items-start gap-3">
                            <span class="{{ $stepBadge }}">04</span>
                            <div>
                                <h2 class="text-[14px] font-bold text-ink">Account Security &amp; Compliance</h2>
                                <p class="text-[11px] text-muted">Set login credentials for your dedicated vendor dashboard</p>
                            </div>
                        </div>
                        <span class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted-2">Credentials</span>
                    </div>

                    <div class="mt-5">
                        <label for="email" class="{{ $labelCls }}">
                            <span>Official Account Login Email <span class="text-[#c43d4b]">*</span></span>
                            <span class="text-[10px] font-normal text-muted-2">Used for dashboard sign-in &amp; direct booking alerts</span>
                        </label>
                        <div class="{{ $fieldWrap }} @error('email') border-[#c43d4b] @else border-transparent @enderror">
                            <x-icon name="mail" :size="15" class="text-[#4a3a3f]" />
                            <input id="email" type="email" name="email" value="{{ old('email') }}"
                                   placeholder="bookings@serendibmedia.lk" autocomplete="email" required class="{{ $inputCls }}">
                        </div>
                        @error('email')
                            <p class="{{ $errorCls }}">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                        <div>
                            <label for="password" class="{{ $labelCls }}">
                                <span>Create Dashboard Password <span class="text-[#c43d4b]">*</span></span>
                            </label>
                            <div class="{{ $fieldWrap }} @error('password') border-[#c43d4b] @else border-transparent @enderror">
                                <x-icon name="lock" :size="15" class="text-[#4a3a3f]" />
                                <input id="password" type="password" name="password"
                                       placeholder="Min. 8 characters" autocomplete="new-password" required class="{{ $inputCls }}">
                                <button type="button" data-toggle-pw="password" class="inline-flex p-0.5 text-[#4a3a3f] transition hover:text-wine" aria-label="Show or hide password">
                                    <x-icon name="eye" :size="15" />
                                </button>
                            </div>
                            <p class="mt-1 text-[10px] text-muted-2">Min 8 characters, mix of letters &amp; numbers.</p>
                            @error('password')
                                <p class="{{ $errorCls }}">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="{{ $labelCls }}">
                                <span>Confirm Password <span class="text-[#c43d4b]">*</span></span>
                            </label>
                            <div class="{{ $fieldWrap }} @error('password') border-[#c43d4b] @else border-transparent @enderror">
                                <x-icon name="lock" :size="15" class="text-[#4a3a3f]" />
                                <input id="password_confirmation" type="password" name="password_confirmation"
                                       placeholder="Re-enter password" autocomplete="new-password" required class="{{ $inputCls }}">
                                <button type="button" data-toggle-pw="password_confirmation" class="inline-flex p-0.5 text-[#4a3a3f] transition hover:text-wine" aria-label="Show or hide confirm password">
                                    <x-icon name="eye" :size="15" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 space-y-2.5 text-[11.5px] text-[#4a3a3f]">
                        <label class="flex cursor-pointer items-start gap-2.5">
                            <input type="checkbox" name="terms_accepted" value="1" required
                                   class="mt-0.5 size-4 shrink-0 accent-wine-dark" @checked(old('terms_accepted'))>
                            <span>I agree to the <strong class="font-semibold text-wine-dark">WeddingSphere Vendor Code of Conduct</strong>, quality benchmarks, and service terms.</span>
                        </label>
                        @error('terms_accepted')
                            <p class="{{ $errorCls }}">{{ $message }}</p>
                        @enderror

                        <label class="flex cursor-pointer items-start gap-2.5">
                            <input type="checkbox" name="calendar_sync_agreed" value="1"
                                   class="mt-0.5 size-4 shrink-0 accent-wine-dark" @checked(old('calendar_sync_agreed', true))>
                            <span>I understand that bookings confirmed and paid via WeddingSphere automatically sync and block my availability calendar to prevent double-booking.</span>
                        </label>
                    </div>

                    <div class="mt-6 flex flex-col items-start justify-between gap-4 rounded-xl bg-bg-soft p-4 sm:flex-row sm:items-center">
                        <div class="flex items-start gap-2.5">
                            <span class="mt-0.5 inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-success-bg text-success-ink">
                                <x-icon name="check" :size="11" />
                            </span>
                            <div>
                                <strong class="block text-[12px] font-bold text-ink">No Upfront Payment Required</strong>
                                <span class="block text-[10.5px] text-muted">Listing review and verification are complimentary.</span>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-full px-6 sm:w-auto">
                            Submit Business for Verification <x-icon name="arrow-right" :size="13" />
                        </button>
                    </div>
                </section>

                <p class="text-center text-[12px] text-muted">
                    Already registered as an accredited vendor?
                    <a href="{{ route('login') }}" class="link-strong">Sign In to your Vendor Portal &rarr;</a>
                </p>
            </form>

            {{-- RIGHT SIDEBAR: CONCIERGE PROTOCOL --}}
            <aside class="space-y-4">
                <div class="{{ $cardCls }}">
                    <div class="flex items-center justify-between">
                        <span class="text-[9.5px] font-bold uppercase tracking-[.08em] text-gold-ink">Concierge Protocol</span>
                        <x-icon name="info" :size="14" class="text-muted-2" />
                    </div>
                    <h2 class="mt-1.5 font-serif text-[20px] font-bold text-ink">Pending Approval Preview</h2>
                    <p class="mt-1 text-[11.5px] leading-relaxed text-muted">
                        Here is what unfolds the moment you submit your artisanal registration:
                    </p>

                    <ol class="mt-5 space-y-4">
                        <li class="flex items-start gap-3">
                            <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-gold-bg text-[10px] font-bold text-gold-ink">1</span>
                            <div>
                                <strong class="block text-[11.5px] font-bold text-ink">1. Administrative BR &amp; Portfolio Review</strong>
                                <p class="mt-0.5 text-[10.5px] leading-relaxed text-muted">Our curation team authenticates legal registration, work quality, and past client feedback (24–48h).</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-chip text-[10px] font-bold text-wine-dark">2</span>
                            <div>
                                <strong class="block text-[11.5px] font-bold text-ink">2. Build Your Storefront in Vendor Portal</strong>
                                <p class="mt-0.5 text-[10.5px] leading-relaxed text-muted">Once registered, access your dedicated dashboard to upload your full portfolio, create service packages, or list rental equipment.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-success-bg text-[10px] font-bold text-success-ink">3</span>
                            <div>
                                <strong class="block text-[11.5px] font-bold text-ink">3. Storefront Live &amp; Lead Generation</strong>
                                <p class="mt-0.5 text-[10.5px] leading-relaxed text-muted">Your luxury profile is indexed across our directory, spotlighted to newly engaged couples.</p>
                            </div>
                        </li>
                    </ol>

                    <div class="mt-5 flex items-start gap-2.5 rounded-xl bg-bg-soft p-3 text-[10.5px] leading-snug text-[#4a3a3f]">
                        <x-icon name="shield-check" :size="15" class="mt-0.5 shrink-0 text-wine" />
                        <span>Verified suppliers gain the <strong class="font-semibold text-ink">&ldquo;Sphere Verified Artisan&rdquo;</strong> badge and 3.4x higher inquiry conversions.</span>
                    </div>
                </div>

                {{-- Featured Artisan Space Preview --}}
                <div class="overflow-hidden rounded-[14px] border border-line/70 bg-white shadow-[0_12px_32px_rgba(92,19,46,.07)]">
                    <div class="relative h-[145px] bg-[linear-gradient(155deg,#a9808a_0%,#7d3b50_55%,#5c132e_100%)] p-4 text-white">
                        <x-bg-image src="images/portal-vendor.jpg" />
                        <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(180deg,rgba(42,26,31,.2)_0%,rgba(92,19,46,.85)_100%)]"></div>
                        <div class="relative z-10 flex h-full flex-col justify-end">
                            <span class="text-[9px] font-bold uppercase tracking-[.08em] text-gold-bg">Featured Artisan Space</span>
                            <strong class="font-serif text-[16px] font-semibold">Serendib Heritage Pavilion</strong>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 divide-x divide-line/70 p-3.5 text-center">
                        <div>
                            <span class="block text-[9.5px] text-muted">Avg. Monthly Inquiries</span>
                            <strong class="mt-0.5 block text-[13px] font-bold text-ink">42 Couples</strong>
                        </div>
                        <div>
                            <span class="block text-[9.5px] text-muted">Booked Value / Mo</span>
                            <strong class="mt-0.5 block text-[13px] font-bold text-wine-dark">LKR 8.5M (+28%)</strong>
                        </div>
                    </div>
                </div>

                {{-- Partner quote --}}
                <div class="{{ $cardCls }}">
                    <p class="text-[11px] font-bold text-ink">Shehan Wickramasinghe</p>
                    <p class="text-[10px] text-muted-2">Principal, Luminary Weddings SL</p>
                    <blockquote class="mt-2.5 text-[11px] italic leading-relaxed text-[#4a3a3f]">
                        &ldquo;WeddingSphere elevated our client caliber overnight. We went from negotiating rates on messaging apps to hosting serious, high-budget consultations with calendar confirmations.&rdquo;
                    </blockquote>
                </div>

                {{-- Concierge Desk link --}}
                <div class="flex items-center justify-between gap-3 rounded-xl border border-line bg-bg-soft px-4 py-3 text-[11px]">
                    <div>
                        <strong class="block font-semibold text-ink">Need onboarding guidance?</strong>
                        <span class="text-[10.5px] text-muted">WhatsApp Concierge Desk: +94 11 234 8899</span>
                    </div>
                    <x-icon name="headset" :size="16" class="shrink-0 text-wine" />
                </div>
            </aside>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    (function () {
        var categoriesByType = @json(collect($classifications)->map(fn ($g) => $g['categories']));
        var typeRadios = document.querySelectorAll('input[name="vendor_type"]');
        var categorySelect = document.getElementById('category');
        var starterSamplesSection = document.getElementById('starterSamplesSection');
        var specsPortfolio = document.getElementById('specsPortfolio');
        var specsService = document.getElementById('specsService');
        var specsRental = document.getElementById('specsRental');

        function syncVendorType(type) {
            // Update 3-card active visual state
            document.querySelectorAll('[data-type-card]').forEach(function (card) {
                var active = card.getAttribute('data-type-card') === type;
                card.classList.toggle('border-wine', active);
                card.classList.toggle('bg-[#fbf1ef]', active);
                card.classList.toggle('ring-2', active);
                card.classList.toggle('ring-wine/15', active);
                card.classList.toggle('border-line', !active);
                card.classList.toggle('bg-field/60', !active);

                var dot = card.querySelector('[data-type-dot]');
                if (dot) {
                    dot.classList.toggle('border-wine', active);
                    dot.classList.toggle('bg-wine', active);
                    dot.classList.toggle('shadow-[inset_0_0_0_2px_#fff]', active);
                    dot.classList.toggle('border-muted-2/60', !active);
                }
            });

            // Rebuild dependent Primary Category dropdown
            var currentVal = categorySelect.value || categorySelect.getAttribute('data-initial-category') || '';
            var options = categoriesByType[type] || {};
            categorySelect.innerHTML = '<option value="">Select primary specialty...</option>';
            Object.keys(options).forEach(function (slug) {
                var opt = document.createElement('option');
                opt.value = slug;
                opt.textContent = options[slug];
                if (slug === currentVal) {
                    opt.selected = true;
                }
                categorySelect.appendChild(opt);
            });
            categorySelect.setAttribute('data-initial-category', '');

            // Toggle type-specific sections
            if (starterSamplesSection) starterSamplesSection.classList.toggle('hidden', type !== 'portfolio');
            if (specsPortfolio) specsPortfolio.classList.toggle('hidden', type !== 'portfolio');
            if (specsService) specsService.classList.toggle('hidden', type !== 'service');
            if (specsRental) specsRental.classList.toggle('hidden', type !== 'rental');
        }

        typeRadios.forEach(function (radio) {
            radio.addEventListener('change', function () {
                if (radio.checked) syncVendorType(radio.value);
            });
        });

        // Location quick-pick chips
        var locationSelect = document.getElementById('location');
        document.querySelectorAll('[data-location-chip]').forEach(function (chip) {
            chip.addEventListener('click', function () {
                if (locationSelect) {
                    locationSelect.value = chip.getAttribute('data-location-chip');
                }
            });
        });

        // Biography character counter
        var bioInput = document.getElementById('description');
        var bioCounter = document.getElementById('bioCounter');
        if (bioInput && bioCounter) {
            bioInput.addEventListener('input', function () {
                bioCounter.textContent = bioInput.value.length + ' / 600 chars';
            });
        }

        // File upload labels
        var docInput = document.getElementById('verification_doc');
        var docLabel = document.getElementById('verificationDocLabel');
        if (docInput && docLabel) {
            docInput.addEventListener('change', function () {
                docLabel.textContent = docInput.files.length ? docInput.files[0].name : 'Attach BR copy or NIC scan (or complete inside your portal)';
            });
        }

        var samplesInput = document.getElementById('starter_samples');
        var samplesTitle = document.getElementById('starterSamplesTitle');
        if (samplesInput && samplesTitle) {
            samplesInput.addEventListener('change', function () {
                var count = samplesInput.files.length;
                samplesTitle.textContent = count > 0
                    ? count + ' starter sample' + (count > 1 ? 's' : '') + ' selected (max 5)'
                    : 'Drop or select 3–5 starter work samples';
            });
        }

        // Password visibility toggles
        document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.getAttribute('data-toggle-pw'));
                if (input) {
                    input.type = input.type === 'password' ? 'text' : 'password';
                }
            });
        });
    })();
</script>
@endpush
