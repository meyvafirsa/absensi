@extends('layouts.participant')

@section('title', $version ? $version->title.' — '.$event->event_name : 'Lembar Komitmen — '.$event->event_name)
@section('meta_description', 'Baca Lembar Komitmen dan berikan persetujuan Anda secara digital.')

@section('content')
    <section class="section pt-4">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="flow-steps mb-4" aria-label="Tahapan pengisian">
                        <div class="flow-step is-done">
                            <span class="flow-step-bar"></span>
                            <span class="flow-step-label">1. Cek PN</span>
                        </div>
                        <div class="flow-step is-active">
                            <span class="flow-step-bar"></span>
                            <span class="flow-step-label">2. Lembar Komitmen</span>
                        </div>
                        <div class="flow-step">
                            <span class="flow-step-bar"></span>
                            <span class="flow-step-label">3. Selesai</span>
                        </div>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-8">
                            @if (! $version)
                                <div class="form-card">
                                    <span class="placeholder-icon">
                                        <i class="bi bi-file-earmark-x" aria-hidden="true"></i>
                                    </span>
                                    <h1 class="section-title text-center mb-3">Lembar Komitmen belum tersedia</h1>
                                    <p class="text-muted text-center mb-4">
                                        Panitia belum menyiapkan Lembar Komitmen. Silakan hubungi panitia acara.
                                    </p>
                                    <a href="{{ route('home') }}" class="btn btn-ghost w-100">
                                        <i class="bi bi-arrow-left" aria-hidden="true"></i>
                                        Kembali ke Beranda
                                    </a>
                                </div>
                            @else
                                @include('participant.partials.identity-summary')

                                <article class="form-card">
                                    @include('partials.statement-letterhead')

                                    <div class="mb-2">
                                        <p class="section-label mb-2">Langkah 2 dari 3</p>
                                        <h1 class="section-title mb-0">{{ $version->title }}</h1>
                                    </div>

                                    @if ($version->published_at)
                                        <p class="text-muted small mb-4">
                                            Berlaku sejak
                                            {{ $version->published_at->locale(app()->getLocale())->translatedFormat('d F Y') }}.
                                            Bacalah seluruh isi Lembar Komitmen sebelum memberikan persetujuan.
                                        </p>
                                    @endif

                                    <div class="statement-body">
                                        @include('partials.statement-content', ['body' => $version->body])
                                    </div>

                                    <hr class="my-4">

                                    @if ($consent)
                                        <div class="consent-success">
                                            <span class="consent-success-icon">
                                                <i class="bi bi-check-lg" aria-hidden="true"></i>
                                            </span>
                                            <div>
                                                <p class="fw-semibold mb-1">Anda sudah menyetujui Lembar Komitmen ini</p>
                                                <p class="small text-muted mb-0">
                                                    Disetujui
                                                    {{ $consent->approved_at->locale(app()->getLocale())->translatedFormat('d F Y, H:i') }} WIB
                                                </p>
                                            </div>
                                        </div>

                                        <div class="d-flex flex-column flex-sm-row gap-2 mt-3">
                                            <a href="{{ route('participant.complete') }}" class="btn btn-accent flex-fill">
                                                Lihat Bukti Persetujuan
                                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                            </a>
                                            <a href="{{ route('participant.document', ['consent' => $consent, 'download' => 1]) }}"
                                               class="btn btn-ghost flex-fill">
                                                <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
                                                Unduh PDF
                                            </a>
                                        </div>
                                    @else
                                        @if ($errors->any())
                                            <div class="alert alert-danger" role="alert">
                                                <div class="fw-semibold mb-1">
                                                    <i class="bi bi-exclamation-octagon me-1" aria-hidden="true"></i>
                                                    Persetujuan belum dapat diproses
                                                </div>
                                                <ul class="mb-0 ps-3 small">
                                                    @foreach ($errors->all() as $error)
                                                        <li>{{ $error }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif

                                        <form method="POST" action="{{ route('participant.consent.store') }}" data-consent-form>
                                            @csrf

                                            <div class="signature-pad @error('signature') is-invalid @enderror"
                                                 data-signature-pad>
                                                <div class="signature-pad-head">
                                                    <div>
                                                        <p class="form-label mb-1">Tanda tangan peserta</p>
                                                        <p class="form-hint mt-0 mb-0">
                                                            Gambar tanda tangan Anda dengan jari pada area di bawah ini.
                                                        </p>
                                                    </div>
                                                    <button type="button"
                                                            class="btn btn-ghost btn-sm signature-clear"
                                                            data-signature-clear>
                                                        <i class="bi bi-eraser" aria-hidden="true"></i>
                                                        Hapus
                                                    </button>
                                                </div>

                                                <div class="signature-canvas-wrap">
                                                    <canvas class="signature-canvas"
                                                            data-signature-canvas
                                                            aria-label="Area tanda tangan peserta">Browser Anda tidak mendukung area tanda tangan.</canvas>
                                                </div>

                                                <input type="hidden" name="signature" data-signature-input value="">

                                                @error('signature')
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror

                                                <p class="form-hint mb-0 mt-2" data-signature-status>
                                                    Tanda tangan belum diisi.
                                                </p>
                                            </div>

                                            <label class="consent-box mt-3" data-consent-box>
                                                <input type="checkbox"
                                                       name="agree"
                                                       value="1"
                                                       class="form-check-input"
                                                       data-consent-checkbox
                                                       @checked(old('agree'))
                                                       required>
                                                <span>
                                                    Saya telah membaca dan menyetujui seluruh isi Lembar Komitmen ini.
                                                </span>
                                            </label>

                                            <button type="submit"
                                                    class="btn btn-accent w-100 mt-3"
                                                    data-consent-button
                                                    disabled>
                                                Saya Setuju
                                                <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                            </button>

                                            <p class="form-hint text-center mt-3 mb-0">
                                                Persetujuan akan tercatat dengan waktu persetujuan.
                                            </p>

                                            <noscript>
                                                <div class="alert alert-warning mt-3 mb-0">
                                                    Aktifkan JavaScript pada browser untuk mengaktifkan tombol persetujuan.
                                                </div>
                                            </noscript>
                                        </form>
                                    @endif
                                </article>
                            @endif
                        </div>

                        <div class="col-lg-4">
                            <div class="sticky-sidebar">
                                <aside class="form-card d-none d-lg-block">
                                    <p class="section-label">Identitas Anda</p>

                                    <dl class="summary-list summary-list-sm">
                                        <div>
                                            <dt>Nama</dt>
                                            <dd>{{ $participant->name }}</dd>
                                        </div>
                                        <div>
                                            <dt>PN</dt>
                                            <dd>{{ $participant->personal_number }}</dd>
                                        </div>
                                        <div>
                                            <dt>Jabatan</dt>
                                            <dd>{{ $participant->position ?: 'Supervisor' }}</dd>
                                        </div>
                                        <div>
                                            <dt>Unit Kerja</dt>
                                            <dd>{{ $participant->uker_code }}</dd>
                                        </div>
                                        <div>
                                            <dt>Branch Office</dt>
                                            <dd>{{ $participant->branch_office }}</dd>
                                        </div>
                                    </dl>

                                    <p class="form-hint mt-3 mb-0">
                                        Data diambil dari data peserta panitia.
                                        Jika ada yang tidak sesuai, hubungi panitia.
                                    </p>
                                </aside>

                                <aside class="form-card mt-3">
                                    <p class="section-label">Tentang Dokumen</p>

                                    <ul class="check-list small">
                                        <li>
                                            <i class="bi bi-shield-check" aria-hidden="true"></i>
                                            Persetujuan tersimpan permanen setelah dikirim.
                                        </li>
                                        <li>
                                            <i class="bi bi-pen" aria-hidden="true"></i>
                                            Tanda tangan Anda akan tercetak pada PDF Lembar Komitmen.
                                        </li>
                                    </ul>
                                </aside>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection