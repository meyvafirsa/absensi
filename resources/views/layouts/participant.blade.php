<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0a1f3c">
    <meta name="description" content="@yield('meta_description', 'Sistem persetujuan Lembar Komitmen digital untuk peserta acara. Masukkan PN, baca, setujui, dan unduh PDF langsung dari smartphone.')">

    <title>@yield('title', $event->event_name)</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="@yield('body_class')">
    @php
        $isAttendancePage = request()->routeIs('attendance.*');
        $isAttendanceDonePage = request()->routeIs('attendance.success');
        $participantHomeUrl = $isAttendancePage ? route('attendance.form') : route('home');
    @endphp

    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

    <header class="site-header">
        <div class="container">
            <div class="d-flex align-items-center justify-content-between gap-3 py-2 py-md-3">
                @if ($isAttendanceDonePage)
                    <span class="brand">
                        @include('participant.partials.brand-mark')

                        <span class="brand-copy">
                            <span class="brand-title">{{ $event->event_name }}</span>
                            <span class="brand-subtitle">Persetujuan Lembar Komitmen Digital</span>
                        </span>
                    </span>
                @else
                    <a href="{{ $participantHomeUrl }}" class="brand">
                        @include('participant.partials.brand-mark')

                        <span class="brand-copy">
                            <span class="brand-title">{{ $event->event_name }}</span>
                            <span class="brand-subtitle">Persetujuan Lembar Komitmen Digital</span>
                        </span>
                    </a>
                @endif

                <nav class="d-none d-md-flex align-items-center gap-4" aria-label="Navigasi utama">
                    @if (request()->routeIs('home'))
                        <a href="{{ route('home') }}#alur" class="nav-quiet">Alur Persetujuan</a>
                        <a href="{{ route('participant.register') }}" class="btn btn-sm btn-accent px-3">
                            Mulai
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                    @elseif ($isAttendanceDonePage)
                        {{-- Absensi selesai: tidak ada tautan untuk kembali ke awal. --}}
                    @elseif ($isAttendancePage)
                        <a href="{{ route('attendance.form') }}" class="nav-quiet">Absensi</a>
                    @else
                        <a href="{{ route('home') }}" class="nav-quiet">Beranda</a>

                        @if (session('participant_id'))
                            <a href="{{ route('participant.statement') }}" class="nav-quiet">Lembar Komitmen Saya</a>
                        @endif
                    @endif
                </nav>
            </div>
        </div>
    </header>

    @if (session('success') || session('error') || session('info') || session('warning'))
        <div class="container pt-3">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-octagon me-1" aria-hidden="true"></i>
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if (session('info'))
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                    {{ session('info') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if (session('warning'))
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
                    {{ session('warning') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif
        </div>
    @endif

    <main id="main-content">
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="brand mb-3">
                        @include('participant.partials.brand-mark')

                        <span class="brand-copy">
                            <span class="brand-title">{{ $event->event_name }}</span>
                            <span class="brand-subtitle">Persetujuan Lembar Komitmen Digital</span>
                        </span>
                    </div>

                    <p class="mb-0 small" style="max-width: 30rem; line-height: 1.7;">
                        {{ $event->description ?: 'Layanan digital untuk pengisian, persetujuan, dan pengarsipan Lembar Komitmen peserta acara.' }}
                    </p>
                </div>

                @unless ($isAttendanceDonePage)
                    <div class="col-6 col-lg-3">
                        <p class="footer-heading">Informasi</p>
                        <a href="{{ $participantHomeUrl }}" class="footer-link d-block">{{ $isAttendancePage ? 'Absensi' : 'Beranda' }}</a>
                        @unless ($isAttendancePage)
                            <a href="{{ route('home') }}#alur" class="footer-link d-block">Alur Persetujuan</a>
                            <a href="{{ route('participant.register') }}" class="footer-link d-block">Mulai Isi Lembar Komitmen</a>
                        @endunless
                        <a href="{{ route('attendance.form') }}" class="footer-link d-block">Absensi Kehadiran</a>
                    </div>
                @endunless

                <div class="col-6 col-lg-3 {{ $isAttendanceDonePage ? 'offset-lg-3' : '' }}">
                    <p class="footer-heading">Bantuan</p>

                    @unless ($isAttendanceDonePage)
                        @if ($isAttendancePage)
                            <a href="{{ route('attendance.qr.show') }}" class="footer-link d-block">
                                <i class="bi bi-qr-code me-2" aria-hidden="true"></i>Poster QR Absensi
                            </a>
                        @else
                            <a href="{{ route('qr.show') }}" class="footer-link d-block">
                                <i class="bi bi-qr-code me-2" aria-hidden="true"></i>Poster QR Acara
                            </a>
                        @endif
                    @endunless

                    @if ($event->contact_email)
                        <a href="mailto:{{ $event->contact_email }}" class="footer-link d-block text-break">
                            <i class="bi bi-envelope me-2" aria-hidden="true"></i>{{ $event->contact_email }}
                        </a>
                    @endif

                    @if ($event->contact_phone)
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $event->contact_phone) }}" class="footer-link d-block">
                            <i class="bi bi-telephone me-2" aria-hidden="true"></i>{{ $event->contact_phone }}
                        </a>
                    @endif

                    @if (! $event->contact_email && ! $event->contact_phone)
                        <span class="footer-link">Hubungi panitia acara.</span>
                    @endif
                </div>
            </div>

            <div class="footer-bottom d-flex flex-column flex-md-row justify-content-between gap-2">
                <span>&copy; {{ now()->year }} {{ $event->organizer ?: $event->event_name }}.</span>
                <span>Data peserta hanya digunakan untuk keperluan acara.</span>
            </div>
        </div>
    </footer>

    @hasSection('mobile_cta')
        <div class="mobile-cta">
            @yield('mobile_cta')
        </div>
    @endif

    @stack('scripts')
</body>
</html>