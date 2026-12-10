@use('Illuminate\Support\Facades\Storage')
@use('Illuminate\Support\Str')

@extends('layouts.admin')

@section('title', 'Detail Persetujuan')
@section('eyebrow', 'Audit Persetujuan')
@section('page_title', 'Detail Persetujuan')

@section('content')
    @php
        $participant = $consent->participant;
        $exists = app(\App\Services\ConsentDocumentService::class)->exists($consent);
        $verified = $exists && app(\App\Services\ConsentDocumentService::class)->matchesStoredHash($consent);
        $size = $exists
            ? Storage::disk(\App\Services\ConsentDocumentService::DISK)->size($consent->document_path)
            : null;
    @endphp

    <div class="mb-3 d-flex flex-wrap gap-2">
        <a href="{{ route('admin.participants.index') }}" class="btn btn-ghost btn-sm">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            Daftar peserta
        </a>

        @if ($participant)
            <a href="{{ route('admin.participants.show', $participant) }}" class="btn btn-ghost btn-sm">
                <i class="bi bi-person" aria-hidden="true"></i>
                Profil peserta
            </a>
        @endif
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="admin-card">
                <div class="admin-card-header">
                    <div>
                        <h2 class="admin-card-title">Lembar Komitmen</h2>
                        <p class="admin-card-subtitle text-break">{{ $consent->reference_number }}</p>
                    </div>

                    @if ($verified)
                        <span class="admin-badge is-approved">
                            <i class="bi bi-shield-check" aria-hidden="true"></i>
                            Terverifikasi
                        </span>
                    @else
                        <span class="admin-badge is-pending">
                            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                            Perlu perhatian
                        </span>
                    @endif
                </div>

                <div class="p-3">
                    <dl class="admin-detail-list">
                        <div>
                            <dt>Peserta</dt>
                            <dd>{{ $participant?->name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>Personal Number</dt>
                            <dd>{{ $participant?->personal_number ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>Jabatan</dt>
                            <dd>{{ $participant?->position ?: 'Supervisor' }}</dd>
                        </div>
                        <div>
                            <dt>Unit Kerja</dt>
                            <dd>{{ $participant?->uker_code ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>Branch Office</dt>
                            <dd>{{ $participant?->branch_office ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>Judul Lembar Komitmen</dt>
                            <dd>{{ $consent->statementVersion?->title ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>Waktu persetujuan</dt>
                            <dd>{{ $consent->approved_at?->locale(app()->getLocale())->translatedFormat('d F Y, H:i:s') }} WIB</dd>
                        </div>
                        <div>
                            <dt>Alamat IP</dt>
                            <dd>{{ $consent->ip_address ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>Ukuran dokumen</dt>
                            <dd>{{ $size ? number_format($size / 1024, 1, ',', '.').' KB' : 'Belum tersedia' }}</dd>
                        </div>
                        <div>
                            <dt>SHA-256</dt>
                            <dd class="admin-ref" title="{{ $consent->document_sha256 }}">
                                {{ $consent->document_sha256 ? Str::substr($consent->document_sha256, 0, 16).'…' : '—' }}
                            </dd>
                        </div>
                    </dl>

                    <div class="d-grid gap-2 mt-3">
                        <a href="{{ route('admin.consents.document', $consent) }}" class="btn btn-accent">
                            <i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i>
                            Unduh PDF Lembar Komitmen
                        </a>

                        <form method="POST"
                              action="{{ route('admin.consents.destroy', $consent) }}"
                              data-confirm="Hapus persetujuan {{ $consent->reference_number }}? PDF dan tanda tangannya ikut terhapus. Peserta harus menyetujui ulang.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger w-100">
                                <i class="bi bi-trash3" aria-hidden="true"></i>
                                Hapus persetujuan
                            </button>
                        </form>
                    </div>

                    @unless ($verified)
                        <div class="alert alert-warning mt-3 mb-0 small" role="note">
                            <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
                            Dokumen belum tersedia atau hash tidak cocok. Unduhan akan mencoba membuat ulang
                            berkas yang hilang; berkas yang berubah isinya tetap ditolak.
                        </div>
                    @endunless
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="admin-card">
                <div class="admin-card-header">
                    <h2 class="admin-card-title">Jejak audit</h2>
                </div>
                <div class="p-3">
                    <dl class="admin-detail-list">
                        <div>
                            <dt>Dibuat</dt>
                            <dd>{{ $consent->created_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}</dd>
                        </div>
                        <div>
                            <dt>Diperbarui</dt>
                            <dd>{{ $consent->updated_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}</dd>
                        </div>
                    </dl>

                    <p class="admin-card-subtitle mt-3 mb-1">User agent</p>
                    <p class="small text-break mb-0">{{ $consent->user_agent ?: 'Tidak tercatat' }}</p>

                    <p class="admin-card-subtitle mt-3 mb-1">Jalur dokumen</p>
                    <p class="small text-break mb-0 admin-ref">{{ $consent->document_path ?: 'Belum dibuat' }}</p>

                    <p class="admin-card-subtitle mt-3 mb-1">Hash lengkap</p>
                    <p class="small text-break mb-0 admin-ref">{{ $consent->document_sha256 ?: 'Belum tersedia' }}</p>
                </div>
            </div>
        </div>
    </div>
@endsection