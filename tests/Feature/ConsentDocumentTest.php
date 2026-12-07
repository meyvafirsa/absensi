<?php

namespace Tests\Feature;

use App\Models\Consent;
use App\Models\OfficeUnit;
use App\Models\Participant;
use App\Models\StatementVersion;
use App\Services\ConsentDocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ConsentDocumentTest extends TestCase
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
            'email' => 'budi@example.com',
            'phone' => '081234567890',
        ]);
    }

    private function createVersion(): StatementVersion
    {
        return StatementVersion::create([
            'version_number' => 1,
            'title' => 'Surat Pernyataan Uji',
            'body' => "Paragraf pertama surat pernyataan.\n\nParagraf kedua surat pernyataan.",
            'is_active' => true,
            'published_at' => now(),
        ]);
    }

    private function approve(Participant $participant): Consent
    {
        $this->createVersion();

        $this->withSession(['participant_id' => $participant->id])
            ->post('/surat/setujui', $this->consentPayload())
            ->assertRedirect(route('participant.complete'));

        return Consent::query()->sole();
    }

    public function test_consent_submission_stores_pdf_in_private_storage(): void
    {
        $consent = $this->approve($this->createParticipant());

        $this->assertNotNull($consent->document_path);
        $this->assertNotNull($consent->document_sha256);
        $this->assertStringStartsWith('consents/', $consent->document_path);
        $this->assertStringEndsWith('.pdf', $consent->document_path);

        $disk = Storage::disk('local');

        $this->assertTrue($disk->exists($consent->document_path));
        $this->assertSame('private', $disk->getVisibility($consent->document_path));

        $contents = $disk->get($consent->document_path);

        $this->assertStringStartsWith('%PDF', $contents);
        $this->assertSame(hash('sha256', $contents), $consent->document_sha256);
        $this->assertGreaterThan(1000, strlen($contents));
    }

    public function test_owner_can_download_pdf(): void
    {
        $participant = $this->createParticipant();
        $consent = $this->approve($participant);

        $response = $this->withSession(['participant_id' => $participant->id])
            ->get(route('participant.document', $consent))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('x-content-type-options', 'nosniff');

        $cacheControl = (string) $response->headers->get('cache-control');

        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);
    }

    public function test_download_flag_forces_attachment(): void
    {
        $participant = $this->createParticipant();
        $consent = $this->approve($participant);

        $response = $this->withSession(['participant_id' => $participant->id])
            ->get(route('participant.document', ['consent' => $consent, 'download' => 1]));

        $response->assertOk();
        $this->assertStringContainsString('attachment;', $response->headers->get('content-disposition'));
    }

    public function test_participant_cannot_download_another_participants_pdf(): void
    {
        $owner = $this->createParticipant();
        $consent = $this->approve($owner);

        $other = Participant::create([
            'personal_number' => '87654321',
            'name' => 'Peserta Lain',
            'office_unit_id' => $owner->office_unit_id,
            'uker_code' => $owner->uker_code,
            'branch_office' => $owner->branch_office,
        ]);

        $this->withSession(['participant_id' => $other->id])
            ->get(route('participant.document', $consent))
            ->assertForbidden();
    }

    public function test_download_requires_a_participant_session(): void
    {
        $consent = $this->approve($this->createParticipant());

        $this->flushSession();

        $this->get(route('participant.document', $consent))
            ->assertRedirect(route('participant.register'));
    }

    public function test_tampered_document_is_rejected(): void
    {
        $participant = $this->createParticipant();
        $consent = $this->approve($participant);

        Storage::disk('local')->put($consent->document_path, '%PDF-1.4 dipalsukan');

        $this->withSession(['participant_id' => $participant->id])
            ->get(route('participant.document', $consent))
            ->assertStatus(409);
    }

    public function test_repeated_submission_does_not_regenerate_the_document(): void
    {
        $participant = $this->createParticipant();
        $consent = $this->approve($participant);

        $originalPath = $consent->document_path;
        $originalHash = $consent->document_sha256;

        $this->withSession(['participant_id' => $participant->id])
            ->post('/surat/setujui', $this->consentPayload())
            ->assertRedirect(route('participant.complete'))
            ->assertSessionHas('info');

        $consent->refresh();

        $this->assertSame(1, Consent::count());
        $this->assertSame($originalPath, $consent->document_path);
        $this->assertSame($originalHash, $consent->document_sha256);
    }

    public function test_consent_is_rolled_back_when_pdf_generation_fails(): void
    {
        $this->instance(ConsentDocumentService::class, new class extends ConsentDocumentService
        {
            public function generate(Consent $consent): Consent
            {
                throw new RuntimeException('PDF gagal dibuat.');
            }
        });

        $participant = $this->createParticipant();
        $this->createVersion();

        $this->withSession(['participant_id' => $participant->id])
            ->post('/surat/setujui', $this->consentPayload())
            ->assertRedirect(route('participant.statement'))
            ->assertSessionHas('error');

        $this->assertSame(0, Consent::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_command_rebuilds_missing_documents(): void
    {
        $consent = $this->approve($this->createParticipant());

        Storage::disk('local')->delete($consent->document_path);
        $consent->forceFill(['document_path' => null, 'document_sha256' => null])->save();

        $this->artisan('consents:generate-documents')->assertSuccessful();

        $consent->refresh();

        $this->assertNotNull($consent->document_path);
        $this->assertTrue(Storage::disk('local')->exists($consent->document_path));
    }
}
