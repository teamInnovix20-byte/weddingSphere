@php
    $target = $props['target_date'] ?: $wedding->wedding_date?->toDateString();
@endphp

@if ($target)
    <x-invitation.block :settings="$settings">
        <div data-inv-countdown data-target="{{ $target }}T00:00:00" class="mx-auto max-w-xl">
            @if ($props['label'])
                <p class="text-[10px] font-bold uppercase tracking-[.2em]" style="color: var(--inv-accent)">
                    {{ $props['label'] }}
                </p>
            @endif

            <div class="mt-4 grid grid-cols-4 gap-2 sm:gap-3">
                @foreach (['days' => 'Days', 'hours' => 'Hours', 'minutes' => 'Minutes', 'seconds' => 'Seconds'] as $unit => $label)
                    <div class="rounded-2xl border border-[var(--inv-metallic)]/30 bg-[var(--inv-soft)] px-2 py-3">
                        <p class="text-[26px] font-semibold leading-none sm:text-[32px]" data-unit="{{ $unit }}" style="font-family: var(--inv-display); color: var(--inv-accent)">
                            {{ $unit === 'days' ? '00' : '00' }}
                        </p>
                        <p class="mt-1 text-[8.5px] font-bold uppercase tracking-[.14em] text-[var(--inv-ink)]/55">{{ $label }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        <script>
            (() => {
                const root = document.currentScript?.previousElementSibling?.matches('[data-inv-countdown]')
                    ? document.currentScript.previousElementSibling
                    : document.querySelector('[data-inv-countdown]');
                if (!root) return;
                const target = new Date(root.dataset.target).getTime();
                const units = {
                    days: root.querySelector('[data-unit="days"]'),
                    hours: root.querySelector('[data-unit="hours"]'),
                    minutes: root.querySelector('[data-unit="minutes"]'),
                    seconds: root.querySelector('[data-unit="seconds"]'),
                };
                const pad = (value) => String(Math.max(0, value)).padStart(2, '0');
                const tick = () => {
                    const diff = Math.max(0, target - Date.now());
                    const totalSeconds = Math.floor(diff / 1000);
                    units.days.textContent = pad(Math.floor(totalSeconds / 86400));
                    units.hours.textContent = pad(Math.floor((totalSeconds % 86400) / 3600));
                    units.minutes.textContent = pad(Math.floor((totalSeconds % 3600) / 60));
                    units.seconds.textContent = pad(totalSeconds % 60);
                };
                tick();
                setInterval(tick, 1000);
            })();
        </script>
    </x-invitation.block>
@endif
