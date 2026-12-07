<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminParticipantRequest;
use App\Models\Consent;
use App\Models\Participant;
use App\Models\StatementVersion;
use App\Services\ActivityLogger;
use App\Services\ParticipantExportService;
use App\Services\ParticipantImportService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ParticipantController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $activeVersion = StatementVersion::query()->active()->first();
        $activeVersionId = $activeVersion?->id;

        $participants = Participant::query()
            ->with(['latestConsent.statementVersion', 'officeUnit'])
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';

                $query->where(function (Builder $inner) use ($term): void {
                    $inner->where('name', 'like', $term)
                        ->orWhere('personal_number', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('uker_code', 'like', $term)
                        ->orWhere('branch_office', 'like', $term);
                });
            })
            ->when($filters['unit'] !== '', function (Builder $query) use ($filters): void {
                $query->where('uker_code', 'like', '%'.$filters['unit'].'%');
            })
            ->when($filters['status'] === 'approved', function (Builder $query) use ($activeVersionId): void {
                $activeVersionId
                    ? $query->whereHas('consents', fn (Builder $consent) => $consent->where('statement_version_id', $activeVersionId))
                    : $query->whereRaw('1 = 0');
            })
            ->when($filters['status'] === 'pending', function (Builder $query) use ($activeVersionId): void {
                $query->whereDoesntHave(
                    'consents',
                    fn (Builder $consent) => $consent->where('statement_version_id', $activeVersionId)
                );
            })
            ->when($filters['status'] === 'outdated', function (Builder $query) use ($activeVersionId): void {
                if (! $activeVersionId) {
                    $query->whereRaw('1 = 0');

                    return;
                }

                $query->whereHas('consents')
                    ->whereDoesntHave(
                        'consents',
                        fn (Builder $consent) => $consent->where('statement_version_id', $activeVersionId)
                    );
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.participants.index', [
            'participants' => $participants,
            'filters' => $filters,
            'activeVersion' => $activeVersion,
            'hasFilter' => $filters['q'] !== ''
                || $filters['unit'] !== ''
                || in_array($filters['status'], ['approved', 'pending', 'outdated'], true),
        ]);
    }

    public function create(): View
    {
        return view('admin.participants.create');
    }

    public function store(AdminParticipantRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $participant = Participant::create(
            $request->validated() + ['office_unit_id' => null]
        );

        $logger->log(
            'participant.created',
            'Menambahkan peserta '.$participant->name.' ('.$participant->personal_number.').',
            $participant,
            $participant->only(['personal_number', 'name', 'position', 'uker_code', 'branch_office'])
        );

        return redirect()
            ->route('admin.participants.show', $participant)
            ->with('success', 'Peserta '.$participant->name.' berhasil ditambahkan.');
    }

    public function edit(Participant $participant): View
    {
        return view('admin.participants.edit', compact('participant'));
    }

    public function update(
        AdminParticipantRequest $request,
        Participant $participant,
        ActivityLogger $logger
    ): RedirectResponse {
        $fields = ['personal_number', 'name', 'position', 'uker_code', 'branch_office', 'email', 'phone'];
        $before = $participant->only($fields);

        $participant->update($request->validated());

        $logger->log(
            'participant.updated',
            'Memperbarui data peserta '.$participant->name.' ('.$participant->personal_number.').',
            $participant,
            ['changes' => $logger->diff($before, $participant->only($fields), $fields)]
        );

        return redirect()
            ->route('admin.participants.show', $participant)
            ->with('success', 'Data peserta '.$participant->name.' berhasil diperbarui.');
    }

    public function import(
        Request $request,
        ParticipantImportService $importer,
        ActivityLogger $logger
    ): RedirectResponse {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], [
            'file.required' => 'Pilih file CSV terlebih dahulu.',
            'file.mimes' => 'File harus berformat CSV.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $report = $importer->import((string) $request->file('file')->getRealPath());
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('admin.participants.index')
                ->with('error', $exception->getMessage());
        }

        $logger->log(
            'participant.imported',
            "Mengimpor data peserta dari CSV ({$report['created']} baru, {$report['updated']} diperbarui, "
                ."{$report['skipped']} dilewati).",
            null,
            [
                'created' => $report['created'],
                'updated' => $report['updated'],
                'skipped' => $report['skipped'],
                'duplicates' => $report['duplicates'],
                'invalid_rows' => count($report['errors']),
            ]
        );

        return redirect()
            ->route('admin.participants.index')
            ->with(
                'success',
                "Import selesai: {$report['created']} baru, {$report['updated']} diperbarui, "
                ."{$report['skipped']} dilewati karena sudah menyetujui, "
                ."{$report['duplicates']} duplikat di file."
            );
    }

    public function show(Participant $participant): View
    {
        $participant->load([
            'officeUnit',
            'consents' => fn ($query) => $query->with('statementVersion')->latest('approved_at'),
        ]);

        return view('admin.participants.show', [
            'participant' => $participant,
            'activeVersion' => StatementVersion::query()->active()->first(),
        ]);
    }

    /**
     * Menghapus peserta beserta seluruh persetujuan, PDF, dan tanda tangannya.
     * Jejak audit tetap disimpan di log aktivitas dalam bentuk ringkasan.
     */
    public function destroy(Participant $participant, ActivityLogger $logger): RedirectResponse
    {
        [$snapshot, $paths] = DB::transaction(function () use ($participant): array {
            $participant = Participant::query()->lockForUpdate()->findOrFail($participant->getKey());
            $consents = $participant->consents()->get();

            $snapshot = [
                'personal_number' => $participant->personal_number,
                'name' => $participant->name,
                'uker_code' => $participant->uker_code,
                'branch_office' => $participant->branch_office,
                'reference_numbers' => $consents->pluck('reference_number')->values()->all(),
            ];

            $paths = $consents
                ->flatMap(fn (Consent $consent): array => array_filter([
                    $consent->document_path,
                    $consent->signature_path,
                ]))
                ->values()
                ->all();

            Consent::query()->whereIn('id', $consents->pluck('id'))->delete();
            $participant->delete();

            return [$snapshot, $paths];
        });

        foreach ($paths as $path) {
            Storage::disk('local')->delete($path);
        }

        $total = count($snapshot['reference_numbers']);

        $logger->log(
            'participant.deleted',
            'Menghapus peserta '.$snapshot['name'].' ('.$snapshot['personal_number'].')'
                .' beserta '.$total.' persetujuan.',
            null,
            $snapshot
        );

        return redirect()
            ->route('admin.participants.index')
            ->with(
                'success',
                'Peserta '.$snapshot['name'].' ('.$snapshot['personal_number'].') dihapus'
                    .($total > 0 ? ' beserta '.$total.' persetujuan dan dokumennya.' : '.')
            );
    }

    public function exportParticipants(
        Request $request,
        ParticipantExportService $exporter,
        ActivityLogger $logger
    ): StreamedResponse {
        $filters = array_filter($this->filters($request), fn ($value) => $value !== '');

        $logger->log(
            'participants.exported',
            'Mengekspor data peserta ke CSV.',
            null,
            ['filters' => $filters]
        );

        return $exporter->participants($filters);
    }

    public function exportConsents(
        Request $request,
        ParticipantExportService $exporter,
        ActivityLogger $logger
    ): StreamedResponse {
        $filters = array_filter($this->filters($request), fn ($value) => $value !== '');

        $logger->log(
            'consents.exported',
            'Mengekspor data persetujuan ke CSV.',
            null,
            ['filters' => $filters]
        );

        return $exporter->consents([
            'q' => $filters['q'] ?? '',
            'unit' => $filters['unit'] ?? '',
        ]);
    }

    /**
     * @return array{q: string, unit: string, status: string}
     */
    private function filters(Request $request): array
    {
        return [
            'q' => trim((string) $request->query('q')),
            'unit' => trim((string) $request->query('unit')),
            'status' => (string) $request->query('status'),
        ];
    }
}
