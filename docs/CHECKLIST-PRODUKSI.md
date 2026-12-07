# Checklist Produksi & Go-Live

Dokumen ini untuk pengelola teknis yang memasang aplikasi di server. Kerjakan berurutan dan centang setiap butir.

---

## 1. Kebutuhan Server

- [ ] PHP **8.3+** dengan ekstensi `mbstring`, `gd`, `dom`, `fileinfo`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`.
- [ ] MySQL 8 / MariaDB 10.6+.
- [ ] Composer 2.
- [ ] Node.js 20+ (boleh hanya di CI/lokal; hasil `public/build` ikut dideploy).
- [ ] Web server (Nginx/Apache) dengan **document root ke folder `public/`**.
- [ ] HTTPS dengan sertifikat valid.
- [ ] Ruang disk cukup untuk PDF (perkiraan ±30–60 KB per peserta) + cadangan.
- [ ] Waktu server sinkron (NTP) dan timezone `Asia/Jakarta`.

---

## 2. Deploy Aplikasi

```bash
git clone <repo> /var/www/absensi
cd /var/www/absensi
composer install --no-dev --optimize-autoloader
cp .env.production.example .env
php artisan key:generate
```

Bangun aset:

```bash
npm ci
npm run build
```

Atau bangun di CI lalu salin folder `public/build`.

Atur izin (sesuaikan user PHP-FPM, contoh `www-data`):

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod 775 {} \;
sudo find storage bootstrap/cache -type f -exec chmod 664 {} \;
```

> Folder `storage/app/private/consents` dan `storage/app/private/signatures` **tidak boleh** berada di bawah `public/` dan tidak boleh disajikan langsung oleh web server.

---

## 3. Konfigurasi `.env` Produksi

```dotenv
APP_NAME="Sistem Persetujuan Surat Pernyataan"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://absensi.example.com
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id

LOG_CHANNEL=stack
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=absensi_surat
DB_USERNAME=absensi_app
DB_PASSWORD=<kata-sandi-kuat>

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax

FILESYSTEM_DISK=local
CACHE_STORE=database
QUEUE_CONNECTION=database

# Kosongkan bila server terhubung langsung ke internet.
# Isi IP proxy/load balancer, dipisahkan koma, jika TLS diterminasi di proxy.
TRUSTED_PROXIES=
```

Checklist:
- [ ] `APP_ENV=production`, `APP_DEBUG=false`.
- [ ] `APP_URL` memakai **https** dan domain final (tanpa garis miring di akhir).
- [ ] `APP_KEY` unik dan sudah di-backup.
- [ ] `SESSION_SECURE_COOKIE=true` karena HTTPS.
- [ ] `QUEUE_CONNECTION=database` konsisten dengan template; aplikasi tidak memakai job antrean sehingga worker tidak diperlukan.
- [ ] Kredensial database bukan `root`; beri hak minimum (SELECT/INSERT/UPDATE/DELETE + migrations).
- [ ] Tidak ada kredensial contoh yang tertinggal.
- [ ] `APP_KEY` dibuat di server dan disimpan di tempat aman; jangan memakai kunci pengembangan.

---

## 4. Database & Data Awal

```bash
php artisan migrate --force
php artisan storage:link
```

- [ ] Migrasi selesai tanpa error.
- [ ] Tautan `public/storage` menuju `storage/app/public` (untuk logo).
- [ ] **Jangan** menjalankan `db:seed` di produksi kecuali memang ingin membuat data contoh.
- [ ] Buat akun admin:

```bash
php artisan admin:create
```

- [ ] Isi **Pengaturan Acara** (nama, tanggal, lokasi, penyelenggara, kontak, logo kiri/kanan kop surat, logo aplikasi, awalan surat).
- [ ] Impor **master Kode Uker asli**:

```bash
php artisan office-units:import data-uker.csv --dry-run
php artisan office-units:import data-uker.csv
```

- [ ] Simpan surat pernyataan dengan **teks final** dan pastikan tampil di `/surat`.

---

## 5. Optimasi & Build

```bash
php artisan optimize
php artisan about
```

- [ ] `config:cache`, `route:cache`, `view:cache` berhasil.
- [ ] `php artisan route:list` menampilkan route tanpa error.
- [ ] Tidak ada route `storage.local` (PDF privat tidak disajikan langsung).
- [ ] OPcache PHP aktif.
- [ ] `php artisan system:check --production` lolos tanpa **GAGAL**.

