<?php

namespace App\Services;

use App\Models\Consent;
use App\Models\EventSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ConsentDocumentService
{
    public const DISK = 'local';

    public const DIRECTORY = 'consents';

    public const STATUS_VALID = 'valid';

    public const STATUS_METADATA = 'metadata';

    public const STATUS_MISSING = 'missing';

    public const STATUS_EMPTY = 'empty';

    public const STATUS_MISMATCH = 'mismatch';

    public const STATUS_ERROR = 'error';

    /** Tinggi tampilan logo kop Lembar Komitmen di PDF (mm). */
    private const LOGO_HEIGHT_MM = 9.0;

    /** Logo kanan sedikit lebih besar agar seimbang secara visual. */
    private const LOGO_RIGHT_SCALE = 1.12;

    /** Batas lebar logo kop Lembar Komitmen agar tidak mendesak judul (mm). */
    private const LOGO_MAX_WIDTH_MM = 38.0;

    /**
     * Membuat PDF Lembar Komitmen yang sudah disetujui dan menyimpannya
     * di disk privat. Dokumen hanya dibuat satu kali saat persetujuan dicatat.
     */
    public function generate(Consent $consent): Consent
    {
        $consent->loadMissing(['participant.officeUnit', 'statementVersion']);

        if (! $consent->participant || ! $consent->statementVersion) {
            throw new RuntimeException('Data peserta atau versi Lembar Komitmen tidak lengkap untuk membuat PDF.');
        }

        $event = EventSetting::current();

        $pdf = Pdf::loadView('pdf.statement', [
            'consent' => $consent,
            'participant' => $consent->participant,
            'version' => $consent->statementVersion,
            'event' => $event,
            'leftLogo' => $this->publicImage($event->logo_left_path),
            'rightLogo' => $this->publicImage($event->logo_right_path, self::LOGO_RIGHT_SCALE),
            'signature' => app(SignatureService::class)->dataUri($consent),
        ])->setPaper('a4', 'portrait');

        $contents = $pdf->output();

        if ($contents === '' || ! str_starts_with($contents, '%PDF')) {
            throw new RuntimeException('DomPDF tidak menghasilkan berkas PDF yang valid.');
        }

        $hash = hash('sha256', $contents);
        $path = $this->pathFor($consent);

        $disk = Storage::disk(self::DISK);

        if ($disk->put($path, $contents) === false) {
            throw new RuntimeException('Berkas PDF gagal disimpan ke penyimpanan privat.');
        }

        try {
            $disk->setVisibility($path, 'private');

            $consent->forceFill([
                'document_path' => $path,
                'document_sha256' => $hash,
            ])->save();
        } catch (Throwable $exception) {
            // Jangan meninggalkan berkas yatim jika metadata gagal disimpan.
            $disk->delete($path);

            throw $exception;
        }

        return $consent->refresh();
    }

    /**
     * Membaca logo kop Lembar Komitmen dari disk publik lalu menanamkannya sebagai data
     * URI. Dengan begitu PDF menyimpan logo saat dokumen dibuat dan tidak
     * bergantung pada berkas yang mungkin diganti di kemudian hari.
     *
     * Tinggi logo dihitung dari gambar aslinya. Logo kanan diberi skala
     * sedikit lebih besar agar bobot visualnya seimbang dengan logo kiri
     * yang umumnya berbentuk wordmark lebar.
     *
     * @return array{src: string, width: float, height: float}|null
     */
    private function publicImage(?string $path, float $scale = 1.0): ?array
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        if (! str_starts_with($path, 'branding/')
            || str_contains($path, '..')
            || str_contains($path, '\\')) {
            return null;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (! in_array($extension, ['png', 'jpg', 'jpeg'], true)) {
            return null;
        }

        try {
            $disk = Storage::disk('public');

            if (! $disk->exists($path)) {
                return null;
            }

            $contents = $disk->get($path);

            if (! is_string($contents) || $contents === '') {
                return null;
            }

            $info = @getimagesizefromstring($contents);

            if ($info === false || (int) ($info[0] ?? 0) < 1 || (int) ($info[1] ?? 0) < 1) {
                return null;
            }

            $mime = image_type_to_mime_type((int) ($info[2] ?? 0));

            if (! in_array($mime, ['image/png', 'image/jpeg'], true)) {
                return null;
            }

            $ratio = (int) $info[0] / (int) $info[1];
            $height = self::LOGO_HEIGHT_MM * $scale;
            $width = $height * $ratio;

            if ($width > self::LOGO_MAX_WIDTH_MM) {
                $width = self::LOGO_MAX_WIDTH_MM;
                $height = $width / $ratio;
            }

            return [
                'src' => 'data:'.$mime.';base64,'.base64_encode($contents),
                'width' => round($width, 2),
                'height' => round($height, 2),
            ];
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    /**
     * Jalur relatif dokumen di disk privat.
     */
    public function pathFor(Consent $consent): string
    {
        $reference = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $consent->reference_number);
        $reference = trim($reference, '-') ?: 'consent-'.$consent->id;

        return sprintf(
            '%s/%s/%s.pdf',
            self::DIRECTORY,
            $consent->approved_at->format('Y'),
            $reference
        );
    }

    public function exists(Consent $consent): bool
    {
        return $this->hasSafeDocumentPath($consent->document_path)
            && Storage::disk(self::DISK)->exists($consent->document_path);
    }

    /**
     * Memeriksa integritas dokumen tanpa mengubah berkas apa pun.
     *
     * @return array{status: string, message: string, size?: int}
     */
    public function inspect(Consent $consent): array
    {
        if (! $this->hasSafeDocumentPath($consent->document_path) || ! $consent->document_sha256) {
            return [
                'status' => self::STATUS_METADATA,
                'message' => 'Metadata jalur atau hash dokumen tidak lengkap/tidak valid.',
            ];
        }

        $disk = Storage::disk(self::DISK);
        $path = (string) $consent->document_path;

        try {
            if (! $disk->exists($path)) {
                return [
                    'status' => self::STATUS_MISSING,
                    'message' => 'Berkas PDF tidak ditemukan di penyimpanan privat.',
                ];
            }

            $size = $disk->size($path);

            if ($size < 1) {
                return [
                    'status' => self::STATUS_EMPTY,
                    'message' => 'Berkas PDF kosong.',
                ];
            }

            $actual = hash_file('sha256', $disk->path($path));

            if (! is_string($actual) || ! hash_equals($consent->document_sha256, $actual)) {
                return [
                    'status' => self::STATUS_MISMATCH,
                    'message' => 'Hash SHA-256 berkas tidak cocok dengan catatan persetujuan.',
                    'size' => $size,
                ];
            }

            return [
                'status' => self::STATUS_VALID,
                'message' => 'Dokumen valid.',
                'size' => $size,
            ];
        } catch (Throwable $exception) {
            report($exception);

            return [
                'status' => self::STATUS_ERROR,
                'message' => 'Berkas tidak dapat dibaca dari penyimpanan.',
            ];
        }
    }

    /**
     * Memastikan berkas yang tersimpan masih sesuai dengan hash saat dibuat.
     */
    public function matchesStoredHash(Consent $consent): bool
    {
        return $this->inspect($consent)['status'] === self::STATUS_VALID;
    }

    /**
     * Jalur dokumen harus berada di bawah folder consents dan berakhiran .pdf.
     * Ini mencegah pembacaan berkas lain bila data database dimanipulasi.
     */
    private function hasSafeDocumentPath(?string $path): bool
    {
        if (! is_string($path) || $path === '') {
            return false;
        }

        return str_starts_with($path, self::DIRECTORY.'/')
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\')
            && str_ends_with(strtolower($path), '.pdf');
    }
}
