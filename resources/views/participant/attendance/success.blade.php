@extends('layouts.participant')

@section('title', 'Kehadiran Tercatat — '.$event->event_name)
@section('meta_description', 'Bukti kehadiran Anda pada acara.')

@section('content')
    <section class="section pt-4">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="flow-steps mb-4" aria-label="Tahapan absensi">
                        <div class="flow-step is-done">
                            <span class="flow-step-bar"></span>
                            <span class="flow-step-label">1. Cek PN</span>
                        </div>
                        <div class="flow-step is-done">
                            <span class="flow-step-bar"></span>
                            <span class="flow-step-label">2. Konfirmasi</span>
                        </div>
                        <div class="flow-step is-active">
                            <span class="flow-step-bar"></span>
                            <span class="flow-step-label">3. Selesai</span>
                        </div>
                    </div>

                    <div class="row justify-content-center">
                        <div class="col-lg-8">
                            <div class="form-card text-center">
                                <span class="placeholder-icon">
                                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                </span>

                                <p class="section-label">Absensi Kehadiran</p>
                                <h1 class="section-title mb-2">Kehadiran tercatat</h1>
                                <p class="text-muted mb-4" style="line-height: 1.7;">
                                    Terima kasih, kehadiran Anda sudah tersimpan. Tunjukkan halaman ini
                                    kepada panitia bila diperlukan.
                                </p>

                                <dl class="summary-list summary-list-sm text-start">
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
                                    <div>
                                        <dt>Waktu hadir</dt>
                                        <dd>
                                            {{ $attendance->checked_in_at->locale(app()->getLocale())->translatedFormat('d F Y, H:i') }} WIB
                                        </dd>
                                    </div>
                                </dl>

                                <div class="d-grid gap-2 mt-4">
                                    <a href="{{ route('participant.register') }}" class="btn btn-accent">
                                        <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
                                        Isi Surat Pernyataan
                                    </a>
                                    <a href="{{ route('home') }}" class="btn btn-ghost">
                                        <i class="bi bi-house" aria-hidden="true"></i>
                                        Kembali ke Beranda
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection