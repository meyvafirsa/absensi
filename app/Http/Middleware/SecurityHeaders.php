<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set(
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=(), payment=(), usb=()'
        );

        // Hanya dikirim saat koneksi sudah HTTPS agar tidak mengunci
        // pengembangan lokal ke HTTP.
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // Halaman admin dan halaman peserta yang memuat data pribadi/token
        // CSRF tidak boleh disimpan cache browser, proxy, atau mesin pencari.
        $isAdmin = $request->is('admin', 'admin/*');
        $isPrivateParticipantPage = $request->is(
            'daftar',
            'surat',
            'surat/*',
            'selesai',
            'dokumen/*',
            'absensi',
            'absensi/konfirmasi',
            'absensi/selesai'
        );

        if ($isAdmin || $isPrivateParticipantPage) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
