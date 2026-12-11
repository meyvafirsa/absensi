@php
    $isEdit = $statement !== null;
@endphp

<div class="row g-4">
    <div class="col-lg-8">
        <div class="admin-card">
            <div class="admin-card-header">
                <div>
                    <h2 class="admin-card-title">{{ $isEdit ? 'Isi Lembar Komitmen' : 'Lembar Komitmen baru' }}</h2>
                    <p class="admin-card-subtitle">Teks ini akan tampil apa adanya kepada peserta.</p>
                </div>
            </div>

            <div class="p-3 p-md-4">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <div class="fw-semibold mb-1">
                            <i class="bi bi-exclamation-octagon me-1" aria-hidden="true"></i>
                            Lembar Komitmen belum dapat disimpan
                        </div>
                        <ul class="mb-0 ps-3 small">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mb-3">
                    <label for="title" class="form-label">Judul Lembar Komitmen</label>
                    <input type="text"
                           id="title"
                           name="title"
                           value="{{ old('title', $statement?->title) }}"
                           class="form-control @error('title') is-invalid @enderror"
                           maxlength="200"
                           placeholder="Contoh: Lembar Komitmen Peserta Acara"
                           required>
                    @error('title')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <p class="form-hint">Maksimal 200 karakter. Ditampilkan sebagai judul di halaman peserta dan PDF.</p>
                </div>

                <div class="mb-3">
                    <label for="body" class="form-label">Isi Lembar Komitmen</label>
                    <textarea id="body"
                              name="body"
                              rows="16"
                              class="form-control admin-statement-input @error('body') is-invalid @enderror"
                              maxlength="20000"
                              placeholder="Tulis isi Lembar Komitmen. Pisahkan paragraf dengan satu baris kosong."
                              required>{{ old('body', $statement?->body) }}</textarea>
                    @error('body')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <p class="form-hint">
                        Baris kosong memisahkan paragraf. Gunakan <code>#</code> untuk subjudul Lembar Komitmen,
                        <code>##</code> untuk judul bagian, <code>-</code> untuk butir daftar,
                        <code>| kolom | kolom |</code> untuk tabel (baris pertama menjadi header), dan
                        <code>**teks**</code> untuk menebalkan sebagian kata.
                        Teks tetap ditampilkan sebagai teks biasa, bukan HTML.
                    </p>
                </div>

                <div class="d-flex flex-column flex-sm-row gap-2 mt-4">
                    <button type="submit" class="btn btn-accent flex-fill">
                        <i class="bi bi-save" aria-hidden="true"></i>
                        Simpan Lembar Komitmen
                    </button>

                    @if ($isEdit)
                        <a href="{{ route('admin.versions.preview') }}" class="btn btn-ghost flex-fill">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                            Pratinjau
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="admin-card">
            <div class="admin-card-header">
                <h2 class="admin-card-title">Ketentuan Lembar Komitmen</h2>
            </div>
            <div class="p-3">
                <ul class="check-list small mb-0">
                    <li>
                        <i class="bi bi-broadcast" aria-hidden="true"></i>
                        Lembar Komitmen yang disimpan langsung berlaku untuk peserta.
                    </li>
                    <li>
                        <i class="bi bi-lock" aria-hidden="true"></i>
                        PDF yang sudah ditandatangani tetap memakai isi saat peserta menyetujui.
                    </li>
                    <li>
                        <i class="bi bi-people" aria-hidden="true"></i>
                        Jika Lembar Komitmen diubah setelah ada persetujuan, peserta akan diminta menyetujui ulang.
                    </li>
                    <li>
                        <i class="bi bi-file-earmark-check" aria-hidden="true"></i>
                        Persetujuan dan dokumen lama tetap tersimpan sebagai bukti.
                    </li>
                </ul>

                @if ($isEdit && $consentCount > 0)
                    <div class="alert alert-warning mt-3 mb-0 small" role="note">
                        <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
                        Saat ini ada <strong>{{ number_format($consentCount, 0, ',', '.') }} persetujuan</strong>.
                        Jika isi Lembar Komitmen diubah, peserta tersebut akan diminta menyetujui ulang.
                    </div>
                @elseif ($isEdit)
                    <div class="alert alert-info mt-3 mb-0 small" role="note">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        Belum ada persetujuan. Perubahan Lembar Komitmen langsung berlaku untuk peserta berikutnya.
                    </div>
                @else
                    <div class="alert alert-warning mt-3 mb-0 small" role="note">
                        <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
                        Belum ada Lembar Komitmen. Peserta tidak dapat menyetujui sebelum Lembar Komitmen disimpan.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>