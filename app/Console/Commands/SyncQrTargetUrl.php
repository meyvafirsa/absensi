<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class SyncQrTargetUrl extends Command
{
    protected $signature = 'qr:sync-url
                            {--url= : Alamat lengkap, misalnya http://192.168.1.10:8000/daftar}
                            {--port=8000 : Port aplikasi lokal}';

    protected $description = 'Sinkronkan QR_TARGET_URL dengan alamat IP lokal yang sedang aktif';

    public function handle(): int
    {
        $url = $this->option('url') ?: $this->detectUrl();

        if (! $url) {
            $this->error('Tidak dapat mendeteksi IP lokal. Gunakan opsi --url=http://IP:PORT/daftar.');

            return self::FAILURE;
        }

        $path = base_path('.env');

        if (! is_file($path) || ! is_writable($path)) {
            $this->error('File .env tidak ditemukan atau tidak dapat ditulis.');

            return self::FAILURE;
        }

        $contents = (string) file_get_contents($path);

        if (preg_match('/^QR_TARGET_URL=.*$/m', $contents) === 1) {
            $contents = (string) preg_replace('/^QR_TARGET_URL=.*$/m', 'QR_TARGET_URL='.$url, $contents, 1);
        } else {
            $contents = rtrim($contents).PHP_EOL.'QR_TARGET_URL='.$url.PHP_EOL;
        }

        file_put_contents($path, $contents);

        Artisan::call('config:clear');

        $this->info('QR_TARGET_URL diperbarui menjadi:');
        $this->line('  '.$url);
        $this->newLine();
        $this->comment('Buka /qr di panel admin dan cetak ulang poster QR.');
        $this->comment('Pastikan ponsel berada di jaringan yang sama.');

        return self::SUCCESS;
    }

    private function detectUrl(): ?string
    {
        $ip = $this->detectIp();

        if ($ip === null) {
            return null;
        }

        return 'http://'.$ip.':'.$this->option('port').'/daftar';
    }

    private function detectIp(): ?string
    {
        foreach (['en0', 'en1'] as $interface) {
            $ip = trim((string) @shell_exec('ipconfig getifaddr '.$interface.' 2>/dev/null'));

            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                return $ip;
            }
        }

        $host = gethostbyname(gethostname());

        return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? $host : null;
    }
}
