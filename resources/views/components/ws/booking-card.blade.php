{{--
    One booking row (photo, status badges, title, meta line, amount + actions).
    Usage: <x-ws.booking-card :booking="$booking" />

    Keys: status (pending|confirmed|completed|cancelled), ref, img, grad, badges [[tone,label,icon|null]],
          cat, title, desc, meta [[icon,text,tone]], amount_label, amount, note [text,tone],
          actions [[variant,label,icon|null,href|null,toast|null]]
    action variant = soft | primary | gold | ghost | gold-dark
--}}
@props(['booking'])
@php
    $b = $booking;
    $noteTone = ['gold' => 'text-[#c47a14]', 'green' => 'text-[#2f7544]', 'muted' => 'text-muted', 'ink' => 'text-ink'];
    $metaTone = ['muted' => 'text-muted', 'gold' => 'text-[#c47a14]'];
@endphp
<article data-booking data-status="{{ $b['status'] }}" data-cat="{{ $b['cat_key'] }}" data-date="{{ $b['iso'] }}"
         class="flex flex-col gap-4 rounded-xl border border-line/80 bg-white p-4 shadow-2xs transition duration-200 hover:-translate-y-0.5 hover:border-wine/20 hover:shadow-md md:flex-row md:items-center md:gap-5 md:p-5">

    <div class="relative h-36 w-full shrink-0 overflow-hidden rounded-lg bg-gradient-to-br {{ $b['grad'] }} md:w-[190px]">
        <x-bg-image :src="$b['img']" />
        <span class="absolute bottom-2 left-2 rounded bg-black/60 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-white backdrop-blur-sm">{{ $b['ref'] }}</span>
    </div>

    <div class="min-w-0 flex-1">
        <p class="flex flex-wrap items-center gap-2">
            @foreach ($b['badges'] as [$tone, $label, $icon])
                <x-ws.badge :tone="$tone" :icon="$icon" class="!text-[9.5px]">{{ $label }}</x-ws.badge>
            @endforeach
            <span class="text-[11px] font-medium text-[#8a6410]">{{ $b['cat'] }}</span>
        </p>
        <h3 class="mt-1.5 font-serif text-[21px] font-semibold leading-snug text-wine-dark">{{ $b['title'] }}</h3>
        <p class="mt-0.5 text-[12px] text-muted">{{ $b['desc'] }}</p>
        <p class="mt-3 flex flex-wrap gap-x-5 gap-y-1.5 text-[11px]">
            @foreach ($b['meta'] as [$icon, $text, $tone])
                <span class="inline-flex items-center gap-1.5 {{ $metaTone[$tone] ?? 'text-muted' }}"><x-ws.icon :name="$icon" :size="13" /> {{ $text }}</span>
            @endforeach
        </p>
    </div>

    <div class="shrink-0 md:min-w-[230px] md:text-right">
        <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">{{ $b['amount_label'] }}</p>
        <p class="font-serif text-[22px] font-semibold leading-tight {{ ($b['status'] ?? '') === 'completed' ? 'text-ink' : 'text-wine-dark' }}">{{ $b['amount'] }}</p>
        <p class="text-[11px] font-medium {{ $noteTone[$b['note'][1]] ?? 'text-muted' }}">{!! $b['note'][0] !!}</p>
        <div class="mt-3 flex flex-wrap gap-2 md:justify-end">
            @foreach ($b['actions'] as [$variant, $label, $icon, $href, $toast])
                @php $click = $toast ? "showToast('".addslashes($toast)."', 'info')" : null; @endphp
                @if ($variant === 'ghost')
                    <button type="button" class="rounded-lg px-3 py-2 text-[12px] font-semibold text-ink transition hover:bg-chip hover:text-wine" onclick="{{ $click }}">{{ $label }}</button>
                @elseif ($variant === 'gold-dark')
                    <x-ws.btn :icon="$icon" :href="$href" :onclick="$click" class="!bg-[#7a5a14] !text-white hover:!bg-[#684c0f]">{{ $label }}</x-ws.btn>
                @else
                    <x-ws.btn :variant="$variant" :icon="$icon" :href="$href" :onclick="$click">{{ $label }}</x-ws.btn>
                @endif
            @endforeach
        </div>
    </div>
</article>
