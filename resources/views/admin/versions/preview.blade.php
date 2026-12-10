@extends('layouts.admin')

@section('title', 'Pratinjau Lembar Komitmen')
@section('eyebrow', 'Pratinjau Lembar Komitmen')
@section('page_title', 'Pratinjau Lembar Komitmen')

@section('content')
    <div class="mb-3 d-flex flex-wrap gap-2">
        <a href="{{ route('admin.versions.edit') }}" class="btn btn-ghost btn-sm">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            Kembali ke Lembar Komitmen
        </a>
        <a href="{{ route('admin.versions.edit') }}" class="btn btn-accent btn-sm">
            <i class="bi bi-pencil-square" aria-hidden="true"></i>
            Ubah Lembar Komitmen
        </a>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <article class="admin-card admin-preview-paper">
                <div class="p-3 p-md-4">
                    @include('partials.statement-letterhead')

                    <div>
                        <p class="section-label mb-2">Pratinjau tampilan peserta</p>
                        <h2 class="section-title mb-0">{{ $statement->title }}</h2>
                    </div>

                    @if ($statement->published_at)
                        <p class="text-muted small mb-4 mt-2">
                            Berlaku sejak
                            {{ $statement->published_at->locale(app()->getLocale())->translatedFormat('d F Y, H:i') }} WIB.
                        </p>
                    @endif

                    <hr class="my-4">

                    <div class="statement-body">
                        @include('partials.statement-content', ['body' => $statement->body])
                    </div>
                </div>
            </article>
        </div>

        <div class="col-lg-4">
            <div class="admin-card">
                <div class="admin-card-header">
                    <h2 class="admin-card-title">Informasi Lembar Komitmen</h2>
                    <span class="admin-badge is-approved">
                        <i class="bi bi-broadcast" aria-hidden="true"></i>
                        Berlaku
                    </span>
                </div>

                <div class="p-3">
                    <dl class="admin-detail-list">
                        <div>
                            <dt>Persetujuan</dt>
                            <dd>{{ number_format($consentCount, 0, ',', '.') }} peserta</dd>
                        </div>
                        <div>
                            <dt>Dibuat oleh</dt>
                            <dd>{{ $statement->creator?->name ?? 'Sistem' }}</dd>
                        </div>
                        <div>
                            <dt>Berlaku sejak</dt>
                            <dd>{{ $statement->published_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>Terakhir diubah</dt>
                            <dd>{{ $statement->updated_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') ?? '—' }}</dd>
                        </div>
                    </dl>

                    <div class="alert alert-info mt-3 mb-0 small" role="note">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        Jika Lembar Komitmen diubah setelah ada persetujuan, peserta akan diminta menyetujui ulang.
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection