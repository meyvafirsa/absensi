# Laporan Uji Kapasitas 1.000 Peserta

Dokumen ini mencatat hasil uji kapasitas pada data sintetis 1.000 peserta. Uji dilakukan pada lingkungan pengembangan lokal, bukan pengganti uji beban di server produksi.

- Tanggal: 26 November 2026
- Aplikasi: Laravel 12.74, PHP 8.3.17
- Database: MariaDB (XAMPP)
- Server uji: `php artisan serve`
- Data: **1.000 peserta**, **950 persetujuan**, **950 PDF** (±28 KB per dokumen)
- Master data: 10 Kode Uker, 1 surat pernyataan aktif

---

## 1. Waktu Respons Halaman Admin

Diukur dengan 5 permintaan berurutan setelah pemanasan. Angka dalam detik.

| Halaman | Permintaan 1 | Permintaan 2 | Permintaan 3 | Permintaan 4 | Permintaan 5 |
|---|---:|---:|---:|---:|---:|
| Dashboard | 0,062 | 0,047 | 0,043 | 0,039 | 0,038 |
| Data peserta, halaman 1 | 0,040 | 0,026 | 0,022 | 0,023 | 0,025 |
| Data peserta, halaman 40 | 0,027 | 0,025 | 0,027 | 0,026 | 0,025 |
| Pencarian peserta | 0,035 | 0,029 | 0,023 | 0,022 | 0,026 |
| Filter belum menyetujui | 0,021 | 0,021 | 0,024 | 0,024 | 0,023 |
| Filter Kode Uker | 0,023 | 0,023 | 0,025 | 0,024 | 0,022 |
| Detail peserta | 0,020 | 0,016 | 0,017 | 0,017 | 0,018 |
| Detail persetujuan | 0,031 | 0,015 | 0,016 | 0,016 | 0,018 |
| Unduh PDF (admin) | 0,014 | 0,012 | 0,012 | 0,014 | 0,012 |

Semua halaman merespons di bawah **0,07 detik** pada data 1.000 peserta.

## 2. Ekspor CSV

| Ekspor | Status | Waktu | Ukuran | Baris |
|---|---|---:|---:|---:|
| Data peserta | 200 | 0,161 s | 174.017 B | 1.001 (header + 1.000) |
| Data persetujuan | 200 | 0,095 s | 158.787 B | 951 (header + 950) |

Ekspor memakai streaming dan tetap mengikuti filter. Tidak ada data yang terpotong.

## 3. Verifikasi & Arsip PDF

| Proses | Hasil | Waktu | Memori puncak |
|---|---|---:|---:|
| `consents:verify-documents` | 950 valid, 0 bermasalah | 0,44 s | ±36,5 MB |
| `consents:archive` | 950 PDF + manifest + README | 0,53 s | ±41,6 MB |

Arsip ZIP:

- 952 entri (950 PDF + `manifest.csv` + `README.txt`)
- Ukuran terkompresi: 291 KB
- Ukuran tidak terkompresi: ±27,8 MB
- Uji integritas ZIP: **No errors detected**

## 4. Pembuatan PDF

Diuji dengan menghasilkan ulang 20 dokumen menggunakan DomPDF:

- Total: 1,625 detik
- Rata-rata: **0,081 detik per dokumen**
- Ukuran dokumen: ±28 KB

Pada 1.000 peserta, pembuatan PDF terjadi satu kali per peserta saat menyetujui, bukan sekaligus di akhir acara. Beban ini tersebar sepanjang periode pengisian.

## 5. Kesimpulan

Untuk volume 1.000 peserta:

- Halaman admin, pencarian, filter, detail, dan unduhan PDF tetap responsif.
- Ekspor 1.000 baris selesai di bawah 0,2 detik.
- Verifikasi dan arsip 950 PDF selesai di bawah 1 detik dengan memori di bawah 50 MB.
- Tidak ditemukan kebutuhan indeks tambahan atau perubahan kueri.

## 6. Batasan Uji

- Uji memakai server pengembangan PHP bawaan, bukan Nginx/Apache + PHP-FPM produksi.
- Uji dilakukan berurutan, belum mengukur 1.000 permintaan paralel.
- Data PDF sintetis sangat mudah dikompresi; ukuran arsip nyata akan lebih besar.
- Latensi jaringan pengguna tidak termasuk.

Sebelum acara, lakukan uji beban paralel di staging/produksi dengan alat seperti `ab`, `hey`, atau `k6`, menggunakan domain dan konfigurasi server sebenarnya.