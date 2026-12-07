@extends('layouts.admin')

@section('title', 'Tambah Kode Uker')
@section('eyebrow', 'Pengaturan Acara')
@section('page_title', 'Tambah Kode Uker')

@section('content')
    <div class="mb-3">
        <a href="{{ route('admin.office-units.index') }}" class="btn btn-ghost btn-sm">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            Kembali ke master uker
        </a>
    </div>

    <form method="POST" action="{{ route('admin.office-units.store') }}">
        @csrf

        @include('admin.office-units.partials.form', ['officeUnit' => null])
    </form>
@endsection