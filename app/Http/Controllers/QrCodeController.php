<?php

namespace App\Http\Controllers;

use App\Models\EventSetting;
use App\Services\QrCodeService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class QrCodeController extends Controller
{
    public function __construct(private readonly QrCodeService $qrcodes) {}

    public function show(): View
    {
        return view('qr.show', [
            'event' => EventSetting::current(),
            'targetUrl' => $this->targetUrl(),
        ]);
    }

    public function svg(Request $request): Response
    {
        return $this->imageResponse(
            $request,
            $this->qrcodes->svg($this->targetUrl()),
            'image/svg+xml',
            'qr-pendaftaran.svg'
        );
    }

    public function png(Request $request): Response
    {
        return $this->imageResponse(
            $request,
            $this->qrcodes->png($this->targetUrl()),
            'image/png',
            'qr-pendaftaran.png'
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
     * QR mengarah ke alamat form pendaftaran yang dapat dibuka peserta.
     *
     * QR_TARGET_URL dipakai lebih dulu bila diisi, misalnya alamat IP
     * komputer pada jaringan lokal. Jika kosong, QR mengikuti host yang
     * sedang dipakai (cocok untuk domain publik).
     */
    private function targetUrl(): string
    {
        $configured = trim((string) config('qr.target_url', ''));

        if ($configured !== '' && filter_var($configured, FILTER_VALIDATE_URL) !== false) {
            return $configured;
        }

        return route('participant.register');
    }
}