Saat mengubah kode/konfigurasi di produksi:

```bash
php artisan optimize:clear
php artisan optimize
```

Untuk rilis rutin, gunakan `./scripts/deploy.sh` seperti dijelaskan di [Panduan Deployment](DEPLOYMENT.md).

---

## 6. Web Server & HTTPS

Contoh Nginx:

```nginx
server {
    listen 443 ssl http2;
    server_name absensi.example.com;

    root /var/www/absensi/public;
    index index.php;

    ssl_certificate     /etc/letsencrypt/live/absensi.example.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/absensi.example.com/privkey.pem;

    client_max_body_size 4m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}

server {
    listen 80;
    server_name absensi.example.com;
    return 301 https://$host$request_uri;
}
```

- [ ] HTTP dialihkan ke HTTPS.
- [ ] `public/` adalah satu-satunya document root.
- [ ] File `.env`, `composer.json`, dan folder `storage/` tidak dapat diakses dari web.
- [ ] PHP upload limit minimal 4 MB (logo maksimal 2 MB).
- [ ] Halaman error menampilkan halaman branded, bukan stack trace.
- [ ] Jika HTTPS diterminasi di load balancer/proxy, isi `TRUSTED_PROXIES` dengan IP proxy (contoh `10.0.0.10`) agar aplikasi mengenali HTTPS dan IP klien asli (HSTS, URL aman, serta rate limit per IP bekerja benar). Jangan memakai `*` di server publik.
- [ ] Halaman `/daftar`, `/surat`, `/selesai`, dan `/dokumen/*` mengirim `Cache-Control: no-store` (data pribadi dan token CSRF tidak disimpan cache).

---

## 7. Keamanan

