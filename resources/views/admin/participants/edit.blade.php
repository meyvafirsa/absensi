@extends('layouts.admin')

@section('title', 'Ubah Data Peserta')
@section('eyebrow', 'Monitoring Acara')
@section('page_title', 'Ubah Data Peserta')

@section('content')
    <div class="mb-3">
        <a href="{{ route('admin.participants.show', $participant) }}" class="btn btn-ghost btn-sm">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            Kembali ke detail peserta
        </a>
    </div>

    <form method="POST" action="{{ route('admin.participants.update', $participant) }}">
        @csrf
        @method('PUT')

        @include('admin.participants.partials.form', ['participant' => $participant])
    </form>
@endsection