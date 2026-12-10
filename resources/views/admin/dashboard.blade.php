@use('Illuminate\Support\Str')

@extends('layouts.admin')

@section('title', 'Dashboard')
@section('eyebrow', 'Ringkasan Acara')
@section('page_title', 'Dashboard')

@section('content')
    @php
        $approvedForProgress = $activeVersion ? $activeApproved : $approvedParticipants;
        $pendingForProgress = max(0, $totalParticipants - $approvedForProgress);
        $progress = $totalParticipants > 0
            ? (int) round(($approvedForProgress / $totalParticipants) * 100)
            : 0;
    @endphp

    <div class="stat-grid mb-4">
        <div class="stat-card">
            <span class="stat-icon"><i class="bi bi-people" aria-hidden="true"></i></span>
            <p class="stat-value">{{ number_format($totalParticipants, 0, ',', '.') }}</p>
            <p class="stat-label">Total peserta terdaftar</p>
        </div>

        <div class="stat-card is-success">
            <span class="stat-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></span>
            <p class="stat-value">{{ number_format($approvedForProgress, 0, ',', '.') }}</p>
            <p class="stat-label">Sudah menyetujui Lembar Komitmen</p>
        </div>

        <div class="stat-card is-warning">
            <span class="stat-icon"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span>
            <p class="stat-value">{{ number_format($pendingForProgress, 0, ',', '.') }}</p>
            <p class="stat-label">Belum menyetujui Lembar Komitmen</p>
        </div>

        <div class="stat-card is-info">
            <span class="stat-icon"><i class="bi bi-calendar2-check" aria-hidden="true"></i></span>
            <p class="stat-value">{{ number_format($todayApprovals, 0, ',', '.') }}</p>
            <p class="stat-label">Persetujuan hari ini</p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="admin-card">
                <div class="admin-card-header">
                    <div>
                        <h2 class="admin-card-title">Persetujuan terbaru</h2>
                        <p class="admin-card-subtitle">Delapan persetujuan terakhir yang tercatat.</p>
                    </div>

                    <a href="{{ url('/admin/peserta?status=approved') }}" class="btn btn-ghost btn-sm">
                        Lihat semua
                    </a>
                </div>

                @if ($latestConsents->isEmpty())
                    <div class="admin-empty">
                        <span class="admin-empty-icon"><i class="bi bi-inbox" aria-hidden="true"></i></span>
                        <p class="fw-semibold mb-1">Belum ada persetujuan</p>
                        <p class="mb-0 small">
                            @if ($totalParticipants === 0)
                                Belum ada peserta yang mengisi identitas.
                            @else
                                Peserta sudah terdaftar tetapi belum ada yang menyetujui Lembar Komitmen.
                            @endif
                        </p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table admin-table">
                            <thead>
                                <tr>
                                    <th scope="col">Peserta</th>
                                    <th scope="col" class="d-none d-md-table-cell">Unit Kerja</th>
                                    <th scope="col" class="d-none d-lg-table-cell">Branch Office</th>
                                    <th scope="col">Waktu</th>
                                    <th scope="col" class="d-none d-xl-table-cell">Referensi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($latestConsents as $consent)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.consents.show', $consent) }}" class="text-reset">
                                                <span class="admin-person-name">{{ $consent->participant?->name }}</span>
                                                <span class="admin-person-meta">{{ $consent->participant?->personal_number }}</span>
                                            </a>
                                        </td>
                                        <td class="d-none d-md-table-cell">{{ $consent->participant?->uker_code }}</td>
                                        <td class="d-none d-lg-table-cell">{{ $consent->participant?->branch_office }}</td>
                                        <td class="text-nowrap">
                                            {{ $consent->approved_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}
                                        </td>
                                        <td class="d-none d-xl-table-cell">
                                            <span class="admin-ref" title="{{ $consent->reference_number }}">
                                                {{ Str::substr($consent->reference_number, -10) }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-xl-4">
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h2 class="admin-card-title">Progres persetujuan</h2>
                    <span class="admin-progress-value">{{ $progress }}%</span>
                </div>
                <div class="p-3">
                    <div class="progress admin-progress" role="progressbar"
                         aria-label="Progres persetujuan"
                         aria-valuenow="{{ $progress }}"
                         aria-valuemin="0"
                         aria-valuemax="100">
                        <div class="progress-bar" style="width: {{ $progress }}%"></div>
                    </div>
                    <p class="admin-card-subtitle mt-3 mb-0">
                        {{ number_format($approvedForProgress, 0, ',', '.') }} dari
                        {{ number_format($totalParticipants, 0, ',', '.') }} peserta
                        telah menyetujui Lembar Komitmen.
                    </p>

                    @if ($activeVersion)
                        <div class="admin-active-progress">
                            <p class="mb-1 small fw-semibold">
                                Lembar Komitmen berlaku
                            </p>

                            @if ($oldVersionOnly > 0)
                                <p class="mb-1 small text-warning-emphasis">
                                    <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>
                                    {{ number_format($oldVersionOnly, 0, ',', '.') }} peserta perlu menyetujui ulang setelah Lembar Komitmen diperbarui.
                                </p>
                                <a href="{{ route('admin.participants.index', ['status' => 'outdated']) }}"
                                   class="small text-reset">
                                    Tinjau peserta
                                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </a>
                            @else
                                <p class="mb-0 small text-muted">
                                    Seluruh persetujuan mengikuti Lembar Komitmen yang berlaku.
                                </p>
                            @endif
                        </div>
                    @else
                        <p class="mb-0 small text-warning-emphasis mt-3">
                            <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
                            Lembar Komitmen belum tersedia.
                        </p>
                    @endif
                </div>
            </div>

            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h2 class="admin-card-title">Progres kehadiran</h2>
                    <span class="admin-progress-value">{{ number_format($attendancePercentage, 1, ',', '.') }}%</span>
                </div>
                <div class="p-3">
                    <div class="progress admin-progress" role="progressbar"
                         aria-label="Progres kehadiran"
                         aria-valuenow="{{ (int) round($attendancePercentage) }}"
                         aria-valuemin="0"
                         aria-valuemax="100">
                        <div class="progress-bar" style="width: {{ $attendancePercentage }}%"></div>
                    </div>
                    <p class="admin-card-subtitle mt-3 mb-0">
                        {{ number_format($attendedParticipants, 0, ',', '.') }} dari
                        {{ number_format($totalParticipants, 0, ',', '.') }} peserta
                        sudah tercatat hadir.
                    </p>

                    <div class="d-grid gap-2 mt-3">
                        <a href="{{ route('admin.attendance.index') }}" class="btn btn-ghost btn-sm">
                            <i class="bi bi-person-check" aria-hidden="true"></i>
                            Kelola Absensi
                        </a>
                    </div>
                </div>
            </div>

            <div class="admin-card">
                <div class="admin-card-header">
                    <h2 class="admin-card-title">Informasi acara</h2>
                </div>
                <div class="p-3">
                    <dl class="admin-info-list">
                        <div>
                            <dt>Nama acara</dt>
                            <dd>{{ $event->event_name }}</dd>
                        </div>
                        <div>
                            <dt>Tanggal</dt>
                            <dd>
                                {{ $event->event_date
                                    ? $event->event_date->locale(app()->getLocale())->translatedFormat('d F Y')
                                    : 'Belum diatur' }}
                            </dd>
                        </div>
                        <div>
                            <dt>Lokasi</dt>
                            <dd>{{ $event->event_location ?: 'Belum diatur' }}</dd>
                        </div>
                        <div>
                            <dt>Kode Uker aktif</dt>
                            <dd>{{ number_format($activeOfficeUnits, 0, ',', '.') }}</dd>
                        </div>
                        <div>
                            <dt>Lembar Komitmen</dt>
                            <dd>
                                @if ($activeVersion)
                                    <a href="{{ route('admin.versions.preview') }}" class="text-reset">
                                        {{ $activeVersion->title }}
                                    </a>
                                @else
                                    <span class="text-warning">Belum dibuat</span>
                                @endif
                            </dd>
                        </div>
                    </dl>

                    <div class="d-grid gap-2 mt-3">
                        <a href="{{ route('admin.versions.index') }}" class="btn btn-ghost btn-sm">
                            <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
                            Ubah Lembar Komitmen
                        </a>
                        <a href="{{ route('admin.office-units.index') }}" class="btn btn-ghost btn-sm">
                            <i class="bi bi-diagram-3" aria-hidden="true"></i>
                            Kelola Kode Uker
                        </a>
                        <a href="{{ route('admin.settings.edit') }}" class="btn btn-ghost btn-sm">
                            <i class="bi bi-gear" aria-hidden="true"></i>
                            Pengaturan Acara
                        </a>
                        <a href="{{ route('admin.logs.index') }}" class="btn btn-ghost btn-sm">
                            <i class="bi bi-clock-history" aria-hidden="true"></i>
                            Log Aktivitas
                        </a>
                        <a href="{{ route('qr.show') }}" class="btn btn-ghost btn-sm" target="_blank" rel="noopener">
                            <i class="bi bi-qr-code" aria-hidden="true"></i>
                            Buka Poster QR Formulir Komitmen
                        </a>
                        <a href="{{ route('home') }}" class="btn btn-ghost btn-sm" target="_blank" rel="noopener">
                            <i class="bi bi-globe2" aria-hidden="true"></i>
                            Lihat Situs Peserta
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection