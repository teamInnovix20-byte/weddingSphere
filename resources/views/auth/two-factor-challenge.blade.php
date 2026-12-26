@extends('layouts.app')

@section('title', 'Two-Factor Verification - WeddingSphere')

@section('content')
<section class="pb-[58px] pt-[26px]">
    <div class="ws-container max-w-[520px]">

        <div class="mb-4 text-[10.5px] text-muted">
            <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-[#4a3a3f] transition hover:-translate-x-0.5 hover:text-wine">
                <x-icon name="arrow-left" :size="12" /> Back to Sign In
            </a>
        </div>

        <div class="rounded-[14px] bg-white px-5 pb-6 pt-[26px] shadow-[0_12px_32px_rgba(92,19,46,.08),0_1px_3px_rgba(92,19,46,.06)] sm:px-[28px]">
            <div class="flex items-center gap-2 text-[9.5px] font-bold uppercase tracking-[.08em] text-[#6b5a3c]">
                <i class="inline-block size-1.5 rounded-full bg-wine-dark"></i> Two-Step Verification
            </div>

            <h1 class="mb-1 mt-1.5 font-serif text-[25px] font-semibold leading-[1.2] text-wine">Verify Your Sign-In</h1>
            <p class="text-[12.5px] text-muted">
                Enter the 6-digit code from your authenticator app for <strong class="text-ink">{{ $email }}</strong>, or use one of your single-use recovery codes.
            </p>

            <form method="POST" action="{{ route('two-factor.challenge.store') }}" class="mt-5" novalidate>
                @csrf

                <div class="mb-4">
                    <label for="code" class="mb-[7px] block text-[11px] font-semibold text-ink">Authenticator Code</label>
                    <div class="flex h-[42px] items-center gap-2.5 rounded-lg border bg-field px-3 transition focus-within:border-wine focus-within:bg-white focus-within:ring-[3px] focus-within:ring-wine/10 @error('code') border-[#c43d4b] @else border-transparent @enderror">
                        <x-icon name="lock" :size="15" class="text-[#4a3a3f]" />
                        <input id="code" type="text" name="code" value="{{ old('code') }}"
                               placeholder="123456" autocomplete="one-time-code" inputmode="numeric" autofocus
                               class="min-w-0 flex-1 border-0 bg-transparent text-[13px] tracking-[0.16em] text-ink outline-none placeholder:text-[#a3979a]">
                    </div>
                    @error('code')
                        <p class="mt-[5px] text-[10.5px] text-[#b3303f]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-4 flex items-center gap-3 text-[9px] font-semibold uppercase tracking-[.12em] text-muted-2 before:h-px before:flex-1 before:bg-line after:h-px after:flex-1 after:bg-line">
                    <span>Or use a recovery code</span>
                </div>

                <div class="mb-4">
                    <label for="recovery_code" class="mb-[7px] block text-[11px] font-semibold text-ink">Recovery Code (single-use)</label>
                    <div class="flex h-[42px] items-center gap-2.5 rounded-lg border bg-field px-3 transition focus-within:border-wine focus-within:bg-white focus-within:ring-[3px] focus-within:ring-wine/10 @error('recovery_code') border-[#c43d4b] @else border-transparent @enderror">
                        <x-icon name="shield-check" :size="15" class="text-[#4a3a3f]" />
                        <input id="recovery_code" type="text" name="recovery_code" value="{{ old('recovery_code') }}"
                               placeholder="XXXX-XXXX" autocomplete="off"
                               class="min-w-0 flex-1 border-0 bg-transparent text-[13px] uppercase tracking-[0.08em] text-ink outline-none placeholder:text-[#a3979a]">
                    </div>
                    @error('recovery_code')
                        <p class="mt-[5px] text-[10.5px] text-[#b3303f]">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary btn-lg">
                    Verify &amp; Sign In <x-icon name="arrow-right" :size="14" />
                </button>
            </form>
        </div>
    </div>
</section>
@endsection
