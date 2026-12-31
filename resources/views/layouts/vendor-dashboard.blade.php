<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Vendor Portal — WeddingSphere')</title>

    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        #dashboard-sidebar {
            width: 16rem;
            transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1), transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        #main-content-wrapper {
            padding-left: 0;
            transition: padding-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        @media (min-width: 1024px) {
            #main-content-wrapper { padding-left: 16rem; }
            body.sidebar-collapsed #dashboard-sidebar { width: 5rem; }
            body.sidebar-collapsed #main-content-wrapper { padding-left: 5rem; }
            body.sidebar-collapsed .sidebar-expanded-only { display: none !important; }
            body.sidebar-collapsed .sidebar-collapsed-only { display: flex !important; }
            body.sidebar-collapsed .sidebar-expanded-text { display: none !important; }
            body.sidebar-collapsed .sidebar-nav-link {
                justify-content: center !important;
                padding-left: 0 !important;
                padding-right: 0 !important;
                position: relative;
            }
            body.sidebar-collapsed .sidebar-nav-link:hover .sidebar-tooltip,
            body.sidebar-collapsed .sidebar-collapsed-only:hover .sidebar-tooltip {
                display: flex !important;
                opacity: 1 !important;
                transform: translateY(-50%) translateX(0) !important;
            }
        }
        .sidebar-tooltip {
            display: none;
            position: absolute;
            left: calc(100% + 12px);
            top: 50%;
            transform: translateY(-50%) translateX(-6px);
            background: #2a1a1f;
            color: #ffffff;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 11.5px;
            font-weight: 500;
            white-space: nowrap;
            z-index: 70;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.2);
            opacity: 0;
            transition: opacity 0.15s ease, transform 0.15s ease;
            pointer-events: none;
        }
        .sidebar-tooltip::before {
            content: '';
            position: absolute;
            right: 100%;
            top: 50%;
            transform: translateY(-50%);
            border: 5px solid transparent;
            border-right-color: #2a1a1f;
        }
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e3cfd0; border-radius: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #c59aa3; }
        @keyframes slideInRight {
            from { opacity: 0; transform: translateX(20px); }
            to { opacity: 1; transform: translateX(0); }
        }
    </style>

    @stack('styles')
</head>

