@extends('layouts.admin')

@section('title', 'Tambah Peserta')
@section('eyebrow', 'Monitoring Acara')
@section('page_title', 'Tambah Peserta')

@section('content')
    <div class="mb-3">
        <a href="{{ route('admin.participants.index') }}" class="btn btn-ghost btn-sm">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            Kembali ke data peserta
        </a>
    </div>

    <form method="POST" action="{{ route('admin.participants.store') }}">
        @csrf

        @include('admin.participants.partials.form', ['participant' => null])
    </form>
@endsection