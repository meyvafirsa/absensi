@extends('layouts.admin')

@section('title', 'Detail Aktivitas')
@section('eyebrow', 'Log Aktivitas')
@section('page_title', 'Detail Aktivitas')

@section('content')
    <div class="mb-3">
        <a href="{{ route('admin.logs.index') }}" class="btn btn-ghost btn-sm">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            Kembali ke log aktivitas
        </a>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="admin-card">
                <div class="admin-card-header">
                    <div>
                        <h2 class="admin-card-title">{{ $log->actionLabel() }}</h2>
                        <p class="admin-card-subtitle">{{ $log->description }}</p>
                    </div>

                    <span class="admin-badge {{ $log->actionTone() }}">
                        <i class="bi bi-{{ $log->actionIcon() }}" aria-hidden="true"></i>
                        {{ $log->action }}
                    </span>
                </div>

                <div class="p-3">
                    <dl class="admin-detail-list">
                        <div>
                            <dt>Waktu</dt>
                            <dd>{{ $log->created_at?->locale(app()->getLocale())->translatedFormat('d F Y, H:i:s') }} WIB</dd>
                        </div>
                        <div>
                            <dt>Admin</dt>
                            <dd>
                                {{ $log->admin_name ?: 'Sistem' }}
                                @if ($log->admin)
                                    <span class="d-block text-muted small text-break">{{ $log->admin->email }}</span>
                                @elseif ($log->admin_id)
                                    <span class="d-block text-muted small">Akun sudah tidak tersedia</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt>Subjek</dt>
                            <dd>{{ $log->subjectLabel() }}</dd>
                        </div>
                        <div>
                            <dt>Alamat IP</dt>
                            <dd class="font-monospace">{{ $log->ip_address ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>Perangkat</dt>
                            <dd class="small text-break">{{ $log->user_agent ?: '—' }}</dd>
                        </div>
                    </dl>

                    @if ($log->admin)
                        <a href="{{ route('admin.logs.index', ['admin' => $log->admin->id]) }}" class="btn btn-ghost btn-sm w-100 mt-3">
                            <i class="bi bi-person-lines-fill" aria-hidden="true"></i>
                            Lihat semua aktivitas admin ini
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="admin-card">
                <div class="admin-card-header">
                    <div>
                        <h2 class="admin-card-title">Data teknis</h2>
                        <p class="admin-card-subtitle">Rincian perubahan yang tersimpan saat aktivitas dicatat.</p>
                    </div>
                </div>

                <div class="p-3">
                    @if ($log->properties)
                        <pre class="admin-log-properties">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                    @else
                        <div class="admin-empty py-4">
                            <span class="admin-empty-icon"><i class="bi bi-code-slash" aria-hidden="true"></i></span>
                            <p class="fw-semibold mb-1">Tidak ada data tambahan</p>
                            <p class="mb-0 small">Aktivitas ini tidak menyimpan rincian perubahan.</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="alert alert-info mt-3 mb-0 small" role="note">
                <i class="bi bi-lock me-1" aria-hidden="true"></i>
                Catatan log bersifat <strong>permanen</strong> dan tidak dapat diubah dari panel.
                Kata sandi tidak pernah disimpan di log.
            </div>
        </div>
    </div>
@endsection