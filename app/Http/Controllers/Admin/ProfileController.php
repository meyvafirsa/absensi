<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminProfileRequest;
use App\Services\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.profile.edit', [
            'admin' => $request->user('admin'),
        ]);
    }

    public function update(
        AdminProfileRequest $request,
        ActivityLogger $logger
    ): RedirectResponse {
        $admin = $request->user('admin');
        $data = $request->validated();

        $before = $admin->only(['name', 'email']);
        $passwordChanged = filled($data['password'] ?? null);

        unset($data['current_password']);

        if (! $passwordChanged) {
            unset($data['password']);
        }

        $admin->update($data);

        $changes = $logger->diff($before, $admin->only(['name', 'email']), ['name', 'email']);

        $logger->log(
            'admin.profile_updated',
            'Memperbarui profil akun sendiri.',
            $admin,
            [
                'changes' => $changes,
                'password_changed' => $passwordChanged,
            ]
        );

        return redirect()
            ->route('admin.profile.edit')
            ->with(
                'success',
                $passwordChanged
                    ? 'Profil dan kata sandi berhasil diperbarui.'
                    : 'Profil berhasil diperbarui.'
            );
    }
}
