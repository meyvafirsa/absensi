<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Consent;
use App\Services\ActivityLogger;
use App\Services\ConsentDocumentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ConsentController extends Controller
{
    public function __construct(private readonly ConsentDocumentService $documents) {}

    public function show(Consent $consent): View
    {
        $consent->load(['participant.officeUnit', 'statementVersion']);

        return view('admin.consents.show', compact('consent'));
    }

    /**
     * Menghapus satu persetujuan beserta PDF dan tanda tangannya. Peserta
     * tetap ada, tetapi statusnya kembali menjadi belum menyetujui.
     */
    public function destroy(Consent $consent, ActivityLogger $logger): RedirectResponse
    {
        $consent->loadMissing('participant');

        $snapshot = [
            'reference_number' => $consent->reference_number,
            'personal_number' => $consent->participant?->personal_number,
            'participant_name' => $consent->participant?->name,
            'statement_version_id' => $consent->statement_version_id,
        ];

        $participant = $consent->participant;
        $paths = array_filter([$consent->document_path, $consent->signature_path]);

        $consent->delete();

        foreach ($paths as $path) {
            Storage::disk(ConsentDocumentService::DISK)->delete($path);
        }

        $logger->log(
            'consent.deleted',
            'Menghapus persetujuan '.$snapshot['reference_number']
                .' atas nama '.($snapshot['participant_name'] ?? '—').'.',
            null,
            $snapshot
        );

        if ($participant) {
            return redirect()
                ->route('admin.participants.show', $participant)
                ->with('success', 'Persetujuan '.$snapshot['reference_number'].' dihapus.');
        }

        return redirect()
            ->route('admin.participants.index')
            ->with('success', 'Persetujuan '.$snapshot['reference_number'].' dihapus.');
    }

    /**
     * Admin dapat mengunduh dokumen peserta. Hash tetap diverifikasi
     * agar dokumen yang berubah di penyimpanan tidak pernah dikirim.
     */
    public function download(Request $request, Consent $consent): StreamedResponse
    {
        $consent->loadMissing('participant');

        if (! $this->documents->exists($consent)) {
            try {
                $this->documents->generate($consent);
            } catch (Throwable $exception) {
                report($exception);

                abort(500, 'Dokumen tidak dapat disiapkan. Silakan coba lagi.');
            }
        }

        if (! $this->documents->matchesStoredHash($consent)) {
            report(new RuntimeException(
                'Hash dokumen tidak cocok untuk consent '.$consent->reference_number.' (akses admin).'
            ));

            abort(409, 'Dokumen tidak lolos verifikasi keaslian.');
        }

        $path = Storage::disk(ConsentDocumentService::DISK)->path($consent->document_path);
        $filename = 'Surat-Pernyataan-'.Str::slug(
            (string) $consent->participant?->personal_number ?: $consent->reference_number
        ).'.pdf';

        return response()->stream(
            function () use ($path): void {
                $stream = fopen($path, 'rb');

                if ($stream !== false) {
                    fpassthru($stream);
                    fclose($stream);
                }
            },
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                'Content-Length' => (string) filesize($path),
                'Cache-Control' => 'private, no-store, max-age=0',
                'Pragma' => 'no-cache',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
