@extends('layouts.admin')

@section('title', 'Data Peserta')
@section('eyebrow', 'Monitoring Acara')
@section('page_title', 'Data Peserta')

@section('content')
    @php
        $participantExportQuery = array_filter([
            'q' => $filters['q'],
            'unit' => $filters['unit'],
            'status' => $filters['status'],
        ], fn ($value) => $value !== '');

        $consentExportQuery = array_filter([
            'q' => $filters['q'],
            'unit' => $filters['unit'],
        ], fn ($value) => $value !== '');
    @endphp

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <p class="text-muted mb-0 small">
            {{ number_format($participants->total(), 0, ',', '.') }} peserta terdaftar.
            Peserta masuk dengan PN yang sudah didaftarkan panitia.
        </p>

        <a href="{{ route('admin.participants.create') }}" class="btn btn-accent btn-sm">
            <i class="bi bi-person-plus" aria-hidden="true"></i>
            Tambah Peserta
        </a>
    </div>

    <div class="admin-card">
        <div class="admin-card-header">
            <div>
                <h2 class="admin-card-title">Daftar peserta</h2>
                <p class="admin-card-subtitle">
                    {{ number_format($participants->total(), 0, ',', '.') }} peserta ditemukan.
                    @if ($activeVersion)
                        <span class="d-block">Status mengacu pada Lembar Komitmen yang berlaku.</span>
                    @endif
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.participants.export', $participantExportQuery) }}"
                   class="btn btn-ghost btn-sm"
                   title="Unduh CSV peserta sesuai filter saat ini">
                    <i class="bi bi-filetype-csv" aria-hidden="true"></i>
                    Ekspor Peserta
                </a>

                <a href="{{ route('admin.consents.export', $consentExportQuery) }}"
                   class="btn btn-ghost btn-sm"
                   title="Unduh CSV persetujuan sesuai filter saat ini">
                    <i class="bi bi-filetype-csv" aria-hidden="true"></i>
                    Ekspor Persetujuan
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.participants.index') }}" class="admin-filter">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-lg-5">
                    <label for="q" class="form-label">Cari peserta</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <input type="search"
                               id="q"
                               name="q"
                               value="{{ $filters['q'] }}"
                               class="form-control"
                               placeholder="Nama, PN, email, unit…"
                               maxlength="100">
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <label for="unit" class="form-label">Unit Kerja</label>
                    <input type="search"
                           id="unit"
                           name="unit"
                           value="{{ $filters['unit'] }}"
                           class="form-control"
                           placeholder="Semua unit kerja"
                           maxlength="100">
                </div>

                <div class="col-6 col-lg-2">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Semua</option>
                        <option value="approved" @selected($filters['status'] === 'approved')>Sudah menyetujui Lembar Komitmen</option>
                        <option value="pending" @selected($filters['status'] === 'pending')>Belum menyetujui Lembar Komitmen</option>
                        <option value="outdated" @selected($filters['status'] === 'outdated')>Perlu menyetujui ulang</option>
                    </select>
                </div>

                <div class="col-12 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-accent btn-sm flex-fill">
                        <i class="bi bi-funnel" aria-hidden="true"></i>
                        Filter
                    </button>
                    @if ($hasFilter)
                        <a href="{{ route('admin.participants.index') }}" class="btn btn-ghost btn-sm" aria-label="Reset filter">
                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>

        @if ($participants->isEmpty())
            <div class="admin-empty">
                <span class="admin-empty-icon"><i class="bi bi-people" aria-hidden="true"></i></span>
                <p class="fw-semibold mb-1">
                    {{ $hasFilter ? 'Tidak ada peserta yang cocok' : 'Belum ada peserta terdaftar' }}
                </p>
                <p class="mb-0 small">
                    {{ $hasFilter
                        ? 'Coba ubah kata kunci atau reset filter.'
                        : 'Tambahkan peserta satu per satu atau impor CSV agar peserta dapat masuk dengan PN.' }}
                </p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Peserta</th>
                            <th scope="col" class="d-none d-md-table-cell">Unit / Branch</th>
                            <th scope="col" class="d-none d-xl-table-cell">Kontak</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="d-none d-xl-table-cell">Waktu setuju</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($participants as $participant)
                            @php
                                $latestConsent = $participant->latestConsent;
                                $isActiveConsent = $latestConsent
                                    && $activeVersion
                                    && $latestConsent->statement_version_id === $activeVersion->id;
                                $isLegacyConsent = $latestConsent && $activeVersion && ! $isActiveConsent;
                            @endphp
                            <tr>
                                <td>
                                    <span class="admin-person-name">{{ $participant->name }}</span>
                                    <span class="admin-person-meta">{{ $participant->personal_number }}</span>
                                </td>
                                <td class="d-none d-md-table-cell">
                                    <span class="d-block">{{ $participant->uker_code }}</span>
                                    <span class="admin-person-meta">{{ $participant->branch_office }}</span>
                                </td>
                                <td class="d-none d-xl-table-cell">
                                    <span class="d-block">{{ $participant->email ?: '—' }}</span>
                                    <span class="admin-person-meta">{{ $participant->phone ?: 'Tanpa nomor HP' }}</span>
                                </td>
                                <td>
                                    @if ($isActiveConsent || ($latestConsent && ! $activeVersion))
                                        <span class="admin-badge is-approved">
                                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                            Setuju
                                        </span>
                                    @elseif ($isLegacyConsent)
                                        <span class="admin-badge is-pending"
                                              title="Peserta perlu menyetujui ulang Lembar Komitmen yang telah diperbarui">
                                            <i class="bi bi-clock-history" aria-hidden="true"></i>
                                            Perlu setuju ulang
                                        </span>
                                    @else
                                        <span class="admin-badge is-pending">
                                            <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                                            Belum
                                        </span>
                                    @endif
                                </td>
                                <td class="d-none d-xl-table-cell text-nowrap">
                                    {{ $latestConsent?->approved_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') ?? '—' }}
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        @if ($participant->latestConsent)
                                            <a href="{{ route('admin.consents.document', $participant->latestConsent) }}"
                                               class="btn btn-ghost btn-sm"
                                               title="Unduh PDF"
                                               aria-label="Unduh PDF {{ $participant->name }}">
                                                <i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i>
                                            </a>
                                        @endif
                                        <a href="{{ route('admin.participants.edit', $participant) }}"
                                           class="btn btn-ghost btn-sm"
                                           title="Ubah data peserta"
                                           aria-label="Ubah data {{ $participant->name }}">
                                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        </a>
                                        <a href="{{ route('admin.participants.show', $participant) }}"
                                           class="btn btn-ghost btn-sm">
                                            Detail
                                        </a>
                                        <form method="POST"
                                              action="{{ route('admin.participants.destroy', $participant) }}"
                                              data-confirm="Hapus peserta {{ $participant->name }} ({{ $participant->personal_number }}) beserta semua persetujuan dan PDF-nya? Tindakan ini tidak dapat dibatalkan.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-ghost btn-sm text-danger" aria-label="Hapus peserta {{ $participant->name }}">
                                                <i class="bi bi-trash3" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($participants->hasPages())
                <div class="admin-pagination">
                    {{ $participants->links() }}
                </div>
            @endif
        @endif
    </div>
    <details class="admin-card admin-import mt-4">
        <summary class="admin-import-summary">
            <span>
                <i class="bi bi-filetype-csv" aria-hidden="true"></i>
                Impor data peserta dari CSV
            </span>
            <i class="bi bi-chevron-down" aria-hidden="true"></i>
        </summary>

        <div class="p-3 p-md-4">
            <p class="small text-muted">
                File harus memiliki header <code>personal_number</code>, <code>name</code>,
                <code>position</code>, <code>uker_code</code>, dan <code>branch_office</code>.
                Kolom <code>email</code> dan <code>phone</code> opsional.
                PN yang kurang dari 8 digit otomatis dilengkapi angka nol di depan
                (contoh: <code>206707</code> menjadi <code>00206707</code>).
                Data dengan PN yang sudah ada akan diperbarui, kecuali peserta yang sudah menyetujui.
            </p>

            <form method="POST" action="{{ route('admin.participants.import') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                @csrf

                <div class="col-12 col-md-8">
                    <label for="file" class="form-label">File CSV</label>
                    <input type="file"
                           id="file"
                           name="file"
                           class="form-control @error('file') is-invalid @enderror"
                           accept=".csv,text/csv"
                           required>
                    @error('file')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-4">
                    <button type="submit" class="btn btn-accent w-100">
                        <i class="bi bi-upload" aria-hidden="true"></i>
                        Impor Sekarang
                    </button>
                </div>
            </form>

            <p class="form-hint mt-2 mb-0">Ukuran maksimal 5 MB. Tidak ada data yang dihapus saat impor.</p>
        </div>
    </details>
@endsection