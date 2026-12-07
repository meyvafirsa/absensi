# Sistem Persetujuan Surat Pernyataan Digital

Aplikasi web untuk mencatat persetujuan peserta terhadap surat pernyataan acara secara digital. Peserta memindai QR, mengisi identitas, membaca surat, menyetujui, lalu menerima bukti berupa PDF yang tersimpan privat. Panitia memantau, mengekspor, dan mengelola data acara lewat panel admin.

Dibangun dengan **Laravel 12**, PHP 8.3, MySQL/MariaDB, Blade, Bootstrap 5, JavaScript vanilla, dan DomPDF.

---

## Fitur

### Untuk peserta
- Peserta masuk hanya dengan PN lewat form ramah ponsel; identitas tampil otomatis dari data panitia.
- Peserta hanya memasukkan PN (wajib tepat 8 digit angka); Nama, Jabatan, Unit Kerja, dan Branch Office otomatis diambil dari data peserta yang disiapkan panitia.
- Satu surat pernyataan yang berlaku ditampilkan lengkap sebelum menyetujui.
- Tanda tangan peserta digambar langsung di layar ponsel dan dicetak pada PDF.
- Persetujuan menyimpan waktu, IP, dan perangkat.
- PDF surat pernyataan hanya dapat diunduh oleh peserta pemilik sesi.
- Persetujuan ulang otomatis diminta bila panitia memperbarui isi surat.
- Absensi kehadiran mandiri lewat QR terpisah: pindai, masukkan PN, periksa identitas, lalu konfirmasi. Satu peserta hanya tercatat sekali.

### Untuk panitia
- Dashboard ringkasan: total peserta, sudah/belum menyetujui, dan progres persetujuan.
- Data peserta dengan pencarian, filter Unit Kerja, dan filter status.
- Tambah, ubah, dan impor CSV data peserta (PN, Nama, Jabatan, Unit Kerja, Branch Office) untuk deteksi otomatis. PN 6–7 digit dari Excel otomatis dilengkapi nol di depan menjadi 8 digit.
- Ekspor CSV peserta dan persetujuan sesuai filter aktif.
- Master Kode Uker (opsional/referensi): tambah, ubah, aktif/nonaktif, dan impor CSV massal.
- Pengaturan acara: nama, penyelenggara, tanggal, lokasi, kontak, logo kiri/kanan kop surat, logo aplikasi, dan awalan nomor surat.
- Editor satu surat pernyataan: ubah isi, pratinjau, dan simpan. Salinan internal dibuat otomatis agar PDF lama tetap sah.
- Editor surat mendukung subjudul, judul bagian, daftar butir, dan tabel (misalnya 12 poin komitmen) tanpa mengizinkan HTML.
- Unduh PDF peserta dari panel admin dengan verifikasi keaslian (SHA-256).
- Manajemen akun admin dan halaman **Akun Saya** untuk ganti kata sandi.
- Log aktivitas permanen untuk tindakan penting (tanpa menyimpan kata sandi).
- Absensi kehadiran: ringkasan hadir/belum hadir, filter, pencatatan manual oleh panitia, pembatalan, ekspor CSV, dan poster QR absensi terpisah dari QR surat.
- Poster QR siap cetak.

---

## Kebutuhan Server

- PHP **8.3+** dengan ekstensi: `mbstring`, `gd`, `dom`, `fileinfo`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`.
- MySQL 8 atau MariaDB 10.6+.
- Composer 2 dan Node.js 20+ (untuk membangun aset).
- HTTPS wajib di produksi.

---

## Instalasi Lokal

```bash
composer install
cp .env.example .env
php artisan key:generate

# Sesuaikan kredensial database di .env, lalu:
php artisan migrate --seed

# Membuat tautan untuk logo acara (disk public):
php artisan storage:link

# Buat akun admin pertama (kata sandi diketik tersembunyi):
php artisan admin:create

# Impor master Kode Uker (opsional, bisa juga dari panel admin):
php artisan office-units:import database/data/office_units.example.csv --dry-run
php artisan office-units:import database/data/office_units.example.csv

# Bangun aset dan jalankan:
npm install
npm run build
php artisan serve
```

Buka `http://localhost:8000` untuk halaman peserta dan `http://localhost:8000/admin` untuk panel admin.

