<?php

namespace App\Services;

use App\Models\Consent;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class SignatureService
{
    public const DISK = 'local';

    public const DIRECTORY = 'signatures';

    public const MAX_BYTES = 2_097_152;

    public const MIN_WIDTH = 40;

    public const MIN_HEIGHT = 20;

    public const MAX_WIDTH = 2000;

    public const MAX_HEIGHT = 1000;

    /**
     * Memvalidasi data URL tanda tangan dari canvas, termasuk memastikan
     * gambarnya benar-benar berisi coretan dan bukan kanvas kosong.
     */
    public static function assertValidDataUrl(mixed $value): string
    {
        $binary = self::decodeDataUrl($value);

        self::assertHasInk($binary);

        return $binary;
    }

    /**
     * Mengubah data URL PNG menjadi biner tanpa memeriksa isi coretan.
     * Pemeriksaan coretan hanya dilakukan saat validasi form.
     */
    public static function decodeDataUrl(mixed $value): string
    {
        if (! is_string($value)
            || ! preg_match('#^data:image/png;base64,([A-Za-z0-9+/=\s]+)$#', $value, $matches)) {
            throw new InvalidArgumentException('Tanda tangan harus berupa gambar PNG yang valid.');
        }

        $encoded = preg_replace('/\s+/', '', $matches[1]) ?? '';
        $binary = base64_decode($encoded, true);

        if (! is_string($binary) || $binary === '') {
            throw new InvalidArgumentException('Tanda tangan tidak dapat dibaca. Silakan gambar ulang.');
        }

        if (strlen($binary) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Ukuran gambar tanda tangan terlalu besar.');
        }

        if (! str_starts_with($binary, "\x89PNG\r\n\x1a\n")) {
            throw new InvalidArgumentException('Berkas tanda tangan bukan PNG yang valid.');
        }

        $info = @getimagesizefromstring($binary);

        if ($info === false || ($info[2] ?? null) !== IMAGETYPE_PNG) {
            throw new InvalidArgumentException('Berkas tanda tangan bukan PNG yang valid.');
        }

        [$width, $height] = $info;

        if ($width < self::MIN_WIDTH || $height < self::MIN_HEIGHT) {
            throw new InvalidArgumentException('Area tanda tangan terlalu kecil. Silakan gambar ulang dengan lebih jelas.');
        }

        if ($width > self::MAX_WIDTH || $height > self::MAX_HEIGHT) {
            throw new InvalidArgumentException('Ukuran gambar tanda tangan tidak wajar.');
        }

        return $binary;
    }

    /**
     * Menyimpan tanda tangan ke disk privat dan mencatat jalur serta hash-nya
     * pada persetujuan. Berkas dihapus kembali bila metadata gagal disimpan.
     */
    public function store(Consent $consent, string $binary): string
    {
        $path = $this->pathFor($consent);
        $disk = Storage::disk(self::DISK);

        if ($disk->put($path, $binary) === false) {
            throw new RuntimeException('Tanda tangan gagal disimpan ke penyimpanan privat.');
        }

        try {
            $disk->setVisibility($path, 'private');

            $consent->forceFill([
                'signature_path' => $path,
                'signature_sha256' => hash('sha256', $binary),
            ])->save();
        } catch (Throwable $exception) {
            $disk->delete($path);

            throw $exception;
        }

        return $path;
    }

    public function delete(?string $path): void
    {
        if (! $this->hasSafePath($path)) {
            return;
        }

        Storage::disk(self::DISK)->delete($path);
    }

    public function exists(Consent $consent): bool
    {
        return $this->hasSafePath($consent->signature_path)
            && Storage::disk(self::DISK)->exists($consent->signature_path);
    }

    /**
     * Data URI untuk ditempelkan ke PDF. Bila jalur tercatat tetapi berkas
     * hilang atau berubah, PDF tidak boleh dibuat ulang karena tanda tangan
     * asli tidak lagi tersedia.
     */
    public function dataUri(Consent $consent): ?string
    {
        if ($consent->signature_path === null || $consent->signature_path === '') {
            return null;
        }

        if (! $this->hasSafePath($consent->signature_path)) {
            throw new RuntimeException('Jalur tanda tangan tidak valid.');
        }

        $disk = Storage::disk(self::DISK);
        $path = (string) $consent->signature_path;

        if (! $disk->exists($path)) {
            throw new RuntimeException('Berkas tanda tangan tidak ditemukan.');
        }

        $binary = $disk->get($path);

        if (! is_string($binary) || $binary === '') {
            throw new RuntimeException('Berkas tanda tangan kosong.');
        }

        if ($consent->signature_sha256
            && ! hash_equals($consent->signature_sha256, hash('sha256', $binary))) {
            throw new RuntimeException('Hash tanda tangan tidak cocok dengan catatan persetujuan.');
        }

        return 'data:image/png;base64,'.base64_encode($binary);
    }

    public function pathFor(Consent $consent): string
    {
        $reference = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $consent->reference_number);
        $reference = trim((string) $reference, '-') ?: 'consent-'.$consent->id;

        return sprintf(
            '%s/%s/%s.png',
            self::DIRECTORY,
            $consent->approved_at->format('Y'),
            $reference
        );
    }

    /**
     * Menolak gambar yang seluruhnya transparan atau putih. Pemeriksaan
     * memakai GD bila tersedia; tanpa GD validasi struktur tetap berjalan.
     */
    private static function assertHasInk(string $binary): void
    {
        if (! function_exists('imagecreatefromstring')) {
            return;
        }

        $image = @imagecreatefromstring($binary);

        if ($image === false) {
            throw new InvalidArgumentException('Berkas tanda tangan bukan gambar yang valid.');
        }

        try {
            $width = imagesx($image);
            $height = imagesy($image);
            $step = max(1, (int) floor(max($width, $height) / 500));

            $ink = 0;
            $minX = $width;
            $maxX = -1;
            $minY = $height;
            $maxY = -1;

            for ($x = 0; $x < $width; $x += $step) {
                for ($y = 0; $y < $height; $y += $step) {
                    $color = imagecolorsforindex($image, imagecolorat($image, $x, $y));

                    if (! is_array($color)) {
                        continue;
                    }

                    $alpha = (int) ($color['alpha'] ?? 0);
                    $red = (int) ($color['red'] ?? 0);
                    $green = (int) ($color['green'] ?? 0);
                    $blue = (int) ($color['blue'] ?? 0);

                    if ($alpha >= 120 || ($red >= 245 && $green >= 245 && $blue >= 245)) {
                        continue;
                    }

                    $ink++;
                    $minX = min($minX, $x);
                    $maxX = max($maxX, $x);
                    $minY = min($minY, $y);
                    $maxY = max($maxY, $y);
                }
            }
        } finally {
            imagedestroy($image);
        }

        if ($ink < 20) {
            throw new InvalidArgumentException('Tanda tangan terlihat kosong. Silakan gambar tanda tangan Anda.');
        }

        if (($maxX - $minX) < 12 || ($maxY - $minY) < 6) {
            throw new InvalidArgumentException('Tanda tangan terlalu kecil. Silakan gambar dengan lebih jelas.');
        }
    }

    private function hasSafePath(?string $path): bool
    {
        if (! is_string($path) || $path === '') {
            return false;
        }

        return str_starts_with($path, self::DIRECTORY.'/')
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\')
            && str_ends_with(strtolower($path), '.png');
    }
}
