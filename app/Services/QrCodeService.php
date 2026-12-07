<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use RuntimeException;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrCodeService
{
    /**
     * QR dalam format SVG — tajam untuk dicetak pada ukuran berapa pun.
     */
    public function svg(string $content, int $size = 720, int $margin = 2): string
    {
        return QrCode::format('svg')
            ->size($size)
            ->margin($margin)
            ->errorCorrection('H')
            ->generate($content);
    }

    /**
     * QR dalam format PNG. Dirender sendiri dengan GD agar tidak
     * membutuhkan ekstensi Imagick.
     */
    public function png(string $content, int $size = 720, int $margin = 4): string
    {
        $matrix = Encoder::encode($content, ErrorCorrectionLevel::H())->getMatrix();
        $modules = $matrix->getWidth();
        $totalModules = $modules + ($margin * 2);
        $scale = max(1, intdiv($size, $totalModules));
        $dimension = $totalModules * $scale;

        $image = imagecreatetruecolor($dimension, $dimension);

        if ($image === false) {
            throw new RuntimeException('Gagal membuat kanvas QR.');
        }

        $white = imagecolorallocate($image, 255, 255, 255);
        $dark = imagecolorallocate($image, 18, 42, 82);

        imagefilledrectangle($image, 0, 0, $dimension - 1, $dimension - 1, $white);

        for ($y = 0; $y < $modules; $y++) {
            for ($x = 0; $x < $modules; $x++) {
                if ($matrix->get($x, $y) !== 1) {
                    continue;
                }

                $left = ($x + $margin) * $scale;
                $top = ($y + $margin) * $scale;

                imagefilledrectangle(
                    $image,
                    $left,
                    $top,
                    $left + $scale - 1,
                    $top + $scale - 1,
                    $dark
                );
            }
        }

        ob_start();
        imagepng($image, null, 9);
        $png = (string) ob_get_clean();
        imagedestroy($image);

        if ($png === '' || ! str_starts_with($png, "\x89PNG")) {
            throw new RuntimeException('Gagal menghasilkan berkas PNG QR.');
        }

        return $png;
    }
}
