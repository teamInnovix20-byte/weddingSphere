{{--
    Settings card (Profile & Identity look: white card + icon-tile heading).
    Usage:
        <x-st-card title="Two-Step Verification" desc="..." icon="shield-check" tone="green">
            ...body...
            <x-slot:aside><button class="pp-btn">...</button></x-slot:aside>
        </x-st-card>

    tone = wine | green  (colour of the little icon tile)
--}}
@props([
    'title' => null,
    'desc' => null,
    'icon' => null,
    'tone' => 'wine',
    'aside' => null,
])

<section {{ $attributes->class(['pp-card']) }}>
    @if ($title)
        <header class="pp-sec-head">
            <div class="pp-sec-title">
                @if ($icon)
                    <span class="pp-sec-ico pp-sec-ico--{{ $tone }}"><x-pf-icon :name="$icon" :size="17" /></span>
                @endif
                <div>
                    <h3 class="st-card-title">{{ $title }}</h3>
                    @if ($desc)
                        <p class="st-card-desc">{{ $desc }}</p>
                    @endif
                </div>
            </div>

            @if ($aside)
                <div class="st-head-aside">{{ $aside }}</div>
            @endif
        </header>
    @endif

    {{ $slot }}
</section>
