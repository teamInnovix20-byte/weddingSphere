@extends('layouts.guest')

@section('title', ($wedding->bride_name ?: 'The Bride').' & '.($wedding->groom_name ?: 'The Groom').' — Your Invitation')

@section('head_fonts')
    @if ($googleFonts)
        <link href="https://fonts.googleapis.com/css2?family={{ $googleFonts }}&display=swap" rel="stylesheet">
    @endif
@endsection

@section('content')
    <div class="mx-auto w-[min(1040px,100%-32px)] pb-14 pt-6">

        <div class="mb-4 flex flex-col justify-between gap-1 rounded-xl bg-white px-4 py-2.5 text-[10px] shadow-2xs sm:flex-row sm:items-center">
            <p class="inline-flex items-center gap-2 font-bold uppercase tracking-[.06em] text-ink">
                <span class="size-1.5 rounded-full bg-[#2f9e5b]"></span>
                <x-ws.icon name="shield-check" :size="12" class="text-[#2f7544]" /> Encrypted Guest Token Verified:
                <span class="font-mono text-wine">#{{ mb_strtoupper(mb_substr($party->invitation_token, 0, 12)) }}</span>
            </p>
            <p class="text-muted">
                Prepared for <b class="text-wine">{{ $party->display_name }}</b>
                <span class="mx-1">•</span> Zero sign-in required
            </p>
        </div>

        <div class="overflow-hidden rounded-3xl border border-[#ecd9d5] shadow-xl shadow-[#5c132e]/5">
            @include('invitation.shell', [
                'schema' => $schema,
                'wedding' => $wedding,
                'party' => $party,
                'guests' => $guests,
                'assets' => $assets,
                'dietaryOptions' => $dietaryOptions,
                'transportOptions' => $transportOptions,
                'isPreview' => false,
                'submitted' => $submitted,
            ])
        </div>

        <p class="mt-5 text-center text-[10px] text-muted">
            Sent with love through <b class="text-wine-dark">WeddingSphere</b> · This private link is unique to your household.
        </p>
    </div>
@endsection
