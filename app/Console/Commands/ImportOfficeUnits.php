<?php

namespace App\Console\Commands;

use App\Services\OfficeUnitImportService;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ImportOfficeUnits extends Command
{
    protected $signature = 'office-units:import
                            {file : Path ke file CSV}
                            {--dry-run : Validasi file tanpa menyimpan ke database}';

    protected $description = 'Import master Kode Uker dan Kantor Cabang dari file CSV (header: uker_code,branch_office)';

    public function handle(OfficeUnitImportService $importer): int
    {
        $path = (string) $this->argument('file');
        $dryRun = (bool) $this->option('dry-run');

        try {
            $report = $importer->import($path, $dryRun);
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $summary = ($dryRun ? 'Dry run: ' : 'Import selesai: ')
            ."{$report['created']} baru, {$report['updated']} diperbarui, "
            ."{$report['duplicates']} duplikat di file, ".count($report['errors']).' baris gagal.';

        $this->info($summary);
        $this->showErrors($report['errors']);

        return self::SUCCESS;
    }

    /**
     * @param  array<int, string>  $errors
     */
    private function showErrors(array $errors): void
    {
        foreach (array_slice($errors, 0, 20) as $error) {
            $this->warn(' - '.$error);
        }

        if (count($errors) > 20) {
            $this->warn(' - ... dan '.(count($errors) - 20).' baris gagal lainnya.');
        }
    }
}
