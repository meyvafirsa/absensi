@extends('layouts.participant')

@section('title', 'QR Pendaftaran — '.$event->event_name)
@section('meta_description', 'Pindai QR code untuk mengisi dan menyetujui surat pernyataan digital.')

@section('content')
    <section class="section pt-4">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 col-xl-7">
                    <div class="form-card qr-poster text-center">
                        <p class="section-label">Akses Cepat</p>
                        <h1 class="section-title mb-2">QR Mengisi Formulir Komitemen</h1>
                        <p class="text-muted mb-4" style="line-height: 1.7;">
                            Tampilkan halaman ini di layar acara, atau cetak dan tempelkan pada papan informasi.
                            Peserta cukup memindai QR dengan kamera smartphone.
                        </p>

                        <div class="qr-frame">
                            <img src="{{ route('qr.svg') }}"
                                 alt="QR code menuju formulir pendaftaran peserta"
                                 width="320"
                                 height="320">
                        </div>

                        <p class="qr-url">{{ $targetUrl }}</p>

                        <div class="d-flex flex-column flex-sm-row justify-content-center gap-2 mt-4 no-print">
                            <a href="{{ route('qr.png', ['download' => 1]) }}" class="btn btn-accent">
                                <i class="bi bi-file-earmark-image" aria-hidden="true"></i>
                                Unduh PNG
                            </a>
                            <a href="{{ route('qr.svg', ['download' => 1]) }}" class="btn btn-ghost">
                                <i class="bi bi-filetype-svg" aria-hidden="true"></i>
                                Unduh SVG
                            </a>
                            <button type="button" class="btn btn-ghost" data-print-qr>
                                <i class="bi bi-printer" aria-hidden="true"></i>
                                Cetak
                            </button>
                            <a href="{{ route('attendance.qr.show') }}" class="btn btn-ghost">
                                <i class="bi bi-person-check" aria-hidden="true"></i>
                                QR Absensi
                            </a>
                        </div>

                        @php
                            $isLocalTarget = str_contains($targetUrl, 'localhost')
                                || str_contains($targetUrl, '127.0.0.1');
                        @endphp

                        @if ($isLocalTarget)
                            <div class="alert alert-warning mt-4 mb-0 small text-start no-print" role="alert">
                                <strong>QR ini belum bisa dipindai dari ponsel.</strong>
                                Alamat tujuan masih <code>{{ $targetUrl }}</code>.
                                Buka halaman ini lewat alamat IP komputer (misalnya
                                <code>http://192.168.x.x:8000/qr</code>) atau isi
                                <code>QR_TARGET_URL</code> di <code>.env</code> dengan alamat yang dapat
                                diakses ponsel, lalu jalankan <code>php artisan config:clear</code>.
                            </div>
                        @endif

                        <div class="alert alert-info mt-4 mb-0 small text-start no-print" role="note">
                            <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                            Pastikan alamat <strong>{{ $targetUrl }}</strong> dapat dibuka dari smartphone peserta.
                            @if (app()->environment('local'))
                                Untuk produksi, atur <code>APP_URL</code> sesuai domain resmi sebelum mencetak QR.
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        document.querySelector('[data-print-qr]')?.addEventListener('click', () => window.print());
    </script>
@endpush