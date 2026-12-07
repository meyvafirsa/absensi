<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Data URL tanda tangan uji yang benar-benar berisi coretan.
     */
    protected function signatureDataUrl(): string
    {
        $image = imagecreatetruecolor(240, 90);

        imagesavealpha($image, true);
        imagealphablending($image, false);

        $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);
        imagefill($image, 0, 0, $transparent);

        imagealphablending($image, true);
        imagesetthickness($image, 5);

        $ink = imagecolorallocate($image, 18, 42, 82);
        imageline($image, 25, 65, 75, 25, $ink);
        imageline($image, 75, 25, 125, 60, $ink);
        imageline($image, 125, 60, 210, 30, $ink);

        ob_start();
        imagepng($image);
        $binary = (string) ob_get_clean();
        imagedestroy($image);

        return 'data:image/png;base64,'.base64_encode($binary);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function consentPayload(array $overrides = []): array
    {
        return array_merge([
            'agree' => '1',
            'signature' => $this->signatureDataUrl(),
        ], $overrides);
    }
}
