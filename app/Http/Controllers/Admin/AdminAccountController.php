<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminAccountRequest;
use App\Models\Admin;
use App\Services\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminAccountController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q')),
            'status' => (string) $request->query('status'),
        ];

        $admins = Admin::query()
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';

                $query->where(function (Builder $inner) use ($term): void {
                    $inner->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when($filters['status'] === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when($filters['status'] === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.admins.index', [
            'admins' => $admins,
            'filters' => $filters,
            'hasFilter' => $filters['q'] !== '' || in_array($filters['status'], ['active', 'inactive'], true),
            'activeCount' => Admin::query()->where('is_active', true)->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.admins.create');
    }

    public function store(AdminAccountRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $admin = Admin::query()->create($request->validated());

        $logger->log(
            'admin.created',
            'Membuat akun admin '.$admin->email.'.',
            $admin,
            ['is_active' => $admin->is_active]
        );

        return redirect()
            ->route('admin.admins.index')
            ->with('success', 'Akun admin '.$admin->email.' berhasil dibuat.');
    }

    public function edit(Admin $admin): View
    {
        return view('admin.admins.edit', compact('admin'));
    }

    public function update(
        AdminAccountRequest $request,
        Admin $admin,
        ActivityLogger $logger
    ): RedirectResponse {
        $actor = $request->user('admin');
        $data = $request->validated();

        if ($admin->is($actor) && ! $data['is_active']) {
            throw ValidationException::withMessages([
                'is_active' => 'Anda tidak dapat menonaktifkan akun sendiri.',
            ]);
        }

        $before = $admin->only(['name', 'email', 'is_active']);
        $passwordChanged = filled($data['password'] ?? null);

        if (! $passwordChanged) {
            unset($data['password']);
        }

        $admin->update($data);

        $changes = $logger->diff($before, $admin->only(['name', 'email', 'is_active']), [
            'name', 'email', 'is_active',
        ]);

        $logger->log(
            'admin.updated',
            'Memperbarui akun admin '.$admin->email.'.',
            $admin,
            [
                'changes' => $changes,
                'password_changed' => $passwordChanged,
            ]
        );

        return redirect()
            ->route('admin.admins.index')
            ->with('success', 'Akun admin '.$admin->email.' berhasil diperbarui.');
    }

    public function toggle(Admin $admin, Request $request, ActivityLogger $logger): RedirectResponse
    {
        $actor = $request->user('admin');

        $admin = DB::transaction(function () use ($admin, $actor): Admin|RedirectResponse {
            $admin = Admin::query()->lockForUpdate()->findOrFail($admin->getKey());

            if ($admin->is($actor)) {
                return redirect()
                    ->route('admin.admins.index')
                    ->with('error', 'Anda tidak dapat mengubah status akun sendiri.');
            }

            $activeIds = Admin::query()
                ->where('is_active', true)
                ->lockForUpdate()
                ->pluck('id');

            if ($admin->is_active && $activeIds->count() <= 1) {
                return redirect()
                    ->route('admin.admins.index')
                    ->with('error', 'Minimal satu akun admin harus tetap aktif.');
            }

            $admin->update(['is_active' => ! $admin->is_active]);

            return $admin;
        });

        if ($admin instanceof RedirectResponse) {
            return $admin;
        }

        $action = $admin->is_active ? 'admin.activated' : 'admin.deactivated';

        $logger->log(
            $action,
            ($admin->is_active ? 'Mengaktifkan' : 'Menonaktifkan').' akun admin '.$admin->email.'.',
            $admin
        );

        return redirect()
            ->route('admin.admins.index')
            ->with(
                'success',
                'Akun admin '.$admin->email.' '
                .($admin->is_active ? 'diaktifkan' : 'dinonaktifkan').'.'
            );
    }

    /**
     * Menghapus akun admin secara permanen. Akun sendiri dan akun aktif
     * terakhir tidak boleh dihapus. Log aktivitas tetap tersimpan.
     */
    public function destroy(Admin $admin, Request $request, ActivityLogger $logger): RedirectResponse
    {
        $actor = $request->user('admin');

        $result = DB::transaction(function () use ($admin, $actor): Admin|string {
            $admin = Admin::query()->lockForUpdate()->findOrFail($admin->getKey());

            if ($admin->is($actor)) {
                return 'self';
            }

            $activeCount = Admin::query()
                ->where('is_active', true)
                ->lockForUpdate()
                ->count();

            if ($admin->is_active && $activeCount <= 1) {
                return 'last';
            }

            $admin->delete();

            return $admin;
        });

        if ($result === 'self') {
            return redirect()
                ->route('admin.admins.index')
                ->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($result === 'last') {
            return redirect()
                ->route('admin.admins.index')
                ->with('error', 'Minimal satu akun admin harus tetap aktif. Aktifkan akun lain terlebih dahulu.');
        }

        $logger->log(
            'admin.deleted',
            'Menghapus akun admin '.$result->email.' ('.$result->name.').',
            null,
            ['email' => $result->email, 'name' => $result->name, 'is_active' => $result->is_active]
        );

        return redirect()
            ->route('admin.admins.index')
            ->with('success', 'Akun admin '.$result->email.' dihapus.');
    }
}
