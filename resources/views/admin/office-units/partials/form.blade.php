@php
    $isEdit = $officeUnit !== null;
@endphp

<div class="row g-4">
    <div class="col-lg-8">
        <div class="admin-card">
            <div class="admin-card-header">
                <div>
                    <h2 class="admin-card-title">{{ $isEdit ? 'Ubah Kode Uker' : 'Tambah Kode Uker' }}</h2>
                    <p class="admin-card-subtitle">Data ini menjadi pilihan Kode Uker dan Kantor Cabang pada formulir peserta.</p>
                </div>

                @if ($isEdit)
                    <span class="admin-badge {{ $officeUnit->is_active ? 'is-approved' : 'is-archived' }}">
                        <i class="bi {{ $officeUnit->is_active ? 'bi-check2-circle' : 'bi-slash-circle' }}" aria-hidden="true"></i>
                        {{ $officeUnit->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                @endif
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

                <div class="mb-3">
                    <label for="uker_code" class="form-label">Kode Uker</label>
                    <input type="text"
                           id="uker_code"
                           name="uker_code"
                           value="{{ old('uker_code', $officeUnit?->uker_code) }}"
                           class="form-control @error('uker_code') is-invalid @enderror"
                           maxlength="30"
                           placeholder="Contoh: UK001"
                           autocomplete="off"
                           required>
                    @error('uker_code')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <p class="form-hint">Maksimal 30 karakter. Huruf otomatis diubah menjadi kapital.</p>
                </div>

                <div class="mb-3">
                    <label for="branch_office" class="form-label">Kantor Cabang</label>
                    <input type="text"
                           id="branch_office"
                           name="branch_office"
                           value="{{ old('branch_office', $officeUnit?->branch_office) }}"
                           class="form-control @error('branch_office') is-invalid @enderror"
                           maxlength="150"
                           placeholder="Contoh: Kantor Pusat Jakarta"
                           required>
                    @error('branch_office')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <p class="form-hint">Nama ini otomatis terisi pada formulir peserta setelah Kode Uker dipilih.</p>
                </div>

                <div class="form-check form-switch mb-4">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox"
                           id="is_active"
                           name="is_active"
                           value="1"
                           class="form-check-input"
                           @checked((bool) old('is_active', $officeUnit?->is_active ?? true))>
                    <label for="is_active" class="form-check-label">
                        Aktif dan dapat dipilih peserta
                    </label>
                </div>

                <div class="d-flex flex-column flex-sm-row gap-2">
                    <button type="submit" class="btn btn-accent flex-fill">
                        <i class="bi bi-save" aria-hidden="true"></i>
                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Kode Uker' }}
                    </button>
                    <a href="{{ route('admin.office-units.index') }}" class="btn btn-ghost flex-fill">
                        Batal
                    </a>
                </div>

                @if ($isEdit)
                    <p class="form-hint mt-3 mb-0">
                        Mengubah kode atau nama tidak mengubah data peserta yang sudah terdaftar;
                        peserta menyimpan salinan uker dan cabang saat mendaftar.
                    </p>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="admin-card">
            <div class="admin-card-header">
                <h2 class="admin-card-title">Catatan</h2>
            </div>
            <div class="p-3">
                <ul class="check-list small mb-0">
                    <li>
                        <i class="bi bi-hash" aria-hidden="true"></i>
                        Kode Uker harus unik. Duplikat akan ditolak.
                    </li>
                    <li>
                        <i class="bi bi-slash-circle" aria-hidden="true"></i>
                        Kode Uker nonaktif tidak muncul di formulir peserta, tetapi data peserta lama tetap utuh.
                    </li>
                    <li>
                        <i class="bi bi-shield-check" aria-hidden="true"></i>
                        Minimal satu Kode Uker harus tetap aktif agar pendaftaran tidak terhenti.
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>