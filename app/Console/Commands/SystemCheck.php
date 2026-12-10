<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\EventSetting;
use App\Models\OfficeUnit;
use App\Models\StatementVersion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SystemCheck extends Command
{
    protected $signature = 'system:check
                            {--production : Periksa juga pengaturan khusus produksi (HTTPS, debug, cache)}
                            {--json : Tampilkan hasil dalam format JSON}';

    protected $description = 'Memeriksa kesiapan aplikasi: konfigurasi, database, data wajib, penyimpanan, dan ruang disk';

    /** @var list<array{name: string, status: string, detail: string}> */
    private array $checks = [];

    private bool $databaseAvailable = false;

    public function handle(): int
    {
        $this->checkApplication();
        $this->checkExtensions();
        $this->checkDatabase();
        $this->checkReadiness();
        $this->checkStorage();
        $this->checkDiskSpace();

        if ($this->option('production')) {
            $this->checkProduction();
        }

        $failures = $this->countByStatus('fail');
        $warnings = $this->countByStatus('warn');

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'ok' => $failures === 0,
                'failures' => $failures,
                'warnings' => $warnings,
                'checks' => $this->checks,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        } else {
            $this->table(
                ['Pemeriksaan', 'Status', 'Keterangan'],
                array_map(fn (array $check) => [
                    $check['name'],
                    $this->statusLabel($check['status']),
                    $check['detail'],
                ], $this->checks)
            );

            if ($failures > 0) {
                $this->error(sprintf('%d masalah harus diperbaiki, %d peringatan.', $failures, $warnings));
            } elseif ($warnings > 0) {
                $this->warn(sprintf('Tidak ada masalah. %d peringatan sebaiknya ditinjau.', $warnings));
            } else {
                $this->info('Semua pemeriksaan lolos. Aplikasi siap digunakan.');
            }
        }

        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function checkApplication(): void
    {
        $key = (string) config('app.key');

        $this->record(
            'APP_KEY',
            $key !== '' ? 'ok' : 'fail',
            $key !== '' ? 'Terisi.' : 'Kosong. Jalankan php artisan key:generate.'
        );

        $this->record(
            'Zona waktu',
            config('app.timezone') === 'Asia/Jakarta' ? 'ok' : 'warn',
            'Nilai saat ini: '.config('app.timezone')
        );

        $this->record(
            'Mode maintenance',
            app()->isDownForMaintenance() ? 'warn' : 'ok',
            app()->isDownForMaintenance()
                ? 'Aplikasi sedang down. Jalankan php artisan up setelah selesai.'
                : 'Aplikasi aktif.'
        );
    }

    private function checkExtensions(): void
    {
        $required = [
            'openssl' => 'wajib untuk enkripsi Laravel',
            'mbstring' => 'wajib untuk teks dan validasi',
            'dom' => 'wajib untuk DomPDF',
            'pdo_mysql' => 'wajib untuk MySQL/MariaDB',
        ];

        $missing = array_keys(array_filter(
            $required,
            fn (string $reason, string $extension) => ! extension_loaded($extension),
            ARRAY_FILTER_USE_BOTH
        ));

        $this->record(
            'Ekstensi PHP wajib',
            $missing === [] ? 'ok' : 'fail',
            $missing === []
                ? 'openssl, mbstring, dom, pdo_mysql tersedia.'
                : 'Belum tersedia: '.implode(', ', $missing)
        );

        $optional = [
            'gd' => 'gambar pada PDF',
            'zip' => 'arsip pascakegiatan',
            'fileinfo' => 'deteksi tipe berkas unggahan',
        ];

        $missingOptional = [];
        foreach ($optional as $extension => $reason) {
            if (! extension_loaded($extension)) {
                $missingOptional[] = $extension.' ('.$reason.')';
            }
        }

        $this->record(
            'Ekstensi PHP pendukung',
            $missingOptional === [] ? 'ok' : 'warn',
            $missingOptional === []
                ? 'gd, zip, fileinfo tersedia.'
                : 'Belum tersedia: '.implode(', ', $missingOptional)
        );
    }

    private function checkDatabase(): void
    {
        try {
            DB::select('select 1');
        } catch (Throwable $exception) {
            $this->record('Koneksi database', 'fail', 'Gagal terhubung: '.$this->shortMessage($exception));

            return;
        }

        $this->record('Koneksi database', 'ok', 'Terhubung ke '.config('database.default').'.');
        $this->databaseAvailable = true;

        if (! Schema::hasTable('migrations')) {
            $this->record('Migrasi', 'fail', 'Tabel migrations belum ada. Jalankan php artisan migrate --force.');

            return;
        }

        $files = collect(app('migrator')->getMigrationFiles(database_path('migrations')))->keys();
        $ran = DB::table('migrations')->pluck('migration');
        $pending = $files->diff($ran);

        $this->record(
            'Migrasi',
            $pending->isEmpty() ? 'ok' : 'fail',
            $pending->isEmpty()
                ? 'Semua migrasi sudah dijalankan.'
                : $pending->count().' migrasi belum dijalankan. Jalankan php artisan migrate --force.'
        );
    }

    private function checkReadiness(): void
    {
        if (! $this->databaseAvailable) {
            $this->record(
                'Data wajib',
                'fail',
                'Tidak dapat diperiksa karena database tidak terhubung. Perbaiki koneksi database terlebih dahulu.'
            );

            return;
        }

        $activeVersions = StatementVersion::query()->active()->count();

        $this->record(
            'Lembar Komitmen aktif',
            $activeVersions === 1 ? 'ok' : 'fail',
            match (true) {
                $activeVersions === 1 => 'Lembar Komitmen aktif tersedia.',
                $activeVersions === 0 => 'Belum ada Lembar Komitmen aktif. Peserta tidak dapat menyetujui.',
                default => 'Ada '.$activeVersions.' Lembar Komitmen aktif. Harus tepat satu.',
            }
        );

        $activeAdmins = Admin::query()->where('is_active', true)->count();

        $this->record(
            'Akun admin aktif',
            $activeAdmins > 0 ? 'ok' : 'fail',
            $activeAdmins > 0
                ? $activeAdmins.' akun admin aktif.'
                : 'Belum ada admin aktif. Jalankan php artisan admin:create.'
        );

        $activeUnits = Schema::hasTable('office_units')
            ? OfficeUnit::query()->where('is_active', true)->count()
            : 0;

        $this->record(
            'Master Kode Uker',
            $activeUnits > 0 ? 'ok' : 'warn',
            $activeUnits > 0
                ? $activeUnits.' Kode Uker aktif.'
                : 'Belum ada Kode Uker aktif. Master ini opsional karena peserta mengisi Unit Kerja sendiri.'
        );

        $hasEvent = Schema::hasTable('event_settings') && EventSetting::query()->exists();

        $this->record(
            'Identitas acara',
            $hasEvent ? 'ok' : 'warn',
            $hasEvent
                ? 'Identitas acara sudah diisi.'
                : 'Belum diisi. Lengkapi lewat panel admin sebelum QR disebarkan.'
        );
    }

    private function checkStorage(): void
    {
        $directories = [
            'storage/framework/cache' => storage_path('framework/cache'),
            'storage/framework/sessions' => storage_path('framework/sessions'),
            'storage/framework/views' => storage_path('framework/views'),
            'storage/logs' => storage_path('logs'),
            'penyimpanan privat' => storage_path('app/private'),
        ];

        $unwritable = [];

        foreach ($directories as $label => $path) {
            if (! is_dir($path) || ! $this->canWrite($path)) {
                $unwritable[] = $label;
            }
        }

        $this->record(
            'Izin folder',
            $unwritable === [] ? 'ok' : 'fail',
            $unwritable === []
                ? 'Semua folder dapat ditulis proses PHP.'
                : 'Tidak dapat ditulis: '.implode(', ', $unwritable)
        );

        $consentDirectory = storage_path('app/private/consents');

        $this->record(
            'Folder PDF privat',
            is_dir($consentDirectory) ? 'ok' : 'warn',
            is_dir($consentDirectory)
                ? 'Tersedia di storage/app/private/consents.'
                : 'Belum ada. Folder dibuat otomatis saat persetujuan pertama.'
        );

        $link = public_path('storage');

        $this->record(
            'Tautan public/storage',
            is_link($link) || is_dir($link) ? 'ok' : 'warn',
            is_link($link) || is_dir($link)
                ? 'Tersedia.'
                : 'Belum ada. Jalankan php artisan storage:link agar logo acara tampil.'
        );
    }

    private function checkDiskSpace(): void
    {
        $free = @disk_free_space(storage_path());

        if ($free === false) {
            $this->record('Ruang disk', 'warn', 'Tidak dapat dibaca.');

            return;
        }

        $gigabytes = $free / 1073741824;

        $this->record(
            'Ruang disk',
            match (true) {
                $gigabytes < 1 => 'fail',
                $gigabytes < 5 => 'warn',
                default => 'ok',
            },
            'Tersisa '.number_format($gigabytes, 2, ',', '.').' GB di partisi penyimpanan.'
        );
    }

    private function checkProduction(): void
    {
        $this->record(
            'APP_ENV',
            app()->environment('production') ? 'ok' : 'fail',
            'Nilai saat ini: '.app()->environment()
        );

        $this->record(
            'APP_DEBUG',
            config('app.debug') === false ? 'ok' : 'fail',
            config('app.debug') ? 'Aktif. Matikan di produksi agar detail error tidak bocor.' : 'Nonaktif.'
        );

        $url = (string) config('app.url');
        $host = parse_url($url, PHP_URL_HOST) ?: '';

        $this->record(
            'APP_URL',
            str_starts_with($url, 'https://') && ! in_array($host, ['localhost', '127.0.0.1'], true) ? 'ok' : 'fail',
            'Nilai saat ini: '.$url
        );

        $this->record(
            'Cookie sesi aman',
            config('session.secure') === true ? 'ok' : 'fail',
            config('session.secure')
                ? 'SESSION_SECURE_COOKIE=true.'
                : 'Set SESSION_SECURE_COOKIE=true agar cookie hanya dikirim lewat HTTPS.'
        );

        $level = $this->logLevel();

        $this->record(
            'Level log',
            $level === 'debug' ? 'warn' : 'ok',
            'Level saat ini: '.$level
        );

        $this->record(
            'Cache konfigurasi',
            app()->configurationIsCached() ? 'ok' : 'warn',
            app()->configurationIsCached() ? 'Aktif.' : 'Jalankan php artisan optimize sebelum go-live.'
        );

        $this->record(
            'Cache route',
            app()->routesAreCached() ? 'ok' : 'warn',
            app()->routesAreCached() ? 'Aktif.' : 'Jalankan php artisan optimize sebelum go-live.'
        );
    }

    private function logLevel(): string
    {
        $channel = (string) config('logging.default');
        $level = config('logging.channels.'.$channel.'.level');

        if (is_string($level) && $level !== '') {
            return $level;
        }

        $nested = config('logging.channels.'.$channel.'.channels');

        if (is_array($nested)) {
            foreach ($nested as $nestedChannel) {
                $nestedLevel = config('logging.channels.'.$nestedChannel.'.level');

                if (is_string($nestedLevel) && $nestedLevel !== '') {
                    return $nestedLevel;
                }
            }
        }

        return 'default';
    }

    private function canWrite(string $directory): bool
    {
        $probe = $directory.'/.healthcheck-'.bin2hex(random_bytes(4));

        try {
            if (@file_put_contents($probe, 'ok') === false) {
                return false;
            }
        } finally {
            if (is_file($probe)) {
                @unlink($probe);
            }
        }

        return true;
    }

    private function record(string $name, string $status, string $detail): void
    {
        $this->checks[] = [
            'name' => $name,
            'status' => $status,
            'detail' => $detail,
        ];
    }

    private function countByStatus(string $status): int
    {
        return count(array_filter($this->checks, fn (array $check) => $check['status'] === $status));
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'ok' => 'OK',
            'warn' => 'PERINGATAN',
            default => 'GAGAL',
        };
    }

    private function shortMessage(Throwable $exception): string
    {
        $message = preg_replace('/\s+/', ' ', $exception->getMessage()) ?: 'tanpa pesan';

        return mb_strimwidth($message, 0, 160, '…');
    }
}