<body class="bg-bg font-sans text-ink antialiased min-h-screen selection:bg-wine selection:text-white">

    {{-- Vendor Left Sidebar --}}
    @include('partials.vendordashboardnav')

    {{-- Main Wrapper --}}
    <div id="main-content-wrapper" class="flex flex-col min-h-screen">

        {{-- Top Header Bar --}}
        <header class="sticky top-0 z-30 flex h-14 items-center justify-between border-b border-line/60 bg-[#fff9f8]/90 px-4 md:px-8 backdrop-blur-md">
            <div class="flex items-center gap-3">
                <button type="button" data-sidebar-open class="rounded-lg p-1.5 text-muted hover:bg-chip lg:hidden cursor-pointer" aria-label="Open sidebar">
                    <x-ws.icon name="menu" :size="20" />
                </button>

                <button type="button"
                        id="topbar-sidebar-toggle"
                        class="hidden lg:flex items-center justify-center size-8 rounded-lg text-muted hover:text-wine hover:bg-chip transition cursor-pointer"
                        title="Toggle Sidebar (Ctrl+B)">
                    <x-ws.icon name="menu" :size="18" />
                </button>

                <x-ws.badge tone="gold" icon="calendar" class="hidden sm:inline-flex px-3 py-1.5">
                    High Wedding Season &bull; {{ $bookingStats['confirmed'] ?? ($inquiryStats['confirmed'] ?? 0) }} Confirmed Bookings
                </x-ws.badge>
            </div>

            <div class="flex items-center gap-2.5 md:gap-3.5">
                <a href="{{ route('faq') }}" class="hidden md:inline-flex items-center gap-1.5 text-[11.5px] font-medium text-muted hover:text-wine px-2 py-1 rounded-md hover:bg-chip transition">
                    <x-ws.icon name="info" :size="14" />
                    Help &amp; FAQ
                </a>

                <x-ws.btn variant="primary" size="sm" href="{{ route('vendor.calendar') }}" icon="plus" class="hidden sm:inline-flex">
                    Block Date / Add Item
                </x-ws.btn>

                <x-ws.notification-bell
                    :index-url="route('vendor.notifications')"
                    read-route="vendor.notifications.read"
                    read-all-route="vendor.notifications.read-all"
                    open-route="vendor.notifications.open"
                    empty-title="No vendor updates yet."
                    empty-message="New booking inquiries and application updates will show up here." />

                <div class="hidden sm:flex items-center gap-2.5 border-l border-line pl-3">
                    <div class="text-right leading-tight">
                        <p class="text-[11.5px] font-semibold text-ink">{{ auth()->user()->name ?? 'Artisan' }}</p>
                        <p class="text-[9.5px] text-muted">{{ $classification['label'] ?? 'Vendor Partner' }}</p>
                    </div>
                    <x-avatar />
                </div>
            </div>
        </header>

        {{-- Main View Body --}}
        <main class="flex-1 p-4 sm:p-6 lg:p-8">
            @yield('content')
        </main>

        {{-- Shared Footer --}}
        @include('partials.footer')
    </div>

    <div id="toast-container" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2.5 pointer-events-none"></div>

    {{-- Floating Artisan Chat Dock (hidden on full Messages page) --}}
    @if (auth()->user()?->role === 'vendor' && ! request()->routeIs('vendor.messages*'))
        <x-ws.chat-dock portal="vendor" prefix="vendor.messages" />
    @endif

    <script>
        if (localStorage.getItem('weddingsphere_sidebar_collapsed') === 'true') {
            document.body.classList.add('sidebar-collapsed');
        }

        function toggleSidebar() {
            document.body.classList.toggle('sidebar-collapsed');
            localStorage.setItem('weddingsphere_sidebar_collapsed', document.body.classList.contains('sidebar-collapsed') ? 'true' : 'false');
        }

        document.addEventListener('DOMContentLoaded', function () {
            var sidebar = document.getElementById('dashboard-sidebar');
            var backdrop = document.getElementById('sidebar-backdrop');
            var openBtn = document.querySelector('[data-sidebar-open]');
            var closeBtn = document.querySelector('[data-sidebar-close]');
            var desktopToggleBtn = document.getElementById('topbar-sidebar-toggle');

            function setMobileOpen(open) {
                if (!sidebar || !backdrop) return;
                sidebar.classList.toggle('-translate-x-full', !open);
                backdrop.classList.toggle('hidden', !open);
                document.body.classList.toggle('overflow-hidden', open);
            }

            if (openBtn) openBtn.addEventListener('click', function () { setMobileOpen(true); });
            if (closeBtn) closeBtn.addEventListener('click', function () { setMobileOpen(false); });
            if (backdrop) backdrop.addEventListener('click', function () { setMobileOpen(false); });
            if (desktopToggleBtn) desktopToggleBtn.addEventListener('click', toggleSidebar);

            document.addEventListener('keydown', function (e) {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') {
                    e.preventDefault();
                    toggleSidebar();
                }
                if (e.key === 'Escape') {
                    setMobileOpen(false);
                }
            });

            document.querySelectorAll('[data-auto-dismiss]').forEach(function (banner) {
                var delay = parseInt(banner.getAttribute('data-auto-dismiss') || '5000', 10);
                if (isNaN(delay) || delay <= 0) delay = 5000;

                var dismissed = false;
                function dismissBanner() {
                    if (dismissed) return;
                    dismissed = true;
                    banner.style.transition = 'opacity 0.35s ease, transform 0.35s ease';
                    banner.style.opacity = '0';
                    banner.style.transform = 'translateY(-6px)';
                    setTimeout(function () {
                        banner.remove();
                    }, 360);
                }

                var timer = setTimeout(dismissBanner, delay);
                var closeBtn = banner.querySelector('[data-dismiss-banner]');
                if (closeBtn) {
                    closeBtn.addEventListener('click', function () {
                        clearTimeout(timer);
                        dismissBanner();
                    });
                }
            });
        });

        window.showToast = function (message, type) {
            var container = document.getElementById('toast-container');
            if (!container) return;
            var toast = document.createElement('div');
            var tone = type === 'success'
                ? 'bg-[#2f7544] text-white'
                : 'bg-ink text-white';
            toast.className = 'pointer-events-auto flex items-center gap-2 rounded-xl px-4 py-2.5 text-[12px] font-medium shadow-lg ' + tone;
            toast.style.animation = 'slideInRight 0.25s ease-out forwards';
            toast.textContent = message;
            container.appendChild(toast);
            setTimeout(function () {
                toast.style.opacity = '0';
                toast.style.transition = 'opacity 0.25s ease';
                setTimeout(function () { toast.remove(); }, 260);
            }, 3000);
        };
    </script>

    @stack('scripts')
</body>

</html>
