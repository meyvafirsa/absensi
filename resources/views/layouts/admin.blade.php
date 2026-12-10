@use('Illuminate\Support\Str')

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0a1f3c">
    <meta name="robots" content="noindex, nofollow">

    <title>@yield('title', 'Dashboard Admin') — {{ $event->event_name }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-body">
    @php
        $admin = auth('admin')->user();
        $initials = Str::of($admin?->name ?? 'Admin')
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn ($part) => Str::upper(Str::substr($part, 0, 1)))
            ->implode('');
    @endphp

    <a class="skip-link" href="#admin-content">Lewati ke konten utama</a>

    <div class="admin-shell">
        <aside class="offcanvas-lg offcanvas-start admin-sidebar"
               tabindex="-1"
               id="adminSidebar"
               aria-label="Navigasi admin">
            <div class="offcanvas-header d-lg-none">
                <span class="admin-brand-title">Menu Admin</span>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Tutup menu"></button>
            </div>

            <div class="offcanvas-body d-flex flex-column p-0">
                <a href="{{ route('admin.dashboard') }}" class="admin-brand">
                    @include('participant.partials.brand-mark')

                    <span class="brand-copy">
                        <span class="admin-brand-title">{{ $event->event_name }}</span>
                        <span class="admin-brand-subtitle">Panel Admin</span>
                    </span>
                </a>

                <nav class="admin-nav" aria-label="Menu utama admin">
                    <p class="admin-nav-label">Utama</p>

                    <a href="{{ route('admin.dashboard') }}"
                       class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"
                       @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                        <i class="bi bi-speedometer2" aria-hidden="true"></i>
                        Dashboard
                    </a>

                    <a href="{{ route('admin.participants.index') }}"
                       class="admin-nav-link {{ request()->routeIs('admin.participants.*') || request()->routeIs('admin.consents.*') ? 'is-active' : '' }}"
                       @if (request()->routeIs('admin.participants.*') || request()->routeIs('admin.consents.*')) aria-current="page" @endif>
                        <i class="bi bi-people" aria-hidden="true"></i>
                        Data Peserta
                    </a>

                    <a href="{{ route('admin.attendance.index') }}"
                       class="admin-nav-link {{ request()->routeIs('admin.attendance.*') ? 'is-active' : '' }}"
                       @if (request()->routeIs('admin.attendance.*')) aria-current="page" @endif>
                        <i class="bi bi-person-check" aria-hidden="true"></i>
                        Absensi Kehadiran
                    </a>

                    <p class="admin-nav-label mt-3">Acara</p>

                    <a href="{{ route('admin.versions.index') }}"
                       class="admin-nav-link {{ request()->routeIs('admin.versions.*') ? 'is-active' : '' }}"
                       @if (request()->routeIs('admin.versions.*')) aria-current="page" @endif>
                        <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
                        Surat Pernyataan
                    </a>

                    <a href="{{ route('admin.office-units.index') }}"
                       class="admin-nav-link {{ request()->routeIs('admin.office-units.*') ? 'is-active' : '' }}"
                       @if (request()->routeIs('admin.office-units.*')) aria-current="page" @endif>
                        <i class="bi bi-diagram-3" aria-hidden="true"></i>
                        Master Kode Uker
                    </a>

                    <a href="{{ route('admin.settings.edit') }}"
                       class="admin-nav-link {{ request()->routeIs('admin.settings.*') ? 'is-active' : '' }}"
                       @if (request()->routeIs('admin.settings.*')) aria-current="page" @endif>
                        <i class="bi bi-gear" aria-hidden="true"></i>
                        Pengaturan Acara
                    </a>

                    <a href="{{ route('qr.show') }}" class="admin-nav-link" target="_blank" rel="noopener">
                        <i class="bi bi-qr-code" aria-hidden="true"></i>
                        Poster QR Formulir Komitmen
                        <i class="bi bi-box-arrow-up-right ms-auto small" aria-hidden="true"></i>
                    </a>

                    <a href="{{ route('attendance.qr.show') }}" class="admin-nav-link" target="_blank" rel="noopener">
                        <i class="bi bi-person-check" aria-hidden="true"></i>
                        Poster QR Absensi
                        <i class="bi bi-box-arrow-up-right ms-auto small" aria-hidden="true"></i>
                    </a>

                    <a href="{{ route('home') }}" class="admin-nav-link" target="_blank" rel="noopener">
                        <i class="bi bi-globe2" aria-hidden="true"></i>
                        Lihat Situs
                        <i class="bi bi-box-arrow-up-right ms-auto small" aria-hidden="true"></i>
                    </a>

                    <p class="admin-nav-label mt-3">Sistem</p>

                    <a href="{{ route('admin.admins.index') }}"
                       class="admin-nav-link {{ request()->routeIs('admin.admins.*') ? 'is-active' : '' }}"
                       @if (request()->routeIs('admin.admins.*')) aria-current="page" @endif>
                        <i class="bi bi-person-gear" aria-hidden="true"></i>
                        Akun Admin
                    </a>

                    <a href="{{ route('admin.logs.index') }}"
                       class="admin-nav-link {{ request()->routeIs('admin.logs.*') ? 'is-active' : '' }}"
                       @if (request()->routeIs('admin.logs.*')) aria-current="page" @endif>
                        <i class="bi bi-clock-history" aria-hidden="true"></i>
                        Log Aktivitas
                    </a>
                </nav>

                <div class="admin-sidebar-footer">
                    <p class="admin-sidebar-user">{{ $admin?->name }}</p>
                    <p class="admin-sidebar-email">{{ $admin?->email }}</p>
                </div>
            </div>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar">
                <button type="button"
                        class="admin-menu-toggle d-lg-none"
                        data-bs-toggle="offcanvas"
                        data-bs-target="#adminSidebar"
                        aria-controls="adminSidebar"
                        aria-label="Buka menu">
                    <i class="bi bi-list" aria-hidden="true"></i>
                </button>

                <div class="me-auto">
                    <p class="admin-eyebrow">@yield('eyebrow', 'Panel Admin')</p>
                    <h1 class="admin-page-title">@yield('page_title', 'Dashboard')</h1>
                </div>

                <div class="dropdown">
                    <button type="button"
                            class="admin-user"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">
                        <span class="admin-avatar" aria-hidden="true">{{ $initials }}</span>
                        <span class="d-none d-sm-inline">{{ $admin?->name }}</span>
                        <i class="bi bi-chevron-down small" aria-hidden="true"></i>
                    </button>

                    <ul class="dropdown-menu dropdown-menu-end shadow-sm admin-user-menu">
                        <li class="px-3 py-2">
                            <p class="fw-semibold mb-0 small text-truncate">{{ $admin?->name }}</p>
                            <p class="text-muted mb-0 small text-truncate" title="{{ $admin?->email }}">{{ $admin?->email }}</p>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a href="{{ route('admin.profile.edit') }}" class="dropdown-item {{ request()->routeIs('admin.profile.*') ? 'active' : '' }}">
                                <i class="bi bi-person-circle me-1" aria-hidden="true"></i>
                                Akun Saya
                            </a>
                        </li>
                        <li>
                            <form method="POST" action="{{ route('admin.logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item">
                                    <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>
                                    Keluar
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </header>

            <main id="admin-content" class="admin-content">
                @if (session('success') || session('error') || session('info') || session('warning'))
                    <div class="mb-4">
                        @foreach ([
                            'success' => ['check-circle', 'success'],
                            'error' => ['exclamation-octagon', 'danger'],
                            'info' => ['info-circle', 'info'],
                            'warning' => ['exclamation-triangle', 'warning'],
                        ] as $type => [$icon, $variant])
                            @if (session($type))
                                <div class="alert alert-{{ $variant }} alert-dismissible fade show" role="alert">
                                    <i class="bi bi-{{ $icon }} me-1" aria-hidden="true"></i>
                                    {{ session($type) }}
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>