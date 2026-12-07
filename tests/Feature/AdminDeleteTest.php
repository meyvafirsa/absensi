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

class AdminDeleteTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private OfficeUnit $officeUnit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        Storage::fake('public');

        $this->admin = Admin::create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'password' => 'rahasia-sekali',
            'is_active' => true,
        ]);

        $this->officeUnit = OfficeUnit::create([
            'uker_code' => '551',
            'branch_office' => 'KC Batu',
            'is_active' => true,
        ]);
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin, 'admin');
    }

    private function version(array $attributes = []): StatementVersion
    {
        $number = ((int) StatementVersion::query()->max('version_number')) + 1;

        return StatementVersion::create(array_merge([
            'version_number' => $number,
            'title' => 'Lembar Komitmen v'.$number,
            'body' => 'Isi surat versi '.$number.' yang cukup panjang untuk diuji.',
            'is_active' => false,
            'published_at' => null,
        ], $attributes));
    }

    private function participant(array $attributes = []): Participant
    {
        return Participant::create(array_merge([
            'personal_number' => '900'.random_int(10000, 99999),
            'name' => 'Peserta Uji',
            'office_unit_id' => $this->officeUnit->id,
            'uker_code' => $this->officeUnit->uker_code,
            'branch_office' => $this->officeUnit->branch_office,
        ], $attributes));
    }

    private function consent(Participant $participant, StatementVersion $version, array $attributes = []): Consent
    {
        $reference = 'SP/2026/DELETE'.strtoupper(bin2hex(random_bytes(6)));
        $documentPath = 'consents/2026/'.$reference.'.pdf';
        $signaturePath = 'signatures/2026/'.$reference.'.png';

        Storage::disk('local')->put($documentPath, '%PDF-1.4 test');
        Storage::disk('local')->put($signaturePath, 'png test');

        return Consent::create(array_merge([
            'participant_id' => $participant->id,
            'statement_version_id' => $version->id,
            'reference_number' => $reference,
            'approved_at' => now(),
            'document_path' => $documentPath,
            'document_sha256' => hash('sha256', '%PDF-1.4 test'),
            'signature_path' => $signaturePath,
            'signature_sha256' => hash('sha256', 'png test'),
        ], $attributes));
    }

    public function test_participant_deletion_removes_consents_and_documents(): void
    {
        $version = $this->version(['is_active' => true, 'published_at' => now()]);
        $participant = $this->participant(['personal_number' => '90111222']);
        $consent = $this->consent($participant, $version);

        $this->asAdmin()
            ->delete(route('admin.participants.destroy', $participant))
            ->assertRedirect(route('admin.participants.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('participants', ['id' => $participant->id]);
        $this->assertDatabaseMissing('consents', ['id' => $consent->id]);
        Storage::disk('local')->assertMissing($consent->document_path);
        Storage::disk('local')->assertMissing($consent->signature_path);
        $this->assertDatabaseHas('activity_logs', ['action' => 'participant.deleted']);
    }

    public function test_participant_without_consent_can_be_deleted(): void
    {
        $participant = $this->participant();

        $this->asAdmin()
            ->delete(route('admin.participants.destroy', $participant))
            ->assertRedirect(route('admin.participants.index'));

        $this->assertDatabaseMissing('participants', ['id' => $participant->id]);
    }

    public function test_single_consent_can_be_deleted_and_participant_is_kept(): void
    {
        $version = $this->version(['is_active' => true, 'published_at' => now()]);
        $participant = $this->participant();
        $consent = $this->consent($participant, $version);

        $this->asAdmin()
            ->delete(route('admin.consents.destroy', $consent))
            ->assertRedirect(route('admin.participants.show', $participant))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('consents', ['id' => $consent->id]);
        $this->assertDatabaseHas('participants', ['id' => $participant->id]);
        Storage::disk('local')->assertMissing($consent->document_path);
        Storage::disk('local')->assertMissing($consent->signature_path);
        $this->assertDatabaseHas('activity_logs', ['action' => 'consent.deleted']);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $this->asAdmin()
            ->delete(route('admin.admins.destroy', $this->admin))
            ->assertRedirect(route('admin.admins.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('admins', ['id' => $this->admin->id]);
    }

    public function test_other_admin_can_be_deleted_and_logs_remain(): void
    {
        $other = Admin::create([
            'name' => 'Admin Kedua',
            'email' => 'kedua@example.com',
            'password' => 'rahasia-sekali',
            'is_active' => true,
        ]);

        $this->asAdmin()
            ->delete(route('admin.admins.destroy', $other))
            ->assertRedirect(route('admin.admins.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('admins', ['id' => $other->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'admin.deleted']);
    }

    public function test_office_unit_in_use_cannot_be_deleted(): void
    {
        $this->participant();

        $this->asAdmin()
            ->delete(route('admin.office-units.destroy', $this->officeUnit))
            ->assertRedirect(route('admin.office-units.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('office_units', ['id' => $this->officeUnit->id]);
    }

    public function test_unused_office_unit_can_be_deleted(): void
    {
        OfficeUnit::create([
            'uker_code' => '552',
            'branch_office' => 'KC Malang',
            'is_active' => true,
        ]);

        $this->asAdmin()
            ->delete(route('admin.office-units.destroy', $this->officeUnit))
            ->assertRedirect(route('admin.office-units.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('office_units', ['id' => $this->officeUnit->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'office_unit.deleted']);
    }

    public function test_last_active_office_unit_cannot_be_deleted(): void
    {
        $this->asAdmin()
            ->delete(route('admin.office-units.destroy', $this->officeUnit))
            ->assertRedirect(route('admin.office-units.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('office_units', ['id' => $this->officeUnit->id]);
    }
}
