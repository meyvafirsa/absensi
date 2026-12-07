<?php

namespace Tests\Feature;

use App\Models\OfficeUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportOfficeUnitsTest extends TestCase
{
    use RefreshDatabase;

    private ?string $csvPath = null;

    protected function tearDown(): void
    {
        if ($this->csvPath && is_file($this->csvPath)) {
            unlink($this->csvPath);
        }

        parent::tearDown();
    }

    private function csv(string $content): string
    {
        $this->csvPath = tempnam(sys_get_temp_dir(), 'office_units_');
        file_put_contents($this->csvPath, $content);

        return $this->csvPath;
    }

    public function test_it_imports_and_updates_office_units(): void
    {
        $path = $this->csv("uker_code,branch_office\nUK001,Kantor Pusat\nUK002,Kantor Cabang\n");

        $this->artisan('office-units:import', ['file' => $path])
            ->assertSuccessful();

        $this->assertDatabaseHas('office_units', [
            'uker_code' => 'UK001',
            'branch_office' => 'Kantor Pusat',
        ]);
        $this->assertSame(2, OfficeUnit::count());

        file_put_contents($path, "uker_code,branch_office\nUK001,Kantor Pusat Baru\n");

        $this->artisan('office-units:import', ['file' => $path])
            ->assertSuccessful();

        $this->assertSame(2, OfficeUnit::count());
        $this->assertDatabaseHas('office_units', [
            'uker_code' => 'UK001',
            'branch_office' => 'Kantor Pusat Baru',
        ]);
    }

    public function test_dry_run_does_not_write_to_database(): void
    {
        $path = $this->csv("uker_code,branch_office\nUK001,Kantor Pusat\n");

        $this->artisan('office-units:import', ['file' => $path, '--dry-run' => true])
            ->assertSuccessful();

        $this->assertSame(0, OfficeUnit::count());
    }

    public function test_it_rejects_csv_without_required_headers(): void
    {
        $path = $this->csv("kode,nama\nUK001,Kantor Pusat\n");

        $this->artisan('office-units:import', ['file' => $path])
            ->assertFailed();

        $this->assertSame(0, OfficeUnit::count());
    }

    public function test_it_rejects_missing_file(): void
    {
        $this->artisan('office-units:import', ['file' => '/tmp/tidak-ada-file.csv'])
            ->assertFailed();
    }
}
