{{--
    Role-aware frame for the Profile & Identity and Settings screens.
    Couple accounts keep the standalone profile layout, while admin and vendor
    accounts render inside their own dashboard portal shell.
--}}
@php
    $settingsRole = auth()->user()?->role;
    $settingsBaseLayout = match ($settingsRole) {
        'admin' => 'layouts.admin',
        'vendor' => 'layouts.vendor-dashboard',
        default => 'layouts.profile',
    };
    $usesPortalShell = $settingsBaseLayout !== 'layouts.profile';
@endphp

@extends($settingsBaseLayout)

@if ($usesPortalShell)
    @prepend('styles')
        <link rel="stylesheet" href="{{ asset('css/profile-page.css') }}">
    @endprepend

    @section('content')
        <div class="pp-embed mx-auto w-full max-w-[1400px]">
            @include('settings.partials.portal-nav')
            @yield('account')
        </div>

        <div id="ws-toast" role="status" aria-live="polite"></div>
        <script>
            (function () {
                var toast = document.getElementById('ws-toast');
                var timer;
                if (!toast) return;

                window.wsToast = function (message) {
                    toast.textContent = message;
                    toast.classList.add('is-on');
                    clearTimeout(timer);
                    timer = setTimeout(function () { toast.classList.remove('is-on'); }, 2800);
                };

                document.querySelectorAll('[data-toast]').forEach(function (el) {
                    el.addEventListener('click', function (e) {
                        e.preventDefault();
                        window.wsToast(el.dataset.toast);
                    });
                });
            })();
        </script>
    @endsection
@endif
