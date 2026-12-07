@extends('layouts.participant')

@section('title', 'Absensi Kehadiran — '.$event->event_name)
@section('meta_description', 'Catat kehadiran Anda menggunakan Personal Number yang sudah terdaftar.')

@section('content')
    @php
        $pnNotFound = session('pn_not_found');
    @endphp

    <section class="section pt-4">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="flow-steps mb-4" aria-label="Tahapan absensi">
                        <div class="flow-step is-active">
                            <span class="flow-step-bar"></span>
                            <span class="flow-step-label">1. Cek PN</span>
                        </div>
                        <div class="flow-step">
                            <span class="flow-step-bar"></span>
                            <span class="flow-step-label">2. Konfirmasi</span>
                        </div>
                        <div class="flow-step">
                            <span class="flow-step-bar"></span>
                            <span class="flow-step-label">3. Selesai</span>
                        </div>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-8">
                            <div class="form-card">
                                <p class="section-label">Absensi Kehadiran</p>
                                <h1 class="section-title mb-2">Catat kehadiran Anda</h1>
                                <p class="text-muted mb-4" style="line-height: 1.7;">
                                    Masukkan <strong>Personal Number (PN)</strong> yang terdaftar. Sistem akan
                                    menampilkan identitas Anda terlebih dahulu sebelum kehadiran dicatat.
                                </p>

                                @if ($pnNotFound)
                                    <div class="alert alert-danger" role="alert">
                                        <div class="fw-semibold mb-1">
                                            <i class="bi bi-exclamation-octagon me-1" aria-hidden="true"></i>
                                            PN {{ $pnNotFound }} tidak ditemukan
                                        </div>
                                        <p class="mb-0 small">
                                            Pastikan PN sudah benar. Jika PN Anda belum terdaftar, silakan hubungi
                                            panitia
                                            @if ($event->contact_email)
                                                di <a href="mailto:{{ $event->contact_email }}">{{ $event->contact_email }}</a>
                                            @elseif ($event->contact_phone)
                                                di {{ $event->contact_phone }}
                                            @endif
                                            .
                                        </p>
                                    </div>
                                @endif

                                @if ($errors->any())
                                    <div class="alert alert-danger" role="alert">
                                        <div class="fw-semibold mb-1">
                                            <i class="bi bi-exclamation-octagon me-1" aria-hidden="true"></i>
                                            Periksa kembali data Anda
                                        </div>
                                        <ul class="mb-0 ps-3 small">
                                            @foreach ($errors->all() as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                <form method="POST" action="{{ route('attendance.store') }}">
                                    @csrf

                                    <div class="mb-3">
                                        <label for="personal_number" class="form-label">
                                            Personal Number (PN) <span class="text-danger" aria-hidden="true">*</span>
                                        </label>
                                        <input type="text"
                                               id="personal_number"
                                               name="personal_number"
                                               value="{{ old('personal_number') }}"
                                               class="form-control form-control-lg @error('personal_number') is-invalid @enderror"
                                               maxlength="8"
                                               minlength="8"
                                               inputmode="numeric"
                                               pattern="[0-9]{8}"
                                               autocomplete="off"
                                               spellcheck="false"
                                               placeholder="8 digit angka"
                                               aria-describedby="personal_number_help"
                                               autofocus
                                               required>
                                        <div id="personal_number_help" class="form-hint">
                                            PN terdiri dari 8 digit angka dan harus terdaftar pada data panitia.
                                        </div>
                                        @error('personal_number')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <button type="submit" class="btn btn-accent w-100 mt-4">
                                        Cek Data & Konfirmasi
                                        <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                    </button>

                                    <p class="form-hint text-center mt-3 mb-0">
                                        Kehadiran baru tercatat setelah Anda menekan tombol konfirmasi pada langkah berikutnya.
                                    </p>
                                </form>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <aside class="form-card h-100">
                                <p class="section-label">Cara absen</p>
                                <h2 class="h5 fw-bold mb-3">Tiga langkah singkat</h2>

                                <ul class="check-list">
                                    <li>
                                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                        Masukkan PN yang terdaftar
                                    </li>
                                    <li>
                                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                        Periksa nama, jabatan, dan unit kerja
                                    </li>
                                    <li>
                                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                        Tekan tombol konfirmasi kehadiran
                                    </li>
                                </ul>

                                <hr class="my-4">

                                <div class="d-flex gap-3">
                                    <span class="event-icon">
                                        <i class="bi bi-person-check" aria-hidden="true"></i>
                                    </span>
                                    <p class="small text-muted mb-0" style="line-height: 1.6;">
                                        Satu peserta hanya dapat mencatat kehadiran satu kali. Hubungi panitia
                                        bila ada kekeliruan.
                                    </p>
                                </div>

                                @if ($event->event_date || $event->event_location)
                                    <hr class="my-4">

                                    <p class="event-label">Acara</p>
                                    <p class="small fw-semibold mb-1">{{ $event->event_name }}</p>
                                    <p class="small text-muted mb-1">
                                        @if ($event->event_date)
                                            <i class="bi bi-calendar-event me-1" aria-hidden="true"></i>
                                            {{ $event->event_date->locale(app()->getLocale())->translatedFormat('d F Y') }}
                                        @endif
                                    </p>
                                    @if ($event->event_location)
                                        <p class="small text-muted mb-0">
                                            <i class="bi bi-geo-alt me-1" aria-hidden="true"></i>
                                            {{ $event->event_location }}
                                        </p>
                                    @endif
                                @endif

                                <hr class="my-4">

                                <a href="{{ route('participant.register') }}" class="btn btn-ghost w-100 btn-sm">
                                    <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
                                    Isi Surat Pernyataan
                                </a>
                            </aside>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection