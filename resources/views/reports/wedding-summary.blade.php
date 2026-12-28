@extends('layouts.dashboard')

@section('title', 'Wedding Summary - WeddingSphere')
@section('nav', 'Reports')

@section('content')
@php
    // Database-backed: data comes from ReportService via ReportsController.
    $link = fn (string $r) => \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">

    <x-ws.page-header eyebrow="Reports · Wedding Summary" title="Wedding Summary"
        subtitle="Your celebrations, dates and the main numbers in one place.">
        <x-ws.btn icon="download" href="{{ route('workspace.reports.export', 'wedding-summary') }}">Download Summary</x-ws.btn>
    </x-ws.page-header>

    <x-ws.report-tabs active="wedding-summary" />

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-ws.stat-card label="Wedding Events" :value="number_format($stats['events'])" icon="heart" iconTone="rose" :sub="$stats['confirmed_events'].' confirmed'" />
        <x-ws.stat-card label="Guests Invited" :value="number_format($stats['invited'])" icon="users" iconTone="rose" :sub="number_format($stats['attending']).' attending'" subTone="green" />
        <x-ws.stat-card label="Vendors Booked" :value="number_format($stats['vendors_booked'])" icon="store" iconTone="gold" :sub="$stats['vendors_total'] ? $stats['vendors_total'].' booking requests' : 'No bookings yet'" />
        <x-ws.stat-card label="Days to Go" :value="number_format($stats['days_to_go'])" icon="clock" iconTone="green" sub="Until your next wedding date" />
    </div>

    <div class="grid items-start gap-5 xl:grid-cols-[1fr_360px]">

        {{-- Events --}}
        <div class="space-y-4">
            @forelse ($events as $event)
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
                        @foreach ([['Date', $event['date']], ['Guests', $event['guests'].' invited'], ['Vendors', $event['vendors_booked'].' booked'], ['Budget', $event['budget']]] as [$label, $value])
                            <div class="rounded-lg bg-[#fbf3f1] px-3 py-2">
                                <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">{{ $label }}</p>
                                <p class="mt-0.5 text-[12px] font-semibold text-ink">{{ $value }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-3 flex items-center gap-3">
                        <x-ws.progress :value="$event['progress']" class="flex-1" />
                        <span class="shrink-0 text-[10.5px] font-semibold text-muted">{{ $event['progress'] }}% planned{{ $event['tasks_total'] ? ' ('.$event['tasks_done'].' of '.$event['tasks_total'].' tasks)' : '' }}</span>
                    </div>
                </x-ws.card>
            @empty
                <x-ws.card class="p-6 text-center">
                    <p class="text-[13px] font-semibold text-ink">No weddings yet</p>
                    <p class="mt-1 text-[11px] text-muted">Add your wedding in My Weddings and its summary will appear here.</p>
                    <a href="{{ $link('workspace.weddings') }}" class="mt-3 inline-flex items-center gap-1 text-[11px] font-semibold text-wine hover:underline">
                        Open My Weddings <x-ws.icon name="arrow-right" :size="11" />
                    </a>
                </x-ws.card>
            @endforelse
        </div>

        {{-- Side details --}}
        <div class="space-y-5">
            <x-ws.card class="p-5">
                <x-ws.card-header icon="sparkles" tone="gold" title="Key Details" sub="The basics every vendor works from" />
                <dl class="mt-4 space-y-2.5">
                    @forelse ($details as [$label, $value])
                        <div class="flex items-start justify-between gap-3 rounded-lg bg-[#fbf3f1] px-3 py-2">
                            <dt class="text-[10px] font-bold uppercase tracking-[.06em] text-muted">{{ $label }}</dt>
                            <dd class="text-right text-[11px] font-medium text-ink">{{ $value }}</dd>
                        </div>
                    @empty
                        <p class="rounded-lg bg-[#fbf3f1] px-3 py-3 text-[11px] text-muted">No wedding details recorded yet.</p>
                    @endforelse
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
