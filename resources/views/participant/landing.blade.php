@extends('layouts.participant')

@section('title', 'Lembar Komitmen Digital — '.$event->event_name)
@section('meta_description', 'Masukkan PN, baca Lembar Komitmen, setujui, dan unduh dokumen PDF untuk '.$event->event_name.'. Proses cepat langsung dari smartphone.')

@section('body_class', 'has-mobile-cta')

@section('content')
    @php
        $eventDate = $event->event_date
            ? $event->event_date->locale(app()->getLocale())->translatedFormat('d F Y')
            : 'Tanggal menyusul';
        $eventLocation = $event->event_location ?: 'Lokasi menyusul';
        $eventOrganizer = $event->organizer ?: $event->event_name;
    @endphp

    <section class="hero">
        <div class="container">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-6">
                    <span class="hero-badge">
                        <i class="bi bi-patch-check-fill" aria-hidden="true"></i>
                        Persetujuan Peserta
                    </span>

                    <h1 class="hero-title">
                        Lembar Komitmen
                        <span class="text-accent">Digital</span>
                    </h1>

                    <p class="hero-lead">
                        Masukkan Personal Number, baca Lembar Komitmen, lalu berikan persetujuan Anda untuk
                        <strong>{{ $event->event_name }}</strong> — cukup dari smartphone tanpa perlu install aplikasi.
                    </p>

                    <div class="hero-actions">
                        <a href="{{ route('participant.register') }}" class="btn btn-accent">
                            Mulai Isi Lembar Komitmen
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                        <a href="{{ route('home') }}#alur" class="btn btn-ghost">
                            <i class="bi bi-compass" aria-hidden="true"></i>
                            Lihat Alur
                        </a>
                    </div>

                    <ul class="trust-list">
                        <li class="trust-item">
                            <i class="bi bi-clock-history" aria-hidden="true"></i>
                            ±2 menit
                        </li>
                        <li class="trust-item">
                            <i class="bi bi-phone" aria-hidden="true"></i>
                            Tanpa aplikasi
                        </li>
                        <li class="trust-item">
                            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
                            PDF otomatis
                        </li>
                    </ul>
                </div>

                <div class="col-lg-6">
                    <div class="journey-card">
                        <div class="journey-head">
                            <div>
                                <p class="journey-kicker">Alur Anda</p>
                                <p class="journey-title">Selesai dalam tiga langkah</p>
                            </div>
                            <span class="journey-time">±2 menit</span>
                        </div>

                        <ol class="journey-steps">
                            <li class="journey-step is-active">
                                <span class="journey-num">1</span>
                                <div>
                                    <p class="journey-step-title">Cek PN</p>
                                    <p class="journey-step-text">Masukkan Personal Number; nama, jabatan, unit kerja, dan branch office tampil otomatis.</p>
                                </div>
                            </li>
                            <li class="journey-step">
                                <span class="journey-num">2</span>
                                <div>
                                    <p class="journey-step-title">Baca &amp; setujui</p>
                                    <p class="journey-step-text">Centang pernyataan setelah membaca seluruh isi Lembar Komitmen.</p>
                                </div>
                            </li>
                            <li class="journey-step">
                                <span class="journey-num">3</span>
                                <div>
                                    <p class="journey-step-title">Unduh PDF</p>
                                    <p class="journey-step-text">Dokumen resmi tersimpan aman.</p>
                                </div>
                            </li>
                        </ol>

                        <div class="journey-foot">
                            <i class="bi bi-shield-check" aria-hidden="true"></i>
                            Persetujuan tercatat dengan waktu persetujuan.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="event-strip" aria-label="Informasi acara">
        <div class="container">
            <div class="event-strip-inner">
                <div class="row g-3 g-md-4">
                    <div class="col-md-4">
                        <div class="event-item">
                            <span class="event-icon">
                                <i class="bi bi-calendar-event" aria-hidden="true"></i>
                            </span>
                            <div>
                                <p class="event-label">Tanggal</p>
                                <p class="event-value">{{ $eventDate }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="event-item">
                            <span class="event-icon">
                                <i class="bi bi-geo-alt" aria-hidden="true"></i>
                            </span>
                            <div>
                                <p class="event-label">Lokasi</p>
                                <p class="event-value">{{ $eventLocation }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="event-item">
                            <span class="event-icon">
                                <i class="bi bi-buildings" aria-hidden="true"></i>
                            </span>
                            <div>
                                <p class="event-label">Penyelenggara</p>
                                <p class="event-value">{{ $eventOrganizer }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section" id="alur">
        <div class="container">
            <div class="row align-items-end g-3 mb-4 mb-lg-5">
                <div class="col-lg-7">
                    <p class="section-label">Alur Persetujuan</p>
                    <h2 class="section-title">Tiga langkah, selesai.</h2>
                </div>
                <div class="col-lg-5">
                    <p class="section-lead mb-0">
                        Semua proses dilakukan online. Pastikan PN yang Anda masukkan sesuai dengan data resmi.
                    </p>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <article class="step-card">
                        <span class="step-num">01</span>
                        <span class="step-icon">
                            <i class="bi bi-person-vcard" aria-hidden="true"></i>
                        </span>
                        <h3 class="step-title">Cek PN</h3>
                        <p class="step-text">
                            Masukkan Personal Number Anda. Data peserta akan ditampilkan otomatis.
                        </p>
                    </article>
                </div>

                <div class="col-md-4">
                    <article class="step-card">
                        <span class="step-num">02</span>
                        <span class="step-icon">
                            <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
                        </span>
                        <h3 class="step-title">Baca &amp; setujui</h3>
                        <p class="step-text">
                            Baca Lembar Komitmen dengan saksama, lalu centang pernyataan persetujuan.
                        </p>
                    </article>
                </div>

                <div class="col-md-4">
                    <article class="step-card">
                        <span class="step-num">03</span>
                        <span class="step-icon">
                            <i class="bi bi-download" aria-hidden="true"></i>
                        </span>
                        <h3 class="step-title">Unduh PDF</h3>
                        <p class="step-text">
                            Dokumen PDF berisi identitas dan isi Lembar Komitmen siap diunduh.
                        </p>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <section class="section pt-0">
        <div class="container">
            <div class="cta-panel">
                <h2>Siap memberikan persetujuan?</h2>
                <p>
                    Pastikan Personal Number dan data Anda benar. Setelah disetujui, dokumen tidak dapat diubah
                    dan tersimpan sebagai bukti resmi.
                </p>
                <a href="{{ route('participant.register') }}" class="btn btn-accent">
                    Mulai Sekarang
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </section>
@endsection

@section('mobile_cta')
    <a href="{{ route('participant.register') }}" class="btn btn-accent">
        Mulai Isi Lembar Komitmen
        <i class="bi bi-arrow-right" aria-hidden="true"></i>
    </a>
@endsection