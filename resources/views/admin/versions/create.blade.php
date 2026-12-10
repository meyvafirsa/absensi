@extends('layouts.admin')

@section('title', 'Buat Lembar Komitmen')
@section('eyebrow', 'Pengaturan Acara')
@section('page_title', 'Buat Lembar Komitmen')

@section('content')
    <div class="mb-3">
        <a href="{{ route('admin.dashboard') }}" class="btn btn-ghost btn-sm">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            Kembali ke Dashboard
        </a>
    </div>

    <form method="POST" action="{{ route('admin.versions.store') }}">
        @csrf

        @include('admin.versions.partials.form', [
            'statement' => null,
            'consentCount' => 0,
        ])
    </form>
@endsection