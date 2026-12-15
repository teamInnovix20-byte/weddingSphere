@props(['motif' => 'none', 'opacity' => 0.06])

@if ($motif !== 'none')
    <svg class="pointer-events-none absolute inset-0 z-0 h-full w-full text-[var(--inv-metallic)]"
         style="opacity: {{ max(0, min(0.3, (float) $opacity)) }}"
         aria-hidden="true" focusable="false">
        <defs>
            <pattern id="inv-motif" width="96" height="96" patternUnits="userSpaceOnUse" patternTransform="rotate(0)">
                @switch($motif)
                    @case('lotus')
                        <path d="M48 30c7 8 7 18 0 26-7-8-7-18 0-26Z" fill="currentColor" opacity=".55"/>
                        <path d="M34 44c9-2 16 3 19 12-9 2-16-3-19-12Z" fill="currentColor" opacity=".4"/>
                        <path d="M62 44c-9-2-16 3-19 12 9 2 16-3 19-12Z" fill="currentColor" opacity=".4"/>
                        <circle cx="48" cy="72" r="2" fill="currentColor" opacity=".35"/>
                        @break

                    @case('jasmine')
                        @foreach ([0, 72, 144, 216, 288] as $angle)
                            <ellipse cx="48" cy="38" rx="4" ry="10" fill="currentColor" opacity=".4"
                                     transform="rotate({{ $angle }} 48 48)"/>
                        @endforeach
                        <circle cx="48" cy="48" r="3" fill="currentColor" opacity=".55"/>
                        @break

                    @case('fern')
                        <path d="M30 78C40 62 42 44 38 26" stroke="currentColor" stroke-width="1.6" fill="none" opacity=".45"/>
                        <path d="M38 30c8-1 13-5 15-11M38 42c9-1 14-5 17-11M37 54c9-1 14-4 17-10M35 66c8 0 13-3 16-8" stroke="currentColor" stroke-width="1.4" fill="none" opacity=".4"/>
                        @break

                    @case('geometric')
                        <path d="M48 20 76 48 48 76 20 48Z" stroke="currentColor" stroke-width="1.3" fill="none" opacity=".4"/>
                        <path d="M48 34 62 48 48 62 34 48Z" stroke="currentColor" stroke-width="1" fill="none" opacity=".3"/>
                        <circle cx="48" cy="48" r="2" fill="currentColor" opacity=".45"/>
                        @break
                @endswitch
            </pattern>
        </defs>
        <rect width="100%" height="100%" fill="url(#inv-motif)"/>
    </svg>
@endif
