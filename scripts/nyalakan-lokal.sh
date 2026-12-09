#!/usr/bin/env bash
#
# Menyalakan aplikasi absensi untuk akses lokal tanpa port.
# Tidak memakai hosting/tunnel. Peserta cukup tersambung ke Wi-Fi yang sama.
#
# Penggunaan:
#   ./scripts/nyalakan-lokal.sh

set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_DIR"

PORT="${PORT:-8010}"
PHP="${PHP_BIN:-php}"
LOG_DIR="$APP_DIR/storage/logs"
ENV_FILE="$APP_DIR/.env"

mkdir -p "$LOG_DIR"

if ! command -v "$PHP" >/dev/null 2>&1; then
    echo "[lokal] Perintah PHP tidak ditemukan: $PHP" >&2
    exit 1
fi

IP="$(ipconfig getifaddr en0 2>/dev/null || ipconfig getifaddr en1 2>/dev/null || true)"

if [ -z "$IP" ]; then
    echo "[lokal] Laptop belum tersambung ke Wi-Fi/LAN." >&2
    echo "[lokal] Sambungkan Wi-Fi terlebih dahulu, lalu jalankan lagi." >&2
    exit 1
fi

# Alamat laptop memakai nama lokal yang tetap; QR absensi memakai IP Wi-Fi saat ini.
/usr/bin/sed -i '' "s|^APP_URL=.*|APP_URL=http://absensi.test|" "$ENV_FILE"

# Poster QR lembar komitmen memakai tautan pendek tetap.
if ! grep -qE '^QR_TARGET_URL=' "$ENV_FILE"; then
    printf '\nQR_TARGET_URL=https://bit.ly/4Aboiv2\n' >> "$ENV_FILE"
fi

attendance_current="$(grep -E '^ATTENDANCE_QR_TARGET_URL=' "$ENV_FILE" | head -1 | cut -d= -f2- || true)"

if [ "$attendance_current" != "http://${IP}/absensi" ]; then
    if grep -qE '^ATTENDANCE_QR_TARGET_URL=' "$ENV_FILE"; then
        /usr/bin/sed -i '' "s|^ATTENDANCE_QR_TARGET_URL=.*|ATTENDANCE_QR_TARGET_URL=http://${IP}/absensi|" "$ENV_FILE"
    else
        printf '\nATTENDANCE_QR_TARGET_URL=http://%s/absensi\n' "$IP" >> "$ENV_FILE"
    fi

    "$PHP" artisan optimize:clear >/dev/null 2>&1 || true
    "$PHP" artisan optimize >/dev/null 2>&1 || true
fi

# 1. Server aplikasi di 8010.
if ! curl -s -o /dev/null --max-time 2 "http://127.0.0.1:${PORT}/up"; then
    nohup "$PHP" artisan serve --host=0.0.0.0 --port="$PORT" \
        >>"$LOG_DIR/serve-lokal.log" 2>&1 </dev/null &
    sleep 2
fi

# 2. Apache XAMPP di port 80 (dipasang sekali lewat scripts/pasang-akses-lokal.sh).
if ! curl -s -o /dev/null --max-time 3 "http://127.0.0.1/up"; then
    if ! pgrep -f "XAMPP/xamppfiles/bin/httpd" >/dev/null 2>&1; then
        open -a /Applications/XAMPP/manager-osx.app >/dev/null 2>&1 || true
        echo "[lokal] Apache XAMPP belum berjalan."
        echo "[lokal] Di jendela XAMPP Manager: tab Manage Servers, pilih Apache, klik Start."
        echo "[lokal] Setelah itu jalankan file ini lagi."
    else
        echo "[lokal] Apache XAMPP berjalan tetapi belum memakai alamat tanpa port."
        echo "[lokal] Di XAMPP Manager: tab Manage Servers, pilih Apache, klik Restart."
        echo "[lokal] Jika belum pernah dipasang, jalankan sekali:"
        echo "        sudo bash scripts/pasang-akses-lokal.sh"
    fi
    exit 1
fi

# 3. Cegah laptop tidur selama acara.
if ! pgrep -f "caffeinate -dimsu" >/dev/null 2>&1; then
    nohup caffeinate -dimsu >/dev/null 2>&1 </dev/null &
fi

echo ""
echo "[lokal] Aplikasi siap diakses tanpa port:"
echo "[lokal]   Laptop   : http://absensi.test"
echo "[lokal]   HP/Wi-Fi : http://${IP}"
echo "[lokal]   Formulir : http://${IP}/daftar"
echo "[lokal]   Absensi  : http://${IP}/absensi"
echo "[lokal]   Admin    : http://${IP}/admin/login"
echo ""
echo "[lokal] Pastikan HP peserta tersambung ke Wi-Fi yang sama."
echo "[lokal] Biarkan laptop menyala selama acara."