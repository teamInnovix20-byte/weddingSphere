@extends('layouts.dashboard')

@section('title', 'Wedding Summary - WeddingSphere')
@section('nav', 'Reports')

@section('content')
@php
    $link = fn (string $r) => \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';

    $events = [
        ['title' => 'Main Poruwa Ceremony & Reception', 'place' => 'Heritance Tea Factory, Nuwara Eliya', 'date' => 'Dec 18, 2025',
         'guests' => '280', 'vendors' => '7 of 11', 'budget' => 'LKR 3.50M', 'progress' => 72, 'status' => ['green', 'Confirmed'], 'tone' => 'rose'],
        ['title' => 'Homecoming Gala', 'place' => 'Cinnamon Grand, Colombo', 'date' => 'Dec 22, 2025',
         'guests' => '220', 'vendors' => '3 of 8', 'budget' => 'LKR 1.80M', 'progress' => 48, 'status' => ['gold', 'In planning'], 'tone' => 'gold'],
        ['title' => 'Registration & Blessings', 'place' => 'Mount Lavinia, Colombo', 'date' => 'Nov 20, 2025',
         'guests' => '45', 'vendors' => '1 of 4', 'budget' => 'LKR 450K', 'progress' => 25, 'status' => ['gray', 'Draft'], 'tone' => 'gray'],
    ];

    $details = [
        ['Theme', 'Kandyan heritage with a modern floral style'],
        ['Ceremony time', '9:42 AM (auspicious time)'],
        ['Languages', 'English and Sinhala'],
        ['Wedding coordinator', 'Dilshan Perera · +94 11 750 9900'],
    ];

    $documents = [
        ['Signed contracts', '7 of 7', 'file-text', $link('workspace.bookings.index')],
        ['Invoices', '5 this season', 'receipt', $link('workspace.bookings.invoices')],
        ['Guest list', '280 guests', 'users', $link('workspace.guests')],
        ['Checklist', '34 of 48 done', 'list-checks', $link('workspace.checklist')],
    ];
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">

    <x-ws.page-header eyebrow="Reports · Wedding Summary" title="Wedding Summary"
        subtitle="Your celebrations, dates and the main numbers in one place.">
        <x-ws.btn icon="download" onclick="showToast('Preparing your summary…', 'info')">Download Summary</x-ws.btn>
    </x-ws.page-header>

    <x-ws.report-tabs active="wedding-summary" />

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-ws.stat-card label="Wedding Events" value="3" icon="heart" iconTone="rose" sub="2 confirmed, 1 draft" />
        <x-ws.stat-card label="Guests Invited" value="280" icon="users" iconTone="rose" sub="215 attending" subTone="green" />
        <x-ws.stat-card label="Vendors Booked" value="7 of 11" icon="store" iconTone="gold" sub="4 still to confirm" subTone="gold" />
        <x-ws.stat-card label="Days to Go" value="184" icon="clock" iconTone="green" sub="Until the Poruwa ceremony" />
    </div>

    <div class="grid items-start gap-5 xl:grid-cols-[1fr_360px]">

        {{-- Events --}}
        <div class="space-y-4">
            @foreach ($events as $event)
                <x-ws.card class="p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#f3dfdc] text-wine">
                                <x-ws.icon name="rings" :size="18" />
                            </span>
                            <div>
                                <h2 class="font-serif text-[19px] font-semibold leading-tight text-wine-dark">{{ $event['title'] }}</h2>
                                <p class="text-[11px] text-muted">{{ $event['place'] }}</p>
                            </div>
                        </div>
                        <x-ws.badge :tone="$event['status'][0]" class="normal-case">{{ $event['status'][1] }}</x-ws.badge>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach ([['Date', $event['date']], ['Guests', $event['guests']], ['Vendors', $event['vendors']], ['Budget', $event['budget']]] as [$label, $value])
                            <div class="rounded-lg bg-[#fbf3f1] px-3 py-2">
                                <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">{{ $label }}</p>
                                <p class="mt-0.5 text-[12px] font-semibold text-ink">{{ $value }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-3 flex items-center gap-3">
                        <x-ws.progress :value="$event['progress']" class="flex-1" />
                        <span class="shrink-0 text-[10.5px] font-semibold text-muted">{{ $event['progress'] }}% planned</span>
                    </div>
                </x-ws.card>
            @endforeach
        </div>

        {{-- Side details --}}
        <div class="space-y-5">
            <x-ws.card class="p-5">
                <x-ws.card-header icon="sparkles" tone="gold" title="Key Details" sub="The basics every vendor works from" />
                <dl class="mt-4 space-y-2.5">
                    @foreach ($details as [$label, $value])
                        <div class="flex items-start justify-between gap-3 rounded-lg bg-[#fbf3f1] px-3 py-2">
                            <dt class="text-[10px] font-bold uppercase tracking-[.06em] text-muted">{{ $label }}</dt>
                            <dd class="text-right text-[11px] font-medium text-ink">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-ws.card>

            <x-ws.card class="p-5">
                <x-ws.card-header icon="file-text" tone="rose" title="Documents" sub="Everything saved for this wedding" />
                <div class="mt-4 space-y-2">
                    @foreach ($documents as [$label, $note, $icon, $url])
                        <a href="{{ $url }}" class="flex items-center justify-between gap-3 rounded-lg border border-line/60 bg-[#fff9f8] px-3 py-2.5 transition hover:border-wine/30 hover:bg-bg-soft">
                            <span class="flex items-center gap-2.5">
                                <span class="flex size-7 items-center justify-center rounded-lg bg-white text-wine"><x-ws.icon :name="$icon" :size="13" /></span>
                                <span>
                                    <span class="block text-[11.5px] font-semibold text-ink">{{ $label }}</span>
                                    <span class="block text-[10px] text-muted">{{ $note }}</span>
                                </span>
                            </span>
                            <x-ws.icon name="chevron-right" :size="13" class="text-muted" />
                        </a>
                    @endforeach
                </div>
            </x-ws.card>
        </div>
    </div>
</div>
@endsection
