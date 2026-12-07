# Akses Publik Gratis (Cloudflare Quick Tunnel)

Panduan ini membuat aplikasi dapat diakses dari internet lewat HTTPS tanpa
biaya dan tanpa akun Cloudflare. Caranya menjalankan aplikasi di laptop ini
lalu membukanya ke publik dengan Cloudflare Quick Tunnel.

Cocok untuk acara kecil (±200 peserta) saat laptop tetap menyala dan
terhubung internet. Ini bukan hosting permanen: URL berubah setiap tunnel
dijalankan ulang dan tidak ada jaminan ketersediaan (SLA).

## Ringkasan

| Item | Detail |
|---|---|
| Biaya | Rp0 |
| Akun | Tidak perlu |
| HTTPS | Ya, otomatis |
| URL | `https://<acak>.trycloudflare.com` |
| Syarat | Laptop menyala, online, aplikasi berjalan |
| Penyimpanan | Tetap di laptop (`storage/app/private`) |
| Database | Tetap MySQL/MariaDB lokal |

## Menjalankan

```bash
cd /Users/firsameyva/Documents/absensi
./scripts/tunnel.sh
```

Contoh keluaran:

```text
[tunnel] URL publik : https://contoh-acak-kata.trycloudflare.com
[tunnel] Peserta    : https://contoh-acak-kata.trycloudflare.com/daftar
[tunnel] Absensi    : https://contoh-acak-kata.trycloudflare.com/absensi
[tunnel] Admin      : https://contoh-acak-kata.trycloudflare.com/admin/login
[tunnel] QR sudah diarahkan ke https://contoh-acak-kata.trycloudflare.com/daftar; QR absensi mengikuti https://contoh-acak-kata.trycloudflare.com/absensi.
[tunnel] Cetak ulang poster di /qr dan /absensi/qr. Biarkan laptop menyala.
```

Skrip melakukan:

1. Menjalankan `php artisan serve` dengan 8 worker bila server belum hidup.
2. Membuka Cloudflare Quick Tunnel ke `http://127.0.0.1:8000`.
3. Menunggu tunnel benar-benar dapat diakses.
4. Menyamakan `APP_URL` dan `QR_TARGET_URL` dengan URL tunnel.
5. Mencegah laptop tidur lewat `caffeinate` (khusus macOS).

Menjalankan skrip lagi saat tunnel masih hidup akan memakai URL yang sama.

## Melihat URL yang sedang aktif

- Keluaran `./scripts/tunnel.sh`, atau
- `grep -o 'https://[a-z0-9-]*\.trycloudflare\.com' storage/logs/tunnel.log | tail -1`, atau
- halaman **QR** di panel admin (`/qr`) dan **Poster QR Absensi** (`/absensi/qr`).

## Menghentikan

```bash
pkill -f "cloudflared tunnel"
```

Setelah dihentikan, URL langsung tidak dapat diakses. Menjalankan skrip lagi
akan membuat URL baru.

## Mencetak QR

QR menyimpan alamat lengkap, bukan tautan dinamis. Urutannya:

1. Jalankan `./scripts/tunnel.sh`.
2. Pastikan URL tunnel final (tidak akan dijalankan ulang).
3. Buka `/qr` di panel admin, lalu cetak poster surat. Buka `/absensi/qr` untuk poster absensi.
4. Bagikan poster atau tautan `.../daftar` dan `.../absensi` ke peserta.

Jika tunnel dijalankan ulang, ulangi langkah 3–4. QR lama akan menunjuk ke
alamat yang sudah mati.

## Keamanan

Aplikasi kini terbuka ke internet, jadi:

- `APP_ENV=production` dan `APP_DEBUG=false` wajib aktif (sudah diatur).
- Gunakan kata sandi admin yang kuat dan jangan dibagikan ke peserta.
- Login admin dan pengiriman PN sudah dibatasi rate limit.
- PDF dan tanda tangan tetap privat; hanya pemilik dokumen dan admin yang
  dapat mengunduhnya.
- Jangan menjalankan tunnel di jaringan yang tidak dipercaya tanpa pengawasan.

## Batasan

- Laptop adalah satu-satunya server. Jika laptop mati, tidur, atau kehilangan
  internet, aplikasi ikut mati.
- URL berubah setiap tunnel dijalankan ulang.
- Quick Tunnel ditujukan untuk pengujian dan pemakaian singkat, bukan
  produksi jangka panjang.
- Tidak ada backup otomatis. Buat backup database dan folder
  `storage/app/private` sebelum acara.

## Alternatif URL Tetap (tetap gratis)

| Pilihan | Biaya | Catatan |
|---|---|---|
| Tailscale Funnel | Rp0 | Perlu akun Tailscale; URL tetap `*.ts.net`. |
| Railway Free | Rp0 | Perlu akun Railway; app, MySQL, dan volume permanen. |
| VPS lokal/Indonesia | Mulai ±Rp40.000/bulan | Paling stabil untuk acara; perlu setup server. |

## Troubleshooting

| Gejala | Penanganan |
|---|---|
| `Could not resolve host` saat mulai | Tunggu beberapa detik lalu jalankan skrip lagi. |
| Halaman 502 | Server lokal mati. Periksa `storage/logs/serve.log`, lalu jalankan ulang skrip. |
| QR menunjuk alamat lama | Jalankan `./scripts/tunnel.sh` lalu cetak ulang poster di `/qr` dan `/absensi/qr`. |
| Laptop tidur saat acara | Pastikan `caffeinate` berjalan, atau atur laptop agar tidak tidur. |
| Tunnel mati tiba-tiba | Jalankan ulang skrip; URL baru akan dibuat dan QR disinkronkan. |
| Ingin kembali ke mode lokal | Hentikan tunnel, lalu set `APP_URL=http://localhost:8000` dan `APP_DEBUG=true` bila perlu. |

## Checklist Hari-H

- [ ] Laptop terhubung listrik dan internet.
- [ ] `./scripts/tunnel.sh` dijalankan dan URL terbuka dari ponsel.
- [ ] Login admin berhasil lewat URL tunnel.
- [ ] Satu peserta uji menyelesaikan PN → tanda tangan → PDF.
- [ ] Satu peserta uji menyelesaikan PN → konfirmasi → kehadiran tercatat.
- [ ] QR surat dan QR absensi dicetak dari URL tunnel yang final.
- [ ] Backup database dan `storage/app/private` dibuat.
- [ ] Tim panitia mengetahui cara menjalankan ulang skrip bila tunnel putus.