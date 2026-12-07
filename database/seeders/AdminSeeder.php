<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Membuat akun admin awal hanya jika kredensial disediakan melalui env.
     * Tidak ada password default yang ditanam di kode.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (blank($email) || blank($password)) {
            $this->command?->warn(
                'AdminSeeder dilewati: set ADMIN_EMAIL dan ADMIN_PASSWORD untuk membuat akun admin awal.'
            );

            return;
        }

        $admin = Admin::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => env('ADMIN_NAME') ?: 'Administrator',
                'password' => $password,
                'is_active' => true,
            ]
        );

        if ($admin->wasRecentlyCreated) {
            $this->command?->info("Akun admin dibuat: {$admin->email}");
        }
    }
}
