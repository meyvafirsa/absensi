@extends('layouts.admin-auth')

@section('title', 'Masuk Admin')

@section('content')
    <p class="admin-auth-eyebrow">Akses Terbatas</p>
    <h1 class="admin-auth-title">Masuk ke dashboard</h1>
    <p class="admin-auth-desc">
        Gunakan akun admin yang diberikan oleh panitia. Halaman ini tidak dapat diakses peserta.
    </p>

    @if (session('info'))
        <div class="alert alert-info" role="status">
            <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
            {{ session('info') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-octagon me-1" aria-hidden="true"></i>
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-octagon me-1" aria-hidden="true"></i>
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('admin.login.store') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email"
                   id="email"
                   name="email"
                   value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror"
                   autocomplete="username"
                   inputmode="email"
                   maxlength="150"
                   placeholder="nama@instansi.co.id"
                   required
                   autofocus>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Kata sandi</label>
            <div class="password-field">
                <input type="password"
                       id="password"
                       name="password"
                       class="form-control @error('password') is-invalid @enderror"
                       autocomplete="current-password"
                       maxlength="200"
                       placeholder="Kata sandi"
                       data-password-input
                       required>

                <button type="button"
                        class="password-toggle"
                        data-toggle-password
                        aria-label="Tampilkan kata sandi"
                        aria-pressed="false"
                        tabindex="-1">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div class="form-check mb-4">
            <input type="checkbox"
                   id="remember"
                   name="remember"
                   value="1"
                   class="form-check-input"
                   @checked(old('remember'))>
            <label for="remember" class="form-check-label small">Ingat saya di perangkat ini</label>
        </div>

        <button type="submit" class="btn btn-accent w-100">
            Masuk
            <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </button>
    </form>

    <p class="admin-auth-help">
        Lupa kata sandi atau butuh akses? Hubungi administrator sistem.
    </p>
@endsection