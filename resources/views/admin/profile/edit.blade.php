@extends('layouts.admin')

@section('title', 'Akun Saya')
@section('eyebrow', 'Sistem')
@section('page_title', 'Akun Saya')

@section('content')
    <form method="POST" action="{{ route('admin.profile.update') }}">
        @csrf
        @method('PUT')

        <div class="row g-4">
            <div class="col-lg-8">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <div class="fw-semibold mb-1">
                            <i class="bi bi-exclamation-octagon me-1" aria-hidden="true"></i>
                            Perubahan belum dapat disimpan
                        </div>
                        <ul class="mb-0 ps-3 small">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="admin-card mb-4">
                    <div class="admin-card-header">
                        <div>
                            <h2 class="admin-card-title">Identitas akun</h2>
                            <p class="admin-card-subtitle">Nama dan email yang digunakan untuk masuk.</p>
                        </div>
                    </div>

                    <div class="p-3 p-md-4">
                        <div class="mb-3">
                            <label for="name" class="form-label">Nama</label>
                            <input type="text"
                                   id="name"
                                   name="name"
                                   value="{{ old('name', $admin->name) }}"
                                   class="form-control @error('name') is-invalid @enderror"
                                   maxlength="150"
                                   autocomplete="name"
                                   required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-0">
                            <label for="email" class="form-label">Email</label>
                            <input type="email"
                                   id="email"
                                   name="email"
                                   value="{{ old('email', $admin->email) }}"
                                   class="form-control @error('email') is-invalid @enderror"
                                   maxlength="150"
                                   autocomplete="email"
                                   required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="admin-card">
                    <div class="admin-card-header">
                        <div>
                            <h2 class="admin-card-title">Ganti kata sandi</h2>
                            <p class="admin-card-subtitle">Kosongkan bagian ini jika tidak ingin mengganti kata sandi.</p>
                        </div>
                    </div>

                    <div class="p-3 p-md-4">
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Kata sandi saat ini</label>
                            <input type="password"
                                   id="current_password"
                                   name="current_password"
                                   class="form-control @error('current_password') is-invalid @enderror"
                                   autocomplete="current-password">
                            @error('current_password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <p class="form-hint">Wajib diisi hanya jika Anda mengganti kata sandi.</p>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="password" class="form-label">Kata sandi baru</label>
                                <input type="password"
                                       id="password"
                                       name="password"
                                       class="form-control @error('password') is-invalid @enderror"
                                       minlength="8"
                                       maxlength="255"
                                       autocomplete="new-password">
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="password_confirmation" class="form-label">Ulangi kata sandi baru</label>
                                <input type="password"
                                       id="password_confirmation"
                                       name="password_confirmation"
                                       class="form-control"
                                       minlength="8"
                                       maxlength="255"
                                       autocomplete="new-password">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-column flex-sm-row gap-2 mt-4">
                    <button type="submit" class="btn btn-accent flex-fill">
                        <i class="bi bi-save" aria-hidden="true"></i>
                        Simpan Perubahan
                    </button>
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-ghost flex-fill">
                        Batal
                    </a>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="admin-card mb-4">
                    <div class="admin-card-header">
                        <h2 class="admin-card-title">Informasi</h2>
                    </div>
                    <div class="p-3">
                        <dl class="admin-detail-list is-stacked">
                            <div>
                                <dt>Nama</dt>
                                <dd>{{ $admin->name }}</dd>
                            </div>
                            <div>
                                <dt>Email</dt>
                                <dd class="text-break">{{ $admin->email }}</dd>
                            </div>
                            <div>
                                <dt>Terdaftar</dt>
                                <dd>{{ $admin->created_at?->locale(app()->getLocale())->translatedFormat('d F Y') ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt>Login terakhir</dt>
                                <dd>{{ $admin->last_login_at?->locale(app()->getLocale())->translatedFormat('d F Y, H:i') ?? 'Belum pernah' }}</dd>
                            </div>
                        </dl>

                        <a href="{{ route('admin.logs.index', ['admin' => $admin->id]) }}" class="btn btn-ghost btn-sm w-100 mt-3">
                            <i class="bi bi-clock-history" aria-hidden="true"></i>
                            Lihat aktivitas saya
                        </a>
                    </div>
                </div>

                <div class="admin-card">
                    <div class="admin-card-header">
                        <h2 class="admin-card-title">Keamanan</h2>
                    </div>
                    <div class="p-3">
                        <ul class="check-list small mb-0">
                            <li>
                                <i class="bi bi-shield-lock" aria-hidden="true"></i>
                                Gunakan kata sandi minimal 8 karakter dan tidak dipakai di layanan lain.
                            </li>
                            <li>
                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                Perubahan profil dan kata sandi tercatat di log aktivitas.
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection