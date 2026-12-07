# Panduan Operasional Panitia

Panduan ini untuk panitia/acara yang memakai panel admin. Tidak perlu pengetahuan teknis untuk sebagian besar tugas di sini.

- Panel admin: `https://domain-acara.example/admin`
- Halaman peserta: `https://domain-acara.example/`
- Poster QR: `https://domain-acara.example/qr`
- Poster QR absensi: `https://domain-acara.example/absensi/qr`

> Ganti `domain-acara.example` dengan domain yang sebenarnya.

---

## 1. Masuk dan Keluar

1. Buka `/admin`, masukkan email dan kata sandi admin.
2. Setelah masuk, Anda akan melihat **Dashboard**.
3. Menu **Akun Saya** (pojok kanan atas) untuk mengganti nama, email, atau kata sandi sendiri.
4. Tombol **Keluar** untuk mengakhiri sesi, terutama di komputer bersama.

Catatan:
- Akun yang dinonaktifkan tidak bisa masuk.
- Tidak ada tombol "lupa kata sandi". Jika tidak ada admin lain yang bisa masuk, minta pengelola server menjalankan `php artisan admin:create` untuk membuat akun baru.
- Jangan memakai satu akun admin untuk banyak orang. Buat akun terpisah agar log aktivitas jelas.

---

## 2. Mengatur Identitas Acara

Menu: **Pengaturan Acara**

Isi:
- Nama acara, penyelenggara, tanggal, lokasi.
- Deskripsi singkat, website, email, dan nomor kontak.
- **Logo kiri dan logo kanan kop surat**: PNG atau JPG, maksimal 2 MB per berkas, idealnya berlatar transparan.
- **Logo utama aplikasi**: PNG/JPG/WEBP, maksimal 2 MB. Dipakai pada header halaman peserta dan panel admin.
- **Awalan nomor surat**, misalnya `SP` → nomor referensi `SP/2026/...`.

Logo kiri dan kanan tampil pada kop halaman surat peserta dan **PDF yang dibuat setelah perubahan**. Pratinjau kop surat di sisi kanan halaman ikut berubah setelah disimpan. PDF lama tidak berubah karena dokumen bukti bersifat permanen.

Hapus logo dengan mencentang **Hapus logo kiri** / **Hapus logo kanan**, lalu simpan. Mengganti logo juga menghapus berkas logo lama agar penyimpanan tidak menumpuk.

---

## 3. Mengelola Master Kode Uker

Menu: **Master Kode Uker**

- **Tambah** satu Kode Uker + nama Kantor Cabang.
- **Ubah** jika ada salah ketik.
- **Nonaktifkan** uker yang tidak dipakai. Sejak formulir identitas memakai isian bebas, master ini menjadi referensi panitia; data peserta lama tetap utuh.
- Minimal **satu** Kode Uker harus tetap aktif.
- **Hapus** hanya tersedia jika belum ada peserta yang memakai uker tersebut. Jika sudah dipakai, gunakan **Nonaktifkan** agar riwayat tetap utuh.

### Impor massal CSV

Siapkan file dengan header persis:

```csv
uker_code,branch_office
UK001,Kantor Pusat Jakarta
UK002,Kantor Cabang Bandung
```

Lalu gunakan panel **Impor CSV** di halaman Master Kode Uker, atau lewat server:

```bash
php artisan office-units:import data-uker.csv --dry-run
php artisan office-units:import data-uker.csv
```

- `--dry-run` hanya memeriksa file, tidak menyimpan.
- Baris duplikat di dalam file dilewati; kode yang sudah ada akan diperbarui.
- Periksa ringkasan hasil impor dan daftar baris yang gagal.

---

## 4. Mengelola Surat Pernyataan

Menu: **Surat Pernyataan**

### Satu surat pernyataan
- Peserta selalu melihat satu surat yang sedang berlaku. Tidak ada istilah versi di tampilan peserta maupun admin.
- Selama belum ada peserta yang menyetujui, perubahan judul/isi langsung memperbarui surat tersebut.
- Jika sudah ada persetujuan, menyimpan perubahan otomatis membuat salinan internal baru agar PDF yang sudah ditandatangani tetap sah. Peserta yang pernah menyetujui akan diminta **menyetujui ulang** tanpa penyebutan versi.
- Dokumen dan persetujuan lama tidak berubah, sehingga tetap dapat dijadikan bukti.

