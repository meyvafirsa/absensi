@use('Illuminate\Support\Facades\Storage')

@php
    $logoUrl = null;

    if ($event->logo_path && Storage::disk('public')->exists($event->logo_path)) {
        $logoUrl = asset('storage/'.ltrim($event->logo_path, '/'));
    }
@endphp

@if ($logoUrl)
    <img src="{{ $logoUrl }}" alt="Logo {{ $event->event_name }}" class="brand-logo">
@else
    <span class="brand-mark" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M12 2.75 4.75 5.5v5.3c0 4.55 3.08 8.8 7.25 9.95 4.17-1.15 7.25-5.4 7.25-9.95V5.5L12 2.75Z"
                  stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            <path d="m8.9 11.9 2.1 2.1 4.1-4.2"
                  stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
    </span>
@endif