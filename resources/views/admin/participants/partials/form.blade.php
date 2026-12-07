@php
    $isEdit = $participant !== null;
@endphp

<div class="row g-4">
    <div class="col-lg-8">
        <div class="admin-card">
            <div class="admin-card-header">
                <div>
                    <h2 class="admin-card-title">{{ $isEdit ? 'Ubah Data Peserta' : 'Tambah Peserta' }}</h2>
                    <p class="admin-card-subtitle">
                        Data ini dipakai untuk mendeteksi identitas peserta saat mereka memasukkan PN.
                    </p>
                </div>
            </div>

            <div class="p-3 p-md-4">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <div class="fw-semibold mb-1">
                            <i class="bi bi-exclamation-octagon me-1" aria-hidden="true"></i>
                            Data belum dapat disimpan
                        </div>
                        <ul class="mb-0 ps-3 small">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="personal_number" class="form-label">Personal Number (PN)</label>
                        <input type="text"
                               id="personal_number"
                               name="personal_number"
                               value="{{ old('personal_number', $participant?->personal_number) }}"
                               class="form-control @error('personal_number') is-invalid @enderror"
                               maxlength="8"
                               minlength="8"
                               inputmode="numeric"
                               pattern="[0-9]{8}"
                               placeholder="8 digit angka"
                               autocomplete="off"
                               spellcheck="false"
                               required>
                        @error('personal_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <p class="form-hint">
                            PN terdiri dari 8 digit angka, harus unik, dan dipakai peserta untuk masuk.
                            Jika data sumber hanya 6–7 digit, tambahkan angka nol di depan
                            (contoh: <code>206707</code> → <code>00206707</code>).
                        </p>
                    </div>

                    <div class="col-md-6">
                        <label for="name" class="form-label">Nama Peserta</label>
                        <input type="text"
                               id="name"
                               name="name"
                               value="{{ old('name', $participant?->name) }}"
                               class="form-control @error('name') is-invalid @enderror"
                               maxlength="150"
                               placeholder="Nama lengkap"
                               required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="position" class="form-label">Jabatan</label>
                        <input type="text"
                               id="position"
                               name="position"
                               value="{{ old('position', $participant?->position) }}"
                               class="form-control @error('position') is-invalid @enderror"
                               maxlength="100"
                               placeholder="Contoh: Supervisor"
                               required>
                        @error('position')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="uker_code" class="form-label">Unit Kerja</label>
                        <input type="text"
                               id="uker_code"
                               name="uker_code"
                               value="{{ old('uker_code', $participant?->uker_code) }}"
                               class="form-control @error('uker_code') is-invalid @enderror"
                               maxlength="100"
                               placeholder="Contoh: KC Batu"
                               required>
                        @error('uker_code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="branch_office" class="form-label">Branch Office</label>
                        <input type="text"
                               id="branch_office"
                               name="branch_office"
                               value="{{ old('branch_office', $participant?->branch_office) }}"
                               class="form-control @error('branch_office') is-invalid @enderror"
                               maxlength="150"
                               placeholder="Contoh: Malang"
                               required>
                        @error('branch_office')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label">Email <span class="text-muted fw-normal">(opsional)</span></label>
                        <input type="email"
                               id="email"
                               name="email"
                               value="{{ old('email', $participant?->email) }}"
                               class="form-control @error('email') is-invalid @enderror"
                               maxlength="150"
                               placeholder="nama@email.com">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="phone" class="form-label">Nomor HP <span class="text-muted fw-normal">(opsional)</span></label>
                        <input type="tel"
                               id="phone"
                               name="phone"
                               value="{{ old('phone', $participant?->phone) }}"
                               class="form-control @error('phone') is-invalid @enderror"
                               maxlength="30"
                               placeholder="08xxxxxxxxxx">
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="d-flex flex-column flex-sm-row gap-2 mt-4">
                    <button type="submit" class="btn btn-accent flex-fill">
                        <i class="bi bi-save" aria-hidden="true"></i>
                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Peserta' }}
                    </button>
                    <a href="{{ $isEdit ? route('admin.participants.show', $participant) : route('admin.participants.index') }}"
                       class="btn btn-ghost flex-fill">
                        Batal
                    </a>
                </div>

                @if ($isEdit)
                    <p class="form-hint mt-3 mb-0">
                        Perubahan tidak mengubah PDF persetujuan yang sudah dibuat sebelumnya.
                    </p>
                @endif
            </div>
        </div>
    </div>
</div>