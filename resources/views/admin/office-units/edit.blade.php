@extends('layouts.admin')

@section('title', 'Ubah Kode Uker')
@section('eyebrow', 'Pengaturan Acara')
@section('page_title', 'Ubah Kode Uker')

@section('content')
    <div class="mb-3">
        <a href="{{ route('admin.office-units.index') }}" class="btn btn-ghost btn-sm">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            Kembali ke master uker
        </a>
    </div>

    <form method="POST" action="{{ route('admin.office-units.update', $officeUnit) }}">
        @csrf
        @method('PUT')

        @include('admin.office-units.partials.form', ['officeUnit' => $officeUnit])
    </form>
@endsection