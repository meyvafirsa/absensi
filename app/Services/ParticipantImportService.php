<?php

namespace App\Services;

use App\Models\Participant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ParticipantImportService
{
    /**
     * Import data peserta dari CSV. Peserta yang sudah memiliki persetujuan
     * tidak diubah agar identitas pada bukti PDF tetap konsisten.
     *
     * @return array{created: int, updated: int, skipped: int, duplicates: int, errors: array<int, string>, total: int}
     */
    public function import(string $path): array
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

        $required = ['personal_number', 'name', 'position', 'uker_code', 'branch_office'];
        $indexes = [];

        foreach ($required as $column) {
            $index = array_search($column, $header, true);

            if ($index === false) {
                fclose($handle);

                throw new InvalidArgumentException(
                    'Header CSV harus berisi kolom "'.implode('", "', $required).'".'
                );
            }

            $indexes[$column] = $index;
        }

        $optional = [];

        foreach (['email', 'phone'] as $column) {
            $index = array_search($column, $header, true);
            $optional[$column] = $index === false ? null : $index;
        }

        $rows = [];
        $errors = [];
        $duplicates = 0;
        $line = 1;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $line++;

            $value = function (string $column) use ($row, $indexes): string {
                return Str::squish(trim((string) ($row[$indexes[$column]] ?? '')));
            };

            $personalNumber = Str::upper($value('personal_number'));
            $name = $value('name');
            $position = $value('position');
            $ukerCode = $value('uker_code');
            $branchOffice = $value('branch_office');

            if ($personalNumber === '' && $name === '' && $position === '' && $ukerCode === '' && $branchOffice === '') {
                continue;
            }

            if ($personalNumber === '' || $name === '' || $position === '' || $ukerCode === '' || $branchOffice === '') {
                $errors[] = "Baris {$line}: personal_number, name, position, uker_code, dan branch_office wajib diisi.";

                continue;
            }

            if (preg_match('/^\d{1,8}$/', $personalNumber) !== 1) {
                $errors[] = "Baris {$line}: personal_number harus berupa angka maksimal 8 digit.";

                continue;
            }

            // Excel sering membuang angka nol di depan. Lengkapi PN yang lebih
            // pendek agar selalu tersimpan tepat 8 digit.
            $personalNumber = str_pad($personalNumber, 8, '0', STR_PAD_LEFT);

            if (mb_strlen($name) > 150
                || mb_strlen($position) > 100 || mb_strlen($ukerCode) > 100
                || mb_strlen($branchOffice) > 150) {
                $errors[] = "Baris {$line}: ada kolom yang melebihi batas panjang.";

                continue;
            }

            $email = '';

            if ($optional['email'] !== null) {
                $email = Str::lower(trim((string) ($row[$optional['email']] ?? '')));
            }

            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = "Baris {$line}: format email tidak valid.";

                continue;
            }

            $phone = '';

            if ($optional['phone'] !== null) {
                $phone = preg_replace('/[^0-9+]/', '', (string) ($row[$optional['phone']] ?? ''));
            }

            if ($phone !== '' && preg_match('/^\+?[0-9]{6,30}$/', $phone) !== 1) {
                $errors[] = "Baris {$line}: nomor HP tidak valid.";

                continue;
            }

            if (isset($rows[$personalNumber])) {
                $duplicates++;
            }

            $rows[$personalNumber] = [
                'personal_number' => $personalNumber,
                'name' => $name,
                'position' => $position,
                'uker_code' => $ukerCode,
                'branch_office' => $branchOffice,
                'email' => $email !== '' ? $email : null,
                'phone' => $phone !== '' ? $phone : null,
            ];
        }

        fclose($handle);

        if ($rows === []) {
            throw new InvalidArgumentException(
                'Tidak ada baris valid untuk diimport. '.implode(' ', array_slice($errors, 0, 5))
            );
        }

        $existing = Participant::query()
            ->whereIn('personal_number', array_keys($rows))
            ->get()
            ->keyBy('personal_number');

        $usedEmails = Participant::query()
            ->whereNotNull('email')
            ->pluck('personal_number', 'email');

        $created = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($rows, $existing, $usedEmails, &$created, &$updated, &$skipped, &$errors): void {
            foreach ($rows as $personalNumber => $attributes) {
                $owner = $attributes['email'] !== null ? $usedEmails->get($attributes['email']) : null;

                if ($owner !== null && $owner !== $personalNumber) {
                    $errors[] = "PN {$personalNumber}: email sudah dipakai peserta lain.";

                    continue;
                }

                $participant = $existing->get($personalNumber);

                if ($participant) {
                    if ($participant->consents()->exists()) {
                        $skipped++;

                        continue;
                    }

                    $participant->update($attributes);
                    $updated++;

                    if ($attributes['email'] !== null) {
                        $usedEmails->put($attributes['email'], $personalNumber);
                    }

                    continue;
                }

                Participant::create($attributes + ['office_unit_id' => null]);
                $created++;

                if ($attributes['email'] !== null) {
                    $usedEmails->put($attributes['email'], $personalNumber);
                }
            }
        });

        return [
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'duplicates' => $duplicates,
            'errors' => $errors,
            'total' => count($rows),
        ];
    }
}
