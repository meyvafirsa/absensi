<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Consent;
use App\Models\Participant;
use App\Models\StatementVersion;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ParticipantExportService
{
    /**
     * @param  array{q?: string, unit?: string, status?: string}  $filters
     */
    public function participants(array $filters = []): StreamedResponse
    {
        $activeVersion = StatementVersion::query()->active()->first();

        $query = Participant::query()
            ->with(['latestConsent.statementVersion'])
            ->orderBy('created_at')
            ->orderBy('id');

        $this->applyFilters($query, $filters);

        return $this->stream(
            'peserta-'.now()->format('Ymd-His').'.csv',
            [
                'No',
                'Personal Number',
                'Nama Peserta',
                'Jabatan',
                'Unit Kerja',
                'Branch Office',
                'Email',
                'Nomor HP',
                'Status Persetujuan',
                'Waktu Persetujuan',
                'Nomor Referensi',
                'Terdaftar Pada',
            ],
            function ($handle) use ($query, $activeVersion): void {
                $number = 0;

                $query->chunk(500, function ($participants) use ($handle, &$number, $activeVersion): void {
                    foreach ($participants as $participant) {
                        $consent = $participant->latestConsent;

                        $status = match (true) {
                            $consent === null => 'Belum menyetujui',
                            $activeVersion === null => 'Sudah menyetujui',
                            $consent->statement_version_id === $activeVersion->id => 'Sudah menyetujui',
                            default => 'Perlu menyetujui ulang',
                        };

                        fputcsv($handle, array_map([$this, 'safe'], [
                            ++$number,
                            $participant->personal_number,
                            $participant->name,
                            $participant->position,
                            $participant->uker_code,
                            $participant->branch_office,
                            $participant->email,
                            $participant->phone,
                            $status,
                            $this->formatDateTime($consent?->approved_at),
                            $consent?->reference_number,
                            $this->formatDateTime($participant->created_at),
                        ]));
                    }
                });
            }
        );
    }

    /**
     * Ekspor hanya peserta yang sudah memberikan persetujuan.
     *
     * @param  array{q?: string, unit?: string}  $filters
     */
    public function consents(array $filters = []): StreamedResponse
    {
        $query = Consent::query()
            ->with(['participant', 'statementVersion'])
            ->orderBy('approved_at')
            ->orderBy('id');

        $search = trim((string) ($filters['q'] ?? ''));
        $unit = trim((string) ($filters['unit'] ?? ''));

        $query->whereHas('participant', function (Builder $inner) use ($search, $unit): void {
            $this->applyParticipantFilters($inner, $search, $unit);
        });

        return $this->stream(
            'persetujuan-'.now()->format('Ymd-His').'.csv',
            [
                'No',
                'Personal Number',
                'Nama Peserta',
                'Jabatan',
                'Unit Kerja',
                'Branch Office',
                'Email',
                'Nomor HP',
                'Nomor Referensi',
                'Judul Lembar Komitmen',
                'Waktu Persetujuan',
            ],
            function ($handle) use ($query): void {
                $number = 0;

                $query->chunk(500, function ($consents) use ($handle, &$number): void {
                    foreach ($consents as $consent) {
                        $participant = $consent->participant;

                        fputcsv($handle, array_map([$this, 'safe'], [
                            ++$number,
                            $participant?->personal_number,
                            $participant?->name,
                            $participant?->position,
                            $participant?->uker_code,
                            $participant?->branch_office,
                            $participant?->email,
                            $participant?->phone,
                            $consent->reference_number,
                            $consent->statementVersion?->title,
                            $this->formatDateTime($consent->approved_at),
                        ]));
                    }
                });
            }
        );
    }

    /**
     * Ekspor data kehadiran seluruh peserta, termasuk yang belum hadir.
     *
     * @param  array{q?: string, unit?: string, status?: string}  $filters
     */
    public function attendances(array $filters = []): StreamedResponse
    {
        $query = Participant::query()
            ->with('attendance')
            ->orderBy('name')
            ->orderBy('id');

        $search = trim((string) ($filters['q'] ?? ''));
        $unit = trim((string) ($filters['unit'] ?? ''));
        $status = (string) ($filters['status'] ?? '');

        $this->applyParticipantFilters($query, $search, $unit);

        $query->when(
            $status === 'hadir',
            fn (Builder $inner) => $inner->whereHas('attendance')
        )->when(
            $status === 'belum',
            fn (Builder $inner) => $inner->whereDoesntHave('attendance')
        );

        return $this->stream(
            'absensi-'.now()->format('Ymd-His').'.csv',
            [
                'No',
                'Personal Number',
                'Nama Peserta',
                'Jabatan',
                'Unit Kerja',
                'Branch Office',
                'Status Kehadiran',
                'Waktu Hadir',
                'Metode',
            ],
            function ($handle) use ($query): void {
                $number = 0;

                $query->chunk(500, function ($participants) use ($handle, &$number): void {
                    foreach ($participants as $participant) {
                        $attendance = $participant->attendance;

                        $method = match ($attendance?->method) {
                            Attendance::METHOD_MANUAL => 'Panitia',
                            Attendance::METHOD_SELF => 'Mandiri',
                            default => '',
                        };

                        fputcsv($handle, array_map([$this, 'safe'], [
                            ++$number,
                            $participant->personal_number,
                            $participant->name,
                            $participant->position,
                            $participant->uker_code,
                            $participant->branch_office,
                            $attendance ? 'Hadir' : 'Belum hadir',
                            $this->formatDateTime($attendance?->checked_in_at),
                            $method,
                        ]));
                    }
                });
            }
        );
    }

    /**
     * @param  array{q?: string, unit?: string, status?: string}  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        $search = trim((string) ($filters['q'] ?? ''));
        $unit = trim((string) ($filters['unit'] ?? ''));
        $status = (string) ($filters['status'] ?? '');
        $activeVersionId = StatementVersion::query()->active()->value('id');

        $this->applyParticipantFilters($query, $search, $unit);

        $query->when($status === 'approved', function (Builder $inner) use ($activeVersionId): void {
            $activeVersionId
                ? $inner->whereHas('consents', fn (Builder $consent) => $consent->where('statement_version_id', $activeVersionId))
                : $inner->whereRaw('1 = 0');
        })->when($status === 'pending', function (Builder $inner) use ($activeVersionId): void {
            $inner->whereDoesntHave(
                'consents',
                fn (Builder $consent) => $consent->where('statement_version_id', $activeVersionId)
            );
        })->when($status === 'outdated', function (Builder $inner) use ($activeVersionId): void {
            if (! $activeVersionId) {
                $inner->whereRaw('1 = 0');

                return;
            }

            $inner->whereHas('consents')
                ->whereDoesntHave(
                    'consents',
                    fn (Builder $consent) => $consent->where('statement_version_id', $activeVersionId)
                );
        });
    }

    private function applyParticipantFilters(Builder $query, string $search, string $unit): void
    {
        $query->when($search !== '', function (Builder $inner) use ($search): void {
            $term = '%'.$search.'%';

            $inner->where(function (Builder $nested) use ($term): void {
                $nested->where('name', 'like', $term)
                    ->orWhere('personal_number', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('uker_code', 'like', $term)
                    ->orWhere('branch_office', 'like', $term);
            });
        })->when($unit !== '', function (Builder $inner) use ($unit): void {
            $inner->where('uker_code', 'like', '%'.$unit.'%');
        });
    }

    /**
     * @param  array<int, string>  $headers
     * @param  callable(resource): void  $rows
     */
    private function stream(string $filename, array $headers, callable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'wb');

            // BOM agar Excel membaca UTF-8 dengan benar.
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);
            $rows($handle);
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Cegah CSV formula injection saat file dibuka di Excel.
     */
    private function safe(mixed $value): string
    {
        $value = (string) ($value ?? '');

        if ($value === '') {
            return '';
        }

        if (preg_match('/^(?:\s*[=+\-@]|[\t\r])/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    private function formatDateTime(?\DateTimeInterface $value): string
    {
        return $value ? $value->format('d/m/Y H:i') : '';
    }
}
