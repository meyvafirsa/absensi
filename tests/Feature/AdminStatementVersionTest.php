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

class AdminStatementVersionTest extends TestCase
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

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin, 'admin');
    }

    private function statement(array $attributes = []): StatementVersion
    {
        $number = ((int) StatementVersion::query()->max('version_number')) + 1;

        return StatementVersion::create(array_merge([
            'version_number' => $number,
            'title' => 'Surat Pernyataan',
            'body' => 'Isi surat pernyataan yang cukup panjang untuk diuji.',
            'is_active' => false,
            'published_at' => null,
        ], $attributes));
    }

    private function activeStatement(array $attributes = []): StatementVersion
    {
        return $this->statement(array_merge([
            'is_active' => true,
            'published_at' => now()->subDay(),
        ], $attributes));
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Surat Pernyataan Baru',
            'body' => "Paragraf pertama surat pernyataan baru.\n\nParagraf kedua surat pernyataan baru.",
        ], $overrides);
    }

    private function participant(): Participant
    {
        $unit = OfficeUnit::create([
            'uker_code' => 'UK001',
            'branch_office' => 'Kantor Pusat',
        ]);

        return Participant::create([
            'personal_number' => '10000001',
            'name' => 'Budi Santoso',
            'position' => 'Supervisor',
            'office_unit_id' => $unit->id,
            'uker_code' => $unit->uker_code,
            'branch_office' => $unit->branch_office,
        ]);
    }

    private function consent(Participant $participant, StatementVersion $statement): Consent
    {
        return Consent::create([
            'participant_id' => $participant->id,
            'statement_version_id' => $statement->id,
            'reference_number' => 'SP/2026/TEST-STATEMENT',
            'approved_at' => now(),
        ]);
    }

    public function test_admin_menu_opens_the_current_statement_editor(): void
    {
        $statement = $this->activeStatement(['title' => 'Surat Yang Berlaku']);

        $this->asAdmin()->get('/admin/surat')
            ->assertRedirect(route('admin.versions.edit'));

        $this->asAdmin()->get(route('admin.versions.edit'))
            ->assertOk()
            ->assertSee('Surat Yang Berlaku')
            ->assertSee('Isi surat pernyataan yang cukup panjang untuk diuji.')
            ->assertDontSee('Versi '.$statement->version_number);
    }

    public function test_admin_menu_opens_create_page_when_no_statement_exists(): void
    {
        $this->asAdmin()->get('/admin/surat')
            ->assertRedirect(route('admin.versions.create'));

        $this->asAdmin()->get(route('admin.versions.create'))
            ->assertOk()
            ->assertSee('Buat Surat Pernyataan');
    }

    public function test_admin_can_create_first_statement_and_it_is_immediately_active(): void
    {
        $this->asAdmin()
            ->post('/admin/surat', $this->validPayload())
            ->assertRedirect(route('admin.versions.edit'))
            ->assertSessionHas('success');

        $statement = StatementVersion::query()->sole();

        $this->assertTrue($statement->is_active);
        $this->assertNotNull($statement->published_at);
        $this->assertSame($this->admin->id, $statement->created_by);
        $this->assertSame(1, StatementVersion::query()->active()->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'letter.created']);
    }

    public function test_editing_statement_without_consents_updates_it_in_place(): void
    {
        $statement = $this->activeStatement(['title' => 'Judul Lama']);

        $this->asAdmin()
            ->put('/admin/surat', $this->validPayload(['title' => 'Judul Baru']))
            ->assertRedirect(route('admin.versions.edit'))
            ->assertSessionHas('success');

        $statement->refresh();

        $this->assertSame('Judul Baru', $statement->title);
        $this->assertTrue($statement->is_active);
        $this->assertSame(1, StatementVersion::query()->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'letter.updated']);
    }

    public function test_editing_statement_with_consents_creates_a_new_active_snapshot(): void
    {
        $old = $this->activeStatement(['title' => 'Surat Lama']);
        $participant = $this->participant();
        $consent = $this->consent($participant, $old);

        $this->asAdmin()
            ->put('/admin/surat', $this->validPayload(['title' => 'Surat Baru']))
            ->assertRedirect(route('admin.versions.edit'))
            ->assertSessionHas('success');

        $new = StatementVersion::query()->where('title', 'Surat Baru')->sole();

        $this->assertFalse($old->fresh()->is_active);
        $this->assertTrue($new->is_active);
        $this->assertSame($old->version_number + 1, $new->version_number);
        $this->assertSame(1, StatementVersion::query()->active()->count());
        $this->assertSame($old->id, $consent->fresh()->statement_version_id);
        $this->assertDatabaseHas('activity_logs', ['action' => 'letter.updated']);
    }

    public function test_unchanged_statement_does_not_create_a_snapshot(): void
    {
        $old = $this->activeStatement([
            'title' => 'Surat Tetap',
            'body' => 'Isi surat tetap yang tidak akan berubah.',
        ]);
        $this->consent($this->participant(), $old);

        $this->asAdmin()
            ->put('/admin/surat', [
                'title' => 'Surat Tetap',
                'body' => 'Isi surat tetap yang tidak akan berubah.',
            ])
            ->assertRedirect(route('admin.versions.edit'))
            ->assertSessionHas('info');

        $this->assertSame(1, StatementVersion::query()->count());
        $this->assertTrue($old->fresh()->is_active);
    }

    public function test_validation_rejects_empty_or_short_content(): void
    {
        $this->asAdmin()
            ->post('/admin/surat', ['title' => '', 'body' => ''])
            ->assertSessionHasErrors(['title', 'body']);

        $this->asAdmin()
            ->post('/admin/surat', ['title' => 'Judul', 'body' => 'pendek'])
            ->assertSessionHasErrors('body');

        $this->assertSame(0, StatementVersion::query()->count());
    }

    public function test_participant_sees_current_statement_without_version_label_and_consent_binds_to_it(): void
    {
        $participant = $this->participant();

        $this->asAdmin()->post('/admin/surat', $this->validPayload([
            'title' => 'Surat Pernyataan Terbaru',
        ]));

        $statement = StatementVersion::query()->sole();

        $this->withSession(['participant_id' => $participant->id])
            ->get('/surat')
            ->assertOk()
            ->assertSee('Surat Pernyataan Terbaru')
            ->assertDontSee('Versi '.$statement->version_number)
            ->assertDontSee('Versi surat');

        $this->withSession(['participant_id' => $participant->id])
            ->post('/surat/setujui', $this->makeConsentPayload())
            ->assertRedirect(route('participant.complete'));

        $this->assertDatabaseHas('consents', [
            'participant_id' => $participant->id,
            'statement_version_id' => $statement->id,
        ]);
    }

    public function test_preview_escapes_html_from_statement_body(): void
    {
        $this->activeStatement([
            'body' => "Teks aman.\n\n<script>alert('xss')</script>",
        ]);

        $this->asAdmin()->get(route('admin.versions.preview'))
            ->assertOk()
            ->assertSee('Pratinjau tampilan peserta')
            ->assertSee('Teks aman.')
            ->assertDontSee("<script>alert('xss')</script>", false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_guest_cannot_manage_the_statement(): void
    {
        $this->get('/admin/surat')->assertRedirect(route('admin.login'));
        $this->post('/admin/surat', $this->validPayload())->assertRedirect(route('admin.login'));

        $this->assertSame(0, StatementVersion::query()->count());
    }

    private function makeConsentPayload(): array
    {
        return [
            'agree' => '1',
            'signature' => $this->makeSignatureDataUrl(),
        ];
    }

    private function makeSignatureDataUrl(): string
    {
        $image = imagecreatetruecolor(220, 90);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imageline($image, 20, 60, 200, 30, imagecolorallocate($image, 10, 31, 60));

        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();
        imagedestroy($image);

        return 'data:image/png;base64,'.base64_encode($png);
    }
}
