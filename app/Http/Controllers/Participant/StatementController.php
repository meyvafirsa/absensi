<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Participant\StoreConsentRequest;
use App\Models\Consent;
use App\Models\EventSetting;
use App\Models\Participant;
use App\Models\StatementVersion;
use App\Services\ConsentDocumentService;
use App\Services\SignatureService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class StatementController extends Controller
{
    public function __construct(
        private readonly ConsentDocumentService $documents,
        private readonly SignatureService $signatures
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $participant = $this->resolveParticipant($request);

        if (! $participant) {
            return redirect()
                ->route('participant.register')
                ->with('error', 'Silakan isi identitas Anda terlebih dahulu.');
        }

        $version = $this->activeVersion();

        $consent = $version
            ? $participant->consents()
                ->where('statement_version_id', $version->id)
                ->first()
            : null;

        return view('participant.statement', compact('participant', 'version', 'consent'));
    }

    public function store(StoreConsentRequest $request): RedirectResponse
    {
        $participant = $this->resolveParticipant($request);

        if (! $participant) {
            return redirect()
                ->route('participant.register')
                ->with('error', 'Sesi Anda telah berakhir. Silakan isi identitas kembali.');
        }

        $version = $this->activeVersion();

        if (! $version) {
            return redirect()
                ->route('participant.statement')
                ->with('error', 'Surat pernyataan belum tersedia. Silakan hubungi panitia.');
        }

        $existingConsent = Consent::query()
            ->where('participant_id', $participant->id)
            ->where('statement_version_id', $version->id)
            ->first();

        if ($existingConsent) {
            return redirect()
                ->route('participant.complete')
                ->with('info', 'Persetujuan Anda sudah tercatat sebelumnya.');
        }

        try {
            $signature = SignatureService::decodeDataUrl($request->input('signature'));
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('participant.statement')
                ->withErrors(['signature' => $exception->getMessage()]);
        }

        $signaturePath = null;

        try {
            DB::transaction(function () use ($participant, $version, $request, $signature, &$signaturePath): void {
                $consent = Consent::query()->create([
                    'participant_id' => $participant->id,
                    'statement_version_id' => $version->id,
                    'reference_number' => $this->referenceNumber(),
                    'approved_at' => now(),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent()
                        ? Str::limit($request->userAgent(), 500, '')
                        : null,
                ]);

                $signaturePath = $this->signatures->store($consent, $signature);

                // PDF dibuat di dalam transaksi: bila dokumen gagal dibuat,
                // persetujuan beserta tanda tangannya ikut dibatalkan sehingga
                // tidak ada consent tanpa bukti.
                $this->documents->generate($consent);
            });
        } catch (UniqueConstraintViolationException $exception) {
            $this->signatures->delete($signaturePath);

            // Idempoten: jika request ganda masuk hampir bersamaan, unique index
            // memastikan hanya satu persetujuan yang tersimpan.
            $alreadyStored = Consent::query()
                ->where('participant_id', $participant->id)
                ->where('statement_version_id', $version->id)
                ->exists();

            if (! $alreadyStored) {
                throw $exception;
            }
        } catch (Throwable $exception) {
            $this->signatures->delete($signaturePath);

            report($exception);

            return redirect()
                ->route('participant.statement')
                ->with('error', 'Persetujuan gagal diproses karena dokumen bukti tidak dapat dibuat. Silakan coba lagi atau hubungi panitia.');
        }

        return redirect()
            ->route('participant.complete')
            ->with('success', 'Persetujuan berhasil dicatat.');
    }

    public function complete(Request $request): View|RedirectResponse
    {
        $participant = $this->resolveParticipant($request);

        if (! $participant) {
            return redirect()
                ->route('participant.register')
                ->with('error', 'Silakan isi identitas Anda terlebih dahulu.');
        }

        $consent = $participant->consents()
            ->with('statementVersion')
            ->latest('approved_at')
            ->first();

        if (! $consent) {
            return redirect()
                ->route('participant.statement')
                ->with('error', 'Anda belum memberikan persetujuan.');
        }

        return view('participant.complete', compact('participant', 'consent'));
    }

    /**
     * Mengunduh PDF surat pernyataan milik peserta yang sedang login.
     * Peserta hanya dapat mengakses dokumennya sendiri.
     */
    public function download(Request $request, Consent $consent): StreamedResponse|RedirectResponse
    {
        $participant = $this->resolveParticipant($request);

        if (! $participant) {
            return redirect()
                ->route('participant.register')
                ->with('error', 'Silakan isi identitas Anda terlebih dahulu untuk mengakses dokumen.');
        }

        abort_unless($consent->participant_id === $participant->id, 403);

        // Pemulihan bila berkas hilang dari penyimpanan. Berkas yang masih ada
        // tidak pernah ditulis ulang agar dokumen tetap immutable.
        if (! $this->documents->exists($consent)) {
            try {
                $this->documents->generate($consent);
            } catch (Throwable $exception) {
                report($exception);

                abort(500, 'Dokumen tidak dapat disiapkan. Silakan hubungi panitia.');
            }
        }

        if (! $this->documents->matchesStoredHash($consent)) {
            report(new RuntimeException(
                'Hash dokumen tidak cocok untuk consent '.$consent->reference_number.'.'
            ));

            abort(409, 'Dokumen tidak lolos verifikasi keaslian. Silakan hubungi panitia.');
        }

        $path = Storage::disk(ConsentDocumentService::DISK)->path($consent->document_path);
        $filename = 'Surat-Pernyataan-'.Str::slug($participant->personal_number).'.pdf';
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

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
                'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
                'Content-Length' => (string) filesize($path),
                'Cache-Control' => 'private, no-store, max-age=0',
                'Pragma' => 'no-cache',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    private function resolveParticipant(Request $request): ?Participant
    {
        return Participant::query()->find($request->session()->get('participant_id'));
    }

    private function activeVersion(): ?StatementVersion
    {
        return StatementVersion::query()
            ->active()
            ->latest('published_at')
            ->latest('id')
            ->first();
    }

    private function referenceNumber(): string
    {
        $prefix = Str::upper(preg_replace('/[^A-Za-z0-9]/', '', (string) EventSetting::current()->letter_prefix));

        if ($prefix === '') {
            $prefix = 'SP';
        }

        return Str::limit($prefix, 20, '').'/'.now()->format('Y').'/'.(string) Str::ulid();
    }
}
