<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Consent;
use App\Models\OfficeUnit;
use App\Models\Participant;
use App\Models\StatementVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminExportTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private OfficeUnit $unit;

    private StatementVersion $version;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->admin = Admin::create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'password' => 'rahasia-sekali',
            'is_active' => true,
        ]);

        $this->unit = OfficeUnit::create([
            'uker_code' => 'UK001',
            'branch_office' => 'Kantor Pusat',
        ]);

        $this->version = StatementVersion::create([
            'version_number' => 1,
            'title' => 'Surat Pernyataan Uji',
            'body' => 'Isi surat pernyataan untuk pengujian ekspor data.',
            'is_active' => true,
            'published_at' => now(),
        ]);
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin, 'admin');
    }

    private function participant(array $attributes = []): Participant
    {
        $personalNumber = $attributes['personal_number'] ?? '10001';

        return Participant::create(array_merge([
            'personal_number' => '10001',
            'name' => 'Budi Santoso',
            'position' => 'Supervisor',
            'office_unit_id' => $this->unit->id,
            'uker_code' => $this->unit->uker_code,
            'branch_office' => $this->unit->branch_office,
            'email' => $personalNumber.'@example.com',
            'phone' => '081200000001',
        ], $attributes));
    }

    private function approve(Participant $participant, array $attributes = []): Consent
    {
        return Consent::create(array_merge([
            'participant_id' => $participant->id,
            'statement_version_id' => $this->version->id,
            'reference_number' => 'SP/2026/'.strtoupper(substr(md5((string) $participant->id), 0, 12)),
            'approved_at' => now(),
        ], $attributes));
    }

    private function csv(string $content): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        return array_map(
            fn (string $line) => str_getcsv($line),
            preg_split('/\r\n|\n|\r/', trim($content))
        );
    }

    public function test_guest_cannot_export_data(): void
    {
        $this->get('/admin/peserta/ekspor')->assertRedirect(route('admin.login'));
        $this->get('/admin/persetujuan/ekspor')->assertRedirect(route('admin.login'));
    }

    public function test_participant_export_contains_all_fields_and_status(): void
    {
        $approved = $this->participant([
            'personal_number' => '10001',
            'name' => 'Budi Santoso',
        ]);
        $this->approve($approved);

        $this->participant([
            'personal_number' => '10002',
            'name' => 'Siti Aminah',
            'email' => null,
            'phone' => null,
        ]);

        $response = $this->asAdmin()->get('/admin/peserta/ekspor')->assertOk();

        $this->assertStringContainsString('attachment; filename=peserta-', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('text/csv', $response->headers->get('Content-Type'));

        $rows = $this->csv($response->streamedContent());

        $this->assertSame([
            'No', 'Personal Number', 'Nama Peserta', 'Jabatan', 'Unit Kerja', 'Branch Office',
            'Email', 'Nomor HP', 'Status Persetujuan', 'Waktu Persetujuan',
            'Nomor Referensi', 'Terdaftar Pada',
        ], $rows[0]);

        $this->assertCount(3, $rows);

        $this->assertSame('10001', $rows[1][1]);
        $this->assertSame('Budi Santoso', $rows[1][2]);
        $this->assertSame('Supervisor', $rows[1][3]);
        $this->assertSame('UK001', $rows[1][4]);
        $this->assertSame('Kantor Pusat', $rows[1][5]);
        $this->assertSame('Sudah menyetujui', $rows[1][8]);

        $this->assertSame('10002', $rows[2][1]);
        $this->assertSame('Belum menyetujui', $rows[2][8]);
        $this->assertSame('', $rows[2][9]);
    }

    public function test_participant_export_respects_filters(): void
    {
        $this->approve($this->participant(['personal_number' => '10001', 'name' => 'Budi']));
        $this->participant(['personal_number' => '10002', 'name' => 'Siti']);

        $pending = $this->csv(
            $this->asAdmin()->get('/admin/peserta/ekspor?status=pending')->streamedContent()
        );

        $this->assertCount(2, $pending);
        $this->assertSame('Siti', $pending[1][2]);

        $search = $this->csv(
            $this->asAdmin()->get('/admin/peserta/ekspor?q=Budi')->streamedContent()
        );

        $this->assertCount(2, $search);
        $this->assertSame('Budi', $search[1][2]);
    }

    public function test_consent_export_only_contains_approved_participants(): void
    {
        $approved = $this->participant(['personal_number' => '10001', 'name' => 'Budi']);
        $consent = $this->approve($approved);

        $this->participant(['personal_number' => '10002', 'name' => 'Siti']);

        $response = $this->asAdmin()->get('/admin/persetujuan/ekspor')->assertOk();

        $rows = $this->csv($response->streamedContent());

        $this->assertSame([
            'No', 'Personal Number', 'Nama Peserta', 'Jabatan', 'Unit Kerja', 'Branch Office',
            'Email', 'Nomor HP', 'Nomor Referensi', 'Judul Lembar Komitmen',
            'Waktu Persetujuan',
        ], $rows[0]);

        $this->assertCount(2, $rows);
        $this->assertSame('10001', $rows[1][1]);
        $this->assertSame($consent->reference_number, $rows[1][8]);
        $this->assertSame('Surat Pernyataan Uji', $rows[1][9]);
    }

    public function test_export_neutralises_formula_injection(): void
    {
        $this->participant([
            'personal_number' => '10001',
            'name' => '=HYPERLINK("https://jahat.example","klik")',
        ]);

        $this->participant([
            'personal_number' => '10002',
            'name' => '  =2+2',
        ]);

        $content = $this->asAdmin()->get('/admin/peserta/ekspor')->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $content);
        $this->assertStringNotContainsString("\n=HYPERLINK", $content);
        $this->assertStringContainsString("'  =2+2", $content);
    }

    public function test_export_streams_against_selected_unit_kerja(): void
    {
        $this->participant(['personal_number' => '10001', 'name' => 'Budi']);

        Participant::create([
            'personal_number' => '10002',
            'name' => 'Siti',
            'position' => 'Supervisor',
            'uker_code' => 'KC Bandung',
            'branch_office' => 'Bandung',
        ]);

        $rows = $this->csv(
            $this->asAdmin()
                ->get('/admin/peserta/ekspor?unit=KC+Bandung')
                ->streamedContent()
        );

        $this->assertCount(2, $rows);
        $this->assertSame('Siti', $rows[1][2]);
    }
}
