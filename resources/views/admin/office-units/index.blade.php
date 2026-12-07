@extends('layouts.admin')

@section('title', 'Master Kode Uker')
@section('eyebrow', 'Pengaturan Acara')
@section('page_title', 'Master Kode Uker')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <p class="text-muted mb-0 small">
            {{ number_format($totalCount, 0, ',', '.') }} kode uker terdaftar,
            {{ number_format($activeCount, 0, ',', '.') }} aktif dan dapat dipilih peserta.
        </p>

        <a href="{{ route('admin.office-units.create') }}" class="btn btn-accent btn-sm">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            Tambah Kode Uker
        </a>
    </div>

    @if ($activeCount === 0)
        <div class="alert alert-warning" role="alert">
            <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
            <strong>Tidak ada Kode Uker aktif.</strong>
            Peserta tidak dapat mengisi identitas sampai Anda mengaktifkan minimal satu kode uker.
        </div>
    @endif

    <div class="admin-card">
        <div class="admin-card-header">
            <div>
                <h2 class="admin-card-title">Daftar kode uker</h2>
                <p class="admin-card-subtitle">{{ number_format($officeUnits->total(), 0, ',', '.') }} data ditemukan.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.office-units.index') }}" class="admin-filter">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-lg-6">
                    <label for="q" class="form-label">Cari kode uker</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <input type="search"
                               id="q"
                               name="q"
                               value="{{ $filters['q'] }}"
                               class="form-control"
                               placeholder="Kode uker atau kantor cabang…"
                               maxlength="100">
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Semua</option>
                        <option value="active" @selected($filters['status'] === 'active')>Aktif</option>
                        <option value="inactive" @selected($filters['status'] === 'inactive')>Nonaktif</option>
                    </select>
                </div>

                <div class="col-6 col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-accent btn-sm flex-fill">
                        <i class="bi bi-funnel" aria-hidden="true"></i>
                        Filter
                    </button>
                    @if ($hasFilter)
                        <a href="{{ route('admin.office-units.index') }}" class="btn btn-ghost btn-sm" aria-label="Reset filter">
                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>

        @if ($officeUnits->isEmpty())
            <div class="admin-empty">
                <span class="admin-empty-icon"><i class="bi bi-diagram-3" aria-hidden="true"></i></span>
                <p class="fw-semibold mb-1">
                    {{ $hasFilter ? 'Tidak ada kode uker yang cocok' : 'Belum ada kode uker' }}
                </p>
                <p class="mb-0 small">
                    {{ $hasFilter
                        ? 'Coba ubah kata kunci atau reset filter.'
                        : 'Tambahkan satu per satu, atau impor sekaligus dari file CSV.' }}
                </p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Kode Uker</th>
                            <th scope="col">Kantor Cabang</th>
                            <th scope="col" class="d-none d-md-table-cell">Peserta</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($officeUnits as $unit)
                            <tr>
                                <td class="fw-semibold text-nowrap">{{ $unit->uker_code }}</td>
                                <td>{{ $unit->branch_office }}</td>
                                <td class="d-none d-md-table-cell">
                                    {{ number_format($unit->participants_count, 0, ',', '.') }}
                                </td>
                                <td>
                                    @if ($unit->is_active)
                                        <span class="admin-badge is-approved">
                                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                            Aktif
                                        </span>
                                    @else
                                        <span class="admin-badge is-archived">
                                            <i class="bi bi-slash-circle" aria-hidden="true"></i>
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex justify-content-end flex-wrap gap-1">
                                        <a href="{{ route('admin.office-units.edit', $unit) }}"
                                           class="btn btn-ghost btn-sm"
                                           aria-label="Ubah kode uker {{ $unit->uker_code }}">
                                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                            <span class="d-none d-xl-inline">Ubah</span>
                                        </a>

                                        <form method="POST"
                                              action="{{ route('admin.office-units.toggle', $unit) }}"
                                              data-confirm="{{ $unit->is_active
                                                  ? 'Nonaktifkan kode uker '.$unit->uker_code.'? Peserta baru tidak dapat memilihnya.'
                                                  : 'Aktifkan kode uker '.$unit->uker_code.'?' }}">
                                            @csrf
                                            <button type="submit"
                                                    class="btn btn-ghost btn-sm {{ $unit->is_active ? 'text-danger' : '' }}"
                                                    aria-label="{{ $unit->is_active ? 'Nonaktifkan' : 'Aktifkan' }} kode uker {{ $unit->uker_code }}">
                                                <i class="bi {{ $unit->is_active ? 'bi-slash-circle' : 'bi-check2-circle' }}" aria-hidden="true"></i>
                                                <span class="d-none d-xl-inline">{{ $unit->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                                            </button>
                                        </form>

                                        @if ($unit->participants_count === 0 && ! ($unit->is_active && $activeCount <= 1))
                                            <form method="POST"
                                                  action="{{ route('admin.office-units.destroy', $unit) }}"
                                                  data-confirm="Hapus kode uker {{ $unit->uker_code }} — {{ $unit->branch_office }}? Tindakan ini tidak dapat dibatalkan.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="btn btn-ghost btn-sm text-danger"
                                                        aria-label="Hapus kode uker {{ $unit->uker_code }}">
                                                    <i class="bi bi-trash3" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($officeUnits->hasPages())
                <div class="admin-pagination">
                    {{ $officeUnits->links() }}
                </div>
            @endif
        @endif
    </div>

    <details class="admin-card admin-import mt-4">
        <summary class="admin-import-summary">
            <span>
                <i class="bi bi-filetype-csv" aria-hidden="true"></i>
                Impor massal dari CSV
            </span>
            <i class="bi bi-chevron-down" aria-hidden="true"></i>
        </summary>

        <div class="p-3 p-md-4">
            <p class="small text-muted">
                File harus memiliki header <code>uker_code</code> dan <code>branch_office</code>.
                Baris dengan kode yang sudah ada akan diperbarui kantor cabangnya.
                Pemisah koma atau titik koma didukung.
            </p>

            <form method="POST" action="{{ route('admin.office-units.import') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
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