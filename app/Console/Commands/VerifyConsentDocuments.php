<?php

namespace App\Console\Commands;

use App\Models\Consent;
use App\Services\ConsentDocumentService;
use Illuminate\Console\Command;

class VerifyConsentDocuments extends Command
{
    protected $signature = 'consents:verify-documents
                            {--participant= : Batasi ke satu Personal Number}
                            {--json : Tampilkan ringkasan dalam format JSON}';

    protected $description = 'Memeriksa keberadaan dan keaslian (SHA-256) seluruh PDF surat pernyataan tanpa mengubah berkas';

    public function handle(ConsentDocumentService $documents): int
    {
        $query = Consent::query()->with('participant');

        if ($personalNumber = $this->option('participant')) {
            $query->whereHas('participant', fn ($builder) => $builder->where('personal_number', $personalNumber));
        }

        $total = 0;
        $valid = 0;
        $issues = [];

        $query->orderBy('id')->chunkById(100, function ($consents) use ($documents, &$total, &$valid, &$issues): void {
            foreach ($consents as $consent) {
                $total++;

                $result = $documents->inspect($consent);

                if ($result['status'] === ConsentDocumentService::STATUS_VALID) {
                    $valid++;

                    continue;
                }

                $issues[] = [
                    'reference_number' => $consent->reference_number,
                    'personal_number' => $consent->participant?->personal_number,
                    'status' => $result['status'],
                    'message' => $result['message'],
                    'document_path' => $consent->document_path,
                ];
            }
        });

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'total' => $total,
                'valid' => $valid,
                'issues' => $issues,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        } else {
            foreach ($issues as $issue) {
                $this->warn(sprintf(
                    ' - %s (%s): %s [%s]',
                    $issue['reference_number'],
                    $issue['personal_number'] ?: 'tanpa PN',
                    $issue['message'],
                    $issue['status']
                ));
            }

            $this->info(sprintf(
                'Selesai: %d valid, %d bermasalah dari %d persetujuan.',
                $valid,
                count($issues),
                $total
            ));
        }

        return $issues === [] ? self::SUCCESS : self::FAILURE;
    }
}
