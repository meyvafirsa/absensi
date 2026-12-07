# Panduan Deployment

Dokumen ini menjelaskan cara memasang dan merilis aplikasi di server produksi. Untuk daftar periksa go-live, lihat [Checklist Produksi](CHECKLIST-PRODUKSI.md).

- Domain contoh: `https://absensi.example.com`
- Folder aplikasi contoh: `/var/www/absensi`
- Pengguna web server contoh: `www-data`

---

## 1. Kebutuhan Server

| Komponen | Rekomendasi |
|---|---|
| PHP | 8.3 dengan ekstensi `openssl`, `mbstring`, `dom`, `pdo_mysql`, `gd`, `zip`, `fileinfo` |
| Database | MySQL 8 / MariaDB 10.6+ |
| Web server | Nginx + PHP-FPM |
| Disk | Minimal 5 GB bebas (PDF ±26–30 KB per peserta) |
| HTTPS | Wajib, sertifikat valid |
| Composer | 2.x |
| Node.js | Hanya untuk membangun aset (boleh di mesin lain/CI) |

Tidak diperlukan Redis, queue worker, atau layanan tambahan. Antrian dan cache memakai database.

---

## 2. Deployment Pertama

```bash
# 1. Ambil kode dan dependensi
cd /var/www/absensi
composer install --no-dev --optimize-autoloader

# 2. Bangun aset (boleh dilakukan di CI, lalu unggah public/build)
npm ci
npm run build

# 3. Konfigurasi
cp .env.production.example .env
php artisan key:generate

# 4. Sesuaikan .env: APP_URL, DB_*, TRUSTED_PROXIES, MAIL_*
# 5. Migrasi dan akun awal
php artisan migrate --force
php artisan admin:create
php artisan storage:link

# 6. Impor master Kode Uker (format: uker_code,branch_office)
php artisan office-units:import /path/ke/uker.csv

# 7. Izin folder
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache

# 8. Verifikasi
php artisan system:check --production
```

Impor master Kode Uker dan simpan surat pernyataan melalui panel admin, bukan lewat seeder produksi.

> Aplikasi sengaja menolak dianggap siap jika belum ada admin aktif, surat pernyataan aktif, atau Kode Uker aktif. Ini mencegah QR disebarkan saat peserta tidak bisa menyetujui.

---

## 3. Rilis Berikutnya

Gunakan skrip yang sudah tersedia:

```bash
./scripts/deploy.sh
```

Urutan yang dijalankan:

1. `php artisan down --retry=60`
2. `php artisan migrate --force`
3. `php artisan optimize`
4. `php artisan storage:link` (bila belum ada)
5. `php artisan system:check --production`
6. `php artisan up`

Jika **migrasi gagal**, aplikasi tetap dalam mode maintenance agar tidak melayani permintaan dengan skema database setengah jadi. Perbaiki masalah database, lalu jalankan `php artisan up` secara manual setelah yakin.

Jika langkah lain gagal (mis. pemeriksaan kesiapan), aplikasi dikembalikan ke mode normal agar panel admin tetap bisa diakses untuk perbaikan.

**Sebelum menjalankan skrip**, lakukan backup:

```bash
mysqldump -u <user> -p --single-transaction --triggers \
  --default-character-set=utf8mb4 absensi_surat > backup-$(date +%F-%H%M).sql
tar -czf consents-$(date +%F-%H%M).tar.gz -C storage/app/private consents signatures
```

Skrip tidak membuat backup otomatis karena kredensial dan lokasi penyimpanan berbeda di setiap server.

Jika memakai PHP versi tertentu:

```bash
PHP_BIN=/usr/bin/php8.3 ./scripts/deploy.sh
```

---

## 4. Konfigurasi Nginx

```nginx
server {
    listen 80;
    server_name absensi.example.com;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name absensi.example.com;

    root /var/www/absensi/public;
    index index.php;

    ssl_certificate     /etc/letsencrypt/live/absensi.example.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/absensi.example.com/privkey.pem;

    client_max_body_size 4m;

    add_header X-Content-Type-Options "nosniff" always;
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param HTTPS on;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Catatan:

- Document root **wajib** `public/`, bukan folder proyek.
- `storage/app/private` tidak boleh dapat diakses langsung dari web.
- Jika TLS diterminasi di load balancer, isi `TRUSTED_PROXIES` dengan IP proxy agar aplikasi mengenali HTTPS.
- Header keamanan juga dikirim aplikasi; header Nginx di atas hanya lapisan tambahan.

---

## 5. Setelah Rilis

- [ ] `php artisan system:check --production` lolos tanpa GAGAL.
- [ ] Buka `/` dan `/daftar` lewat HTTPS.
- [ ] Login admin dan buka dashboard.
- [ ] Satu peserta uji menyelesaikan alur sampai PDF terunduh.
- [ ] PDF tidak dapat dibuka tanpa sesi peserta/admin yang sah.
- [ ] Ekspor CSV terbuka di Excel.
- [ ] `storage/logs/laravel.log` tidak memuat data sensitif.
- [ ] Backup database serta folder `consents` dan `signatures` tersimpan di luar server.

---

## 6. Rollback

Jika rilis bermasalah:

1. Kembalikan kode ke versi sebelumnya (git checkout/tag atau salinan rilis).
2. Pulihkan database **hanya jika** migrasi baru tidak kompatibel; hindari rollback database bila data peserta sudah masuk.
3. Jalankan:

```bash
php artisan optimize:clear
php artisan optimize
php artisan system:check --production
php artisan up
```

Jangan menjalankan `migrate:fresh`, `db:wipe`, atau `consents:generate-documents --force` saat rollback.

---

## 7. Masalah Umum

| Gejala | Penyebab | Solusi |
|---|---|---|
| 502 Bad Gateway | PHP-FPM berhenti atau socket salah | Periksa `systemctl status php8.3-fpm` dan `fastcgi_pass` |
| 403 pada semua halaman | Document root menunjuk folder proyek | Arahkan ke `public/` |
| Aset CSS/JS 404 | `public/build` tidak ikut terunggah | Jalankan `npm run build` lalu unggah |
| Logo tidak tampil | `public/storage` belum ada | `php artisan storage:link` |
| Error 500 setelah deploy | Cache lama atau izin folder | `php artisan optimize:clear`, periksa izin `storage` dan `bootstrap/cache` |
| Sesi peserta selalu logout | `SESSION_SECURE_COOKIE=true` diakses lewat HTTP | Gunakan HTTPS atau sesuaikan sementara |
| PDF 404 | Folder `consents` tidak ikut dipulihkan | Ikuti [Latihan Restore](LATIHAN-RESTORE.md) |