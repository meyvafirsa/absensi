<?php

namespace Tests\Feature;

use App\Models\Consent;
use App\Models\OfficeUnit;
use App\Models\Participant;
use App\Models\StatementVersion;
use Database\Seeders\StatementVersionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ParticipantConsentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
    }

    private function createParticipant(): Participant
    {
        $unit = OfficeUnit::create([
            'uker_code' => 'UK001',
            'branch_office' => 'Kantor Pusat',
        ]);

        return Participant::create([
            'personal_number' => '12345678',
            'name' => 'Budi Santoso',
            'office_unit_id' => $unit->id,
            'uker_code' => $unit->uker_code,
            'branch_office' => $unit->branch_office,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createVersion(array $overrides = []): StatementVersion
    {
        return StatementVersion::create(array_merge([
            'version_number' => 1,
            'title' => 'Surat Pernyataan Uji',
            'body' => "Paragraf pertama surat pernyataan.\n\nParagraf kedua surat pernyataan.",
            'is_active' => true,
            'published_at' => now(),
        ], $overrides));
    }

    public function test_statement_page_shows_current_statement_and_consent_form(): void
    {
        $version = $this->createVersion();
        $participant = $this->createParticipant();

        $this->withSession(['participant_id' => $participant->id])
            ->get('/surat')
            ->assertOk()
            ->assertSee($version->title)
            ->assertSee('Paragraf pertama surat pernyataan.')
            ->assertSee('Saya telah membaca dan menyetujui seluruh isi Lembar Komitmen ini.')
            ->assertSee('name="agree"', false)
            ->assertSee('name="signature"', false)
            ->assertSee('data-signature-pad', false)
            ->assertSee('Tanda tangan peserta')
            ->assertDontSee('Versi 1');
    }

    public function test_statement_page_shows_notice_when_no_active_version(): void
    {
        $participant = $this->createParticipant();

        $this->withSession(['participant_id' => $participant->id])
            ->get('/surat')
            ->assertOk()
            ->assertSee('Lembar Komitmen belum tersedia')
            ->assertDontSee('name="agree"', false);
    }

    public function test_consent_requires_a_participant_session(): void
    {
        $this->createVersion();

        $this->post('/surat/setujui', $this->consentPayload())
            ->assertRedirect(route('participant.register'));

        $this->assertSame(0, Consent::count());
    }

    public function test_consent_requires_the_checkbox(): void
    {
        $this->createVersion();
        $participant = $this->createParticipant();

        $this->from(route('participant.statement'))
            ->withSession(['participant_id' => $participant->id])
            ->post('/surat/setujui', ['signature' => $this->signatureDataUrl()])
            ->assertRedirect(route('participant.statement'))
            ->assertSessionHasErrors('agree');

        $this->assertSame(0, Consent::count());
    }

    public function test_consent_requires_a_signature(): void
    {
        $this->createVersion();
        $participant = $this->createParticipant();

        $this->from(route('participant.statement'))
            ->withSession(['participant_id' => $participant->id])
            ->post('/surat/setujui', ['agree' => '1'])
            ->assertRedirect(route('participant.statement'))
            ->assertSessionHasErrors('signature');

        $this->assertSame(0, Consent::count());
    }

    public function test_consent_rejects_an_invalid_signature_image(): void
    {
        $this->createVersion();
        $participant = $this->createParticipant();

        $this->from(route('participant.statement'))
            ->withSession(['participant_id' => $participant->id])
            ->post('/surat/setujui', [
                'agree' => '1',
                'signature' => 'data:image/png;base64,AAAA',
            ])
            ->assertRedirect(route('participant.statement'))
            ->assertSessionHasErrors('signature');

        $this->assertSame(0, Consent::count());
    }

    public function test_signature_is_stored_privately_and_hashed(): void
    {
        $this->createVersion();
        $participant = $this->createParticipant();

        $this->withSession(['participant_id' => $participant->id])
            ->post('/surat/setujui', $this->consentPayload())
            ->assertRedirect(route('participant.complete'));

        $consent = Consent::query()->sole();

        $this->assertNotNull($consent->signature_path);
        $this->assertStringStartsWith('signatures/', $consent->signature_path);
        $this->assertStringEndsWith('.png', $consent->signature_path);
        $this->assertNotNull($consent->signature_sha256);

        $disk = Storage::disk('local');

        $this->assertTrue($disk->exists($consent->signature_path));
        $this->assertSame('private', $disk->getVisibility($consent->signature_path));
        $this->assertSame(
            hash('sha256', $disk->get($consent->signature_path)),
            $consent->signature_sha256
        );
    }

    public function test_consent_is_stored_with_audit_fields_and_reference(): void
    {
        $version = $this->createVersion();
        $participant = $this->createParticipant();

        $this->withHeader('User-Agent', 'PHPUnit Consent Test')
            ->withSession(['participant_id' => $participant->id])
            ->post('/surat/setujui', $this->consentPayload())
            ->assertRedirect(route('participant.complete'))
            ->assertSessionHas('success');

        $consent = Consent::query()->sole();

        $this->assertSame($participant->id, $consent->participant_id);
        $this->assertSame($version->id, $consent->statement_version_id);
        $this->assertMatchesRegularExpression('#^SP/\d{4}/[A-Z0-9]{26}$#', $consent->reference_number);
        $this->assertSame('127.0.0.1', $consent->ip_address);
        $this->assertNotNull($consent->approved_at);
        $this->assertSame('PHPUnit Consent Test', $consent->user_agent);
    }

    public function test_consent_submission_is_idempotent(): void
    {
        $this->createVersion();
        $participant = $this->createParticipant();

        $this->withSession(['participant_id' => $participant->id])
            ->post('/surat/setujui', $this->consentPayload())
            ->assertRedirect(route('participant.complete'));

        $this->withSession(['participant_id' => $participant->id])
            ->post('/surat/setujui', $this->consentPayload())
            ->assertRedirect(route('participant.complete'))
            ->assertSessionHas('info');

        $this->assertSame(1, Consent::count());
    }

    public function test_statement_page_shows_approved_state_after_consent(): void
    {
        $version = $this->createVersion();
        $participant = $this->createParticipant();

        Consent::create([
            'participant_id' => $participant->id,
            'statement_version_id' => $version->id,
            'reference_number' => 'SP/2026/TESTREFERENCE000000000001',
            'approved_at' => now(),
        ]);

        $this->withSession(['participant_id' => $participant->id])
            ->get('/surat')
            ->assertOk()
            ->assertSee('Anda sudah menyetujui Lembar Komitmen ini')
            ->assertDontSee('name="agree"', false);
    }

    public function test_participant_can_consent_after_letter_is_updated(): void
    {
        $firstVersion = $this->createVersion();
        $participant = $this->createParticipant();

        Consent::create([
            'participant_id' => $participant->id,
            'statement_version_id' => $firstVersion->id,
            'reference_number' => 'SP/2026/OLDVERSION0000000000001',
            'approved_at' => now()->subDay(),
        ]);

        $firstVersion->update(['is_active' => false]);

        $secondVersion = $this->createVersion([
            'version_number' => 2,
            'title' => 'Surat Pernyataan Terbaru',
            'published_at' => now(),
        ]);

        $this->withSession(['participant_id' => $participant->id])
            ->get('/surat')
            ->assertOk()
            ->assertSee('Surat Pernyataan Terbaru')
            ->assertDontSee('Anda sudah menyetujui Lembar Komitmen ini');

        $this->withSession(['participant_id' => $participant->id])
            ->post('/surat/setujui', $this->consentPayload())
            ->assertRedirect(route('participant.complete'));

        $this->assertSame(2, Consent::count());
        $this->assertDatabaseHas('consents', [
            'participant_id' => $participant->id,
            'statement_version_id' => $secondVersion->id,
        ]);
    }

    public function test_complete_page_requires_an_existing_consent(): void
    {
        $this->createVersion();
        $participant = $this->createParticipant();

        $this->withSession(['participant_id' => $participant->id])
            ->get('/selesai')
            ->assertRedirect(route('participant.statement'));
    }

    public function test_complete_page_shows_identity_without_reference_number(): void
    {
        $version = $this->createVersion();
        $participant = $this->createParticipant();

        $consent = Consent::create([
            'participant_id' => $participant->id,
            'statement_version_id' => $version->id,
            'reference_number' => 'SP/2026/COMPLETEREFERENCE00000001',
            'approved_at' => now(),
        ]);

        $this->withSession(['participant_id' => $participant->id])
            ->get('/selesai')
            ->assertOk()
            ->assertSee('Persetujuan berhasil dicatat')
            ->assertDontSee('Nomor Referensi')
            ->assertDontSee($consent->reference_number)
            ->assertSee($participant->name)
            ->assertSee('Kantor Pusat');
    }

    public function test_statement_seeder_creates_only_one_default_version(): void
    {
        $this->seed(StatementVersionSeeder::class);
        $this->seed(StatementVersionSeeder::class);

        $this->assertSame(1, StatementVersion::count());
        $this->assertTrue(StatementVersion::query()->sole()->is_active);
    }
}
