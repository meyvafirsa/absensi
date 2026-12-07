<?php

namespace Tests\Feature;

use App\Services\QrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_qr_page_shows_registration_target(): void
    {
        $this->get('/qr')
            ->assertOk()
            ->assertSee('QR Mengisi Formulir Komitemen')
            ->assertSee(route('participant.register'), false)
            ->assertSee(route('qr.svg'), false)
            ->assertSee(route('qr.png'), false);
    }

    public function test_qr_page_uses_configured_target_when_opened_from_localhost(): void
    {
        config(['qr.target_url' => 'http://192.168.1.20:8000/daftar']);

        $this->get('/qr')
            ->assertOk()
            ->assertSee('http://192.168.1.20:8000/daftar', false);
    }

    public function test_svg_endpoint_returns_svg_image(): void
    {
        $response = $this->get('/qr/svg');

        $response->assertOk()
            ->assertHeader('content-type', 'image/svg+xml');

        $this->assertStringContainsString('<svg', $response->getContent());
    }

    public function test_png_endpoint_returns_png_image(): void
    {
        $response = $this->get('/qr/png');

        $response->assertOk()
            ->assertHeader('content-type', 'image/png');

        $this->assertStringStartsWith("\x89PNG", $response->getContent());
    }

    public function test_download_flag_sets_attachment_disposition(): void
    {
        $svg = $this->get('/qr/svg?download=1')->assertOk();
        $png = $this->get('/qr/png?download=1')->assertOk();

        $this->assertStringContainsString('attachment;', (string) $svg->headers->get('content-disposition'));
        $this->assertStringContainsString('attachment;', (string) $png->headers->get('content-disposition'));
    }

    public function test_qr_content_depends_on_the_encoded_url(): void
    {
        $service = app(QrCodeService::class);

        $this->assertNotSame(
            $service->svg(route('participant.register')),
            $service->svg(route('participant.register').'?sumber=poster')
        );

        $this->assertNotSame(
            $service->png(route('participant.register')),
            $service->png(route('participant.register').'?sumber=poster')
        );
    }
}
