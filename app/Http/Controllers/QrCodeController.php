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
     * QR mengarah ke alamat form pendaftaran pada host yang sedang dipakai.
     *
     * Saat panel admin dibuka lewat localhost, host tersebut tidak bisa
     * diakses ponsel. Untuk pengembangan lokal, QR_TARGET_URL dapat diisi
     * alamat IP komputer (mis. http://192.168.1.10:8000/daftar).
     */
    private function targetUrl(): string
    {
        $host = request()->getHost();

        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            $configured = trim((string) config('qr.target_url', ''));

            if ($configured !== '' && filter_var($configured, FILTER_VALIDATE_URL) !== false) {
                return $configured;
            }
        }

        return route('participant.register');
    }
}
