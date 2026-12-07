<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OfficeUnitRequest;
use App\Models\OfficeUnit;
use App\Services\ActivityLogger;
use App\Services\OfficeUnitImportService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OfficeUnitController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q')),
            'status' => (string) $request->query('status'),
        ];

        $officeUnits = OfficeUnit::query()
            ->withCount('participants')
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';

                $query->where(function (Builder $inner) use ($term): void {
                    $inner->where('uker_code', 'like', $term)
                        ->orWhere('branch_office', 'like', $term);
                });
            })
            ->when($filters['status'] === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when($filters['status'] === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->orderBy('branch_office')
            ->orderBy('uker_code')
            ->paginate(25)
            ->withQueryString();

        return view('admin.office-units.index', [
            'officeUnits' => $officeUnits,
            'filters' => $filters,
            'hasFilter' => $filters['q'] !== '' || in_array($filters['status'], ['active', 'inactive'], true),
            'activeCount' => OfficeUnit::query()->where('is_active', true)->count(),
            'totalCount' => OfficeUnit::query()->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.office-units.create');
    }

    public function store(OfficeUnitRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $unit = OfficeUnit::create($request->validated());

        $logger->log(
            'office_unit.created',
            'Menambahkan Kode Uker '.$unit->uker_code.' — '.$unit->branch_office.'.',
            $unit,
            ['is_active' => $unit->is_active]
        );

        return redirect()
            ->route('admin.office-units.index')
            ->with('success', 'Kode Uker '.$unit->uker_code.' berhasil ditambahkan.');
    }

    public function edit(OfficeUnit $officeUnit): View
    {
        return view('admin.office-units.edit', compact('officeUnit'));
    }

    public function update(OfficeUnitRequest $request, OfficeUnit $officeUnit, ActivityLogger $logger): RedirectResponse
    {
        $fields = ['uker_code', 'branch_office', 'is_active'];
        $before = $officeUnit->only($fields);

        $officeUnit->update($request->validated());

        $logger->log(
            'office_unit.updated',
            'Memperbarui Kode Uker '.$officeUnit->uker_code.'.',
            $officeUnit,
            ['changes' => $logger->diff($before, $officeUnit->only($fields), $fields)]
        );

        return redirect()
            ->route('admin.office-units.index')
            ->with('success', 'Kode Uker '.$officeUnit->uker_code.' berhasil diperbarui.');
    }

    public function toggle(OfficeUnit $officeUnit, ActivityLogger $logger): RedirectResponse
    {
        return DB::transaction(function () use ($officeUnit, $logger): RedirectResponse {
            $officeUnit = OfficeUnit::query()->lockForUpdate()->findOrFail($officeUnit->getKey());

            $activeIds = OfficeUnit::query()
                ->where('is_active', true)
                ->lockForUpdate()
                ->pluck('id');

            if ($officeUnit->is_active && $activeIds->count() <= 1) {
                return redirect()
                    ->route('admin.office-units.index')
                    ->with('error', 'Minimal satu Kode Uker harus tetap aktif agar peserta dapat mendaftar.');
            }

            $officeUnit->update(['is_active' => ! $officeUnit->is_active]);

            $action = $officeUnit->is_active ? 'office_unit.activated' : 'office_unit.deactivated';

            $logger->log(
                $action,
                ($officeUnit->is_active ? 'Mengaktifkan' : 'Menonaktifkan')
                    .' Kode Uker '.$officeUnit->uker_code.'.',
                $officeUnit,
                ['is_active' => $officeUnit->is_active]
            );

            return redirect()
                ->route('admin.office-units.index')
                ->with(
                    'success',
                    'Kode Uker '.$officeUnit->uker_code.' '
                    .($officeUnit->is_active ? 'diaktifkan' : 'dinonaktifkan').'.'
                );
        });
    }

    /**
     * Kode Uker hanya boleh dihapus jika belum dipakai peserta dan bukan
     * satu-satunya unit aktif. Jika sudah dipakai, gunakan nonaktifkan.
     */
    public function destroy(OfficeUnit $officeUnit, ActivityLogger $logger): RedirectResponse
    {
        return DB::transaction(function () use ($officeUnit, $logger): RedirectResponse {
            $officeUnit = OfficeUnit::query()->lockForUpdate()->findOrFail($officeUnit->getKey());

            if ($officeUnit->participants()->exists()) {
                return redirect()
                    ->route('admin.office-units.index')
                    ->with(
                        'error',
                        'Kode Uker '.$officeUnit->uker_code
                            .' masih dipakai peserta sehingga tidak dapat dihapus. Nonaktifkan saja.'
                    );
            }

            $activeCount = OfficeUnit::query()
                ->where('is_active', true)
                ->lockForUpdate()
                ->count();

            if ($officeUnit->is_active && $activeCount <= 1) {
                return redirect()
                    ->route('admin.office-units.index')
                    ->with('error', 'Minimal satu Kode Uker harus tetap aktif. Aktifkan unit lain terlebih dahulu.');
            }

            $code = $officeUnit->uker_code;
            $branch = $officeUnit->branch_office;
            $officeUnit->delete();

            $logger->log(
                'office_unit.deleted',
                'Menghapus Kode Uker '.$code.' — '.$branch.'.',
                null,
                ['uker_code' => $code, 'branch_office' => $branch]
            );

            return redirect()
                ->route('admin.office-units.index')
                ->with('success', 'Kode Uker '.$code.' dihapus.');
        });
    }

    public function import(Request $request, OfficeUnitImportService $importer, ActivityLogger $logger): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], [
            'file.required' => 'Pilih file CSV terlebih dahulu.',
            'file.mimes' => 'File harus berformat CSV.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $path = (string) $request->file('file')->getRealPath();

        try {
            $report = $importer->import($path);
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('admin.office-units.index')
                ->with('error', $exception->getMessage());
        }

        $redirect = redirect()
            ->route('admin.office-units.index')
            ->with(
                'success',
                "Import selesai: {$report['created']} baru, {$report['updated']} diperbarui, "
                ."{$report['duplicates']} duplikat di file."
            );

        $logger->log(
            'office_unit.imported',
            "Mengimpor master Kode Uker dari CSV ({$report['created']} baru, {$report['updated']} diperbarui).",
            null,
            [
                'created' => $report['created'],
                'updated' => $report['updated'],
                'duplicates' => $report['duplicates'],
                'invalid_rows' => count($report['errors']),
            ]
        );

        if ($report['errors'] !== []) {
            $redirect->with(
                'warning',
                count($report['errors']).' baris dilewati karena tidak valid. '
                .'Contoh: '.$report['errors'][0]
            );
        }

        return $redirect;
    }
}