- [ ] `APP_DEBUG=false`; buka URL tidak ada → halaman 404 branded.
- [ ] Respons HTTPS memiliki `Strict-Transport-Security`.
- [ ] Respons memiliki `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, dan `Permissions-Policy`.
- [ ] Halaman `/admin` mengirim `Cache-Control: no-store` dan `X-Robots-Tag: noindex`.
- [ ] `/storage/consents/<file>.pdf` **tidak bisa** diakses langsung (harus 404).
- [ ] Berkas tanda tangan di `storage/app/private/signatures` tidak dapat diakses lewat URL mana pun.
- [ ] PDF hanya bisa diunduh pemilik sesi peserta; admin lewat route admin.
- [ ] Login admin dibatasi 5 percobaan/menit per email+IP.
- [ ] Setiap panitia punya akun sendiri; akun lama dinonaktifkan.
- [ ] Log aktivitas tidak berisi kata sandi.
- [ ] `php artisan admin:create` tidak meninggalkan akun uji.
- [ ] Database dan folder PDF di-backup terenkripsi.
- [ ] Server email tidak diperlukan; aplikasi tidak mengirim email.

---

## 8. Uji Terima (Lakukan di Staging/Produksi Sebelum Acara)

Gunakan satu peserta uji yang disepakati, lalu koordinasikan pembersihannya dengan pengelola teknis.

**Alur peserta**
- [ ] Pindai QR dari ponsel → halaman `/daftar` terbuka.
- [ ] Isi identitas; pilih Kode Uker → Kantor Cabang terisi otomatis.
- [ ] Surat pernyataan tampil lengkap dan terbaca di ponsel, termasuk kop dan kedua logo.
- [ ] Gambar tanda tangan dengan jari → tombol **Saya Setuju** baru aktif setelah centang + tanda tangan.
- [ ] Setujui → halaman selesai menampilkan nomor referensi.
- [ ] Unduh PDF → isi sesuai surat, kedua logo tampil, dan tanda tangan tercetak.
- [ ] Buka tautan PDF di jendela incognito → tidak bisa diakses (sesi bukan pemilik).
- [ ] Coba kirim form tanpa centang persetujuan → ditolak dengan pesan jelas.
- [ ] Coba kirim form dengan centang tetapi tanpa tanda tangan → ditolak dengan pesan jelas.

**Panel admin**
- [ ] Dashboard menghitung peserta dan persetujuan dengan benar.
- [ ] Pencarian dan filter peserta bekerja.
- [ ] Ekspor peserta & persetujuan terbuka di Excel; jumlah baris sesuai filter.
- [ ] PDF dapat diunduh admin dan lolos verifikasi.
- [ ] Tambah/nonaktifkan admin; akun nonaktif tidak bisa masuk.
- [ ] Log aktivitas mencatat login, perubahan, dan ekspor.
- [ ] Uker terakhir tidak bisa dinonaktifkan.
- [ ] Perubahan surat langsung berlaku; bila sudah ada persetujuan, peserta diminta menyetujui ulang tanpa istilah versi.
- [ ] PDF dan persetujuan lama tetap dapat dibuka setelah surat diubah.

**Ketahanan**
- [ ] Halaman 404, 419, 429 tampil rapi.
- [ ] Restart PHP-FPM → aplikasi tetap normal.
- [ ] Uji restore backup database + folder `consents` di lingkungan terpisah (ikuti `docs/LATIHAN-RESTORE.md`).
- [ ] Uji beban paralel di staging dengan volume mendekati 1.000 peserta (lihat `docs/LAPORAN-UJI-BEBAN.md` untuk baseline).
- [ ] Cek log server tidak memuat data sensitif.

---

## 9. Hari-H Acara

- [ ] Jalankan `php artisan down --secret="<token-panitia>"` hanya jika perlu maintenance; akhiri dengan `php artisan up`.
- [ ] Pantau Dashboard dan Log Aktivitas secara berkala.
- [ ] Pantau ruang disk (`df -h`) dan ukuran `storage/logs`.
- [ ] Jangan mengubah isi surat atau menonaktifkan uker tanpa alasan mendesak.
- [ ] Siapkan nomor kontak panitia teknis untuk kendala PDF/login.

---

## 10. Setelah Acara

- [ ] Ekspor peserta & persetujuan (CSV).
- [ ] Backup database:

```bash
mysqldump --single-transaction --routines --triggers absensi_surat > absensi_surat-$(date +%F).sql
```

- [ ] Backup folder PDF privat dan tanda tangan:

```bash
tar -czf consents-$(date +%F).tar.gz -C storage/app/private consents signatures
```

- [ ] Periksa integritas seluruh dokumen:

```bash
php artisan consents:verify-documents
```

- [ ] Buat arsip PDF + manifest untuk disimpan terpisah:

```bash
php artisan consents:archive
```

- [ ] Salin ZIP dari `storage/app/private/backups/` ke lokasi aman di luar server.
- [ ] Simpan ekspor, dump database, dan arsip PDF di lokasi aman terpisah dari server.
- [ ] Periksa Log Aktivitas.
- [ ] Nonaktifkan akun admin yang tidak lagi bertugas.
- [ ] Tentukan masa retensi data sesuai kebijakan organisasi; jangan menghapus bukti persetujuan tanpa persetujuan resmi.

---

## 11. Rollback & Pemulihan

Jika deploy baru bermasalah:

```bash
php artisan down
# kembalikan kode ke versi sebelumnya
composer install --no-dev --optimize-autoloader
php artisan migrate --force      # hanya bila rollback kompatibel
php artisan optimize:clear
php artisan optimize
php artisan up
```

Jika database perlu dipulihkan:

1. Aktifkan maintenance mode.
2. Restore dump database.
3. Restore folder `storage/app/private/consents` dan `storage/app/private/signatures` dari backup **pada waktu yang sama**.
4. Jalankan `php artisan consents:generate-documents` hanya untuk file yang hilang.
5. Jalankan `php artisan consents:verify-documents` dan pastikan 0 bermasalah.
6. Uji unduh PDF beberapa peserta, lalu `php artisan up`.

> Jangan mencampur database lama dengan folder PDF baru. Keduanya harus dipulihkan bersama agar hash dokumen cocok.

---

## 12. Informasi yang Masih Dibutuhkan Sebelum Go-Live

- [ ] **CSV master Kode Uker asli** (kode + nama kantor cabang).
- [ ] **Teks final surat pernyataan** beserta judulnya.
- [ ] **Identitas acara**: nama, penyelenggara, tanggal, lokasi, kontak, logo kiri/kanan kop surat.
- [ ] **Domain produksi** dan sertifikat HTTPS.
- [ ] **Daftar panitia** yang membutuhkan akun admin.
- [ ] **Kebijakan retensi** data peserta dan dokumen.