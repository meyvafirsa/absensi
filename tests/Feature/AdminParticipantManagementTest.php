<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Consent;
use App\Models\Participant;
use App\Models\StatementVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminParticipantManagementTest extends TestCase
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

    private function participant(array $attributes = []): Participant
    {
        return Participant::create(array_merge([
            'personal_number' => '10000001',
            'name' => 'Budi Santoso',
            'position' => 'Supervisor',
            'uker_code' => 'KC Batu',
            'branch_office' => 'Malang',
        ], $attributes));
    }

    public function test_guest_cannot_manage_participants(): void
    {
        $this->get('/admin/peserta/baru')->assertRedirect(route('admin.login'));
        $this->post('/admin/peserta')->assertRedirect(route('admin.login'));
        $this->post('/admin/peserta/impor')->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_create_a_participant_that_can_login_with_pn(): void
    {
        $this->asAdmin()->post('/admin/peserta', [
            'personal_number' => '20000001',
            'name' => 'Siti Aminah',
            'position' => 'Supervisor',
            'uker_code' => 'KC Malang',
            'branch_office' => 'Malang',
            'email' => 'siti@example.com',
            'phone' => '0812-3456-7890',
        ])->assertRedirect();

        $this->assertDatabaseHas('participants', [
            'personal_number' => '20000001',
            'name' => 'Siti Aminah',
            'position' => 'Supervisor',
            'uker_code' => 'KC Malang',
            'branch_office' => 'Malang',
            'phone' => '081234567890',
        ]);

        $this->post('/daftar', ['personal_number' => '20000001'])
            ->assertRedirect(route('participant.statement'));

        $this->assertNotNull(session('participant_id'));
    }

    public function test_admin_can_update_participant_identity(): void
    {
        $participant = $this->participant();

        $this->asAdmin()->put('/admin/peserta/'.$participant->id, [
            'personal_number' => '10000001',
            'name' => 'Budi Santoso Baru',
            'position' => 'Kepala Unit',
            'uker_code' => 'KC Baru',
            'branch_office' => 'Surabaya',
            'email' => null,
            'phone' => null,
        ])->assertRedirect(route('admin.participants.show', $participant));

        $this->assertDatabaseHas('participants', [
            'id' => $participant->id,
            'name' => 'Budi Santoso Baru',
            'position' => 'Kepala Unit',
            'uker_code' => 'KC Baru',
            'branch_office' => 'Surabaya',
        ]);
    }

    public function test_personal_number_must_be_unique(): void
    {
        $this->participant(['personal_number' => '10000001']);

        $this->asAdmin()->post('/admin/peserta', [
            'personal_number' => '10000001',
            'name' => 'Peserta Lain',
            'position' => 'Supervisor',
            'uker_code' => 'KC Batu',
            'branch_office' => 'Malang',
        ])->assertSessionHasErrors('personal_number');
    }

    public function test_csv_import_creates_and_updates_participants(): void
    {
        $this->participant(['personal_number' => '10000001', 'name' => 'Nama Lama']);

        $file = UploadedFile::fake()->createWithContent(
            'peserta.csv',
            "personal_number,name,position,uker_code,branch_office\n"
            ."10000001,Budi Baru,Supervisor,KC Batu,Malang\n"
            ."10000002,Siti Aminah,Supervisor,KC Malang,Malang\n"
        );

        $this->asAdmin()
            ->post('/admin/peserta/impor', ['file' => $file])
            ->assertRedirect(route('admin.participants.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('participants', [
            'personal_number' => '10000001',
            'name' => 'Budi Baru',
        ]);
        $this->assertDatabaseHas('participants', [
            'personal_number' => '10000002',
            'name' => 'Siti Aminah',
            'position' => 'Supervisor',
            'uker_code' => 'KC Malang',
            'branch_office' => 'Malang',
        ]);
    }

    public function test_csv_import_pads_short_personal_numbers_with_leading_zeroes(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'peserta.csv',
            "personal_number,name,position,uker_code,branch_office\n"
            ."206707,Melinda Purna,Supervisor,UK001,Kantor Pusat Jakarta\n"
            ."8785383,Firsa Meyva,Supervisor,KC Kawi,KC Kawi\n"
            ."12345678,Meyva Firsa,Supervisor,KC Tulungagung,Unit Kota\n"
        );

        $this->asAdmin()
            ->post('/admin/peserta/impor', ['file' => $file])
            ->assertRedirect(route('admin.participants.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('participants', [
            'personal_number' => '00206707',
            'name' => 'Melinda Purna',
        ]);
        $this->assertDatabaseHas('participants', [
            'personal_number' => '08785383',
            'name' => 'Firsa Meyva',
        ]);
        $this->assertDatabaseHas('participants', [
            'personal_number' => '12345678',
            'name' => 'Meyva Firsa',
        ]);
    }

    public function test_import_rejects_personal_numbers_with_more_than_eight_digits(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'peserta.csv',
            "personal_number,name,position,uker_code,branch_office\n"
            ."123456789,Budi,Supervisor,KC Batu,Malang\n"
        );

        $this->asAdmin()
            ->post('/admin/peserta/impor', ['file' => $file])
            ->assertRedirect(route('admin.participants.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('participants', ['name' => 'Budi']);
    }

    public function test_import_does_not_change_participants_who_already_consented(): void
    {
        $participant = $this->participant(['personal_number' => '10000001', 'name' => 'Nama Asli']);

        $version = StatementVersion::create([
            'version_number' => 1,
            'title' => 'Surat',
            'body' => 'Isi.',
            'is_active' => true,
            'published_at' => now(),
        ]);

        Consent::create([
            'participant_id' => $participant->id,
            'statement_version_id' => $version->id,
            'reference_number' => 'SP/2026/TEST',
            'approved_at' => now(),
        ]);

        $file = UploadedFile::fake()->createWithContent(
            'peserta.csv',
            "personal_number,name,position,uker_code,branch_office\n"
            ."10000001,Nama Diubah,Supervisor,KC Batu,Malang\n"
        );

        $this->asAdmin()
            ->post('/admin/peserta/impor', ['file' => $file])
            ->assertRedirect(route('admin.participants.index'))
            ->assertSessionHas('success', fn (string $message): bool => str_contains($message, '1 dilewati'));

        $this->assertDatabaseHas('participants', [
            'personal_number' => '10000001',
            'name' => 'Nama Asli',
        ]);
    }

    public function test_import_rejects_incomplete_header(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'peserta.csv',
            "pn,nama\n10000001,Budi\n"
        );

        $this->asAdmin()
            ->post('/admin/peserta/impor', ['file' => $file])
            ->assertRedirect(route('admin.participants.index'))
            ->assertSessionHas('error');
    }
}