### Mengubah surat
1. Buka menu **Surat Pernyataan**. Sistem langsung membuka surat yang berlaku.
2. Sunting judul dan isi surat.
3. Gunakan **Pratinjau** untuk memastikan tampilan dan isi benar.
4. Klik **Simpan Surat**. Perubahan langsung berlaku untuk peserta.
5. Bila sudah ada persetujuan, peserta akan diminta menyetujui ulang saat membuka `/surat`.

### Format isi surat
Isi surat ditulis sebagai teks biasa dengan penanda sederhana:

| Penanda | Hasil |
|---|---|
| `# Subjudul` | Subjudul surat, tampil di tengah (misalnya nama kegiatan). |
| `## A. JUDUL BAGIAN` | Judul bagian, tampil tebal. |
| `- Butir daftar` | Butir daftar dengan tanda bulat. |
| `\| NO \| AREA \| TARGET \|` | Tabel; baris pertama menjadi header. |
| Baris kosong | Pemisah paragraf. |

Contoh tabel:

```text
| NO | AREA KOMITMEN | TARGET/STANDAR PENCAPAIAN |
| --- | --- | --- |
| 1 | Pencapaian COE | Mencapai minimal 70% |
```

Teks tetap di-escape, jadi HTML/script tidak dijalankan. Gunakan **Pratinjau** untuk memastikan tabel dan daftar tampil rapi sebelum diaktifkan.

### Tanda tangan peserta
Peserta wajib menggambar tanda tangan pada area yang tersedia sebelum tombol **Saya Setuju** aktif. Tanda tangan:
- disimpan sebagai PNG privat di `storage/app/private/signatures/`;
- ikut dicetak pada PDF surat pernyataan;
- tidak dapat diubah setelah persetujuan tersimpan.

Persetujuan lama yang dibuat sebelum fitur tanda tangan tetap sah dan PDF-nya tidak berubah (kolom tanda tangan dibiarkan kosong). Bila peserta perlu tanda tangan pada dokumen, minta peserta menyetujui ulang surat yang berlaku.

### Yang perlu diingat
- Jangan mengubah isi surat di tengah acara tanpa memberi tahu peserta.
- PDF yang sudah dibuat tetap memakai teks surat saat peserta menyetujui.
- Halaman surat di panel admin tidak memiliki daftar versi atau tombol hapus.

---

## 5. Poster QR

Menu: **Poster QR** (juga bisa dibuka dari Dashboard).

1. Pastikan **Pengaturan Acara** dan domain sudah final.
2. Buka poster, lalu cetak (Ctrl/Cmd + P) atau unduh gambar QR (`/qr/png?download=1`).
3. **Uji pindai** poster dengan minimal dua ponsel berbeda sebelum diperbanyak.
4. QR mengarah ke halaman `/daftar` pada domain yang sedang dibuka. Jika domain berubah, cetak ulang poster.

Tips: cetak ukuran A3/A4 dengan area putih di sekitar QR tetap kosong agar mudah dipindai.

**Uji lokal via ponsel:** jika alamat IP laptop berubah, jalankan `php artisan qr:sync-url`, lalu buka ulang halaman Poster QR dan cetak ulang. Untuk acara, sebaiknya minta pengelola jaringan memasang **IP statis/DHCP reservation** agar alamat tidak berubah-ubah.

---

## 6. Absensi Kehadiran

Menu: **Absensi Kehadiran** dan **Poster QR Absensi**.

Fitur absensi terpisah dari QR pengisian surat. QR surat tetap mengarah ke `/daftar`; QR absensi mengarah ke `/absensi`.

### Alur peserta

1. Peserta memindai **Poster QR Absensi** (`/absensi/qr`) atau membuka `/absensi`.
2. Peserta memasukkan **PN 8 digit** yang sudah terdaftar.
3. Sistem menampilkan nama, jabatan, unit kerja, dan branch office untuk diperiksa.
4. Peserta menekan **Ya, Saya Hadir**. Kehadiran tercatat sekali; percobaan berikutnya menampilkan bukti kehadiran yang sama.
5. Setelah absen, peserta tetap dapat membuka `/daftar` untuk mengisi surat pernyataan.

### Tugas panitia

1. Buka **Absensi Kehadiran** untuk melihat ringkasan hadir/belum hadir dan persentase kehadiran.
2. Gunakan pencarian atau filter **Sudah hadir / Belum hadir**.
3. Bila peserta tidak membawa ponsel, masukkan PN pada **Catat kehadiran manual**, atau tekan **Tandai hadir** pada baris peserta.
4. Tekan **Batalkan** bila terjadi kekeliruan; peserta dapat absen ulang setelahnya.
5. Unduh **Ekspor CSV** untuk rekap kehadiran (termasuk metode Mandiri/Panitia).

### Poster QR absensi

1. Buka **Poster QR Absensi** dari menu atau dari halaman Absensi Kehadiran.
2. Cetak atau unduh PNG/SVG, lalu uji pindai di beberapa ponsel.
3. QR mengikuti `APP_URL`. Bila domain/tunnel berubah, cetak ulang poster. Untuk pengembangan lokal, isi `ATTENDANCE_QR_TARGET_URL` di `.env`.

> Jangan mencampur poster QR surat dan poster QR absensi. Keduanya sengaja memakai alamat berbeda.

---

## 7. Memantau Peserta

Menu: **Dashboard** dan **Data Peserta**

### Menyiapkan data peserta (deteksi PN)

Peserta hanya memasukkan **PN** di halaman `/daftar`. **PN wajib tepat 8 digit angka.** Sistem mencocokkan PN dengan data peserta; jika tidak ada, peserta **tidak dapat melanjutkan** dan diminta menghubungi panitia. Karena itu, data peserta harus disiapkan lebih dulu.

1. Buka **Data Peserta** → **Tambah Peserta** untuk satu peserta, atau
2. Buka bagian **Impor data peserta dari CSV** di bagian bawah halaman.

Format CSV:

```csv
personal_number,name,position,uker_code,branch_office
12345678,Budi Santoso,Supervisor,KC Batu,Malang
```

- Kolom wajib: `personal_number`, `name`, `position`, `uker_code`, `branch_office`.
- `personal_number` wajib berupa **angka maksimal 8 digit** (tanpa spasi, huruf, atau tanda baca). Jika kurang dari 8 digit, sistem otomatis menambahkan angka nol di depan:
  - `206707` (6 digit) → `00206707`
  - `8785383` (7 digit) → `08785383`
  - `12345678` (8 digit) → tetap `12345678`
- Baris dengan PN lebih dari 8 digit atau bukan angka akan ditolak dan dilaporkan.
- Saat masuk lewat `/daftar`, peserta tetap mengetik **PN lengkap 8 digit** (termasuk nol di depan).
- Kolom opsional: `email`, `phone`.
- PN yang sudah ada akan diperbarui, **kecuali** peserta yang sudah menyetujui surat (dilewati agar bukti PDF tetap konsisten).
- Perubahan data peserta tidak mengubah PDF yang sudah dibuat.
- Data lama dengan PN bukan 8 digit tidak dapat dipakai masuk. Perbaiki PN lewat tombol ubah pada peserta tersebut, atau hapus jika data uji.


- Dashboard menampilkan total peserta, sudah/belum menyetujui **surat yang berlaku**, persetujuan hari ini, dan peringatan bila ada peserta yang perlu menyetujui ulang.
- **Data Peserta** mendukung pencarian nama, Personal Number, email, Unit Kerja, atau Branch Office.
- Filter **Unit Kerja** dan **Status**: sudah menyetujui surat, belum menyetujui surat, atau perlu menyetujui ulang.
- Klik peserta untuk melihat identitas dan seluruh riwayat persetujuannya.

Status **Belum** berarti peserta belum menyetujui surat yang berlaku. Status **Perlu setuju ulang** berarti peserta sudah pernah menyetujui, tetapi isi surat sudah diperbarui sehingga masih perlu menyetujui ulang. Halaman detail peserta menampilkan peringatan yang sama.

---

## 8. Ekspor Data (CSV)

Di halaman **Data Peserta**:

- **Ekspor Peserta** — semua peserta sesuai filter aktif.
- **Ekspor Persetujuan** — hanya yang sudah menyetujui, lengkap dengan nomor referensi dan judul surat.

Filter yang aktif ikut diterapkan. File CSV memakai UTF-8 BOM sehingga langsung terbaca benar di Excel. Selalu buka dengan Excel/Google Sheets dan periksa jumlah barisnya.

> CSV melindungi dari formula injection: sel yang diawali `=`, `+`, `-`, `@` diberi awalan `'`.

Simpan ekspor di tempat aman karena berisi data pribadi.

---

## 9. Memeriksa dan Mengunduh PDF

- Dari **Data Peserta** → pilih peserta → buka persetujuan, atau dari detail persetujuan.
- Tombol **Unduh Dokumen** menyimpan PDF asli.
- Sistem memeriksa hash SHA-256. Bila dokumen berubah di penyimpanan, unduhan ditolak (409) dan perlu diperiksa oleh pengelola server.
- Peserta hanya bisa mengunduh PDF miliknya sendiri.

PDF resmi tersimpan di `storage/app/private/consents/`. **Jangan** memindahkan, mengedit, atau menimpa file di sana.

Jika file hilang karena pemulihan server:

```bash
php artisan consents:generate-documents
```

Perintah ini hanya membuat dokumen yang hilang. Gunakan `--force` hanya setelah berkoordinasi dengan pengelola teknis.

### Memeriksa integritas dokumen

Jalankan secara berkala, terutama sebelum dan sesudah acara:

```bash
php artisan consents:verify-documents
```

Hasil yang sehat:

```
Selesai: 1000 valid, 0 bermasalah dari 1000 persetujuan.
```

Jika ada masalah, perintah menampilkan nomor referensi dan jenis masalahnya (berkas hilang, hash tidak cocok, metadata tidak lengkap). Perintah ini **tidak mengubah** berkas apa pun.

Untuk monitoring otomatis:

```bash
php artisan consents:verify-documents --json
```

Batasi ke satu peserta dengan `--participant=<personal-number>`.

> Hash tidak cocok bisa berarti berkas berubah atau rusak. Jangan langsung menimpa; periksa backup dan koordinasikan dengan pengelola teknis.

### Membuat arsip pascakegiatan

```bash
php artisan consents:archive
```

Perintah ini membuat:

```
storage/app/private/backups/arsip-persetujuan-YYYYmmdd-His.zip
```

Isi arsip:

- `dokumen/` — PDF asli.
- `manifest.csv` — nomor referensi, identitas peserta, judul surat, dan SHA-256.
- `README.txt` — keterangan singkat.

Arsip hanya dibuat jika **semua** dokumen lolos verifikasi. Simpan ZIP di lokasi aman terpisah dari server. Gunakan `--participant=<personal-number>` untuk arsip satu peserta.

---

## 10. Log Aktivitas

Menu: **Log Aktivitas**

- Mencatat login/logout, perubahan akun admin, pengaturan acara, Kode Uker, perubahan surat, dan ekspor.
- Filter berdasarkan kata kunci, jenis aktivitas, admin, dan rentang tanggal.
- Klik **Detail** untuk melihat rincian perubahan.
- Log tidak dapat diubah atau dihapus dari panel.

Periksa log secara berkala, terutama setelah acara, untuk memastikan tidak ada perubahan yang tidak dikenal.

---

## 11. Mengelola Akun Admin

Menu: **Akun Admin**

- **Tambah Admin**: akun baru bisa langsung masuk setelah disimpan.
- **Ubah**: perbarui nama/email atau atur ulang kata sandi.
- **Nonaktifkan**: cabut akses tanpa menghapus akun.
- **Hapus**: menghapus akun secara permanen. Log aktivitas tetap tersimpan dengan nama admin tersebut.
- Anda **tidak dapat menghapus atau menonaktifkan akun sendiri**, dan akun aktif terakhir tidak dapat dihapus.
- Minimal satu admin harus tetap aktif.

Beri setiap panitia akun sendiri. Jangan berbagi kata sandi.

---

## 12. Menghapus Data

Gunakan tombol **Hapus** hanya untuk data yang memang salah atau data uji. Setiap penghapusan dicatat di **Log Aktivitas**.

| Data | Perilaku hapus |
|---|---|
| **Peserta** | Menghapus peserta beserta seluruh persetujuan, PDF, dan tanda tangannya. Tidak dapat dibatalkan. Tersedia di daftar peserta dan halaman detail peserta. |
| **Persetujuan** | Menghapus satu persetujuan beserta PDF dan tanda tangannya. Peserta tetap ada dan statusnya kembali menjadi belum menyetujui. Tersedia di detail peserta dan detail persetujuan. |
| **Akun admin** | Permanen, kecuali akun sendiri dan akun aktif terakhir. Log aktivitas tetap tersimpan. |
| **Kode Uker** | Hanya jika belum dipakai peserta dan bukan satu-satunya unit aktif. Jika sudah dipakai, nonaktifkan saja. |
| **Logo kop** | Lewat centang **Hapus logo kiri/kanan** di Pengaturan Acara. |
| **Log aktivitas** | Tidak dapat dihapus; bersifat append-only untuk keperluan audit. |

> PDF yang sudah disetujui bersifat permanen. Menghapus peserta/persetujuan di produksi berarti menghapus bukti persetujuan, jadi lakukan hanya berdasarkan kebijakan retensi yang disetujui panitia.

---

## 13. Menangani Masalah Umum

| Gejala | Penyebab & tindakan |
|---|---|
| Peserta sudah mengisi tapi belum menyetujui | Minta peserta membuka `/daftar` lagi dengan Personal Number yang sama, lalu lanjutkan. |
| Peserta diminta menyetujui ulang | Panitia memperbarui isi surat setelah ada persetujuan. Ini normal. |
| "PN ... tidak ditemukan" | PN salah ketik atau belum diimpor panitia. Periksa **Data Peserta**, tambahkan/impor datanya, lalu minta peserta mencoba lagi. |
| "Email sudah digunakan peserta lain" | Gunakan email lain atau kosongkan (opsional). |
| Halaman 419 | Sesi kedaluwarsa karena halaman lama dibiarkan. Muat ulang dan ulangi. |
| Halaman 429 | Terlalu banyak percobaan. Tunggu 1–2 menit. |
| PDF tidak bisa diunduh (409) | Dokumen tidak lolos verifikasi. Catat nomor referensi dan hubungi pengelola teknis; jalankan `consents:verify-documents`. |
| PDF tidak bisa diunduh (500) | Cek ruang disk dan izin `storage/app/private`. Pengelola dapat menjalankan `consents:generate-documents`. |
| Admin tidak bisa masuk | Pastikan akun aktif. Jika semua admin terkunci, pengelola server membuat akun baru lewat `php artisan admin:create`. |

---

## 14. Rutinitas Saat Hari Acara

**Sebelum acara**
- [ ] Identitas acara, logo, dan domain final.
- [ ] Teks surat final sudah tersimpan dan berlaku untuk peserta.
- [ ] (Opsional) Master Kode Uker untuk referensi panitia.
- [ ] Data peserta sudah diimpor (PN, Nama, Jabatan, Unit Kerja, Branch Office).
- [ ] Poster QR diuji di beberapa ponsel.
- [ ] Poster QR absensi dicetak dan diuji terpisah dari QR surat.
- [ ] Akun admin panitia dibuat.
- [ ] Ekspor uji coba berhasil dibuka di Excel.

**Selama acara**
- [ ] Pantau Dashboard setiap 30–60 menit.
- [ ] Pantau **Absensi Kehadiran** dan bantu peserta yang belum tercatat hadir.
- [ ] Bantu peserta yang belum menyetujui.
- [ ] Jangan mengubah isi surat atau menonaktifkan uker tanpa alasan mendesak.

**Setelah acara**
- [ ] Ekspor peserta dan persetujuan.
- [ ] Ekspor rekap kehadiran (CSV) dari menu Absensi Kehadiran.
- [ ] Unduh arsip PDF (dari server, bersama database).
- [ ] Periksa Log Aktivitas.
- [ ] Nonaktifkan akun admin yang tidak lagi bertugas.
- [ ] Simpan cadangan database + folder PDF di tempat aman.