> Seeder tidak membuat akun admin dengan kata sandi default. Isi `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di `.env` **hanya** jika ingin akun dibuat otomatis saat `migrate --seed`, lalu hapus nilainya setelah selesai.

---

## Perintah Penting

| Perintah | Kegunaan |
|---|---|
| `php artisan test` | Menjalankan seluruh test otomatis. |
| `./vendor/bin/pint --test` | Memeriksa format kode. |
| `./vendor/bin/pint` | Merapikan format kode. |
| `npm run build` | Membangun CSS/JS produksi. |
| `php artisan admin:create` | Membuat akun admin baru. |
| `php artisan qr:sync-url` | Menyamakan `QR_TARGET_URL` dengan IP lokal yang sedang aktif (untuk uji di ponsel). |
| `php artisan office-units:import <file.csv>` | Impor master Kode Uker. |
| `php artisan office-units:import <file.csv> --dry-run` | Validasi CSV tanpa menyimpan. |
| `php artisan consents:generate-documents` | Membuat ulang PDF yang hilang/rusak tanpa mengubah persetujuan. |
| `php artisan consents:verify-documents` | Memeriksa keberadaan dan hash SHA-256 seluruh PDF; `--json` untuk monitoring. |
| `php artisan consents:archive` | Membuat ZIP PDF + manifest untuk arsip pascakegiatan. |
| `php artisan system:check` | Memeriksa kesiapan aplikasi; `--production` untuk pemeriksaan go-live. |
| `php artisan migrate --force` | Menjalankan migrasi di produksi. |
| `php artisan optimize` | Cache config, route, view, dan event (produksi). |
| `php artisan optimize:clear` | Membersihkan seluruh cache. |

---

## Struktur Penting

```
app/Http/Controllers/Participant/   alur peserta (daftar, surat, unduh PDF)
app/Http/Controllers/Admin/         panel admin
app/Http/Requests/                  validasi server-side
app/Models/                         Admin, Participant, Consent, Attendance, StatementVersion, OfficeUnit, EventSetting, ActivityLog
app/Services/                       PDF, QR, impor uker, ekspor CSV, log aktivitas
resources/views/participant/        tampilan peserta
resources/views/admin/              tampilan panel admin
resources/views/pdf/                template PDF surat pernyataan
resources/views/errors/             halaman error 403/404/419/429/500/503
storage/app/private/consents/       PDF asli (privat, tidak dapat diakses langsung)
storage/app/private/backups/        Arsip ZIP pascakegiatan (privat)
tests/Feature/                      test alur peserta, admin, keamanan
docs/                               panduan operasional dan checklist produksi
```

### Alur utama

1. `GET /` — halaman informasi acara.
2. `GET /daftar` → `POST /daftar` — PN dicocokkan dengan data peserta; jika terdaftar sesi dibuat. PN yang tidak terdaftar ditolak dan peserta diminta menghubungi panitia.
3. `GET /surat` → `POST /surat/setujui` — surat aktif ditampilkan dan persetujuan dicatat.
4. PDF dibuat **di dalam transaksi**; bila gagal, persetujuan dibatalkan.
5. `GET /selesai` — bukti persetujuan dan tautan unduh.
6. `GET /dokumen/{consent}` — hanya pemilik sesi peserta; hash SHA-256 diverifikasi.
7. `GET /absensi` → `POST /absensi` → `GET /absensi/konfirmasi` → `POST /absensi/konfirmasi` — alur absensi mandiri, terpisah dari QR surat. `GET /absensi/qr` menyediakan poster QR absensi.

---

## Keamanan & Privasi

- Panel admin memakai guard `admin` terpisah dari pengguna peserta.
- Semua route admin dilindungi `auth:admin` + pemeriksaan status aktif.
- Kata sandi di-hash; tidak pernah ditampilkan kembali atau masuk log.
- PDF disimpan di disk privat `local`; route penyajian file statis untuk disk ini dimatikan.
- Nama file unduhan tidak membocorkan data sensitif.
- CSRF pada seluruh form; validasi dilakukan di server.
- Rate limit terpisah untuk halaman peserta, pengiriman form, persetujuan, dan login admin.
- Header keamanan: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS saat HTTPS.
- Halaman admin serta halaman peserta yang memuat data pribadi/token CSRF memakai `no-store`; halaman admin juga `noindex`.
- ID sesi peserta diperbarui setelah identitas disimpan untuk mencegah session fixation.
- `TRUSTED_PROXIES` dapat diisi agar HTTPS dan IP klien benar saat aplikasi berada di balik reverse proxy.
- Ekspor CSV memakai UTF-8 BOM dan menetralkan formula injection.
- Log aktivitas bersifat read-only dari panel.

---

## Dokumentasi

- [Panduan Operasional](docs/PANDUAN-OPERASIONAL.md) — langkah penggunaan untuk panitia.
- [Panduan Deployment](docs/DEPLOYMENT.md) — pemasangan server, rilis, Nginx, dan rollback.
- [Akses Publik Gratis](docs/AKSES-PUBLIK-GRATIS.md) — membuka aplikasi ke internet dengan Cloudflare Tunnel tanpa biaya.
- [Checklist Produksi](docs/CHECKLIST-PRODUKSI.md) — persiapan server, keamanan, uji terima, dan go-live.
- [Laporan Uji Beban](docs/LAPORAN-UJI-BEBAN.md) — hasil uji kapasitas 1.000 peserta.
- [Latihan Restore Backup](docs/LATIHAN-RESTORE.md) — prosedur dan hasil uji pemulihan database + PDF.

---

## Lisensi

Kode aplikasi ini dibuat untuk kebutuhan internal acara. Laravel dan komponen pihak ketiga mengikuti lisensi masing-masing.