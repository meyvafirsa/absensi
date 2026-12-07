<?php

namespace App\Http\Controllers;

use App\Services\QrCodeService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AttendanceQrController extends Controller
{
    public function __construct(private readonly QrCodeService $qrcodes) {}

    public function show(): View
    {
        return view('qr.attendance', [
            'targetUrl' => $this->targetUrl(),
        ]);
    }

    public function svg(Request $request): Response
    {
        return $this->imageResponse(
            $request,
            $this->qrcodes->svg($this->targetUrl()),
            'image/svg+xml',
            'qr-absensi.svg'
        );
    }

    public function png(Request $request): Response
    {
        return $this->imageResponse(
            $request,
            $this->qrcodes->png($this->targetUrl()),
            'image/png',
            'qr-absensi.png'
        );
    }

    private function imageResponse(Request $request, string $contents, string $mime, string $filename): Response
    {
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response($contents, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
            'Cache-Control' => 'public, max-age=600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * QR absensi harus mengarah ke alamat publik, bukan localhost.
     * APP_URL dipakai lebih dulu karena panel admin bisa dibuka lewat
     * localhost sementara peserta mengakses lewat domain publik.
     */
    private function targetUrl(): string
    {
        $configured = trim((string) config('qr.attendance_target_url', ''));

        if ($configured !== '' && filter_var($configured, FILTER_VALIDATE_URL) !== false) {
            return $configured;
        }

        $appUrl = rtrim((string) config('app.url'), '/');
        $host = parse_url($appUrl, PHP_URL_HOST) ?: '';

        if (
            $appUrl !== ''
            && filter_var($appUrl, FILTER_VALIDATE_URL) !== false
            && ! in_array($host, ['localhost', '127.0.0.1', '::1'], true)
        ) {
            return $appUrl.'/absensi';
        }

        return route('attendance.form');
    }
}
