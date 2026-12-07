@php
    $isEdit = $admin !== null;
    $isSelf = $isEdit && $admin->is(auth('admin')->user());
@endphp

<div class="row g-4">
    <div class="col-lg-8">
        <div class="admin-card">
            <div class="admin-card-header">
                <div>
                    <h2 class="admin-card-title">{{ $isEdit ? 'Ubah akun admin' : 'Tambah akun admin' }}</h2>
                    <p class="admin-card-subtitle">
                        {{ $isEdit ? 'Perbarui identitas atau atur ulang kata sandi.' : 'Akun baru dapat langsung masuk setelah disimpan.' }}
                    </p>
                </div>

                @if ($isEdit)
                    <span class="admin-badge {{ $admin->is_active ? 'is-approved' : 'is-archived' }}">
                        <i class="bi {{ $admin->is_active ? 'bi-check2-circle' : 'bi-slash-circle' }}" aria-hidden="true"></i>
                        {{ $admin->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                @endif
            </div>

            <div class="p-3 p-md-4">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <div class="fw-semibold mb-1">
                            <i class="bi bi-exclamation-octagon me-1" aria-hidden="true"></i>
                            Akun belum dapat disimpan
                        </div>
                        <ul class="mb-0 ps-3 small">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mb-3">
                    <label for="name" class="form-label">Nama admin</label>
                    <input type="text"
                           id="name"
                           name="name"
                           value="{{ old('name', $admin?->name) }}"
                           class="form-control @error('name') is-invalid @enderror"
                           maxlength="150"
                           autocomplete="name"
                           required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email"
                           id="email"
                           name="email"
                           value="{{ old('email', $admin?->email) }}"
                           class="form-control @error('email') is-invalid @enderror"
                           maxlength="150"
                           autocomplete="email"
                           required>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <p class="form-hint">Email ini dipakai untuk masuk ke panel admin.</p>
                </div>

                <hr class="my-4">

                <div class="mb-3">
                    <label for="password" class="form-label">
                        {{ $isEdit ? 'Kata sandi baru' : 'Kata sandi' }}
                    </label>
                    <input type="password"
                           id="password"
                           name="password"
                           class="form-control @error('password') is-invalid @enderror"
                           minlength="8"
                           maxlength="255"
                           autocomplete="new-password"
                           @if (! $isEdit) required @endif>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <p class="form-hint">
                        Minimal 8 karakter.
                        @if ($isEdit)
                            Biarkan kosong jika tidak ingin mengganti kata sandi.
                        @endif
                    </p>
                </div>

                <div class="mb-4">
                    <label for="password_confirmation" class="form-label">Ulangi kata sandi</label>
                    <input type="password"
                           id="password_confirmation"
                           name="password_confirmation"
                           class="form-control"
                           minlength="8"
                           maxlength="255"
                           autocomplete="new-password"
                           @if (! $isEdit) required @endif>
                </div>

                <div class="form-check form-switch mb-4">
                    @if ($isSelf)
                        <input type="hidden" name="is_active" value="1">
                    @else
                        <input type="hidden" name="is_active" value="0">
                    @endif
                    <input type="checkbox"
                           id="is_active"
                           name="is_active"
                           value="1"
                           class="form-check-input"
                           @checked((bool) old('is_active', $admin?->is_active ?? true))
                           @disabled($isSelf)>
                    <label for="is_active" class="form-check-label">
                        Akun aktif dan dapat masuk
                    </label>
                    @if ($isSelf)
                        <p class="form-hint mb-0">Anda tidak dapat menonaktifkan akun sendiri.</p>
                    @endif
                </div>

                <div class="d-flex flex-column flex-sm-row gap-2">
                    <button type="submit" class="btn btn-accent flex-fill">
                        <i class="bi bi-save" aria-hidden="true"></i>
                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Akun' }}
                    </button>
                    <a href="{{ route('admin.admins.index') }}" class="btn btn-ghost flex-fill">
                        Batal
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="admin-card mb-4">
            <div class="admin-card-header">
                <h2 class="admin-card-title">Ketentuan</h2>
            </div>
            <div class="p-3">
                <ul class="check-list small mb-0">
                    <li>
                        <i class="bi bi-shield-lock" aria-hidden="true"></i>
                        Kata sandi disimpan dalam bentuk hash dan tidak pernah ditampilkan kembali.
                    </li>
                    <li>
                        <i class="bi bi-person-slash" aria-hidden="true"></i>
                        Akun nonaktif tidak dapat masuk, tetapi riwayat aktivitasnya tetap tersimpan.
                    </li>
                    <li>
                        <i class="bi bi-clock-history" aria-hidden="true"></i>
                        Pembuatan, perubahan, dan perubahan status akun dicatat di log aktivitas.
                    </li>
                </ul>
            </div>
        </div>

        @if ($isEdit)
            <div class="admin-card">
                <div class="admin-card-header">
                    <h2 class="admin-card-title">Informasi akun</h2>
                </div>
                <div class="p-3">
                    <dl class="admin-detail-list is-stacked">
                        <div>
                            <dt>Dibuat pada</dt>
                            <dd>{{ $admin->created_at?->locale(app()->getLocale())->translatedFormat('d F Y, H:i') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>Login terakhir</dt>
                            <dd>{{ $admin->last_login_at?->locale(app()->getLocale())->translatedFormat('d F Y, H:i') ?? 'Belum pernah' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        @endif
    </div>
</div>