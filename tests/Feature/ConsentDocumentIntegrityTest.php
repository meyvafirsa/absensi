<?php

namespace Tests\Feature;

use App\Models\Consent;
use App\Models\OfficeUnit;
use App\Models\Participant;
use App\Models\StatementVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class ConsentDocumentIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private OfficeUnit $unit;

    private StatementVersion $version;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->unit = OfficeUnit::create([
            'uker_code' => 'UK001',
            'branch_office' => 'Kantor Pusat',
        ]);

        $this->version = StatementVersion::create([
            'version_number' => 1,
            'title' => 'Surat Pernyataan Uji',
            'body' => 'Isi surat pernyataan untuk pengujian integritas dokumen.',
            'is_active' => true,
            'published_at' => now(),
        ]);
    }

    private function consent(int $number = 1, string $contents = '%PDF-1.4 dokumen uji'): Consent
    {
        $participant = Participant::create([
            'personal_number' => 'PN'.str_pad((string) $number, 5, '0', STR_PAD_LEFT),
            'name' => 'Peserta '.$number,
            'office_unit_id' => $this->unit->id,
            'uker_code' => $this->unit->uker_code,
            'branch_office' => $this->unit->branch_office,
            'email' => 'peserta'.$number.'@example.com',
        ]);

        $reference = 'SP/2026/ARSIP'.str_pad((string) $number, 10, '0', STR_PAD_LEFT);
        $path = 'consents/2026/'.str_replace('/', '-', $reference).'.pdf';

        Storage::disk('local')->put($path, $contents);

        return Consent::create([
            'participant_id' => $participant->id,
            'statement_version_id' => $this->version->id,
            'reference_number' => $reference,
            'approved_at' => now()->subMinutes($number),
            'document_path' => $path,
            'document_sha256' => hash('sha256', $contents),
        ]);
    }

    public function test_verify_reports_valid_documents(): void
    {
        $this->consent();

        $this->artisan('consents:verify-documents')
            ->expectsOutputToContain('1 valid')
            ->assertSuccessful();
    }

    public function test_verify_json_output_can_be_consumed_by_monitoring(): void
    {
        $this->consent();

        $exitCode = Artisan::call('consents:verify-documents', ['--json' => true]);
        $payload = json_decode(Artisan::output(), true);

        $this->assertSame(0, $exitCode);
        $this->assertSame(1, $payload['total']);
        $this->assertSame(1, $payload['valid']);
        $this->assertSame([], $payload['issues']);
    }

    public function test_verify_fails_when_the_file_is_missing(): void
    {
        $consent = $this->consent();
        Storage::disk('local')->delete($consent->document_path);

        $this->artisan('consents:verify-documents')
            ->expectsOutputToContain('tidak ditemukan')
            ->assertExitCode(1);
    }

    public function test_verify_fails_when_the_hash_does_not_match(): void
    {
        $consent = $this->consent();
        Storage::disk('local')->put($consent->document_path, '%PDF-1.4 isi yang diubah');

        $this->artisan('consents:verify-documents')
            ->expectsOutputToContain('Hash SHA-256')
            ->assertExitCode(1);
    }

    public function test_verify_fails_when_document_metadata_is_incomplete(): void
    {
        $consent = $this->consent();
        $consent->forceFill(['document_path' => null, 'document_sha256' => null])->save();

        $this->artisan('consents:verify-documents')
            ->expectsOutputToContain('Metadata')
            ->assertExitCode(1);
    }

    public function test_verify_rejects_a_path_outside_the_consent_directory(): void
    {
        $consent = $this->consent();
        $consent->forceFill(['document_path' => 'consents/../../.env'])->save();

        $this->artisan('consents:verify-documents')
            ->expectsOutputToContain('Metadata')
            ->assertExitCode(1);
    }

    public function test_verify_can_be_limited_to_one_participant(): void
    {
        $this->consent(1);
        $second = $this->consent(2);

        $this->artisan('consents:verify-documents', ['--participant' => $second->participant->personal_number])
            ->expectsOutputToContain('1 valid')
            ->assertSuccessful();
    }

    public function test_archive_contains_documents_manifest_and_readme(): void
    {
        $first = $this->consent(1);
        $second = $this->consent(2);

        $this->artisan('consents:archive')
            ->expectsOutputToContain('Arsip dibuat')
            ->assertSuccessful();

        $files = Storage::disk('local')->files('backups');
        $this->assertCount(1, $files);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open(Storage::disk('local')->path($files[0])) === true);
        $this->assertSame(4, $zip->numFiles);
        $this->assertNotFalse($zip->locateName('manifest.csv'));
        $this->assertNotFalse($zip->locateName('README.txt'));
        $this->assertNotFalse($zip->locateName('dokumen/SP-2026-ARSIP0000000001.pdf'));

        $manifest = (string) $zip->getFromName('manifest.csv');
        $this->assertStringContainsString($first->participant->personal_number, $manifest);
        $this->assertStringContainsString($second->participant->name, $manifest);
        $this->assertStringContainsString($first->document_sha256, $manifest);

        $zip->close();

        $this->assertSame(hash('sha256', '%PDF-1.4 dokumen uji'), hash_file(
            'sha256',
            Storage::disk('local')->path($first->document_path)
        ));
    }

    public function test_archive_refuses_to_run_when_a_document_is_missing(): void
    {
        $consent = $this->consent();
        Storage::disk('local')->delete($consent->document_path);

        $this->artisan('consents:archive')
            ->expectsOutputToContain('Arsip dibatalkan')
            ->assertExitCode(1);

        $this->assertSame([], Storage::disk('local')->files('backups'));
    }

    public function test_archive_reports_when_there_is_nothing_to_archive(): void
    {
        $this->artisan('consents:archive')
            ->expectsOutputToContain('Tidak ada persetujuan')
            ->assertExitCode(1);
    }

    public function test_archive_can_be_limited_to_one_participant(): void
    {
        $this->consent(1);
        $second = $this->consent(2);

        $this->artisan('consents:archive', ['--participant' => $second->participant->personal_number])
            ->assertSuccessful();

        $files = Storage::disk('local')->files('backups');
        $zip = new ZipArchive;
        $zip->open(Storage::disk('local')->path($files[0]));

        $this->assertSame(3, $zip->numFiles);
        $this->assertNotFalse($zip->locateName('dokumen/SP-2026-ARSIP0000000002.pdf'));
        $this->assertFalse($zip->locateName('dokumen/SP-2026-ARSIP0000000001.pdf'));

        $zip->close();
    }
}
