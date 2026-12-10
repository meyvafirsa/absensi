@extends('layouts.admin')

@section('title', 'Detail Peserta')
@section('eyebrow', 'Data Peserta')
@section('page_title', 'Detail Peserta')

@section('content')
    <div class="mb-3">
        <a href="{{ route('admin.participants.index') }}" class="btn btn-ghost btn-sm">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            Kembali ke daftar
        </a>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="admin-card">
                <div class="admin-card-header">
                    <div>
                        <h2 class="admin-card-title">{{ $participant->name }}</h2>
                        <p class="admin-card-subtitle">{{ $participant->personal_number }}</p>
                    </div>

                    @if ($participant->consents->isNotEmpty())
                        <span class="admin-badge is-approved">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                            Sudah menyetujui
                        </span>
                    @else
                        <span class="admin-badge is-pending">
                            <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                            Belum menyetujui
                        </span>
                    @endif
                </div>

                <div class="p-3">
                    <dl class="admin-detail-list">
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
                            <dt>Email</dt>
                            <dd>{{ $participant->email ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>Nomor HP</dt>
                            <dd>{{ $participant->phone ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>Terdaftar pada</dt>
                            <dd>{{ $participant->created_at?->locale(app()->getLocale())->translatedFormat('d F Y, H:i') }} WIB</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="admin-card mt-4 border border-danger-subtle">
                <div class="admin-card-header">
                    <div>
                        <h2 class="admin-card-title">Hapus peserta</h2>
                        <p class="admin-card-subtitle">
                            Menghapus peserta juga menghapus seluruh persetujuan, PDF, dan tanda tangan.
                            Tindakan ini tidak dapat dibatalkan.
                        </p>
                    </div>
                </div>
                <div class="p-3">
                    <form method="POST"
                          action="{{ route('admin.participants.destroy', $participant) }}"
                          data-confirm="Hapus peserta {{ $participant->name }} ({{ $participant->personal_number }}) beserta semua persetujuan dan PDF-nya? Tindakan ini tidak dapat dibatalkan.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger">
                            <i class="bi bi-trash3" aria-hidden="true"></i>
                            Hapus peserta
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="admin-card">
                <div class="admin-card-header">
                    <h2 class="admin-card-title">Riwayat persetujuan</h2>
                    <span class="admin-card-subtitle">{{ $participant->consents->count() }} catatan</span>
                </div>

                @if ($activeVersion && ! $participant->consents->contains('statement_version_id', $activeVersion->id))
                    <div class="alert alert-warning rounded-0 border-start-0 border-end-0 mb-0 small" role="alert">
                        <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
                        Peserta belum menyetujui Lembar Komitmen yang berlaku.
                        @if ($participant->consents->isNotEmpty())
                            Persetujuan yang ada dibuat sebelum Lembar Komitmen diperbarui, sehingga peserta perlu menyetujui ulang.
                        @endif
                    </div>
                @endif

                @if ($participant->consents->isEmpty())
                    <div class="admin-empty">
                        <span class="admin-empty-icon"><i class="bi bi-file-earmark-x" aria-hidden="true"></i></span>
                        <p class="fw-semibold mb-1">Belum ada persetujuan</p>
                        <p class="mb-0 small">Peserta belum menyetujui Lembar Komitmen.</p>
                    </div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($participant->consents as $consent)
                            <div class="list-group-item p-3">
                                <div class="d-flex justify-content-between gap-2">
                                    <div class="min-w-0">
                                        <p class="mb-1 fw-semibold small text-break">
                                            {{ $consent->reference_number }}
                                        </p>
                                        <p class="mb-0 text-muted small">
                                            {{ $consent->approved_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }} WIB
                                            @if ($activeVersion && $consent->statement_version_id === $activeVersion->id)
                                                <span class="admin-badge is-approved ms-1">Sesuai Lembar Komitmen berlaku</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    <a href="{{ route('admin.consents.show', $consent) }}" class="btn btn-ghost btn-sm flex-fill">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                        Detail
                                    </a>
                                    <a href="{{ route('admin.consents.document', $consent) }}" class="btn btn-accent btn-sm flex-fill">
                                        <i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i>
                                        Unduh PDF
                                    </a>
                                    <form method="POST"
                                          action="{{ route('admin.consents.destroy', $consent) }}"
                                          data-confirm="Hapus persetujuan {{ $consent->reference_number }}? PDF dan tanda tangannya ikut terhapus. Peserta harus menyetujui ulang.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-ghost btn-sm text-danger" aria-label="Hapus persetujuan {{ $consent->reference_number }}">
                                            <i class="bi bi-trash3" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection