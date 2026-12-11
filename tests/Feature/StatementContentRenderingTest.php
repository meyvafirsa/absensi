<?php

namespace Tests\Feature;

use App\Models\Consent;
use App\Models\EventSetting;
use App\Models\OfficeUnit;
use App\Models\Participant;
use App\Models\StatementVersion;
use App\Support\CommitmentLetter;
use App\Support\StatementContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StatementContentRenderingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
    }

    private function participant(): Participant
    {
        $unit = OfficeUnit::create([
            'uker_code' => '551',
            'branch_office' => 'KC Batu',
        ]);

        return Participant::create([
            'personal_number' => '5749502',
            'name' => 'Daffa',
            'position' => 'Supervisor',
            'office_unit_id' => $unit->id,
            'uker_code' => $unit->uker_code,
            'branch_office' => $unit->branch_office,
        ]);
    }

    private function version(string $body): StatementVersion
    {
        return StatementVersion::create([
            'version_number' => 1,
            'title' => CommitmentLetter::TITLE,
            'body' => $body,
            'is_active' => true,
            'published_at' => now(),
        ]);
    }

    public function test_parser_splits_markup_into_safe_blocks(): void
    {
        $blocks = StatementContent::parse(implode("\n", [
            '# Subjudul surat',
            '',
            '## A. PERNYATAAN KOMITMEN',
            'Paragraf pertama.',
            '- Butir satu',
            '- Butir dua',
            '',
            '| NO | AREA KOMITMEN |',
            '| --- | --- |',
            '| 1 | Pencapaian COE |',
        ]));

        $this->assertSame(
            ['subheading', 'heading', 'paragraph', 'list', 'table'],
            array_column($blocks, 'type')
        );
        $this->assertSame('Subjudul surat', $blocks[0]['text']);
        $this->assertSame('A. PERNYATAAN KOMITMEN', $blocks[1]['text']);
        $this->assertSame(['Butir satu', 'Butir dua'], $blocks[3]['items']);
        $this->assertSame(['NO', 'AREA KOMITMEN'], $blocks[4]['headers']);
        $this->assertSame([['1', 'Pencapaian COE']], $blocks[4]['rows']);
    }

    public function test_participant_page_renders_commitment_table_and_lists(): void
    {
        $version = $this->version(implode("\n", [
            '# PENINGKATAN KINERJA SUPERVISOR (SPV)',
            '# Kegiatan Pembinaan dan Evaluasi Kinerja oleh Regional Office Malang',
            '',
            '## B. POIN-POIN KOMITMEN',
            '| NO | AREA KOMITMEN | TARGET/STANDAR PENCAPAIAN |',
            '| --- | --- | --- |',
            '| 1 | Pencapaian COE | Mencapai minimal 70% sesuai target yang ditetapkan |',
            '',
            '## C. RENCANA AKSI PERBAIKAN',
            '- Melakukan monitoring pencapaian target setiap hari.',
        ]));

        $participant = $this->participant();

        $this->withSession(['participant_id' => $participant->id])
            ->get('/surat')
            ->assertOk()
            ->assertSee($version->title)
            ->assertSee('<p class="statement-subheading">PENINGKATAN KINERJA SUPERVISOR (SPV)</p>', false)
            ->assertSee('<h2 class="statement-heading">B. POIN-POIN KOMITMEN</h2>', false)
            ->assertSee('<table class="statement-table">', false)
            ->assertSee('<th scope="col">AREA KOMITMEN</th>', false)
            ->assertSee('Mencapai minimal 70% sesuai target yang ditetapkan')
            ->assertSee('<ul class="statement-list">', false)
            ->assertSee('Melakukan monitoring pencapaian target setiap hari.')
            ->assertSee('<dt>Nama</dt>', false)
            ->assertSee('<dt>PN</dt>', false)
            ->assertSee('<dt>Unit Kerja</dt>', false)
            ->assertSee('<dt>Branch Office</dt>', false);
    }

    public function test_bold_markers_render_as_strong_tags(): void
    {
        $this->version(implode("\n", [
            '## Bagian **utama**',
            'Komitmen ini bersifat **wajib** dan mengikat.',
            '- Poin **penting** untuk dijalankan.',
            '',
            '| NO | AREA **KOMITMEN** |',
            '| --- | --- |',
            '| **1** | Pencapaian COE |',
        ]));

        $participant = $this->participant();

        $this->withSession(['participant_id' => $participant->id])
            ->get('/surat')
            ->assertOk()
            ->assertSee('<h2 class="statement-heading">Bagian <strong>utama</strong></h2>', false)
            ->assertSee('<strong>wajib</strong>', false)
            ->assertSee('<li>Poin <strong>penting</strong> untuk dijalankan.</li>', false)
            ->assertSee('<th scope="col">AREA <strong>KOMITMEN</strong></th>', false)
            ->assertSee('<td><strong>1</strong></td>', false);
    }

    public function test_bold_markers_do_not_bypass_escaping(): void
    {
        $this->version('Teks **<script>alert(1)</script>** aman.');

        $participant = $this->participant();

        $this->withSession(['participant_id' => $participant->id])
            ->get('/surat')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('<strong>&lt;script&gt;alert(1)&lt;/script&gt;</strong>', false);
    }

    public function test_markup_is_escaped_and_cannot_inject_html(): void
    {
        $this->version(implode("\n", [
            '## <script>alert(1)</script>',
            '| <b>header</b> | kolom |',
            '| --- | --- |',
            '| <img src=x onerror=alert(1)> | aman |',
        ]));

        $participant = $this->participant();

        $this->withSession(['participant_id' => $participant->id])
            ->get('/surat')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);
    }

    public function test_pdf_view_shows_commitment_identity_and_signature_role(): void
    {
        $version = $this->version(CommitmentLetter::BODY);
        $participant = $this->participant();

        $consent = Consent::create([
            'participant_id' => $participant->id,
            'statement_version_id' => $version->id,
            'reference_number' => 'SP/2026/TESTPDF',
            'approved_at' => now(),
        ]);

        $html = view('pdf.statement', [
            'consent' => $consent,
            'participant' => $participant,
            'version' => $version,
            'event' => EventSetting::current(),
            'leftLogo' => null,
            'rightLogo' => null,
            'signature' => null,
        ])->render();

        $this->assertStringContainsString('Nama', $html);
        $this->assertStringContainsString('PN', $html);
        $this->assertStringContainsString('Jabatan', $html);
        $this->assertStringContainsString('Unit Kerja', $html);
        $this->assertStringContainsString('Branch Office', $html);
        $this->assertStringContainsString(': Supervisor', $html);
        $this->assertStringContainsString('Supervisor yang Berkomitmen', $html);
        $this->assertStringContainsString('class="statement-table"', $html);
        $this->assertStringContainsString('Pencapaian COE', $html);

        $subheadingPosition = strpos($html, 'PENINGKATAN KINERJA SUPERVISOR (SPV)');
        $identityPosition = strpos($html, '<table class="identity">');

        $this->assertNotFalse($subheadingPosition);
        $this->assertNotFalse($identityPosition);
        $this->assertLessThan($identityPosition, $subheadingPosition);
    }

    public function test_pdf_renders_bold_markers(): void
    {
        $version = $this->version('Komitmen ini **wajib** dijalankan.');
        $participant = $this->participant();

        $consent = Consent::create([
            'participant_id' => $participant->id,
            'statement_version_id' => $version->id,
            'reference_number' => 'SP/2026/BOLD',
            'approved_at' => now(),
        ]);

        $html = view('pdf.statement', [
            'consent' => $consent,
            'participant' => $participant,
            'version' => $version,
            'event' => EventSetting::current(),
            'leftLogo' => null,
            'rightLogo' => null,
            'signature' => null,
        ])->render();

        $this->assertStringContainsString('<strong>wajib</strong>', $html);
        $this->assertStringNotContainsString('**wajib**', $html);
    }

    public function test_default_commitment_letter_parses_into_all_sections(): void
    {
        $blocks = StatementContent::parse(CommitmentLetter::BODY);

        $headings = array_values(array_filter(
            $blocks,
            fn (array $block): bool => $block['type'] === 'heading'
        ));

        $this->assertSame([
            'A. PERNYATAAN KOMITMEN',
            'B. POIN-POIN KOMITMEN',
            'C. RENCANA AKSI PERBAIKAN',
            'D. TARGET WAKTU PENYELESAIAN',
            'E. KESEDIAAN MENERIMA KONSEKUENSI / PUNISHMENT',
        ], array_column($headings, 'text'));

        $tables = array_values(array_filter(
            $blocks,
            fn (array $block): bool => $block['type'] === 'table'
        ));

        $this->assertCount(1, $tables);
        $this->assertCount(10, $tables[0]['rows']);
    }
}
