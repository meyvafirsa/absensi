@extends('layouts.participant')

@section('title', 'Konfirmasi Kehadiran — '.$event->event_name)
@section('meta_description', 'Periksa identitas Anda sebelum mencatat kehadiran.')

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
                        <div class="flow-step is-active">
                            <span class="flow-step-bar"></span>
                            <span class="flow-step-label">2. Konfirmasi</span>
                        </div>
                        <div class="flow-step">
                            <span class="flow-step-bar"></span>
                            <span class="flow-step-label">3. Selesai</span>
                        </div>
                    </div>

                    @include('participant.partials.identity-summary', [
                        'changeUrl' => route('attendance.form'),
                        'changeLabel' => 'Bukan data Anda? Ganti PN',
                    ])

                    <div class="row g-4">
                        <div class="col-lg-8">
                            <div class="form-card">
                                <p class="section-label">Langkah 2 dari 3</p>
                                <h1 class="section-title mb-2">Konfirmasi kehadiran</h1>
                                <p class="text-muted mb-4" style="line-height: 1.7;">
                                    Periksa kembali identitas di samping. Jika sudah sesuai, tekan tombol
                                    <strong>Ya, Saya Hadir</strong>. Kehadiran akan langsung tercatat.
                                </p>

                                <div class="alert alert-info small" role="note">
                                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                    Kehadiran hanya dapat dicatat satu kali. Jika data ini bukan milik Anda,
                                    kembali dan masukkan PN yang benar.
                                </div>

                                <form method="POST" action="{{ route('attendance.save') }}" class="mt-4">
                                    @csrf

                                    <button type="submit" class="btn btn-accent w-100">
                                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                        Ya, Saya Hadir
                                    </button>

                                    <a href="{{ route('attendance.form') }}" class="btn btn-ghost w-100 mt-2">
                                        <i class="bi bi-arrow-left" aria-hidden="true"></i>
                                        Ganti PN
                                    </a>
                                </form>
                            </div>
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
                                        Data diambil dari data peserta panitia. Jika ada yang tidak sesuai,
                                        hubungi panitia sebelum mencatat kehadiran.
                                    </p>
                                </aside>

                                <aside class="form-card mt-3">
                                    <p class="section-label">Setelah absen</p>

                                    <ul class="check-list small">
                                        <li>
                                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                            Halaman bukti kehadiran dapat ditunjukkan kepada panitia.
                                        </li>
                                        <li>
                                            <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
                                            Anda tetap dapat mengisi surat pernyataan setelah absen.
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