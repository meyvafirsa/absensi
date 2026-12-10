<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Consent;
use App\Models\OfficeUnit;
use App\Models\Participant;
use App\Models\StatementVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminParticipantVersionStatusTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private OfficeUnit $unit;

    private StatementVersion $oldVersion;

    private StatementVersion $activeVersion;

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

        $this->oldVersion = StatementVersion::create([
            'version_number' => 1,
            'title' => 'Surat Lama',
            'body' => 'Isi surat lama.',
            'is_active' => false,
            'published_at' => now()->subMonth(),
        ]);

        $this->activeVersion = StatementVersion::create([
            'version_number' => 2,
            'title' => 'Surat Aktif',
            'body' => 'Isi surat aktif.',
            'is_active' => true,
            'published_at' => now(),
        ]);
    }

    private function participant(string $personalNumber, string $name): Participant
    {
        return Participant::create([
            'personal_number' => $personalNumber,
            'name' => $name,
            'office_unit_id' => $this->unit->id,
            'uker_code' => $this->unit->uker_code,
            'branch_office' => $this->unit->branch_office,
        ]);
    }

    private function consent(Participant $participant, StatementVersion $version, string $reference): Consent
    {
        return Consent::create([
            'participant_id' => $participant->id,
            'statement_version_id' => $version->id,
            'reference_number' => $reference,
            'approved_at' => now(),
        ]);
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin, 'admin');
    }

    private function csv(string $content): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        return array_map(
            fn (string $line) => str_getcsv($line),
            preg_split('/\r\n|\n|\r/', trim($content))
        );
    }

    public function test_list_distinguishes_active_and_old_version_consents(): void
    {
        $oldOnly = $this->participant('10001', 'Peserta Lama');
        $this->consent($oldOnly, $this->oldVersion, 'SP/2026/OLD-1');

        $active = $this->participant('10002', 'Peserta Aktif');
        $this->consent($active, $this->activeVersion, 'SP/2026/ACTIVE-1');

        $this->participant('10003', 'Peserta Baru');

        $this->asAdmin()->get('/admin/peserta')
            ->assertOk()
            ->assertSee('Perlu setuju ulang')
            ->assertSee('Setuju')
            ->assertSee('Belum')
            ->assertSee('Status mengacu pada Lembar Komitmen yang berlaku.');

        $this->asAdmin()->get('/admin/peserta?status=approved')
            ->assertOk()
            ->assertSee('Peserta Aktif')
            ->assertDontSee('Peserta Lama')
            ->assertDontSee('Peserta Baru');

        $this->asAdmin()->get('/admin/peserta?status=pending')
            ->assertOk()
            ->assertSee('Peserta Lama')
            ->assertSee('Peserta Baru')
            ->assertDontSee('Peserta Aktif');

        $this->asAdmin()->get('/admin/peserta?status=outdated')
            ->assertOk()
            ->assertSee('Peserta Lama')
            ->assertDontSee('Peserta Aktif')
            ->assertDontSee('Peserta Baru');
    }

    public function test_export_reports_old_version_status_and_respects_outdated_filter(): void
    {
        $oldOnly = $this->participant('10001', 'Peserta Lama');
        $this->consent($oldOnly, $this->oldVersion, 'SP/2026/OLD-1');

        $active = $this->participant('10002', 'Peserta Aktif');
        $this->consent($active, $this->activeVersion, 'SP/2026/ACTIVE-1');

        $this->participant('10003', 'Peserta Baru');

        $rows = $this->csv(
            $this->asAdmin()->get('/admin/peserta/ekspor')->streamedContent()
        );

        $this->assertCount(4, $rows);
        $this->assertSame('Perlu menyetujui ulang', $rows[1][8]);
        $this->assertSame('Sudah menyetujui', $rows[2][8]);
        $this->assertSame('Belum menyetujui', $rows[3][8]);

        $outdated = $this->csv(
            $this->asAdmin()->get('/admin/peserta/ekspor?status=outdated')->streamedContent()
        );

        $this->assertCount(2, $outdated);
        $this->assertSame('Peserta Lama', $outdated[1][2]);
    }

    public function test_detail_page_warns_when_only_old_version_was_accepted(): void
    {
        $oldOnly = $this->participant('10001', 'Peserta Lama');
        $this->consent($oldOnly, $this->oldVersion, 'SP/2026/OLD-1');

        $this->asAdmin()->get('/admin/peserta/'.$oldOnly->id)
            ->assertOk()
            ->assertSee('belum menyetujui Lembar Komitmen yang berlaku')
            ->assertSee('perlu menyetujui ulang');

        $active = $this->participant('10002', 'Peserta Aktif');
        $this->consent($active, $this->activeVersion, 'SP/2026/ACTIVE-1');

        $this->asAdmin()->get('/admin/peserta/'.$active->id)
            ->assertOk()
            ->assertDontSee('belum menyetujui Lembar Komitmen yang berlaku')
            ->assertSee('Sesuai Lembar Komitmen berlaku');
    }

    public function test_dashboard_uses_active_version_labels_and_counts(): void
    {
        $oldOnly = $this->participant('10001', 'Peserta Lama');
        $this->consent($oldOnly, $this->oldVersion, 'SP/2026/OLD-1');

        $active = $this->participant('10002', 'Peserta Aktif');
        $this->consent($active, $this->activeVersion, 'SP/2026/ACTIVE-1');

        $this->participant('10003', 'Peserta Baru');

        $response = $this->asAdmin()->get('/admin')->assertOk();

        $this->assertSame(1, $response->viewData('activeApproved'));
        $this->assertSame(1, $response->viewData('oldVersionOnly'));

        $response->assertSee('Sudah menyetujui Lembar Komitmen')
            ->assertSee('Belum menyetujui Lembar Komitmen')
            ->assertSee('1 peserta perlu menyetujui ulang setelah Lembar Komitmen diperbarui.');
    }

    public function test_without_active_version_approved_filter_returns_nothing(): void
    {
        $this->activeVersion->update(['is_active' => false]);

        $participant = $this->participant('10001', 'Peserta Lama');
        $this->consent($participant, $this->oldVersion, 'SP/2026/OLD-1');

        $this->asAdmin()->get('/admin/peserta')
            ->assertOk()
            ->assertSee('Peserta Lama')
            ->assertSee('Setuju');

        $this->asAdmin()->get('/admin/peserta?status=approved')
            ->assertOk()
            ->assertDontSee('Peserta Lama');

        $this->asAdmin()->get('/admin/peserta?status=outdated')
            ->assertOk()
            ->assertDontSee('Peserta Lama');
    }
}
