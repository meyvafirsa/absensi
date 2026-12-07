@use('Illuminate\Support\Facades\Storage')

@php
    $letterheadLeft = $event->logo_left_path && Storage::disk('public')->exists($event->logo_left_path)
        ? asset('storage/'.ltrim($event->logo_left_path, '/'))
        : null;
    $letterheadRight = $event->logo_right_path && Storage::disk('public')->exists($event->logo_right_path)
        ? asset('storage/'.ltrim($event->logo_right_path, '/'))
        : null;
@endphp

<div class="statement-letterhead">
    <div class="statement-letterhead-side">
        @if ($letterheadLeft)
            <img src="{{ $letterheadLeft }}" alt="Logo kiri" class="statement-letterhead-logo">
        @endif
    </div>

    <div class="statement-letterhead-side is-right">
        @if ($letterheadRight)
            <img src="{{ $letterheadRight }}" alt="Logo kanan" class="statement-letterhead-logo">
        @endif
    </div>
</div>