<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Consent;
use App\Models\OfficeUnit;
use App\Models\Participant;
use App\Models\StatementVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');

        $this->admin = Admin::create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'password' => 'rahasia-sekali',
            'is_active' => true,
        ]);
    }

    private function unit(string $code = 'UK001', string $branch = 'Kantor Pusat'): OfficeUnit
    {
        return OfficeUnit::create([
            'uker_code' => $code,
            'branch_office' => $branch,
        ]);
    }

    private function participant(OfficeUnit $unit, array $attributes = []): Participant
    {
        $personalNumber = $attributes['personal_number'] ?? '10001';

        return Participant::create(array_merge([
            'personal_number' => '10001',
            'name' => 'Budi Santoso',
            'office_unit_id' => $unit->id,
            'uker_code' => $unit->uker_code,
            'branch_office' => $unit->branch_office,
            'email' => $personalNumber.'@example.com',
            'phone' => '081200000001',
        ], $attributes));
    }

    private function version(): StatementVersion
    {
        return StatementVersion::create([
            'version_number' => 1,
            'title' => 'Surat Pernyataan Uji',
            'body' => 'Isi surat pernyataan untuk pengujian panel admin.',
            'is_active' => true,
            'published_at' => now(),
        ]);
    }

    private function approve(Participant $participant): Consent
    {
        if (! StatementVersion::query()->exists()) {
            $this->version();
        }

        $this->withSession(['participant_id' => $participant->id])
            ->post('/surat/setujui', $this->consentPayload())
            ->assertRedirect(route('participant.complete'));

        return Consent::query()->where('participant_id', $participant->id)->sole();
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin, 'admin');
    }

    public function test_dashboard_shows_registration_and_consent_totals(): void
    {
        $unit = $this->unit();
        $this->participant($unit, ['personal_number' => '10001', 'name' => 'Budi']);
        $this->participant($unit, ['personal_number' => '10002', 'name' => 'Siti']);
        $this->participant($unit, ['personal_number' => '10003', 'name' => 'Agus']);

        $this->approve(Participant::query()->where('personal_number', '10001')->sole());

        $response = $this->asAdmin()->get('/admin')->assertOk();

        $this->assertSame(3, $response->viewData('totalParticipants'));
        $this->assertSame(1, $response->viewData('approvedParticipants'));
        $this->assertSame(2, $response->viewData('pendingParticipants'));
        $this->assertSame(1, $response->viewData('todayApprovals'));
        $response->assertSee('Total peserta terdaftar');
        $response->assertSee('Progres persetujuan');
    }

    public function test_dashboard_handles_empty_state(): void
    {
        $this->asAdmin()->get('/admin')
            ->assertOk()
            ->assertSee('Belum ada persetujuan');
    }

    public function test_dashboard_tracks_active_version_progress(): void
    {
        $unit = $this->unit();
        $participant = $this->participant($unit);

        $oldVersion = StatementVersion::create([
            'version_number' => 1,
            'title' => 'Surat Lama',
            'body' => 'Isi surat lama.',
            'is_active' => false,
            'published_at' => now()->subMonth(),
        ]);

        $newVersion = StatementVersion::create([
            'version_number' => 2,
            'title' => 'Surat Baru',
            'body' => 'Isi surat baru.',
            'is_active' => true,
            'published_at' => now(),
        ]);

        Consent::create([
            'participant_id' => $participant->id,
            'statement_version_id' => $oldVersion->id,
            'reference_number' => 'SP/2026/OLD-VERSION',
            'approved_at' => now()->subMonth(),
        ]);

        $response = $this->asAdmin()->get('/admin')->assertOk();

        $this->assertSame(1, $response->viewData('approvedParticipants'));
        $this->assertSame(0, $response->viewData('activeApproved'));
        $this->assertSame(1, $response->viewData('oldVersionOnly'));
        $response->assertSee('peserta perlu menyetujui ulang setelah Lembar Komitmen diperbarui.');
        $response->assertSee('Lembar Komitmen berlaku');
    }

    public function test_participant_list_shows_all_participants(): void
    {
        $unit = $this->unit();
        $this->participant($unit, ['personal_number' => '10001', 'name' => 'Budi Santoso']);
        $this->participant($unit, ['personal_number' => '10002', 'name' => 'Siti Aminah']);

        $this->asAdmin()->get('/admin/peserta')
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Siti Aminah')
            ->assertSee('10001')
            ->assertSee('10002');
    }

    public function test_participant_list_can_be_searched(): void
    {
        $unit = $this->unit();
        $this->participant($unit, ['personal_number' => '10001', 'name' => 'Budi Santoso']);
        $this->participant($unit, ['personal_number' => '10002', 'name' => 'Siti Aminah']);

        $this->asAdmin()->get('/admin/peserta?q=Budi')
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Aminah');

        $this->asAdmin()->get('/admin/peserta?q=10002')
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Santoso');
    }

    public function test_participant_list_can_be_filtered_by_status(): void
    {
        $unit = $this->unit();
        $this->participant($unit, ['personal_number' => '10001', 'name' => 'Budi Santoso']);
        $approved = $this->participant($unit, ['personal_number' => '10002', 'name' => 'Siti Aminah']);

        $this->approve($approved);

        $this->asAdmin()->get('/admin/peserta?status=pending')
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Aminah');

        $this->asAdmin()->get('/admin/peserta?status=approved')
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Santoso');
    }

    public function test_participant_list_can_be_filtered_by_unit_kerja(): void
    {
        $first = $this->unit('UK001', 'Kantor Pusat');
        $second = $this->unit('UK002', 'Kantor Cabang');

        $this->participant($first, ['personal_number' => '10001', 'name' => 'Budi Santoso']);
        $this->participant($second, ['personal_number' => '10002', 'name' => 'Siti Aminah']);

        $this->asAdmin()->get('/admin/peserta?unit=UK002')
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Santoso');
    }

    public function test_participant_detail_page_lists_consents(): void
    {
        $unit = $this->unit();
        $participant = $this->participant($unit);
        $consent = $this->approve($participant);

        $this->asAdmin()->get('/admin/peserta/'.$participant->id)
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee($consent->reference_number)
            ->assertSee('Unduh PDF');
    }

    public function test_consent_detail_page_shows_audit_information(): void
    {
        $unit = $this->unit();
        $consent = $this->approve($this->participant($unit));

        $this->asAdmin()->get('/admin/persetujuan/'.$consent->id)
            ->assertOk()
            ->assertSee($consent->reference_number)
            ->assertSee('Jejak audit')
            ->assertSee('Terverifikasi');
    }

    public function test_admin_can_download_consent_pdf(): void
    {
        $unit = $this->unit();
        $consent = $this->approve($this->participant($unit));

        $response = $this->asAdmin()
            ->get('/admin/persetujuan/'.$consent->id.'/dokumen')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', $response->streamedContent());
        $this->assertStringContainsString(
            'attachment;',
            (string) $response->headers->get('content-disposition')
        );
    }

    public function test_admin_document_download_rejects_tampered_file(): void
    {
        $unit = $this->unit();
        $consent = $this->approve($this->participant($unit));

        Storage::disk('local')->put($consent->document_path, '%PDF-1.4 palsu');

        $this->asAdmin()
            ->get('/admin/persetujuan/'.$consent->id.'/dokumen')
            ->assertStatus(409);
    }

    public function test_admin_routes_are_not_indexed(): void
    {
        $this->asAdmin()->get('/admin')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }
}
