@extends('layouts.guest')

@section('title', 'Invitation Preview — WeddingSphere')

@section('head_fonts')
    @if ($googleFonts)
        <link href="https://fonts.googleapis.com/css2?family={{ $googleFonts }}&display=swap" rel="stylesheet">
    @endif
@endsection

@section('content')
    <div class="min-h-[70vh] bg-[#efe8e5] pb-12 pt-4">
        <div class="mx-auto mb-4 flex w-[min(1040px,100%-32px)] flex-wrap items-center justify-between gap-2 rounded-xl bg-[#5c132e] px-4 py-2.5 text-[10.5px] font-semibold text-white shadow-sm">
            <span class="inline-flex items-center gap-2">
                <x-ws.icon name="eye" :size="13" /> Live preview of your saved draft
            </span>
            <span class="text-white/70">Only guests see the published version</span>
        </div>

        <div class="mx-auto w-[min(1040px,100%-32px)] overflow-hidden rounded-3xl border border-[#e2d3ce] shadow-xl shadow-[#5c132e]/10">
            @include('invitation.shell', [
                'schema' => $schema,
                'wedding' => $wedding,
                'party' => $party,
                'guests' => $guests,
                'assets' => $assets,
                'dietaryOptions' => $dietaryOptions,
                'transportOptions' => $transportOptions,
                'isPreview' => true,
                'submitted' => false,
            ])
        </div>
    </div>
@endsection
