@use('Illuminate\Support\Facades\Storage')

@extends('layouts.admin')

@section('title', 'Pengaturan Acara')
@section('eyebrow', 'Pengaturan Acara')
@section('page_title', 'Pengaturan Acara')

@section('content')
    @php
        $logoUrl = $setting->logo_path && Storage::disk('public')->exists($setting->logo_path)
            ? asset('storage/'.ltrim($setting->logo_path, '/'))
            : null;
        $logoLeftUrl = $setting->logo_left_path && Storage::disk('public')->exists($setting->logo_left_path)
            ? asset('storage/'.ltrim($setting->logo_left_path, '/'))
            : null;
        $logoRightUrl = $setting->logo_right_path && Storage::disk('public')->exists($setting->logo_right_path)
            ? asset('storage/'.ltrim($setting->logo_right_path, '/'))
            : null;

        $prefixExample = ($setting->letter_prefix ?: 'SP').'/'.now()->format('Y').'/01ABC…';
    @endphp

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="admin-card mb-4">
            <div class="admin-card-header">
                <div>
                    <h2 class="admin-card-title">Pratinjau kop Lembar Komitmen</h2>
                    <p class="admin-card-subtitle">
                        Logo kanan sedikit lebih besar agar seimbang secara visual dengan logo kiri.
                    </p>
                </div>
            </div>
            <div class="p-3">
                <div class="admin-letterhead-preview">
                    <div class="admin-letterhead-side">
                        @if ($logoLeftUrl)
                            <img src="{{ $logoLeftUrl }}" alt="Logo kiri" class="admin-letterhead-logo">
                        @endif
                    </div>
                    <div class="admin-letterhead-side is-right">
                        @if ($logoRightUrl)
                            <img src="{{ $logoRightUrl }}" alt="Logo kanan" class="admin-letterhead-logo">
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="admin-card">
                    <div class="admin-card-header">
                        <div>
                            <h2 class="admin-card-title">Identitas acara</h2>
                            <p class="admin-card-subtitle">
                                Data ini tampil di halaman peserta, poster QR, PDF Lembar Komitmen, dan panel admin.
                            </p>
                        </div>
                    </div>

                    <div class="p-3 p-md-4">
                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">
                                <div class="fw-semibold mb-1">
                                    <i class="bi bi-exclamation-octagon me-1" aria-hidden="true"></i>
                                    Pengaturan belum dapat disimpan
                                </div>
                                <ul class="mb-0 ps-3 small">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="mb-3">
                            <label for="event_name" class="form-label">Nama acara</label>
                            <input type="text"
                                   id="event_name"
                                   name="event_name"
                                   value="{{ old('event_name', $setting->event_name) }}"
                                   class="form-control @error('event_name') is-invalid @enderror"
                                   maxlength="150"
                                   required>
                            @error('event_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="organizer" class="form-label">Penyelenggara</label>
                                <input type="text"
                                       id="organizer"
                                       name="organizer"
                                       value="{{ old('organizer', $setting->organizer) }}"
                                       class="form-control @error('organizer') is-invalid @enderror"
                                       maxlength="150"
                                       placeholder="Contoh: Divisi Sumber Daya Manusia">
                                @error('organizer')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-5">
                                <label for="event_date" class="form-label">Tanggal acara</label>
                                <input type="date"
                                       id="event_date"
                                       name="event_date"
                                       value="{{ old('event_date', $setting->event_date?->format('Y-m-d')) }}"
                                       class="form-control @error('event_date') is-invalid @enderror">
                                @error('event_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mt-3">
                            <label for="event_location" class="form-label">Lokasi acara</label>
                            <input type="text"
                                   id="event_location"
                                   name="event_location"
                                   value="{{ old('event_location', $setting->event_location) }}"
                                   class="form-control @error('event_location') is-invalid @enderror"
                                   maxlength="200"
                                   placeholder="Contoh: Aula Kantor Pusat, Jakarta">
                            @error('event_location')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mt-3">
                            <label for="description" class="form-label">Deskripsi singkat</label>
                            <textarea id="description"
                                      name="description"
                                      rows="3"
                                      class="form-control @error('description') is-invalid @enderror"
                                      maxlength="2000"
                                      placeholder="Keterangan singkat yang tampil di halaman awal peserta.">{{ old('description', $setting->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <p class="form-hint">Maksimal 2.000 karakter. Ditampilkan sebagai teks biasa.</p>
                        </div>

                        <hr class="my-4">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="website_url" class="form-label">Alamat website</label>
                                <input type="url"
                                       id="website_url"
                                       name="website_url"
                                       value="{{ old('website_url', $setting->website_url) }}"
                                       class="form-control @error('website_url') is-invalid @enderror"
                                       maxlength="255"
                                       placeholder="https://contoh.co.id">
                                @error('website_url')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="contact_email" class="form-label">Email kontak</label>
                                <input type="email"
                                       id="contact_email"
                                       name="contact_email"
                                       value="{{ old('contact_email', $setting->contact_email) }}"
                                       class="form-control @error('contact_email') is-invalid @enderror"
                                       maxlength="150"
                                       placeholder="panitia@contoh.co.id">
                                @error('contact_email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="contact_phone" class="form-label">Nomor kontak</label>
                                <input type="text"
                                       id="contact_phone"
                                       name="contact_phone"
                                       value="{{ old('contact_phone', $setting->contact_phone) }}"
                                       class="form-control @error('contact_phone') is-invalid @enderror"
                                       maxlength="30"
                                       placeholder="0812-3456-7890">
                                @error('contact_phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="letter_prefix" class="form-label">Awalan nomor Lembar Komitmen</label>
                                <input type="text"
                                       id="letter_prefix"
                                       name="letter_prefix"
                                       value="{{ old('letter_prefix', $setting->letter_prefix) }}"
                                       class="form-control @error('letter_prefix') is-invalid @enderror"
                                       maxlength="20"
                                       placeholder="SP"
                                       autocomplete="off">
                                @error('letter_prefix')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <p class="form-hint">Hanya huruf dan angka. Contoh hasil: <code>{{ $prefixExample }}</code></p>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="mb-1">
                            <label class="form-label">Logo kop Lembar Komitmen</label>
                            <p class="form-hint mt-0 mb-3">
                                Dua logo ini tampil di kiri dan kanan bagian atas Lembar Komitmen, baik di halaman peserta maupun PDF.
                                Gunakan PNG atau JPG dengan latar transparan bila memungkinkan.
                            </p>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="logo_left" class="form-label">Logo kiri</label>
                                    <input type="file"
                                           id="logo_left"
                                           name="logo_left"
                                           class="form-control @error('logo_left') is-invalid @enderror"
                                           accept="image/png,image/jpeg">
                                    @error('logo_left')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror

                                    @if ($logoLeftUrl)
                                        <div class="form-check mt-2">
                                            <input type="hidden" name="remove_logo_left" value="0">
                                            <input type="checkbox"
                                                   id="remove_logo_left"
                                                   name="remove_logo_left"
                                                   value="1"
                                                   class="form-check-input"
                                                   @checked(old('remove_logo_left'))>
                                            <label for="remove_logo_left" class="form-check-label small">
                                                Hapus logo kiri
                                            </label>
                                        </div>
                                    @endif
                                </div>

                                <div class="col-md-6">
                                    <label for="logo_right" class="form-label">Logo kanan</label>
                                    <input type="file"
                                           id="logo_right"
                                           name="logo_right"
                                           class="form-control @error('logo_right') is-invalid @enderror"
                                           accept="image/png,image/jpeg">
                                    @error('logo_right')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror

                                    @if ($logoRightUrl)
                                        <div class="form-check mt-2">
                                            <input type="hidden" name="remove_logo_right" value="0">
                                            <input type="checkbox"
                                                   id="remove_logo_right"
                                                   name="remove_logo_right"
                                                   value="1"
                                                   class="form-check-input"
                                                   @checked(old('remove_logo_right'))>
                                            <label for="remove_logo_right" class="form-check-label small">
                                                Hapus logo kanan
                                            </label>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="mb-1">
                            <label for="logo" class="form-label">Logo utama aplikasi</label>
                            <input type="file"
                                   id="logo"
                                   name="logo"
                                   class="form-control @error('logo') is-invalid @enderror"
                                   accept="image/png,image/jpeg,image/webp">
                            @error('logo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <p class="form-hint mb-0">
                                PNG, JPG, atau WEBP. Maksimal 2 MB. Dipakai pada header aplikasi dan panel admin.
                            </p>
                        </div>

                        @if ($logoUrl)
                            <div class="form-check mt-3">
                                <input type="hidden" name="remove_logo" value="0">
                                <input type="checkbox"
                                       id="remove_logo"
                                       name="remove_logo"
                                       value="1"
                                       class="form-check-input"
                                       @checked(old('remove_logo'))>
                                <label for="remove_logo" class="form-check-label">
                                    Hapus logo utama saat ini
                                </label>
                            </div>
                        @endif

                        <div class="d-flex flex-column flex-sm-row gap-2 mt-4">
                            <button type="submit" class="btn btn-accent flex-fill">
                                <i class="bi bi-save" aria-hidden="true"></i>
                                Simpan Pengaturan
                            </button>
                            <a href="{{ route('admin.dashboard') }}" class="btn btn-ghost flex-fill">
                                Batal
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="admin-card mb-4">
                    <div class="admin-card-header">
                        <h2 class="admin-card-title">Logo utama aplikasi</h2>
                    </div>
                    <div class="p-3 text-center">
                        @if ($logoUrl)
                            <img src="{{ $logoUrl }}"
                                 alt="Logo {{ $setting->event_name }}"
                                 class="admin-logo-preview mb-3">
                        @else
                            <div class="admin-logo-preview d-inline-flex align-items-center justify-content-center mb-3">
                                <i class="bi bi-image text-muted" aria-hidden="true"></i>
                            </div>
                        @endif

                        <p class="small text-muted mb-0">
                            Logo ini digunakan pada header halaman peserta dan panel admin.
                        </p>
                    </div>
                </div>

                <div class="admin-card">
                    <div class="admin-card-header">
                        <h2 class="admin-card-title">Ketentuan</h2>
                    </div>
                    <div class="p-3">
                        <ul class="check-list small mb-0">
                            <li>
                                <i class="bi bi-info-circle" aria-hidden="true"></i>
                                Perubahan langsung berlaku untuk halaman peserta, PDF baru, dan poster QR.
                            </li>
                            <li>
                                <i class="bi bi-file-earmark-lock" aria-hidden="true"></i>
                                PDF yang sudah dibuat tidak berubah agar dokumen tetap otentik.
                            </li>
                            <li>
                                <i class="bi bi-clock-history" aria-hidden="true"></i>
                                Awalan nomor Lembar Komitmen hanya memengaruhi nomor referensi yang dibuat setelah perubahan.
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection