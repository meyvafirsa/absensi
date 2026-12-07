<?php

namespace App\Services;

use App\Models\OfficeUnit;
use Illuminate\Support\Str;
use InvalidArgumentException;

class OfficeUnitImportService
{
    /**
     * Import master Kode Uker dari CSV.
     *
     * @return array{created: int, updated: int, duplicates: int, errors: array<int, string>, total: int}
     */
    public function import(string $path, bool $dryRun = false): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException("File tidak ditemukan atau tidak dapat dibaca: {$path}");
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new InvalidArgumentException('File CSV tidak dapat dibuka.');
        }

        $firstLine = (string) fgets($handle);
        rewind($handle);

        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $header = fgetcsv($handle, 0, $delimiter);

        if ($header === false) {
            fclose($handle);

            throw new InvalidArgumentException('File CSV kosong.');
        }

        $header = array_map(
            fn ($value) => Str::lower(trim(str_replace("\xEF\xBB\xBF", '', (string) $value))),
            $header
        );

        $codeIndex = array_search('uker_code', $header, true);
        $branchIndex = array_search('branch_office', $header, true);

        if ($codeIndex === false || $branchIndex === false) {
            fclose($handle);

            throw new InvalidArgumentException('Header CSV harus berisi kolom "uker_code" dan "branch_office".');
        }

        $rows = [];
        $errors = [];
        $duplicates = 0;
        $line = 1;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $line++;

            $code = Str::upper(trim((string) ($row[$codeIndex] ?? '')));
            $branch = Str::squish(trim((string) ($row[$branchIndex] ?? '')));

            if ($code === '' && $branch === '') {
                continue;
            }

            if ($code === '' || $branch === '') {
                $errors[] = "Baris {$line}: uker_code dan branch_office wajib diisi.";

                continue;
            }

            if (mb_strlen($code) > 30) {
                $errors[] = "Baris {$line}: uker_code melebihi 30 karakter.";

                continue;
            }

            if (mb_strlen($branch) > 150) {
                $errors[] = "Baris {$line}: branch_office melebihi 150 karakter.";

                continue;
            }

            if (isset($rows[$code])) {
                $duplicates++;
            }

            $rows[$code] = [
                'uker_code' => $code,
                'branch_office' => $branch,
            ];
        }

        fclose($handle);

        if ($rows === []) {
            throw new InvalidArgumentException(
                'Tidak ada baris valid untuk diimport. '.implode(' ', array_slice($errors, 0, 5))
            );
        }

        $existingCodes = OfficeUnit::query()
            ->whereIn('uker_code', array_keys($rows))
            ->pluck('uker_code')
            ->all();

        $updated = count($existingCodes);
        $created = count($rows) - $updated;

        if (! $dryRun) {
            $now = now();
            $payload = array_map(
                fn (array $row) => $row + ['created_at' => $now, 'updated_at' => $now],
                array_values($rows)
            );

            foreach (array_chunk($payload, 500) as $chunk) {
                OfficeUnit::query()->upsert($chunk, ['uker_code'], ['branch_office', 'updated_at']);
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'duplicates' => $duplicates,
            'errors' => $errors,
            'total' => count($rows),
        ];
    }
}
