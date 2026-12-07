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

class SecurityInputTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private OfficeUnit $unit;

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

        $this->unit = OfficeUnit::create([
            'uker_code' => 'UK001',
            'branch_office' => 'Kantor Pusat',
        ]);
    }

    private function version(): StatementVersion
    {
        return StatementVersion::create([
            'version_number' => 1,
            'title' => 'Surat Pernyataan Uji',
            'body' => 'Isi surat pernyataan untuk pengujian keamanan.',
            'is_active' => true,
            'published_at' => now(),
        ]);
    }

    private function participant(array $attributes = []): Participant
    {
        $personalNumber = $attributes['personal_number'] ?? '10001';

        return Participant::create(array_merge([
            'personal_number' => $personalNumber,
            'name' => 'Budi Santoso',
            'office_unit_id' => $this->unit->id,
            'uker_code' => $this->unit->uker_code,
            'branch_office' => $this->unit->branch_office,
            'email' => $personalNumber.'@example.com',
            'phone' => '081200000001',
        ], $attributes));
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin, 'admin');
    }

    public function test_script_payload_in_participant_name_is_escaped_everywhere(): void
    {
        $version = $this->version();
        $payload = '<script>alert(1)</script>';
        $escaped = '&lt;script&gt;alert(1)&lt;/script&gt;';

        $participant = $this->participant(['name' => 'Budi '.$payload]);

        Consent::create([
            'participant_id' => $participant->id,
            'statement_version_id' => $version->id,
            'reference_number' => 'SP/2026/XSSTEST0000000000000000001',
            'approved_at' => now(),
        ]);

        $this->withSession(['participant_id' => $participant->id])
            ->get('/surat')
            ->assertOk()
            ->assertSee($escaped, false)
            ->assertDontSee($payload, false);

        $this->withSession(['participant_id' => $participant->id])
            ->get('/selesai')
            ->assertOk()
            ->assertSee($escaped, false)
            ->assertDontSee($payload, false);

        $this->asAdmin()->get('/admin/peserta?q=Budi')
            ->assertOk()
            ->assertSee($escaped, false)
            ->assertDontSee($payload, false);

        $this->asAdmin()->get('/admin/peserta/'.$participant->id)
            ->assertOk()
            ->assertSee($escaped, false)
            ->assertDontSee($payload, false);
    }

    public function test_sql_injection_payloads_in_admin_filters_are_treated_as_text(): void
    {
        $this->participant(['personal_number' => '10001', 'name' => 'Budi Santoso']);
        $this->participant(['personal_number' => '10002', 'name' => 'Siti Aminah']);

        $this->asAdmin()
            ->get('/admin/peserta?q='.urlencode("' OR 1=1 --"))
            ->assertOk()
            ->assertDontSee('Budi Santoso')
            ->assertDontSee('Siti Aminah');

        $this->asAdmin()
            ->get('/admin/peserta?q='.urlencode("' UNION SELECT * FROM admins --"))
            ->assertOk()
            ->assertDontSee('Budi Santoso')
            ->assertDontSee('Siti Aminah');

        $this->asAdmin()
            ->get('/admin/peserta?unit='.urlencode('1 OR 1=1'))
            ->assertOk();

        $this->asAdmin()
            ->get('/admin/peserta?status='.urlencode("approved' OR '1'='1"))
            ->assertOk();

        $export = $this->asAdmin()
            ->get('/admin/peserta/ekspor?q='.urlencode("' OR 1=1 --"))
            ->assertOk()
            ->streamedContent();

        $this->assertStringNotContainsString('Budi Santoso', $export);
        $this->assertSame(1, substr_count(trim(preg_replace('/^\xEF\xBB\xBF/', '', $export)), "\n") + 1);
    }

    public function test_forms_include_a_csrf_token(): void
    {
        $this->get('/daftar')
            ->assertOk()
            ->assertSee('name="_token"', false);

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('name="_token"', false);

        $participant = $this->participant();
        $this->version();

        $this->withSession(['participant_id' => $participant->id])
            ->get('/surat')
            ->assertOk()
            ->assertSee('name="_token"', false);
    }

    public function test_participant_session_is_regenerated_after_pn_lookup(): void
    {
        $participant = $this->participant(['personal_number' => '12345678']);

        $this->get('/daftar')->assertOk();

        $before = session()->getId();

        $this->post('/daftar', [
            'personal_number' => '12345678',
        ])->assertRedirect(route('participant.statement'));

        $this->assertNotSame($before, session()->getId());
        $this->assertSame($participant->id, session()->get('participant_id'));
    }

    public function test_participant_pages_with_personal_data_are_not_cached_or_indexed(): void
    {
        $version = $this->version();
        $participant = $this->participant();

        $consent = Consent::create([
            'participant_id' => $participant->id,
            'statement_version_id' => $version->id,
            'reference_number' => 'SP/2026/CACHETEST00000000000000001',
            'approved_at' => now(),
        ]);

        $register = $this->get('/daftar')->assertOk();
        $this->assertStringContainsString('no-store', (string) $register->headers->get('Cache-Control'));

        $statement = $this->withSession(['participant_id' => $participant->id])
            ->get('/surat')
            ->assertOk();

        $this->assertStringContainsString('no-store', (string) $statement->headers->get('Cache-Control'));
        $this->assertSame('noindex, nofollow', $statement->headers->get('X-Robots-Tag'));

        $complete = $this->withSession(['participant_id' => $participant->id])
            ->get('/selesai')
            ->assertOk();

        $this->assertStringContainsString('no-store', (string) $complete->headers->get('Cache-Control'));

        $document = $this->withSession(['participant_id' => $participant->id])
            ->get(route('participant.document', $consent))
            ->assertOk();

        $this->assertStringContainsString('no-store', (string) $document->headers->get('Cache-Control'));
        $this->assertSame('nosniff', $document->headers->get('X-Content-Type-Options'));

        $attendanceForm = $this->get('/absensi')->assertOk();
        $this->assertStringContainsString('no-store', (string) $attendanceForm->headers->get('Cache-Control'));
        $this->assertSame('noindex, nofollow', $attendanceForm->headers->get('X-Robots-Tag'));

        $attendanceConfirm = $this->withSession(['attendance_participant_id' => $participant->id])
            ->get('/absensi/konfirmasi')
            ->assertOk();
        $this->assertStringContainsString('no-store', (string) $attendanceConfirm->headers->get('Cache-Control'));
        $this->assertSame('noindex, nofollow', $attendanceConfirm->headers->get('X-Robots-Tag'));
    }

    public function test_public_landing_page_remains_indexable(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_admin_session_cannot_be_used_as_participant_session(): void
    {
        $this->version();
        $participant = $this->participant();

        Consent::create([
            'participant_id' => $participant->id,
            'statement_version_id' => StatementVersion::query()->sole()->id,
            'reference_number' => 'SP/2026/IDORTEST000000000000000001',
            'approved_at' => now(),
        ]);

        $this->asAdmin()
            ->get(route('participant.document', Consent::query()->sole()))
            ->assertRedirect(route('participant.register'));
    }
}
