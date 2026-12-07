@extends('layouts.admin')

@section('title', 'Ubah Akun Admin')
@section('eyebrow', 'Sistem')
@section('page_title', 'Ubah Akun Admin')

@section('content')
    <div class="mb-3">
        <a href="{{ route('admin.admins.index') }}" class="btn btn-ghost btn-sm">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            Kembali ke daftar admin
        </a>
    </div>

    <form method="POST" action="{{ route('admin.admins.update', $admin) }}">
        @csrf
        @method('PUT')

        @include('admin.admins.partials.form', ['admin' => $admin])
    </form>
@endsection