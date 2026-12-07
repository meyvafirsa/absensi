<?php

namespace Tests\Feature;

use App\Models\Consent;
use App\Models\Participant;
use App\Models\StatementVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParticipantRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function participant(array $attributes = []): Participant
    {
        return Participant::create(array_merge([
            'personal_number' => '12345678',
            'name' => 'Budi Santoso',
            'position' => 'Supervisor',
            'uker_code' => 'KC Batu',
            'branch_office' => 'Malang',
        ], $attributes));
    }

    public function test_form_only_asks_for_personal_number(): void
    {
        $this->get('/daftar')
            ->assertOk()
            ->assertSee('Cek data peserta')
            ->assertSee('Personal Number')
            ->assertSee('name="personal_number"', false)
            ->assertDontSee('name="name"', false)
            ->assertDontSee('name="position"', false)
            ->assertDontSee('name="branch_office"', false);
    }

    public function test_registered_personal_number_is_detected_and_redirected(): void
    {
        $participant = $this->participant();

        $this->post('/daftar', ['personal_number' => '12345678'])
            ->assertRedirect(route('participant.statement'))
            ->assertSessionHas('success')
            ->assertSessionHas('participant_id', $participant->id);

        $this->assertSame(1, Participant::count());
    }

    public function test_unknown_personal_number_is_rejected_and_cannot_continue(): void
    {
        $this->post('/daftar', ['personal_number' => '99999999'])
            ->assertRedirect(route('participant.register'))
            ->assertSessionHas('pn_not_found', '99999999')
            ->assertSessionMissing('participant_id');

        $this->assertSame(0, Participant::count());

        $this->followingRedirects()
            ->post('/daftar', ['personal_number' => '99999999'])
            ->assertOk()
            ->assertSee('tidak ditemukan')
            ->assertDontSee('Simpan & Lanjut');
    }

    public function test_identity_fields_cannot_be_used_to_bypass_pn_lookup(): void
    {
        $this->post('/daftar', [
            'personal_number' => '99999999',
            'name' => 'Peserta Palsu',
            'position' => 'Supervisor',
            'uker_code' => 'KC Palsu',
            'branch_office' => 'Palsu',
        ])->assertRedirect(route('participant.register'));

        $this->assertSame(0, Participant::count());
        $this->assertDatabaseMissing('participants', ['personal_number' => '99999999']);
    }

    public function test_personal_number_is_trimmed_before_lookup(): void
    {
        $participant = $this->participant(['personal_number' => '12345678']);

        $this->post('/daftar', ['personal_number' => ' 12345678 '])
            ->assertRedirect(route('participant.statement'));

        $this->assertSame($participant->id, session('participant_id'));
    }

    public function test_personal_number_must_be_exactly_eight_digits(): void
    {
        foreach (['1234567', '123456789', 'ABCDEFGH', '1234ABCD'] as $invalid) {
            $this->post('/daftar', ['personal_number' => $invalid])
                ->assertSessionHasErrors('personal_number')
                ->assertSessionMissing('participant_id');
        }

        $this->assertSame(0, Participant::count());
    }

    public function test_participant_with_existing_consent_is_resumed_without_duplicate(): void
    {
        $participant = $this->participant();

        $version = StatementVersion::create([
            'version_number' => 1,
            'title' => 'Surat Pernyataan',
            'body' => 'Isi surat.',
            'is_active' => true,
            'published_at' => now(),
        ]);

        Consent::create([
            'participant_id' => $participant->id,
            'statement_version_id' => $version->id,
            'reference_number' => 'SP-TEST-0001',
            'approved_at' => now(),
        ]);

        $this->post('/daftar', ['personal_number' => '12345678'])
            ->assertRedirect(route('participant.statement'))
            ->assertSessionHas('info');

        $this->assertSame(1, Participant::count());
        $this->assertDatabaseHas('participants', [
            'personal_number' => '12345678',
            'name' => 'Budi Santoso',
        ]);
    }

    public function test_participant_with_old_consent_is_told_the_statement_was_updated(): void
    {
        $participant = $this->participant();

        $oldVersion = StatementVersion::create([
            'version_number' => 1,
            'title' => 'Surat Lama',
            'body' => 'Isi surat lama.',
            'is_active' => false,
            'published_at' => now()->subMonth(),
        ]);

        StatementVersion::create([
            'version_number' => 2,
            'title' => 'Surat Baru',
            'body' => 'Isi surat baru.',
            'is_active' => true,
            'published_at' => now(),
        ]);

        Consent::create([
            'participant_id' => $participant->id,
            'statement_version_id' => $oldVersion->id,
            'reference_number' => 'SP-TEST-0002',
            'approved_at' => now()->subMonth(),
        ]);

        $this->post('/daftar', ['personal_number' => '12345678'])
            ->assertRedirect(route('participant.statement'))
            ->assertSessionHas('info', 'Surat pernyataan telah diperbarui. Silakan baca dan berikan persetujuan kembali.');
    }

    public function test_statement_page_requires_session(): void
    {
        $this->get('/surat')->assertRedirect(route('participant.register'));
    }

    public function test_statement_page_shows_detected_identity(): void
    {
        $participant = $this->participant();

        $this->withSession(['participant_id' => $participant->id])
            ->get('/surat')
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('12345678')
            ->assertSee('Supervisor')
            ->assertSee('KC Batu')
            ->assertSee('Malang');
    }

    public function test_submission_is_rate_limited_per_identity(): void
    {
        for ($attempt = 0; $attempt < 15; $attempt++) {
            $this->post('/daftar', ['personal_number' => '12345678'])
                ->assertRedirect(route('participant.register'));
        }

        $this->post('/daftar', ['personal_number' => '12345678'])->assertStatus(429);
    }
}
