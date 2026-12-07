<?php

namespace App\Console\Commands;

use App\Models\Consent;
use App\Services\ConsentDocumentService;
use Illuminate\Console\Command;
use Throwable;

class GenerateConsentDocuments extends Command
{
    protected $signature = 'consents:generate-documents
                            {--force : Buat ulang PDF meskipun dokumen sudah ada}
                            {--participant= : Batasi ke satu Personal Number}';

    protected $description = 'Membuat ulang PDF surat pernyataan untuk persetujuan yang dokumennya hilang atau rusak';

    public function handle(ConsentDocumentService $documents): int
    {
        $query = Consent::query()->with(['participant', 'statementVersion']);

        if ($personalNumber = $this->option('participant')) {
            $query->whereHas('participant', fn ($builder) => $builder->where('personal_number', $personalNumber));
        }

        $total = 0;
        $created = 0;
        $skipped = 0;
        $failed = 0;

        $query->orderBy('id')->chunkById(100, function ($consents) use ($documents, &$total, &$created, &$skipped, &$failed): void {
            foreach ($consents as $consent) {
                $total++;

                if (! $this->option('force') && $documents->exists($consent)) {
                    $skipped++;

                    continue;
                }

                try {
                    $documents->generate($consent);
                    $created++;
                } catch (Throwable $exception) {
                    $failed++;
                    report($exception);
                    $this->warn(" - Gagal untuk {$consent->reference_number}: {$exception->getMessage()}");
                }
            }
        });

        $this->info("Selesai: {$created} dibuat, {$skipped} dilewati, {$failed} gagal dari {$total} persetujuan.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
