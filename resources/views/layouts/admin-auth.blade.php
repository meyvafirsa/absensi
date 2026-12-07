<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#061529">
    <meta name="robots" content="noindex, nofollow">

    <title>@yield('title', 'Masuk Admin') — {{ $event->event_name }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-auth-body">
    <a class="skip-link" href="#admin-login-content">Lewati ke formulir</a>

    <main id="admin-login-content" class="admin-auth-wrap">
        <div class="admin-auth-brand">
            @include('participant.partials.brand-mark')

            <div>
                <p class="admin-auth-event">{{ $event->event_name }}</p>
                <p class="admin-auth-subtitle">Panel Administrator</p>
            </div>
        </div>

        <div class="admin-auth-card">
            @yield('content')
        </div>

        <p class="admin-auth-footer">
            &copy; {{ now()->year }} {{ $event->organizer ?: $event->event_name }}.
            Akses khusus panitia.
        </p>
    </main>

    @stack('scripts')
</body>
</html>