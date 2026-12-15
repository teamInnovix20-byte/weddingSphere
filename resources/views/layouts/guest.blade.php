<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Your Invitation — WeddingSphere')</title>

    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&display=swap" rel="stylesheet">
    @yield('head_fonts')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>

{{--
    Layout for wedding GUESTS (no sign-in, opened from the personal invitation link).
    Header + footer are different from the couple dashboard, so this is its own layout.
--}}
<body class="flex min-h-screen flex-col bg-[#fff8f6] text-ink">
    <header class="sticky top-0 z-30 bg-[#fff8f6]/90 backdrop-blur-md">
        <div class="mx-auto flex h-16 w-[min(1040px,100%-32px)] items-center gap-4">
            <a href="{{ url('/') }}" class="shrink-0 transition hover:opacity-80" aria-label="WeddingSphere home">
                <img src="{{ asset('images/logo.png') }}" alt="WeddingSphere" class="h-9 w-auto">
            </a>

            <nav class="mx-auto hidden gap-6 text-[12px] font-medium text-[#4a3a3f] md:flex" aria-label="Guest navigation">
                @foreach (['Invitation & Details' => true, 'Travel & Stay' => false, 'Gift Registry' => false, 'Photo Album' => false] as $label => $on)
                    <a href="#" class="transition hover:text-wine {{ $on ? 'text-wine' : '' }}">{{ $label }}</a>
                @endforeach
            </nav>

            <div class="ml-auto flex items-center gap-3 md:ml-0">
                <button type="button" id="ambiance-toggle" class="inline-flex items-center gap-1.5 rounded-full bg-[#f3e7e4] px-3 py-1.5 text-[10.5px] font-semibold text-wine-dark transition hover:bg-[#ecd9d5]" aria-pressed="false">
                    <x-ws.icon name="music" :size="12" /> Ambiance
                </button>
                <span class="inline-flex size-8 items-center justify-center rounded-full bg-wine text-white"><x-ws.icon name="user" :size="15" /></span>
            </div>
        </div>
    </header>

    {{-- soft gold / pink glow behind every guest page (same trick as layouts/app) --}}
    <main class="relative flex-1 overflow-hidden
                 before:pointer-events-none before:absolute before:inset-0
                 before:bg-[radial-gradient(560px_300px_at_50%_0%,rgba(255,226,170,.5),transparent_70%),radial-gradient(420px_420px_at_100%_45%,rgba(255,205,220,.35),transparent_70%),radial-gradient(360px_360px_at_0%_35%,rgba(255,226,170,.28),transparent_70%)]
                 [&>*]:relative">
        @yield('content')
    </main>

    <footer class="bg-bg-soft py-7">
        <div class="mx-auto flex w-[min(1040px,100%-32px)] flex-col gap-4 text-[11px] text-muted sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-serif text-[15px] font-semibold text-wine-dark">WeddingSphere</p>
                <p class="text-[10.5px]">Curated with love and heritage. Honoring unforgettable unions.</p>
            </div>
            <div class="flex gap-6">
                <a href="#" class="hover:text-wine">RSVP Inquiries</a>
                <a href="#" class="hover:text-wine">Guest FAQs</a>
            </div>
            <span>&copy; 2025 WeddingSphere. All rights reserved.</span>
        </div>
    </footer>

    <div id="toast-container" class="pointer-events-none fixed bottom-5 right-5 z-[70] flex flex-col gap-2"></div>
    <script>
        window.showToast = function (message, type = 'success') {
            const c = document.getElementById('toast-container'); if (!c) return;
            const t = document.createElement('div');
            t.className = 'pointer-events-auto rounded-lg border px-4 py-2.5 text-[12px] font-medium shadow-lg transition-all ' +
                (type === 'success' ? 'border-[#c7e2cc] bg-[#f2f9f3] text-[#236336]' : 'border-line bg-white text-ink');
            t.textContent = message; c.appendChild(t);
            setTimeout(() => { t.style.opacity = '0'; setTimeout(() => t.remove(), 250); }, 3200);
        };
        document.getElementById('ambiance-toggle')?.addEventListener('click', (e) => {
            const on = e.currentTarget.getAttribute('aria-pressed') !== 'true';
            e.currentTarget.setAttribute('aria-pressed', String(on));
            e.currentTarget.classList.toggle('bg-wine-dark', on);
            e.currentTarget.classList.toggle('text-white', on);
        });
    </script>
    @stack('scripts')
</body>
</html>
