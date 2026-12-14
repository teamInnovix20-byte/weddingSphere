@extends('layouts.guest')

@section('title', ($wedding->bride_name ?: 'The Bride').' & '.($wedding->groom_name ?: 'The Groom').' — Your Invitation')

@section('head_fonts')
    @if ($googleFonts)
        <link href="https://fonts.googleapis.com/css2?family={{ $googleFonts }}&display=swap" rel="stylesheet">
    @endif
@endsection

@section('content')
    <div class="mx-auto w-[min(1040px,100%-32px)] pb-14 pt-6">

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
