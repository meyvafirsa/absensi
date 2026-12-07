<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create
                            {email? : Email admin}
                            {--name= : Nama admin}';

    protected $description = 'Membuat akun admin baru dengan kata sandi yang diketik secara tersembunyi';

    public function handle(): int
    {
        $email = Str::lower(trim((string) ($this->argument('email') ?: $this->ask('Email admin'))));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Format email tidak valid.');

            return self::FAILURE;
        }

        if (Admin::query()->where('email', $email)->exists()) {
            $this->error("Email {$email} sudah terdaftar.");

            return self::FAILURE;
        }

        $name = trim((string) ($this->option('name') ?: $this->ask('Nama admin', 'Administrator')));

        if ($name === '') {
            $name = 'Administrator';
        }

        $password = (string) $this->secret('Kata sandi (minimal 8 karakter)');

        if (strlen($password) < 8) {
            $this->error('Kata sandi minimal 8 karakter.');

            return self::FAILURE;
        }

        if ($password !== (string) $this->secret('Ulangi kata sandi')) {
            $this->error('Konfirmasi kata sandi tidak cocok.');

            return self::FAILURE;
        }

        Admin::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ]);

        $this->info("Akun admin berhasil dibuat: {$email}");

        return self::SUCCESS;
    }
}
