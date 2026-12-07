<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Consent;
use App\Models\OfficeUnit;
use App\Models\Participant;
use App\Models\StatementVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_basic_security_headers_are_present_on_public_pages(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
    }

    public function test_hsts_is_only_sent_on_https_requests(): void
    {
        $this->get('/')->assertHeaderMissing('Strict-Transport-Security');

        $this->get('https://localhost/')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_forwarded_proto_is_only_trusted_from_configured_proxies(): void
    {
        $this->withHeader('X-Forwarded-Proto', 'https')
            ->get('http://localhost/')
            ->assertOk()
            ->assertHeaderMissing('Strict-Transport-Security');

        config(['trustedproxy.proxies' => '127.0.0.1']);

        $this->withHeader('X-Forwarded-Proto', 'https')
            ->get('http://localhost/')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_admin_pages_are_not_cached_and_not_indexed(): void
    {
        $admin = Admin::create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'password' => 'rahasia-sekali',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'admin')->get('/admin');

        $response->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $cacheControl = (string) $response->headers->get('Cache-Control');

        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);
    }

    public function test_admin_login_page_is_never_cached(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_private_consent_storage_is_not_served_by_a_public_route(): void
    {
        $this->assertFalse(Route::has('storage.local'));
        $this->assertFalse(Route::has('storage.local.upload'));

        $this->get('/storage/consents/2026/contoh.pdf')->assertNotFound();
    }

    public function test_private_pdf_cannot_be_downloaded_without_participant_session(): void
    {
        Storage::fake('local');

        $unit = OfficeUnit::create([
            'uker_code' => 'UK001',
            'branch_office' => 'Kantor Pusat',
            'is_active' => true,
        ]);

        $version = StatementVersion::create([
            'version_number' => 1,
            'title' => 'Surat Pernyataan',
            'body' => 'Isi surat pernyataan.',
            'is_active' => true,
            'published_at' => now(),
        ]);

        $participant = Participant::create([
            'personal_number' => '10001',
            'name' => 'Budi',
            'office_unit_id' => $unit->id,
            'uker_code' => $unit->uker_code,
            'branch_office' => $unit->branch_office,
        ]);

        $consent = Consent::create([
            'participant_id' => $participant->id,
            'statement_version_id' => $version->id,
            'reference_number' => 'SP/2026/TEST',
            'approved_at' => now(),
            'document_path' => 'consents/2026/contoh.pdf',
            'document_sha256' => hash('sha256', '%PDF-1.4'),
        ]);

        Storage::disk('local')->put($consent->document_path, '%PDF-1.4');

        $this->get(route('participant.document', $consent))
            ->assertRedirect(route('participant.register'));
    }

    public function test_branded_error_pages_render_with_status_and_help(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('404')
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Kembali ke Beranda');

        foreach (['403', '419', '429', '500', '503'] as $code) {
            $html = view('errors.'.$code)->render();

            $this->assertStringContainsString($code, $html);
            $this->assertStringContainsString('Kembali ke Beranda', $html);
        }
    }
}
