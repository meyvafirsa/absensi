<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\EventSetting;
use App\Models\OfficeUnit;
use App\Models\StatementVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SystemCheckTest extends TestCase
{
    use RefreshDatabase;

    private function seedReadyData(): void
    {
        OfficeUnit::create([
            'uker_code' => 'UK001',
            'branch_office' => 'Kantor Pusat',
            'is_active' => true,
        ]);

        StatementVersion::create([
            'version_number' => 1,
            'title' => 'Surat Pernyataan Uji',
            'body' => 'Isi surat pernyataan untuk pengujian.',
            'is_active' => true,
            'published_at' => now(),
        ]);

        Admin::create([
            'name' => 'Admin Uji',
            'email' => 'admin@example.test',
            'password' => 'Rahasia12345',
            'is_active' => true,
        ]);

        EventSetting::create([
            'event_name' => 'Acara Uji',
            'organizer' => 'Tim Uji',
            'letter_prefix' => 'SP',
        ]);
    }

    private function runCheck(array $options = []): array
    {
        $exitCode = Artisan::call('system:check', $options + ['--json' => true]);
        $payload = json_decode(Artisan::output(), true);

        $this->assertIsArray($payload, 'Output system:check bukan JSON yang valid.');

        return [$exitCode, $payload];
    }

    private function check(array $payload, string $name): array
    {
        foreach ($payload['checks'] as $check) {
            if ($check['name'] === $name) {
                return $check;
            }
        }

        $this->fail('Pemeriksaan "'.$name.'" tidak ditemukan.');
    }

    public function test_ready_application_passes_the_check(): void
    {
        $this->seedReadyData();

        [$exitCode, $payload] = $this->runCheck();

        $this->assertSame(0, $exitCode);
        $this->assertTrue($payload['ok']);
        $this->assertSame(0, $payload['failures']);
        $this->assertSame('ok', $this->check($payload, 'APP_KEY')['status']);
        $this->assertSame('ok', $this->check($payload, 'Koneksi database')['status']);
        $this->assertSame('ok', $this->check($payload, 'Migrasi')['status']);
        $this->assertSame('ok', $this->check($payload, 'Surat pernyataan aktif')['status']);
        $this->assertSame('ok', $this->check($payload, 'Akun admin aktif')['status']);
        $this->assertSame('ok', $this->check($payload, 'Master Kode Uker')['status']);
        $this->assertSame('ok', $this->check($payload, 'Izin folder')['status']);
    }

    public function test_missing_active_statement_version_is_a_failure(): void
    {
        $this->seedReadyData();
        StatementVersion::query()->update(['is_active' => false, 'published_at' => now()]);

        [$exitCode, $payload] = $this->runCheck();

        $this->assertSame(1, $exitCode);
        $this->assertFalse($payload['ok']);
        $this->assertSame('fail', $this->check($payload, 'Surat pernyataan aktif')['status']);
        $this->assertStringContainsString('Belum ada surat pernyataan aktif', $this->check($payload, 'Surat pernyataan aktif')['detail']);
    }

    public function test_more_than_one_active_statement_version_is_a_failure(): void
    {
        $this->seedReadyData();

        StatementVersion::create([
            'version_number' => 2,
            'title' => 'Versi Kedua',
            'body' => 'Isi versi kedua.',
            'is_active' => true,
            'published_at' => now(),
        ]);

        [$exitCode, $payload] = $this->runCheck();

        $this->assertSame(1, $exitCode);
        $this->assertSame('fail', $this->check($payload, 'Surat pernyataan aktif')['status']);
        $this->assertStringContainsString('Harus tepat satu', $this->check($payload, 'Surat pernyataan aktif')['detail']);
    }

    public function test_missing_active_admin_is_a_failure(): void
    {
        $this->seedReadyData();
        Admin::query()->update(['is_active' => false]);

        [$exitCode, $payload] = $this->runCheck();

        $this->assertSame(1, $exitCode);
        $this->assertSame('fail', $this->check($payload, 'Akun admin aktif')['status']);
        $this->assertStringContainsString('admin:create', $this->check($payload, 'Akun admin aktif')['detail']);
    }

    public function test_missing_office_units_is_only_a_warning(): void
    {
        $this->seedReadyData();
        OfficeUnit::query()->update(['is_active' => false]);

        [$exitCode, $payload] = $this->runCheck();

        $this->assertSame(0, $exitCode);
        $this->assertSame('warn', $this->check($payload, 'Master Kode Uker')['status']);
    }

    public function test_missing_event_identity_is_only_a_warning(): void
    {
        $this->seedReadyData();
        EventSetting::query()->delete();

        [$exitCode, $payload] = $this->runCheck();

        $this->assertSame(0, $exitCode);
        $this->assertSame('warn', $this->check($payload, 'Identitas acara')['status']);
    }

    public function test_production_flag_reports_unsafe_configuration(): void
    {
        $this->seedReadyData();

        [$exitCode, $payload] = $this->runCheck(['--production' => true]);

        $this->assertSame(1, $exitCode);
        $this->assertSame('fail', $this->check($payload, 'APP_ENV')['status']);
        $this->assertSame('fail', $this->check($payload, 'APP_DEBUG')['status']);
        $this->assertSame('fail', $this->check($payload, 'APP_URL')['status']);
        $this->assertSame('fail', $this->check($payload, 'Cookie sesi aman')['status']);
    }

    public function test_text_output_lists_checks_and_summary(): void
    {
        $this->seedReadyData();

        $this->artisan('system:check')
            ->expectsOutputToContain('Surat pernyataan aktif')
            ->expectsOutputToContain('Semua pemeriksaan lolos')
            ->assertSuccessful();
    }

    public function test_failure_returns_non_zero_exit_code(): void
    {
        $this->artisan('system:check')
            ->expectsOutputToContain('masalah harus diperbaiki')
            ->assertExitCode(1);
    }
}
