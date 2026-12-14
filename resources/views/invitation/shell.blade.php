@php
    $theme = $schema['theme'];
    $palette = $theme['palette'];
    $fontConfig = config('invitation.fonts', []);
    $displayStack = $fontConfig[$theme['font']['display']]['stack'] ?? "'Playfair Display', Georgia, serif";
    $bodyStack = $fontConfig[$theme['font']['body']]['stack'] ?? "'Inter', ui-sans-serif, system-ui, sans-serif";
    $scriptStack = ! empty($theme['font']['script'])
        ? ($fontConfig[$theme['font']['script']]['stack'] ?? "'Great Vibes', cursive")
        : $displayStack;
    $secondaryStack = $fontConfig[$theme['font']['secondary'] ?? 'Noto Serif Sinhala']['stack'] ?? $bodyStack;
    $bride = $wedding->bride_name ?: 'The Bride';
    $groom = $wedding->groom_name ?: 'The Groom';
    $sealInitials = mb_strtoupper(mb_substr($bride, 0, 1).'&'.mb_substr($groom, 0, 1));
    $sealClasses = [
        'gold' => 'bg-gradient-to-br from-[#f3d98a] to-[#b98a2a] text-[#5a3d0a]',
        'wax' => 'bg-gradient-to-br from-[#8c2f39] to-[#5c132e] text-[#fdebc9]',
        'ivory' => 'bg-[#f4ead9] text-[#6b5233]',
    ][$theme['envelope']['seal']] ?? 'bg-gradient-to-br from-[#f3d98a] to-[#b98a2a] text-[#5a3d0a]';
@endphp

<div
    class="invitation-shell relative isolate overflow-hidden bg-[var(--inv-bg)] text-[var(--inv-ink)]"
    style="
        --inv-accent: {{ $palette['accent'] }};
        --inv-ink: {{ $palette['ink'] }};
        --inv-bg: {{ $palette['background'] }};
        --inv-soft: {{ $palette['soft'] }};
        --inv-metallic: {{ $palette['metallic'] }};
        --inv-accent-soft: color-mix(in srgb, var(--inv-accent) 10%, var(--inv-bg));
        --inv-accent-line: color-mix(in srgb, var(--inv-accent) 28%, transparent);
        --inv-display: {{ $displayStack }};
        --inv-body: {{ $bodyStack }};
        --inv-script: {{ $scriptStack }};
        --inv-secondary: {{ $secondaryStack }};
        font-family: var(--inv-body);
    "
>
    @include('invitation.motif', ['motif' => $theme['motif'], 'opacity' => $theme['motif_opacity']])

    @if ($theme['envelope']['enabled'])
        <div id="invitation-envelope" class="fixed inset-0 z-[80] flex flex-col items-center justify-center gap-5 bg-[var(--inv-bg)]/97 px-6 text-center backdrop-blur-sm transition-opacity duration-500">
            <span class="flex size-24 items-center justify-center rounded-full {{ $sealClasses }} font-serif text-[26px] font-semibold shadow-xl ring-4 ring-white/40">
                {{ $sealInitials }}
            </span>
            <div>
                <p class="font-serif text-[26px] font-semibold" style="color: var(--inv-accent)">{{ $bride }} &amp; {{ $groom }}</p>
                <p class="mt-1 text-[10px] font-semibold uppercase tracking-[.22em] text-[var(--inv-ink)]/60">You are cordially invited</p>
            </div>
            <button type="button" id="invitation-envelope-open" class="rounded-full px-6 py-2.5 text-[12px] font-semibold text-white shadow-lg" style="background: var(--inv-accent)">
                Open the Invitation
            </button>
            <p class="max-w-xs text-[10.5px] leading-relaxed text-[var(--inv-ink)]/55">
                Tap the seal to break it and reveal the celebration.
            </p>
        </div>
        <script>
            (() => {
                const overlay = document.getElementById('invitation-envelope');
                if (!overlay) return;
                const close = () => {
                    overlay.style.opacity = '0';
                    overlay.style.pointerEvents = 'none';
                    setTimeout(() => overlay.remove(), 520);
                };
                document.getElementById('invitation-envelope-open')?.addEventListener('click', close);
                overlay.addEventListener('click', (event) => {
                    if (event.target === overlay) close();
                });
            })();
        </script>
    @endif

    <div class="relative z-10">
        @foreach ($schema['blocks'] as $block)
            @if (($block['visible'] ?? true) && \App\Invitations\BlockRegistry::exists($block['type']))
                @include('invitation.blocks.'.$block['type'], [
                    'block' => $block,
                    'props' => $block['props'],
                    'settings' => $block['settings'],
                    'theme' => $theme,
                    'wedding' => $wedding,
                    'party' => $party,
                    'guests' => $guests,
                    'assets' => $assets,
                    'rsvpSettings' => $schema['rsvp'],
                    'isPreview' => $isPreview ?? false,
                    'submitted' => $submitted ?? false,
                    'dietaryOptions' => $dietaryOptions,
                    'transportOptions' => $transportOptions,
                ])
            @endif
        @endforeach
    </div>
</div>
