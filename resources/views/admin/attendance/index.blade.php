@extends('layouts.admin')

@section('title', 'Absensi Kehadiran')
@section('eyebrow', 'Monitoring Acara')
@section('page_title', 'Absensi Kehadiran')

@section('content')
    @php
        $exportQuery = array_filter([
            'q' => $filters['q'],
            'status' => $filters['status'],
        ], fn ($value) => $value !== '');
    @endphp

    <div class="stat-grid mb-4">
        <div class="stat-card">
            <span class="stat-icon"><i class="bi bi-people" aria-hidden="true"></i></span>
            <p class="stat-value">{{ number_format($totalParticipants, 0, ',', '.') }}</p>
            <p class="stat-label">Total peserta</p>
        </div>

        <div class="stat-card is-success">
            <span class="stat-icon"><i class="bi bi-person-check" aria-hidden="true"></i></span>
            <p class="stat-value">{{ number_format($attended, 0, ',', '.') }}</p>
            <p class="stat-label">Sudah hadir</p>
        </div>

        <div class="stat-card is-warning">
            <span class="stat-icon"><i class="bi bi-person-dash" aria-hidden="true"></i></span>
            <p class="stat-value">{{ number_format($notAttended, 0, ',', '.') }}</p>
            <p class="stat-label">Belum hadir</p>
        </div>

        <div class="stat-card is-info">
            <span class="stat-icon"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></span>
            <p class="stat-value">{{ number_format($percentage, 1, ',', '.') }}%</p>
            <p class="stat-label">Tingkat kehadiran</p>
        </div>
    </div>

    <div class="admin-card mb-4">
        <div class="admin-card-header">
            <div>
                <h2 class="admin-card-title">Catat kehadiran manual</h2>
                <p class="admin-card-subtitle">
                    Gunakan bila peserta tidak membawa ponsel atau QR tidak dapat dipindai.
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.attendance.store') }}" class="admin-filter">
            @csrf

            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-6 col-lg-5">
                    <label for="personal_number" class="form-label">Personal Number (PN)</label>
                    <input type="text"
                           id="personal_number"
                           name="personal_number"
                           value="{{ old('personal_number') }}"
                           class="form-control @error('personal_number') is-invalid @enderror"
                           maxlength="8"
                           minlength="8"
                           inputmode="numeric"
                           pattern="[0-9]{8}"
                           autocomplete="off"
                           placeholder="8 digit angka"
                           required>
                    @error('personal_number')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <button type="submit" class="btn btn-accent w-100">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                        Tandai Hadir
                    </button>
                </div>
            </div>
        </form>
    </div>

    <div class="admin-card">
        <div class="admin-card-header">
            <div>
                <h2 class="admin-card-title">Daftar kehadiran</h2>
                <p class="admin-card-subtitle">
                    {{ number_format($participants->total(), 0, ',', '.') }} peserta ditemukan.
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('attendance.qr.show') }}"
                   class="btn btn-ghost btn-sm"
                   target="_blank"
                   rel="noopener">
                    <i class="bi bi-qr-code" aria-hidden="true"></i>
                    Poster QR Absensi
                </a>

                <a href="{{ route('admin.attendance.export', $exportQuery) }}"
                   class="btn btn-ghost btn-sm"
                   title="Unduh CSV kehadiran sesuai filter saat ini">
                    <i class="bi bi-filetype-csv" aria-hidden="true"></i>
                    Ekspor CSV
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.attendance.index') }}" class="admin-filter">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-lg-6">
                    <label for="q" class="form-label">Cari peserta</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <input type="search"
                               id="q"
                               name="q"
                               value="{{ $filters['q'] }}"
                               class="form-control"
                               placeholder="Nama, PN, unit, branch office…"
                               maxlength="100">
                    </div>
                </div>

                <div class="col-8 col-lg-4">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Semua peserta</option>
                        <option value="hadir" @selected($filters['status'] === 'hadir')>Sudah hadir</option>
                        <option value="belum" @selected($filters['status'] === 'belum')>Belum hadir</option>
                    </select>
                </div>

                <div class="col-4 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-accent btn-sm flex-fill">
                        <i class="bi bi-funnel" aria-hidden="true"></i>
                        Filter
                    </button>
                    @if ($hasFilter)
                        <a href="{{ route('admin.attendance.index') }}"
                           class="btn btn-ghost btn-sm"
                           aria-label="Reset filter">
                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>

        @if ($participants->isEmpty())
            <div class="admin-empty">
                <span class="admin-empty-icon"><i class="bi bi-person-check" aria-hidden="true"></i></span>
                <p class="fw-semibold mb-1">
                    {{ $hasFilter ? 'Tidak ada peserta yang cocok' : 'Belum ada peserta terdaftar' }}
                </p>
                <p class="mb-0 small">
                    {{ $hasFilter
                        ? 'Coba ubah kata kunci atau reset filter.'
                        : 'Tambahkan peserta terlebih dahulu agar kehadiran dapat dicatat.' }}
                </p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Peserta</th>
                            <th scope="col" class="d-none d-md-table-cell">Unit / Branch</th>
                            <th scope="col">Kehadiran</th>
                            <th scope="col" class="d-none d-lg-table-cell">Waktu hadir</th>
                            <th scope="col" class="d-none d-xl-table-cell">Metode</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($participants as $participant)
                            @php
                                $attendance = $participant->attendance;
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
                                <td>
                                    @if ($attendance)
                                        <span class="admin-badge is-approved">
                                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                            Hadir
                                        </span>
                                    @else
                                        <span class="admin-badge is-pending">
                                            <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                                            Belum hadir
                                        </span>
                                    @endif
                                </td>
                                <td class="d-none d-lg-table-cell text-nowrap">
                                    {{ $attendance?->checked_in_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') ?? '—' }}
                                </td>
                                <td class="d-none d-xl-table-cell">
                                    @if ($attendance)
                                        {{ $attendance->method === \App\Models\Attendance::METHOD_MANUAL ? 'Panitia' : 'Mandiri' }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if ($attendance)
                                        <form method="POST"
                                              action="{{ route('admin.attendance.destroy', $attendance) }}"
                                              data-confirm="Batalkan catatan kehadiran {{ $participant->name }} ({{ $participant->personal_number }})? Peserta dapat melakukan absensi ulang setelahnya.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="btn btn-ghost btn-sm text-danger"
                                                    aria-label="Batalkan kehadiran {{ $participant->name }}">
                                                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                                                Batalkan
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.attendance.store') }}">
                                            @csrf
                                            <input type="hidden" name="personal_number" value="{{ $participant->personal_number }}">
                                            <button type="submit"
                                                    class="btn btn-ghost btn-sm"
                                                    aria-label="Tandai hadir {{ $participant->name }}">
                                                <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                                Tandai hadir
                                            </button>
                                        </form>
                                    @endif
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
@endsection