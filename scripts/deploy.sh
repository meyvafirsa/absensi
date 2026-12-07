#!/usr/bin/env bash
#
# Rilis aplikasi di server produksi.
#
# Prasyarat:
#   - Kode terbaru sudah diunggah ke folder aplikasi.
#   - .env produksi sudah benar.
#   - Backup database dan folder consents sudah dibuat.
#   - Dependensi sudah dipasang (composer install --no-dev) dan aset sudah dibangun.
#
# Penggunaan:
#   ./scripts/deploy.sh
#
# Variabel opsional:
#   PHP_BIN=/usr/bin/php8.3 ./scripts/deploy.sh

set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_DIR"

PHP="${PHP_BIN:-php}"

if ! command -v "$PHP" >/dev/null 2>&1; then
    echo "[deploy] Perintah PHP tidak ditemukan: $PHP" >&2
    exit 1
fi

echo "[deploy] Folder aplikasi: $APP_DIR"
echo "[deploy] Memasuki mode maintenance..."
"$PHP" artisan down --retry=60 || true

RECOVER=1

# Jika migrasi gagal, biarkan aplikasi dalam maintenance agar tidak melayani
# permintaan dengan skema database setengah jadi.
trap 'if [ "${RECOVER:-1}" = "1" ]; then "$PHP" artisan up || true; else echo "[deploy] Aplikasi tetap maintenance. Jalankan php artisan up setelah masalah diperbaiki." >&2; fi' EXIT INT TERM

echo "[deploy] Menjalankan migrasi..."
RECOVER=0
if ! "$PHP" artisan migrate --force; then
    echo "[deploy] Migrasi gagal. Aplikasi tidak dikembalikan ke mode normal." >&2
    exit 1
fi
RECOVER=1

echo "[deploy] Membangun cache produksi..."
"$PHP" artisan optimize

if [ ! -e public/storage ]; then
    echo "[deploy] Membuat tautan public/storage..."
    "$PHP" artisan storage:link
fi

echo "[deploy] Pemeriksaan kesiapan produksi..."
"$PHP" artisan system:check --production

echo "[deploy] Keluar dari mode maintenance..."
"$PHP" artisan up
trap - EXIT INT TERM

echo "[deploy] Selesai. Uji alur peserta dan panel admin sebelum menyebarkan QR."