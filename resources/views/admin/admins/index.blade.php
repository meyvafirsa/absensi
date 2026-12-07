@extends('layouts.admin')

@section('title', 'Akun Admin')
@section('eyebrow', 'Sistem')
@section('page_title', 'Akun Admin')

@section('content')
    @php
        $currentAdmin = auth('admin')->user();
    @endphp

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <p class="text-muted mb-0 small">
            {{ number_format($activeCount, 0, ',', '.') }} akun aktif.
            Setiap tindakan penting tercatat di log aktivitas.
        </p>

        <a href="{{ route('admin.admins.create') }}" class="btn btn-accent btn-sm">
            <i class="bi bi-person-plus" aria-hidden="true"></i>
            Tambah Admin
        </a>
    </div>

    <div class="admin-card">
        <div class="admin-card-header">
            <div>
                <h2 class="admin-card-title">Daftar akun admin</h2>
                <p class="admin-card-subtitle">{{ number_format($admins->total(), 0, ',', '.') }} akun ditemukan.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.admins.index') }}" class="admin-filter">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-lg-6">
                    <label for="q" class="form-label">Cari admin</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <input type="search"
                               id="q"
                               name="q"
                               value="{{ $filters['q'] }}"
                               class="form-control"
                               placeholder="Nama atau email…"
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
                        <a href="{{ route('admin.admins.index') }}" class="btn btn-ghost btn-sm" aria-label="Reset filter">
                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>

        @if ($admins->isEmpty())
            <div class="admin-empty">
                <span class="admin-empty-icon"><i class="bi bi-person-gear" aria-hidden="true"></i></span>
                <p class="fw-semibold mb-1">
                    {{ $hasFilter ? 'Tidak ada admin yang cocok' : 'Belum ada akun admin' }}
                </p>
                <p class="mb-0 small">
                    {{ $hasFilter ? 'Coba ubah kata kunci atau reset filter.' : 'Tambahkan akun admin untuk membantu pengelolaan acara.' }}
                </p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Admin</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="d-none d-md-table-cell">Login terakhir</th>
                            <th scope="col" class="d-none d-lg-table-cell">Dibuat</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($admins as $admin)
                            <tr>
                                <td>
                                    <span class="admin-person-name">
                                        {{ $admin->name }}
                                        @if ($admin->is($currentAdmin))
                                            <span class="admin-badge is-draft ms-1">Anda</span>
                                        @endif
                                    </span>
                                    <span class="admin-person-meta">{{ $admin->email }}</span>
                                </td>
                                <td>
                                    @if ($admin->is_active)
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
                                <td class="d-none d-md-table-cell text-nowrap">
                                    {{ $admin->last_login_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') ?? 'Belum pernah' }}
                                </td>
                                <td class="d-none d-lg-table-cell text-nowrap">
                                    {{ $admin->created_at?->locale(app()->getLocale())->translatedFormat('d M Y') ?? '—' }}
                                </td>
                                <td>
                                    <div class="d-flex justify-content-end flex-wrap gap-1">
                                        <a href="{{ route('admin.admins.edit', $admin) }}"
                                           class="btn btn-ghost btn-sm"
                                           aria-label="Ubah akun {{ $admin->name }}">
                                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                            <span class="d-none d-xl-inline">Ubah</span>
                                        </a>

                                        @unless ($admin->is($currentAdmin))
                                            <form method="POST"
                                                  action="{{ route('admin.admins.toggle', $admin) }}"
                                                  data-confirm="{{ $admin->is_active
                                                      ? 'Nonaktifkan akun '.$admin->email.'? Admin tersebut tidak dapat masuk sampai diaktifkan kembali.'
                                                      : 'Aktifkan akun '.$admin->email.'?' }}">
                                                @csrf
                                                <button type="submit"
                                                        class="btn btn-ghost btn-sm {{ $admin->is_active ? 'text-danger' : '' }}"
                                                        aria-label="{{ $admin->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $admin->name }}">
                                                    <i class="bi {{ $admin->is_active ? 'bi-slash-circle' : 'bi-check2-circle' }}" aria-hidden="true"></i>
                                                    <span class="d-none d-xl-inline">{{ $admin->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                                                </button>
                                            </form>

                                            @unless ($admin->is_active && $activeCount <= 1)
                                                <form method="POST"
                                                      action="{{ route('admin.admins.destroy', $admin) }}"
                                                      data-confirm="Hapus akun {{ $admin->email }} secara permanen? Tindakan ini tidak dapat dibatalkan.">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="btn btn-ghost btn-sm text-danger"
                                                            aria-label="Hapus akun {{ $admin->name }}">
                                                        <i class="bi bi-trash3" aria-hidden="true"></i>
                                                    </button>
                                                </form>
                                            @endunless
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($admins->hasPages())
                <div class="admin-pagination">
                    {{ $admins->links() }}
                </div>
            @endif
        @endif
    </div>

    <div class="alert alert-info mt-3 mb-0 small" role="note">
        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
        Menghapus akun bersifat permanen, tetapi log aktivitasnya tetap tersimpan.
        Gunakan <strong>nonaktifkan</strong> jika hanya ingin mencabut akses.
        Anda tidak dapat menghapus atau menonaktifkan akun sendiri, dan akun aktif terakhir tidak dapat dihapus.
    </div>
@endsection