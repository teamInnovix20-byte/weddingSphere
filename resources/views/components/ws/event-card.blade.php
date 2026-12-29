{{--
    One ceremony / event card (photo on the left, details on the right).
    Pass a single array:  <x-ws.event-card :event="$event" />

    Keys:  status (active|planning|draft), status_label, date [MON, DD, YYYY], iso (for sorting),
           days_left, img, grad, place, time, title, desc,
           stats [[label, value, tone]], bar [label, value, percent, tone, right_label],
           locked, pending, actions (see below)
    tone = wine | green | gold | ink
--}}
@props(['event'])
@php
    $e = $event;
    $draft = ($e['status'] ?? '') === 'draft';
    $statusTone = ['active' => 'bg-[#2f7544] text-white', 'planning' => 'bg-[#e0a030] text-white', 'draft' => 'bg-black/45 text-white'][$e['status']] ?? 'bg-black/45 text-white';
    $valTone = ['wine' => 'text-wine-dark', 'green' => 'text-[#2f7544]', 'gold' => 'text-[#c47a14]', 'ink' => 'text-ink'];
    $barTone = ['wine' => 'bg-wine-dark', 'gold' => 'bg-[#8a5a1d]', 'gray' => 'bg-[#8a7a7e]', 'rose' => 'bg-[#c43d4b]'];
@endphp
<article data-event data-status="{{ $e['status'] }}" data-date="{{ $e['iso'] }}"
         class="group overflow-hidden rounded-xl border {{ ! empty($e['is_over_budget']) ? 'border-[#e7b7bd]' : 'border-line/80' }} bg-white shadow-2xs transition duration-200 hover:-translate-y-0.5 hover:shadow-md sm:grid sm:grid-cols-[minmax(240px,36%)_1fr]">

    {{-- photo --}}
    <div class="relative min-h-52 overflow-hidden bg-gradient-to-br {{ $e['grad'] }} sm:min-h-[300px]">
        <x-bg-image :src="$e['img']" />
        <span class="absolute inset-0 bg-gradient-to-t from-black/45 via-transparent to-black/10"></span>
        <div class="absolute left-3 top-3 rounded-lg bg-white px-2.5 py-1.5 text-center leading-none shadow-md">
            <p class="text-[9px] font-bold uppercase tracking-[.06em] text-muted">{{ $e['date'][0] }}</p>
            <p class="font-serif text-[20px] font-semibold text-wine-dark">{{ $e['date'][1] }}</p>
            <p class="text-[9px] font-semibold text-muted">{{ $e['date'][2] }}</p>
        </div>
        <span class="absolute bottom-3 left-3 inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10.5px] font-semibold backdrop-blur-sm {{ $statusTone }}">
            @if ($draft)<x-ws.icon name="pen" :size="11" />@else<span class="size-1.5 rounded-full bg-white"></span>@endif {{ $e['status_label'] }}
        </span>
        <span class="absolute bottom-3 right-3 rounded-md bg-black/55 px-2 py-1 text-[10.5px] font-medium text-white backdrop-blur-sm">{{ $e['days_left'] }}</span>
    </div>

    {{-- details --}}
    <div class="flex min-w-0 flex-col p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#8a6410]"><x-ws.icon name="map-pin" :size="12" /> {{ $e['place'] }}</p>
            <span class="rounded-md bg-[#f3e9e6] px-2 py-1 text-[10px] font-semibold text-ink">{{ $e['time'] }}</span>
        </div>
        <h3 class="mt-2 font-serif text-[22px] font-semibold leading-snug text-wine-dark">{{ $e['title'] }}</h3>
        <p class="mt-1 text-[12px] leading-relaxed text-muted">{{ $e['desc'] }}</p>

        <dl class="mt-4 grid grid-cols-3 gap-3 rounded-lg bg-[#fbf1ef] px-4 py-3">
            @foreach ($e['stats'] as [$l, $v, $t])
                <div><dt class="text-[10px] text-muted">{{ $l }}</dt><dd class="font-serif text-[18px] font-semibold {{ $valTone[$t] ?? 'text-ink' }}">{{ $v }}</dd></div>
            @endforeach
        </dl>

        <div class="mt-4">
            <div class="flex items-center justify-between gap-2 text-[10.5px]">
                <span class="font-medium text-ink">{{ $e['bar'][0] }}</span>
                <span class="font-semibold {{ ! empty($e['is_over_budget']) ? 'text-[#b3262f]' : ($draft ? 'text-ink' : 'text-wine-dark') }}">{{ $e['bar'][1] }}</span>
            </div>
            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-[#f1e4e1]"><div class="h-full rounded-full {{ $barTone[$e['bar'][3]] ?? 'bg-wine-dark' }}" style="width: {{ $e['bar'][2] }}%"></div></div>
            @if (! $draft)
                <p class="mt-1.5 flex flex-wrap justify-between gap-x-3 text-[10.5px]">
                    <span class="text-muted">Locked: {{ $e['locked'] }}</span>
                    <span class="font-medium {{ ! empty($e['is_over_budget']) ? 'text-[#b3262f]' : 'text-[#c47a14]' }}">{{ $e['pending'] }}</span>
                </p>
            @endif
        </div>

        <div class="mt-auto flex flex-wrap items-center justify-between gap-3 pt-4">
            <div class="flex flex-wrap items-center gap-2">
                @if ($draft)
                    <x-ws.btn variant="soft" size="sm" href="{{ $e['workspace_url'] ?? '#' }}" iconRight="arrow-right">Open Workspace</x-ws.btn>
                    @if (! empty($e['delete_url']))
                        <form method="POST" action="{{ $e['delete_url'] }}" onsubmit="return confirm('Delete this draft event? This cannot be undone.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-2 text-[11.5px] font-semibold text-[#c43d4b] hover:underline cursor-pointer">Delete Draft</button>
                        </form>
                    @endif
                @else
                    <x-ws.btn variant="primary" size="sm" href="{{ $e['workspace_url'] ?? '#' }}">View Full Workspace</x-ws.btn>
                @endif

                @if (! empty($e['budget_update_url']))
                    <button type="button"
                            data-open-budget-modal
                            data-budget-action="{{ $e['budget_update_url'] }}"
                            data-wedding-title="{{ $e['title'] }}"
                            data-wedding-budget="{{ $e['total_budget'] ?? 0 }}"
                            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-chip px-3 text-[11.5px] font-semibold text-wine-dark transition hover:bg-[#ead8d5] cursor-pointer">
                        <x-ws.icon name="wallet" :size="13" /> {{ $e['edit_label'] ?? 'Edit Budget Limit' }}
                    </button>
                @endif
            </div>
            <div class="flex items-center gap-1 text-muted">
                @if (! empty($e['is_over_budget']))
                    <span class="inline-flex items-center gap-1 rounded-full bg-[#fde3e3] px-2.5 py-0.5 text-[10px] font-bold text-[#9e2230]">
                        <x-ws.icon name="circle-alert" :size="11" /> Over Budget
                    </span>
                @elseif ($draft)
                    <span class="rounded-md p-1.5" title="Draft event"><x-ws.icon name="eye" :size="15" class="opacity-50" /></span>
                @endif
            </div>
        </div>
    </div>
</article>
