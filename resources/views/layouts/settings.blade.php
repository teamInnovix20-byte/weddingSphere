{{--
    Role-aware frame for the Profile & Identity and Settings screens.
    Every account renders the settings inside its own dashboard portal shell.
--}}
@php
    $settingsRole = auth()->user()?->role;
    $settingsBaseLayout = match ($settingsRole) {
        'admin' => 'layouts.admin',
        'vendor' => 'layouts.vendor-dashboard',
        default => 'layouts.dashboard',
    };
@endphp

@extends($settingsBaseLayout)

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
