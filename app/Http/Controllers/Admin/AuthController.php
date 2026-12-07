<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use App\Services\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('admin.auth.login');
    }

    public function store(LoginRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::guard('admin')->attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak cocok.',
            ]);
        }

        $admin = Auth::guard('admin')->user();

        if (! $admin->is_active) {
            Auth::guard('admin')->logout();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Akun admin tidak aktif. Silakan hubungi administrator.',
            ]);
        }

        // Cegah session fixation setelah autentikasi berhasil.
        $request->session()->regenerate();

        $admin->forceFill(['last_login_at' => now()])->save();

        $logger->log('admin.login', 'Masuk ke panel admin.', $admin);

        return redirect()
            ->intended(route('admin.dashboard'))
            ->with('success', 'Selamat datang, '.$admin->name.'.');
    }

    public function destroy(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();

        if ($admin) {
            $logger->log('admin.logout', 'Keluar dari panel admin.', $admin);
        }

        Auth::guard('admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('admin.login')
            ->with('info', 'Anda telah keluar dari dashboard.');
    }
}
