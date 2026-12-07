<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\OfficeUnit;
use App\Models\Participant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminOfficeUnitTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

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

    private function unit(string $code = 'UK001', string $branch = 'Kantor Pusat', bool $active = true): OfficeUnit
    {
        return OfficeUnit::create([
            'uker_code' => $code,
            'branch_office' => $branch,
            'is_active' => $active,
        ]);
    }

    public function test_guest_cannot_manage_office_units(): void
    {
        $this->get('/admin/uker')->assertRedirect(route('admin.login'));
        $this->post('/admin/uker', ['uker_code' => 'UK001', 'branch_office' => 'Kantor'])->assertRedirect(route('admin.login'));
    }

    public function test_index_lists_units_with_participant_counts_and_filters(): void
    {
        $jakarta = $this->unit('UK001', 'Kantor Jakarta');
        $this->unit('UK002', 'Kantor Bandung', false);

        Participant::create([
            'personal_number' => '10001',
            'name' => 'Budi',
            'office_unit_id' => $jakarta->id,
            'uker_code' => $jakarta->uker_code,
            'branch_office' => $jakarta->branch_office,
        ]);

        $this->asAdmin()->get('/admin/uker')
            ->assertOk()
            ->assertSee('UK001')
            ->assertSee('Kantor Jakarta')
            ->assertSee('UK002')
            ->assertSee('Nonaktif');

        $this->asAdmin()->get('/admin/uker?q=Bandung')
            ->assertOk()
            ->assertSee('UK002')
            ->assertDontSee('UK001');

        $this->asAdmin()->get('/admin/uker?status=active')
            ->assertOk()
            ->assertSee('UK001')
            ->assertDontSee('UK002');
    }

    public function test_admin_can_create_an_office_unit(): void
    {
        $this->asAdmin()
            ->post('/admin/uker', [
                'uker_code' => 'uk010',
                'branch_office' => '  Kantor   Surabaya ',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.office-units.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('office_units', [
            'uker_code' => 'UK010',
            'branch_office' => 'Kantor Surabaya',
            'is_active' => true,
        ]);
    }

    public function test_duplicate_code_is_rejected_case_insensitively(): void
    {
        $this->unit('UK001', 'Kantor Pusat');

        $this->asAdmin()
            ->post('/admin/uker', ['uker_code' => 'uk001', 'branch_office' => 'Kantor Lain'])
            ->assertSessionHasErrors('uker_code');

        $this->assertSame(1, OfficeUnit::query()->count());
    }

    public function test_validation_rejects_empty_and_invalid_code(): void
    {
        $this->asAdmin()
            ->post('/admin/uker', ['uker_code' => '', 'branch_office' => ''])
            ->assertSessionHasErrors(['uker_code', 'branch_office']);

        $this->asAdmin()
            ->post('/admin/uker', ['uker_code' => 'UK 001!', 'branch_office' => 'Kantor'])
            ->assertSessionHasErrors('uker_code');
    }

    public function test_admin_can_update_an_office_unit(): void
    {
        $unit = $this->unit('UK001', 'Kantor Lama');

        $this->asAdmin()->get('/admin/uker/'.$unit->id.'/ubah')
            ->assertOk()
            ->assertSee('Kantor Lama');

        $this->asAdmin()
            ->put('/admin/uker/'.$unit->id, [
                'uker_code' => 'UK001',
                'branch_office' => 'Kantor Baru',
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.office-units.index'));

        $unit->refresh();

        $this->assertSame('Kantor Baru', $unit->branch_office);
        $this->assertFalse($unit->is_active);
    }

    public function test_admin_can_toggle_unit_status(): void
    {
        $this->unit('UK001', 'Kantor Pusat');
        $inactive = $this->unit('UK002', 'Kantor Bandung', false);

        $this->asAdmin()
            ->post('/admin/uker/'.$inactive->id.'/status')
            ->assertRedirect(route('admin.office-units.index'));

        $this->assertTrue($inactive->fresh()->is_active);
    }

    public function test_last_active_unit_cannot_be_deactivated(): void
    {
        $unit = $this->unit('UK001', 'Kantor Pusat');

        $this->asAdmin()
            ->post('/admin/uker/'.$unit->id.'/status')
            ->assertRedirect(route('admin.office-units.index'))
            ->assertSessionHas('error');

        $this->assertTrue($unit->fresh()->is_active);

        $this->asAdmin()->get('/admin/uker')
            ->assertSee('Minimal satu Kode Uker harus tetap aktif')
            ->assertSee('alert-danger', false);
    }

    public function test_participants_are_preserved_when_unit_is_deactivated(): void
    {
        $unit = $this->unit('UK001', 'Kantor Pusat');
        $other = $this->unit('UK002', 'Kantor Bandung');

        $participant = Participant::create([
            'personal_number' => '10001',
            'name' => 'Budi',
            'office_unit_id' => $unit->id,
            'uker_code' => $unit->uker_code,
            'branch_office' => $unit->branch_office,
        ]);

        $this->asAdmin()->post('/admin/uker/'.$unit->id.'/status');

        $this->assertFalse($unit->fresh()->is_active);
        $this->assertDatabaseHas('participants', [
            'id' => $participant->id,
            'uker_code' => 'UK001',
            'branch_office' => 'Kantor Pusat',
        ]);
        $this->assertTrue($other->fresh()->is_active);
    }

    public function test_csv_import_creates_and_updates_units(): void
    {
        $this->unit('UK001', 'Kantor Lama');

        $file = UploadedFile::fake()->createWithContent(
            'uker.csv',
            "uker_code,branch_office\nUK001,Kantor Baru\nUK002,Kantor Bandung\n"
        );

        $this->asAdmin()
            ->post('/admin/uker/impor', ['file' => $file])
            ->assertRedirect(route('admin.office-units.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('office_units', [
            'uker_code' => 'UK001',
            'branch_office' => 'Kantor Baru',
        ]);
        $this->assertDatabaseHas('office_units', [
            'uker_code' => 'UK002',
            'branch_office' => 'Kantor Bandung',
        ]);
    }

    public function test_csv_import_rejects_wrong_header(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'uker.csv',
            "kode,nama\nUK001,Kantor\n"
        );

        $this->asAdmin()
            ->post('/admin/uker/impor', ['file' => $file])
            ->assertRedirect(route('admin.office-units.index'))
            ->assertSessionHas('error');

        $this->assertSame(0, OfficeUnit::query()->count());
    }

    public function test_csv_import_rejects_non_csv_file(): void
    {
        $this->asAdmin()
            ->post('/admin/uker/impor', [
                'file' => UploadedFile::fake()->create('data.pdf', 10, 'application/pdf'),
            ])
            ->assertSessionHasErrors('file');
    }
}
