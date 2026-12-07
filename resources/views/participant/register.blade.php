@extends('layouts.participant')

@section('title', 'Cek PN — '.$event->event_name)
@section('meta_description', 'Masukkan Personal Number untuk membaca dan menyetujui surat pernyataan digital.')

@section('content')
    @php
        $pnNotFound = session('pn_not_found');
    @endphp

    <section class="section pt-4">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="flow-steps mb-4" aria-label="Tahapan pengisian">
                        <div class="flow-step is-active">
                            <span class="flow-step-bar"></span>
                            <span class="flow-step-label">1. Cek PN</span>
                        </div>
                        <div class="flow-step">
                            <span class="flow-step-bar"></span>
                            <span class="flow-step-label">2. Surat Pernyataan</span>
                        </div>
                        <div class="flow-step">
                            <span class="flow-step-bar"></span>
                            <span class="flow-step-label">3. Selesai</span>
                        </div>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-8">
                            <div class="form-card">
                                <p class="section-label">Langkah 1 dari 3</p>
                                <h1 class="section-title mb-2">Cek data peserta</h1>
                                <p class="text-muted mb-4" style="line-height: 1.7;">
                                    Masukkan <strong>Personal Number (PN)</strong> Anda. Nama, Jabatan,
                                    Unit Kerja, dan Branch Office akan ditampilkan otomatis dari data panitia.
                                </p>

                                @if ($pnNotFound)
                                    <div class="alert alert-danger" role="alert">
                                        <div class="fw-semibold mb-1">
                                            <i class="bi bi-exclamation-octagon me-1" aria-hidden="true"></i>
                                            PN {{ $pnNotFound }} tidak ditemukan
                                        </div>
                                        <p class="mb-0 small">
                                            Pastikan PN sudah benar. Jika PN Anda belum terdaftar,
                                            silakan hubungi panitia
                                            @if ($event->contact_email)
                                                di <a href="mailto:{{ $event->contact_email }}">{{ $event->contact_email }}</a>
                                            @elseif ($event->contact_phone)
                                                di {{ $event->contact_phone }}
                                            @endif
                                            . Anda belum dapat melanjutkan sebelum data terdaftar.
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

                                <form method="POST" action="{{ route('participant.register.store') }}" data-registration-form>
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
                                            PN terdiri dari 8 digit angka. Sistem akan mencocokkan dengan data peserta.
                                        </div>
                                        @error('personal_number')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <button type="submit"
                                            class="btn btn-accent w-100 mt-4"
                                            data-submit-button>
                                        Cek Data & Lanjut
                                        <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                    </button>

                                    <p class="form-hint text-center mt-3 mb-0">
                                        Dengan melanjutkan, Anda akan membaca surat pernyataan sebelum memberikan persetujuan.
                                    </p>
                                </form>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <aside class="form-card h-100">
                                <p class="section-label">Sebelum mulai</p>
                                <h2 class="h5 fw-bold mb-3">Siapkan data berikut</h2>

                                <ul class="check-list">
                                    <li>
                                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                        Personal Number yang terdaftar
                                    </li>
                                    <li>
                                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                        Nama, Jabatan, Unit Kerja, dan Branch Office terisi otomatis
                                    </li>
                                    <li>
                                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                                        PN belum terdaftar? Hubungi panitia sebelum melanjutkan
                                    </li>
                                </ul>

                                <hr class="my-4">

                                <div class="d-flex gap-3">
                                    <span class="event-icon">
                                        <i class="bi bi-shield-lock" aria-hidden="true"></i>
                                    </span>
                                    <p class="small text-muted mb-0" style="line-height: 1.6;">
                                        Data hanya digunakan untuk keperluan acara dan penyimpanan bukti persetujuan.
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
                            </aside>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection