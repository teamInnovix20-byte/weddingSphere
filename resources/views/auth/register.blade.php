@extends('layouts.app')

@section('title', 'Bride & Groom Registration - WeddingSphere')

@section('content')
@php
    $fieldWrap = 'flex h-[42px] items-center gap-2.5 rounded-lg border bg-field px-3 transition
                  focus-within:border-wine focus-within:bg-white focus-within:ring-[3px] focus-within:ring-wine/10
                  hover:border-wine/30';
    $inputCls  = 'min-w-0 flex-1 border-0 bg-transparent text-[12.5px] text-ink outline-none placeholder:text-[#a3979a]';
    $labelCls  = 'mb-[6px] flex items-baseline justify-between text-[11px] font-semibold text-ink';
    $errorCls  = 'mt-[5px] text-[10.5px] text-[#b3303f]';
@endphp

<section class="pb-[58px] pt-[26px]">
    <div class="ws-container">

        <div class="flex flex-col gap-2 text-[10.5px] text-muted sm:flex-row sm:items-center sm:justify-between">
            <a href="{{ route('portal.index') }}" class="inline-flex items-center gap-1.5 text-[#4a3a3f] transition hover:-translate-x-0.5 hover:text-wine">
                <x-icon name="arrow-left" :size="12" /> Back to Portal Selection
            </a>
            <span>Portal Gateway / <strong class="font-semibold text-ink">Bride &amp; Groom Registration</strong></span>
        </div>

        <div class="mt-[22px] grid grid-cols-1 items-stretch gap-[26px] lg:grid-cols-[minmax(0,.68fr)_minmax(0,1fr)]">

            {{-- Left: heritage luxury panel --}}
            <aside class="group relative flex min-h-[340px] flex-col overflow-hidden rounded-[14px] bg-[linear-gradient(160deg,#a9808a_0%,#7d3b50_45%,#5c132e_100%)] text-white
                          shadow-[0_12px_32px_rgba(92,19,46,.12)] transition duration-300 hover:-translate-y-1 hover:shadow-[0_20px_44px_rgba(92,19,46,.28)] lg:min-h-[540px]">

                <x-bg-image src="images/portal-couple.jpg" />
                <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(180deg,rgba(70,25,40,.14)_0%,rgba(92,19,46,.62)_55%,rgba(92,19,46,.88)_100%)]"></div>

                <div class="relative z-10 flex flex-1 flex-col px-[26px] pb-[22px] pt-6">
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-white/20 px-[11px] py-1.5 text-[9.5px] font-bold uppercase tracking-[.07em] backdrop-blur-md">
                        <x-icon name="heart" :size="11" /> For Couples &amp; Planners
                    </span>

                    <h2 class="mb-3 mt-5 max-w-[290px] font-serif text-[27px] font-semibold leading-[1.15] sm:text-[31px]">
                        Begin your sacred celebration together.
                    </h2>
                    <p class="max-w-[300px] text-[12.5px] leading-[1.6] text-white/90">
                        Set up your couple profile and preliminary celebration details to unlock curated Sri Lankan vendors, budgets, and RSVP tools.
                    </p>

                    <ul class="mt-6 space-y-2.5 text-[11.5px] text-white/90">
                        <li class="flex items-center gap-2.5">
                            <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-white/20 text-gold-bg">
                                <x-icon name="check" :size="11" />
                            </span>
                            1,200+ vetted island-wide wedding artisans
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-white/20 text-gold-bg">
                                <x-icon name="check" :size="11" />
                            </span>
                            Poruwa, nekath &amp; multi-day itinerary planner
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-white/20 text-gold-bg">
                                <x-icon name="check" :size="11" />
                            </span>
                            LKR budget guard &amp; guest RSVP command center
                        </li>
                    </ul>

                    <div class="mt-auto pt-6">
                        <div class="rounded-xl border border-white/20 bg-white/15 p-4 backdrop-blur-md">
                            <div class="flex items-center gap-3">
                                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-white/20 text-gold-bg">
                                    <x-icon name="sparkles" :size="17" />
                                </span>
                                <div>
                                    <strong class="block text-[11.5px] font-bold">Instant Couple Workspace</strong>
                                    <small class="block text-[10.5px] text-white/80">Your wedding record is created automatically</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </aside>

            {{-- Right: registration card --}}
            <div class="flex flex-col gap-3.5">
                <div class="rounded-[14px] bg-white px-5 pb-6 pt-[26px] shadow-[0_12px_32px_rgba(92,19,46,.08),0_1px_3px_rgba(92,19,46,.06)] sm:px-[26px]">
                    <div class="flex flex-wrap items-center justify-between gap-x-3 text-[9.5px] uppercase tracking-[.08em]">
                        <span class="inline-flex items-center gap-1.5 font-bold text-[#6b5a3c]">
                            <i class="inline-block size-1.5 rounded-full bg-wine-dark"></i> Couple Account Vault
                        </span>
                        <span class="text-[10px] normal-case tracking-[.02em] text-muted-2">Protocol ID #WS-CP</span>
                    </div>

                    <h1 class="mb-1 mt-1.5 font-serif text-[25px] font-semibold leading-[1.2] text-wine sm:text-[29px]">
                        Create Your Wedding Workspace
                    </h1>
                    <p class="text-[12.5px] text-muted">
                        Register your Bride &amp; Groom account and initialize your celebration details in one step.
                    </p>

                    <form method="POST" action="{{ route('register.store') }}" class="mt-5 space-y-4" novalidate>
                        @csrf

                        @if ($errors->any())
                            <div role="alert" class="rounded-lg border border-[#f5c2c7] bg-[#fde3e3] px-3.5 py-2.5 text-[11.5px] font-medium text-[#b3303f]">
                                Please review the highlighted fields below and try again.
                            </div>
                        @endif

                        {{-- Partner names --}}
                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div>
                                <label for="bride_name" class="{{ $labelCls }}">
                                    <span>Bride's Name <span class="text-[#c43d4b]">*</span></span>
                                </label>
                                <div class="{{ $fieldWrap }} @error('bride_name') border-[#c43d4b] @else border-transparent @enderror">
                                    <x-icon name="user" :size="15" class="text-[#4a3a3f]" />
                                    <input id="bride_name" type="text" name="bride_name" value="{{ old('bride_name') }}"
                                           placeholder="e.g. Shenali Perera" autocomplete="given-name" required
                                           class="{{ $inputCls }}">
                                </div>
                                @error('bride_name')
                                    <p class="{{ $errorCls }}">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="groom_name" class="{{ $labelCls }}">
                                    <span>Groom's Name <span class="text-[#c43d4b]">*</span></span>
                                </label>
                                <div class="{{ $fieldWrap }} @error('groom_name') border-[#c43d4b] @else border-transparent @enderror">
                                    <x-icon name="user" :size="15" class="text-[#4a3a3f]" />
                                    <input id="groom_name" type="text" name="groom_name" value="{{ old('groom_name') }}"
                                           placeholder="e.g. Dinuka Jayawardena" required
                                           class="{{ $inputCls }}">
                                </div>
                                @error('groom_name')
                                    <p class="{{ $errorCls }}">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Email & Phone --}}
                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div>
                                <label for="email" class="{{ $labelCls }}">
                                    <span>Account Email <span class="text-[#c43d4b]">*</span></span>
                                </label>
                                <div class="{{ $fieldWrap }} @error('email') border-[#c43d4b] @else border-transparent @enderror">
                                    <x-icon name="mail" :size="15" class="text-[#4a3a3f]" />
                                    <input id="email" type="email" name="email" value="{{ old('email') }}"
                                           placeholder="couple@example.lk" autocomplete="email" required
                                           class="{{ $inputCls }}">
                                </div>
                                @error('email')
                                    <p class="{{ $errorCls }}">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="phone" class="{{ $labelCls }}">
                                    <span>Mobile Number <span class="text-[#c43d4b]">*</span></span>
                                </label>
                                <div class="{{ $fieldWrap }} @error('phone') border-[#c43d4b] @else border-transparent @enderror">
                                    <x-icon name="headset" :size="15" class="text-[#4a3a3f]" />
                                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}"
                                           placeholder="+94 77 123 4567" autocomplete="tel" required
                                           class="{{ $inputCls }}">
                                </div>
                                @error('phone')
                                    <p class="{{ $errorCls }}">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Password & Confirmation --}}
                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div>
                                <label for="password" class="{{ $labelCls }}">
                                    <span>Master Password <span class="text-[#c43d4b]">*</span></span>
                                </label>
                                <div class="{{ $fieldWrap }} @error('password') border-[#c43d4b] @else border-transparent @enderror">
                                    <x-icon name="lock" :size="15" class="text-[#4a3a3f]" />
                                    <input id="password" type="password" name="password"
                                           placeholder="Min. 8 characters" autocomplete="new-password" required
                                           class="{{ $inputCls }}">
                                    <button type="button" data-toggle-pw="password" class="inline-flex p-0.5 text-[#4a3a3f] transition hover:text-wine" aria-label="Show or hide password">
                                        <x-icon name="eye" :size="15" />
                                    </button>
                                </div>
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
                                           placeholder="Re-enter password" autocomplete="new-password" required
                                           class="{{ $inputCls }}">
                                    <button type="button" data-toggle-pw="password_confirmation" class="inline-flex p-0.5 text-[#4a3a3f] transition hover:text-wine" aria-label="Show or hide confirm password">
                                        <x-icon name="eye" :size="15" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Celebration divider --}}
                        <div class="flex items-center gap-3 pt-1 text-[9.5px] font-bold uppercase tracking-[.1em] text-muted-2 before:h-px before:flex-1 before:bg-line after:h-px after:flex-1 after:bg-line">
                            <span>Celebration Overview</span>
                        </div>

                        {{-- Wedding Date & Ceremony Type --}}
                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div>
                                <label for="wedding_date" class="{{ $labelCls }}">
                                    <span>Wedding Date</span>
                                    <span class="text-[10px] font-normal text-muted-2">Optional</span>
                                </label>
                                <div class="{{ $fieldWrap }} @error('wedding_date') border-[#c43d4b] @else border-transparent @enderror">
                                    <x-icon name="calendar" :size="15" class="text-[#4a3a3f]" />
                                    <input id="wedding_date" type="date" name="wedding_date" value="{{ old('wedding_date') }}"
                                           min="{{ now()->toDateString() }}"
                                           class="{{ $inputCls }} cursor-pointer">
                                </div>
                                @error('wedding_date')
                                    <p class="{{ $errorCls }}">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="ceremony_type" class="{{ $labelCls }}">
                                    <span>Ceremony Style <span class="text-[#c43d4b]">*</span></span>
                                </label>
                                <div class="relative {{ $fieldWrap }} @error('ceremony_type') border-[#c43d4b] @else border-transparent @enderror">
                                    <x-icon name="flame" :size="15" class="text-[#4a3a3f]" />
                                    <select id="ceremony_type" name="ceremony_type" required
                                            class="h-full min-w-0 flex-1 cursor-pointer appearance-none border-0 bg-transparent pr-6 text-[12.5px] text-ink outline-none">
                                        @foreach ($ceremonyTypes as $value => $label)
                                            <option value="{{ $value }}" @selected(old('ceremony_type', 'poruwa') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <x-icon name="chevron-down" :size="14" class="pointer-events-none absolute right-3 text-muted" />
                                </div>
                                @error('ceremony_type')
                                    <p class="{{ $errorCls }}">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Location & Venue --}}
                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div>
                                <label for="location" class="{{ $labelCls }}">
                                    <span>Preferred District</span>
                                    <span class="text-[10px] font-normal text-muted-2">Optional</span>
                                </label>
                                <div class="relative {{ $fieldWrap }} @error('location') border-[#c43d4b] @else border-transparent @enderror">
                                    <x-icon name="map-pin" :size="15" class="text-[#4a3a3f]" />
                                    <select id="location" name="location"
                                            class="h-full min-w-0 flex-1 cursor-pointer appearance-none border-0 bg-transparent pr-6 text-[12.5px] text-ink outline-none">
                                        <option value="">Select district (Island-wide)</option>
                                        @foreach ($locations as $value => $label)
                                            <option value="{{ $value }}" @selected(old('location') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <x-icon name="chevron-down" :size="14" class="pointer-events-none absolute right-3 text-muted" />
                                </div>
                                @error('location')
                                    <p class="{{ $errorCls }}">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="venue_name" class="{{ $labelCls }}">
                                    <span>Venue Name</span>
                                    <span class="text-[10px] font-normal text-muted-2">Optional</span>
                                </label>
                                <div class="{{ $fieldWrap }} @error('venue_name') border-[#c43d4b] @else border-transparent @enderror">
                                    <x-icon name="building" :size="15" class="text-[#4a3a3f]" />
                                    <input id="venue_name" type="text" name="venue_name" value="{{ old('venue_name') }}"
                                           placeholder="e.g. Heritance Tea Factory"
                                           class="{{ $inputCls }}">
                                </div>
                                @error('venue_name')
                                    <p class="{{ $errorCls }}">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Guest Count & Estimated Budget --}}
                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div>
                                <label for="guest_count_target" class="{{ $labelCls }}">
                                    <span>Estimated Guests</span>
                                    <span class="text-[10px] font-normal text-muted-2">Optional</span>
                                </label>
                                <div class="{{ $fieldWrap }} @error('guest_count_target') border-[#c43d4b] @else border-transparent @enderror">
                                    <x-icon name="users" :size="15" class="text-[#4a3a3f]" />
                                    <input id="guest_count_target" type="number" name="guest_count_target" min="1" max="5000"
                                           value="{{ old('guest_count_target') }}" placeholder="e.g. 250"
                                           class="{{ $inputCls }}">
                                </div>
                                @error('guest_count_target')
                                    <p class="{{ $errorCls }}">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="total_budget" class="{{ $labelCls }}">
                                    <span>Estimated Budget (LKR)</span>
                                    <span class="text-[10px] font-normal text-muted-2">Optional</span>
                                </label>
                                <div class="{{ $fieldWrap }} @error('total_budget') border-[#c43d4b] @else border-transparent @enderror">
                                    <x-icon name="wallet" :size="15" class="text-[#4a3a3f]" />
                                    <input id="total_budget" type="number" name="total_budget" min="0" step="1000"
                                           value="{{ old('total_budget') }}" placeholder="e.g. 4500000"
                                           class="{{ $inputCls }}">
                                </div>
                                @error('total_budget')
                                    <p class="{{ $errorCls }}">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg">
                            Create Couple Workspace <x-icon name="arrow-right" :size="14" />
                        </button>
                    </form>

                    <div class="mt-[18px] flex flex-wrap items-center justify-between gap-2 text-[11.5px] text-muted">
                        <span>Already have an account? <a href="{{ route('login') }}" class="link-strong">Log In</a></span>
                        <a href="{{ route('portal.index') }}" class="link-strong">Switch Portal</a>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span class="pill bg-[#f0e6e4] px-3 py-[7px] text-[10px]">
                        <x-icon name="headset" :size="12" />
                        <span>Concierge Hotline: <strong class="font-bold text-ink">+94 11 750 2025</strong></span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-[9.5px] text-muted">
                        <x-icon name="lock" :size="12" />
                        <span>256-bit SSL Bank-Grade Encryption &bull; GDPR &amp; Privacy Compliant</span>
                    </span>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-toggle-pw'));
            if (input) {
                input.type = input.type === 'password' ? 'text' : 'password';
            }
        });
    });
</script>
@endpush
