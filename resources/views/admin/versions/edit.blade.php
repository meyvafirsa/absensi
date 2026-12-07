@extends('layouts.admin')

@section('title', 'Surat Pernyataan')
@section('eyebrow', 'Pengaturan Acara')
@section('page_title', 'Surat Pernyataan')

@section('content')
    <div class="mb-3 d-flex flex-wrap gap-2">
        <a href="{{ route('admin.dashboard') }}" class="btn btn-ghost btn-sm">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            Kembali ke Dashboard
        </a>
        <a href="{{ route('admin.versions.preview') }}" class="btn btn-ghost btn-sm">
            <i class="bi bi-eye" aria-hidden="true"></i>
            Pratinjau
        </a>
    </div>

    <form method="POST" action="{{ route('admin.versions.update') }}">
        @csrf
        @method('PUT')

        @include('admin.versions.partials.form', [
            'statement' => $statement,
            'consentCount' => $consentCount,
        ])
    </form>
@endsection