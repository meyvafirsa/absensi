<?php

namespace App\Console\Commands;

use App\Models\Consent;
use App\Services\ConsentDocumentService;
use Illuminate\Console\Command;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;
use ZipArchive;

class ArchiveConsentDocuments extends Command
{
    protected $signature = 'consents:archive
                            {--participant= : Batasi ke satu Personal Number}';

    protected $description = 'Membuat arsip ZIP PDF Lembar Komitmen beserta manifest untuk penyimpanan pascakegiatan';

    public function handle(ConsentDocumentService $documents): int
    {
        if (! class_exists(ZipArchive::class)) {
            $this->error('Ekstensi PHP zip tidak tersedia. Pasang ekstensi zip terlebih dahulu.');

            return self::FAILURE;
        }

        $query = Consent::query()
            ->with(['participant', 'statementVersion'])
            ->orderBy('approved_at')
            ->orderBy('id');

        if ($personalNumber = $this->option('participant')) {
            $query->whereHas('participant', fn ($builder) => $builder->where('personal_number', $personalNumber));
        }

        $consents = $query->get();

        if ($consents->isEmpty()) {
            $this->warn('Tidak ada persetujuan yang dapat diarsipkan.');

            return self::FAILURE;
        }

        $inspections = $consents->mapWithKeys(
            fn (Consent $consent) => [$consent->id => $documents->inspect($consent)]
        );

        $invalid = $consents->filter(
            fn (Consent $consent) => $inspections[$consent->id]['status'] !== ConsentDocumentService::STATUS_VALID
        );

        if ($invalid->isNotEmpty()) {
            $this->error('Arsip dibatalkan karena ada dokumen yang tidak valid. Jalankan consents:verify-documents.');

            foreach ($invalid as $consent) {
                $this->warn(sprintf(
                    ' - %s (%s): %s',
                    $consent->reference_number,
                    $consent->participant?->personal_number ?: 'tanpa PN',
                    $inspections[$consent->id]['message']
                ));
            }

            return self::FAILURE;
        }

        $disk = Storage::disk(ConsentDocumentService::DISK);
        $disk->makeDirectory('backups');

        $archivePath = $this->archivePath($disk);
        $temporaryPath = 'backups/.arsip-'.bin2hex(random_bytes(8)).'.tmp';
        $temporaryFullPath = $disk->path($temporaryPath);

        $zip = new ZipArchive;

        if ($zip->open($temporaryFullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->error('Arsip ZIP tidak dapat dibuat. Periksa izin folder storage/app/private/backups.');

            return self::FAILURE;
        }

        try {
            $manifest = fopen('php://temp', 'wb');

            if ($manifest === false) {
                throw new RuntimeException('Manifest arsip tidak dapat dibuat.');
            }

            fwrite($manifest, "\xEF\xBB\xBF");
            fputcsv($manifest, [
                'No',
                'Nomor Referensi',
                'Personal Number',
                'Nama Peserta',
                'Kode Uker',
                'Kantor Cabang',
                'Judul Lembar Komitmen',
                'Waktu Persetujuan',
                'SHA-256',
            ]);

            $number = 0;

            foreach ($consents as $consent) {
                $number++;
                $filename = $this->documentFilename($consent);

                if (! $zip->addFile($disk->path((string) $consent->document_path), 'dokumen/'.$filename)) {
                    throw new RuntimeException('Gagal menambahkan dokumen '.$consent->reference_number.' ke arsip.');
                }

                fputcsv($manifest, array_map([$this, 'safe'], [
                    $number,
                    $consent->reference_number,
                    $consent->participant?->personal_number,
                    $consent->participant?->name,
                    $consent->participant?->uker_code,
                    $consent->participant?->branch_office,
                    $consent->statementVersion?->title,
                    $consent->approved_at?->format('Y-m-d H:i:s'),
                    $consent->document_sha256,
                ]));
            }

            rewind($manifest);
            $manifestContents = stream_get_contents($manifest);
            fclose($manifest);

            if ($manifestContents === false) {
                throw new RuntimeException('Manifest arsip tidak dapat dibaca.');
            }

            $zip->addFromString('manifest.csv', $manifestContents);
            $zip->addFromString('README.txt', $this->readme($number));

            if (! $zip->close()) {
                throw new RuntimeException('Arsip ZIP gagal diselesaikan.');
            }

            if (! $disk->move($temporaryPath, $archivePath)) {
                throw new RuntimeException('Arsip ZIP gagal dipindahkan ke lokasi akhir.');
            }
        } catch (Throwable $exception) {
            report($exception);
            $zip->close();
            $disk->delete($temporaryPath);

            $this->error('Arsip gagal dibuat: '.$exception->getMessage());

            return self::FAILURE;
        }

        $fullPath = $disk->path($archivePath);

        $this->info(sprintf(
            'Arsip dibuat: %s (%d dokumen, %s, SHA-256 %s).',
            $fullPath,
            $consents->count(),
            $this->humanSize((int) filesize($fullPath)),
            hash_file('sha256', $fullPath)
        ));

        return self::SUCCESS;
    }

    private function archivePath(FilesystemAdapter $disk): string
    {
        $base = 'backups/arsip-persetujuan-'.now()->format('Ymd-His');

        $path = $base.'.zip';
        $suffix = 2;

        while ($disk->exists($path)) {
            $path = $base.'-'.$suffix.'.zip';
            $suffix++;
        }

        return $path;
    }

    private function documentFilename(Consent $consent): string
    {
        $reference = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $consent->reference_number);
        $reference = trim((string) $reference, '-') ?: 'consent-'.$consent->id;

        return $reference.'.pdf';
    }

    private function readme(int $count): string
    {
        return implode("\n", [
            'Arsip Lembar Komitmen Digital',
            'Dibuat: '.now()->format('Y-m-d H:i:s'),
            'Jumlah dokumen: '.$count,
            '',
            'Isi arsip:',
            '- dokumen/ : PDF asli yang tersimpan saat peserta menyetujui.',
            '- manifest.csv : daftar peserta, nomor referensi, dan hash SHA-256.',
            '',
            'Jangan mengubah isi dokumen di dalam arsip. Gunakan manifest.csv',
            'untuk memeriksa keaslian berkas dengan SHA-256.',
            '',
        ]);
    }

    private function humanSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.').' MB';
        }

        return number_format($bytes / 1024, 0, ',', '.').' KB';
    }

    /**
     * Cegah formula injection bila manifest dibuka di Excel.
     */
    private function safe(mixed $value): string
    {
        $value = (string) ($value ?? '');

        if ($value !== '' && preg_match('/^(?:\s*[=+\-@]|[\t\r])/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
