# Latihan Restore Backup

Dokumen ini menjelaskan cara menguji bahwa backup database dan PDF persetujuan benar-benar dapat dipulihkan. Latihan ini **wajib** dilakukan di lingkungan terpisah (staging), bukan di server produksi yang sedang melayani peserta.

- Tanggal latihan terakhir: 26 November 2026
- Lingkungan: Laravel 12.74, PHP 8.3.17, MariaDB (XAMPP)
- Data latihan: 5 peserta, 5 persetujuan, 5 PDF, 1 admin, 1 Kode Uker, 1 surat pernyataan

---

## 1. Yang Harus Dibackup

| Komponen | Lokasi | Keterangan |
|---|---|---|
| Database | MySQL/MariaDB | Peserta, persetujuan, surat pernyataan, master uker, admin, log |
| PDF asli | `storage/app/private/consents/` | Dokumen permanen, tidak boleh hilang |
| Tanda tangan peserta | `storage/app/private/signatures/` | Sumber gambar tanda tangan yang tercetak di PDF |
| File aplikasi | folder proyek | Kode, `composer.lock`, `package-lock.json` |
| Konfigurasi | `.env` | Simpan di tempat aman terpisah, **jangan** di dalam repo |
| Branding | `storage/app/public/branding/` | Logo acara (bila sudah diunggah) |

Backup rutin yang disarankan:

```bash
# Database
mysqldump -u <user> -p --single-transaction --triggers \
  --default-character-set=utf8mb4 <nama-database> > backup-$(date +%F).sql

# PDF privat dan tanda tangan
tar -czf consents-$(date +%F).tar.gz -C storage/app/private consents signatures

# Branding
tar -czf branding-$(date +%F).tar.gz -C storage/app/public branding
```

Simpan hasil backup di lokasi **di luar server** (mis. object storage atau disk eksternal). Backup yang hanya ada di server yang sama bukan backup.

> Di XAMPP versi ini, `mysqldump --routines` gagal dengan pesan `Column count of mysql.proc is wrong`. Aplikasi tidak memakai stored procedure/function, jadi cukup jalankan tanpa `--routines` atau perbaiki dengan `mysql_upgrade`.

---

## 2. Langkah Restore

Lakukan di lingkungan bersih agar hasilnya tidak bercampur dengan data lama.

```bash
# 1. Buat database kosong
mysql -u root -e "CREATE DATABASE absensi_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 2. Pulihkan database
mysql -u root absensi_restore < backup-YYYY-MM-DD.sql

# 3. Pulihkan PDF dan tanda tangan
tar -xzf consents-YYYY-MM-DD.tar.gz -C storage/app/private

# 4. Pulihkan branding (jika ada)
tar -xzf branding-YYYY-MM-DD.tar.gz -C storage/app/public
```

Setelah itu:

```bash
# Arahkan .env ke database hasil restore
php artisan optimize:clear
php artisan storage:link      # bila public/storage belum ada
php artisan consents:verify-documents
```

Hal yang **tidak boleh** dijalankan saat restore: `php artisan migrate:fresh`, `db:seed`, atau `consents:generate-documents --force`. Ketiganya dapat mengubah/menimpa data asli.

---

## 3. Verifikasi Wajib

- [ ] Jumlah peserta, persetujuan, dan admin di database hasil restore sama dengan sumber.
- [ ] Hash SHA-256 setiap PDF sama dengan nilai di tabel `consents`.
- [ ] Berkas tanda tangan ada di `storage/app/private/signatures` dan hash-nya sama dengan kolom `signature_sha256`.
- [ ] `php artisan consents:verify-documents` melaporkan **0 bermasalah**.
- [ ] Admin hasil restore dapat login dengan kata sandi lamanya.
- [ ] Dashboard menampilkan angka yang benar.
- [ ] Pencarian dan filter peserta bekerja.
- [ ] PDF dapat diunduh dan diawali `%PDF-`.
- [ ] Ekspor CSV terbuka di Excel dan jumlah barisnya benar.
- [ ] Aplikasi berjalan dengan `APP_DEBUG=false` tanpa error 500.

---

## 4. Hasil Latihan 26 November 2026

| Langkah | Hasil |
|---|---|
| Dump database (5 peserta) | 20 KB |
| Arsip PDF (5 dokumen) | 25 KB |
| Restore database | 0,18 detik |
| Restore berkas PDF | < 0,01 detik |
| Hash PDF sebelum vs sesudah | **identik** (5/5) |
| `consents:verify-documents` | **5 valid, 0 bermasalah** |
| Login admin hasil restore | berhasil |
| Dashboard / daftar peserta | 200, ±0,023 detik |
| Unduh PDF admin | 200, `application/pdf`, 21.641 B, diawali `%PDF-` |
| Ekspor peserta | 200, 984 B |

Latihan dijalankan pada database terpisah (`absensi_restore_src` → `absensi_restore_target`). Database latihan, PDF latihan, dan berkas sementara dihapus setelah pengujian. Data asli tidak berubah.

---

## 5. Jebakan yang Sering Terjadi

| Masalah | Penyebab | Solusi |
|---|---|---|
| PDF 404 setelah restore | Folder `consents` tidak ikut dipulihkan atau izin salah | Pastikan `storage/app/private/consents` ada dan dapat dibaca proses PHP |
| PDF 409 | Hash tidak cocok | Jangan timpa; bandingkan dengan `manifest.csv` arsip, koordinasikan dengan pengelola teknis |
| Admin tidak bisa login | Tabel `admins` tidak ikut ter-dump | Periksa dump memuat semua tabel |
| Semua pengguna logout | `APP_KEY` berbeda dari server asli | Gunakan `APP_KEY` yang sama saat restore |
| Halaman error setelah restore | Cache config/route lama | Jalankan `php artisan optimize:clear` |
| Tabel `mysql.proc` error saat dump | Versi MariaDB tidak cocok dengan sistem table | Jalankan `mysql_upgrade` atau dump tanpa `--routines` |

---

## 6. Setelah Acara

1. Jalankan `php artisan consents:verify-documents`.
2. Jalankan `php artisan consents:archive` dan salin ZIP keluar server.
3. Simpan dump database + arsip PDF + branding di lokasi aman.
4. Catat tanggal, ukuran, dan SHA-256 arsip di buku operasional.
5. Ulangi latihan restore minimal sekali sebelum hari-H dan sekali setelah arsip final dibuat.