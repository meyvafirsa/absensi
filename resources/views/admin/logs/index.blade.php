@extends('layouts.admin')

@section('title', 'Log Aktivitas')
@section('eyebrow', 'Sistem')
@section('page_title', 'Log Aktivitas')

@section('content')
    @php
        $labels = \App\Models\ActivityLog::labels();
    @endphp

    <div class="admin-card">
        <div class="admin-card-header">
            <div>
                <h2 class="admin-card-title">Riwayat aktivitas admin</h2>
                <p class="admin-card-subtitle">
                    {{ number_format($logs->total(), 0, ',', '.') }} catatan ditemukan. Log tidak dapat diubah atau dihapus.
                </p>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.logs.index') }}" class="admin-filter">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-lg-5">
                    <label for="q" class="form-label">Cari aktivitas</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <input type="search"
                               id="q"
                               name="q"
                               value="{{ $filters['q'] }}"
                               class="form-control"
                               placeholder="Deskripsi, nama admin, atau IP…"
                               maxlength="100">
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <label for="action" class="form-label">Jenis aktivitas</label>
                    <select id="action" name="action" class="form-select">
                        <option value="">Semua jenis</option>
                        @foreach ($actionOptions as $action)
                            <option value="{{ $action }}" @selected($filters['action'] === $action)>
                                {{ $labels[$action] ?? $action }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg-4">
                    <label for="admin" class="form-label">Admin</label>
                    <select id="admin" name="admin" class="form-select">
                        <option value="">Semua admin</option>
                        @foreach ($adminOptions as $adminOption)
                            <option value="{{ $adminOption->id }}" @selected($filters['admin'] === (string) $adminOption->id)>
                                {{ $adminOption->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg-3">
                    <label for="from" class="form-label">Dari tanggal</label>
                    <input type="date" id="from" name="from" value="{{ $filters['from'] }}" class="form-control">
                </div>

                <div class="col-6 col-lg-3">
                    <label for="to" class="form-label">Sampai tanggal</label>
                    <input type="date" id="to" name="to" value="{{ $filters['to'] }}" class="form-control">
                </div>

                <div class="col-12 col-lg-6 d-flex gap-2">
                    <button type="submit" class="btn btn-accent btn-sm flex-fill">
                        <i class="bi bi-funnel" aria-hidden="true"></i>
                        Filter
                    </button>
                    @if ($hasFilter)
                        <a href="{{ route('admin.logs.index') }}" class="btn btn-ghost btn-sm" aria-label="Reset filter">
                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>

        @if ($logs->isEmpty())
            <div class="admin-empty">
                <span class="admin-empty-icon"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
                <p class="fw-semibold mb-1">
                    {{ $hasFilter ? 'Tidak ada aktivitas yang cocok' : 'Belum ada aktivitas tercatat' }}
                </p>
                <p class="mb-0 small">
                    {{ $hasFilter
                        ? 'Coba ubah kata kunci, jenis aktivitas, atau rentang tanggal.'
                        : 'Aktivitas admin akan muncul di sini setelah ada tindakan yang dilakukan.' }}
                </p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Waktu</th>
                            <th scope="col">Admin</th>
                            <th scope="col">Aktivitas</th>
                            <th scope="col" class="d-none d-lg-table-cell">Subjek</th>
                            <th scope="col" class="d-none d-xl-table-cell">IP</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="text-nowrap">
                                    {{ $log->created_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}
                                </td>
                                <td>
                                    <span class="admin-person-name">{{ $log->admin_name ?: 'Sistem' }}</span>
                                    <span class="admin-person-meta">{{ $log->admin?->email ?? 'Tanpa akun' }}</span>
                                </td>
                                <td>
                                    <span class="admin-badge {{ $log->actionTone() }}">
                                        <i class="bi bi-{{ $log->actionIcon() }}" aria-hidden="true"></i>
                                        {{ $log->actionLabel() }}
                                    </span>
                                    <span class="admin-log-desc">{{ $log->description }}</span>
                                </td>
                                <td class="d-none d-lg-table-cell text-nowrap">{{ $log->subjectLabel() }}</td>
                                <td class="d-none d-xl-table-cell font-monospace small">{{ $log->ip_address ?: '—' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('admin.logs.show', $log) }}" class="btn btn-ghost btn-sm">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="admin-pagination">
                    {{ $logs->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection