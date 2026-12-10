<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StatementVersionRequest;
use App\Models\StatementVersion;
use App\Services\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class StatementVersionController extends Controller
{
    /**
     * Menu "Lembar Komitmen" langsung membuka Lembar Komitmen yang berlaku.
     * Tidak ada daftar versi yang ditampilkan ke admin.
     */
    public function index(): RedirectResponse
    {
        return StatementVersion::query()->active()->exists()
            ? redirect()->route('admin.versions.edit')
            : redirect()->route('admin.versions.create');
    }

    public function create(): View|RedirectResponse
    {
        if (StatementVersion::query()->active()->exists()) {
            return redirect()
                ->route('admin.versions.edit')
                ->with('info', 'Lembar Komitmen sudah tersedia. Silakan ubah isinya di halaman ini.');
        }

        return view('admin.versions.create');
    }

    public function store(StatementVersionRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validated();

        $statement = DB::transaction(function () use ($data, $request): StatementVersion {
            $lastNumber = (int) StatementVersion::query()
                ->orderByDesc('version_number')
                ->lockForUpdate()
                ->value('version_number');

            $statement = StatementVersion::query()->create([
                'version_number' => $lastNumber + 1,
                'title' => $data['title'],
                'body' => $data['body'],
                'is_active' => false,
                'published_at' => null,
                'created_by' => $request->user('admin')?->id,
            ]);

            $this->markAsActive($statement);

            return $statement;
        });

        $logger->log(
            'letter.created',
            'Membuat Lembar Komitmen — '.$statement->title.'.',
            $statement,
            ['title' => $statement->title]
        );

        return redirect()
            ->route('admin.versions.edit')
            ->with('success', 'Lembar Komitmen berhasil disimpan dan langsung berlaku untuk peserta.');
    }

    public function edit(): View|RedirectResponse
    {
        $statement = StatementVersion::query()->active()->first();

        if (! $statement) {
            return redirect()
                ->route('admin.versions.create')
                ->with('info', 'Belum ada Lembar Komitmen. Buat Lembar Komitmen terlebih dahulu.');
        }

        return view('admin.versions.edit', [
            'statement' => $statement,
            'consentCount' => $statement->consents()->count(),
        ]);
    }

    /**
     * Menyimpan perubahan Lembar Komitmen.
     *
     * Selama belum ada peserta yang menyetujui, isi Lembar Komitmen diperbarui langsung.
     * Jika sudah ada persetujuan, sistem menyimpan salinan internal baru agar
     * PDF yang sudah ditandatangani tetap sah. Peserta akan diminta menyetujui
     * ulang tanpa istilah "versi" pada tampilan.
     */
    public function update(
        StatementVersionRequest $request,
        ActivityLogger $logger
    ): RedirectResponse {
        $data = $request->validated();
        $current = StatementVersion::query()->active()->first();

        if (! $current) {
            return redirect()
                ->route('admin.versions.create')
                ->with('info', 'Belum ada Lembar Komitmen. Buat Lembar Komitmen terlebih dahulu.');
        }

        if ($current->title === $data['title'] && $current->body === $data['body']) {
            return redirect()
                ->route('admin.versions.edit')
                ->with('info', 'Tidak ada perubahan pada Lembar Komitmen.');
        }

        $hadConsents = $current->consents()->exists();
        $beforeTitle = $current->title;
        $beforeBody = $current->body;
        $target = $current;

        if ($hadConsents) {
            $target = DB::transaction(function () use ($data, $request): StatementVersion {
                $lastNumber = (int) StatementVersion::query()
                    ->orderByDesc('version_number')
                    ->lockForUpdate()
                    ->value('version_number');

                $newStatement = StatementVersion::query()->create([
                    'version_number' => $lastNumber + 1,
                    'title' => $data['title'],
                    'body' => $data['body'],
                    'is_active' => false,
                    'published_at' => null,
                    'created_by' => $request->user('admin')?->id,
                ]);

                $this->markAsActive($newStatement);

                return $newStatement;
            });
        } else {
            $current->update([
                'title' => $data['title'],
                'body' => $data['body'],
                'published_at' => $current->published_at ?? now(),
            ]);
        }

        $logger->log(
            'letter.updated',
            'Memperbarui Lembar Komitmen — '.$data['title'].'.',
            $target,
            [
                'title_changed' => $beforeTitle !== $data['title'],
                'body_changed' => $beforeBody !== $data['body'],
                'reconsent_required' => $hadConsents,
            ]
        );

        return redirect()
            ->route('admin.versions.edit')
            ->with(
                'success',
                $hadConsents
                    ? 'Lembar Komitmen diperbarui. Peserta yang sudah menyetujui akan diminta menyetujui ulang.'
                    : 'Lembar Komitmen berhasil diperbarui.'
            );
    }

    public function preview(): View|RedirectResponse
    {
        $statement = StatementVersion::query()->active()->first();

        if (! $statement) {
            return redirect()
                ->route('admin.versions.create')
                ->with('info', 'Belum ada Lembar Komitmen. Buat Lembar Komitmen terlebih dahulu.');
        }

        return view('admin.versions.preview', [
            'statement' => $statement,
            'consentCount' => $statement->consents()->count(),
        ]);
    }

    /**
     * Harus dipanggil di dalam transaksi. Menonaktifkan Lembar Komitmen lain terlebih
     * dahulu agar tidak pernah ada dua Lembar Komitmen aktif.
     */
    private function markAsActive(StatementVersion $statement): void
    {
        StatementVersion::query()
            ->where('is_active', true)
            ->lockForUpdate()
            ->update(['is_active' => false]);

        $statement->forceFill([
            'is_active' => true,
            'published_at' => now(),
        ])->save();
    }
}
