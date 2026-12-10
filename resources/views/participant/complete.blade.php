@extends('layouts.participant')

@section('title', 'Persetujuan Selesai — '.$event->event_name)
@section('meta_description', 'Bukti persetujuan Lembar Komitmen digital Anda.')

@section('content')
    <section class="section pt-4">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="flow-steps mb-4" aria-label="Tahapan pengisian">
                        <div class="flow-step is-done">
                            <span class="flow-step-bar"></span>
                            <span class="flow-step-label">1. Cek PN</span>
                        </div>
                        <div class="flow-step is-done">
                            <span class="flow-step-bar"></span>
                            <span class="flow-step-label">2. Lembar Komitmen</span>
                        </div>
                        <div class="flow-step is-active">
                            <span class="flow-step-bar"></span>
                            <span class="flow-step-label">3. Selesai</span>
                        </div>
                    </div>

                    <div class="form-card text-center">
                        <span class="success-icon">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                        </span>

                        <p class="section-label">Langkah 3 dari 3</p>
                        <h1 class="section-title mb-2">Persetujuan berhasil dicatat</h1>
                        <p class="text-muted mb-0" style="line-height: 1.7;">
                            Terima kasih, <strong>{{ $participant->name }}</strong>. Persetujuan Anda terhadap
                            Lembar Komitmen telah tersimpan.
                        </p>

                        <dl class="summary-list text-start mt-4">
                            <div>
                                <dt>Personal Number</dt>
                                <dd>{{ $participant->personal_number }}</dd>
                            </div>
                            <div>
                                <dt>Nama Peserta</dt>
                                <dd>{{ $participant->name }}</dd>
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
                                <dt>Waktu Persetujuan</dt>
                                <dd>
                                    {{ $consent->approved_at->locale(app()->getLocale())->translatedFormat('d F Y, H:i') }} WIB
                                </dd>
                            </div>
                        </dl>

                        <a href="{{ route('participant.document', ['consent' => $consent, 'download' => 1]) }}"
                           class="btn btn-accent w-100 mt-4">
                            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
                            Unduh Lembar Komitmen (PDF)
                        </a>
                        <p class="form-hint text-center mt-2 mb-0">
                            Dokumen PDF tersimpan aman dan hanya dapat diakses oleh Anda.
                        </p>

                        <div class="d-flex flex-column flex-sm-row gap-2 mt-4">
                            <a href="{{ route('participant.statement') }}" class="btn btn-ghost">
                                <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
                                Lihat Lembar Komitmen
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
    </section>
@endsection