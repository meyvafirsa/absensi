#!/usr/bin/env bash
#
# Akses publik gratis lewat Cloudflare Quick Tunnel.
#
# Tidak perlu akun Cloudflare. Tunnel hanya hidup selama proses cloudflared
# berjalan dan laptop tetap menyala serta terhubung internet.
#
# Prasyarat:
#   - cloudflared terpasang (brew install cloudflared).
#   - Aplikasi sudah terpasang dan database dapat diakses.
#
# Penggunaan:
#   ./scripts/tunnel.sh
#
# Variabel opsional:
#   PORT=8000 ./scripts/tunnel.sh
#   CLOUDFLARED_BIN=/path/ke/cloudflared ./scripts/tunnel.sh

set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_DIR"

PORT="${PORT:-8000}"
PHP="${PHP_BIN:-php}"
LOG_DIR="$APP_DIR/storage/logs"
TUNNEL_LOG="$LOG_DIR/tunnel.log"
SERVE_LOG="$LOG_DIR/serve.log"

mkdir -p "$LOG_DIR"

if ! command -v "$PHP" >/dev/null 2>&1; then
    echo "[tunnel] Perintah PHP tidak ditemukan: $PHP" >&2
    exit 1
fi

CLOUDFLARED="${CLOUDFLARED_BIN:-}"

if [ -z "$CLOUDFLARED" ]; then
    if command -v cloudflared >/dev/null 2>&1; then
        CLOUDFLARED="$(command -v cloudflared)"
    elif [ -x "$HOME/.local/bin/cloudflared" ]; then
        CLOUDFLARED="$HOME/.local/bin/cloudflared"
    else
        echo "[tunnel] cloudflared tidak ditemukan." >&2
        echo "[tunnel] Pasang dengan: brew install cloudflared" >&2
        echo "[tunnel] atau unduh dari https://github.com/cloudflare/cloudflared/releases" >&2
        exit 1
    fi
fi

# Jalankan proses di sesi terpisah agar tidak ikut berhenti saat terminal ditutup.
start_detached() {
    local logfile="$1"
    shift

    if command -v setsid >/dev/null 2>&1; then
        nohup setsid "$@" >"$logfile" 2>&1 </dev/null &
    elif command -v python3 >/dev/null 2>&1; then
        python3 -c '
import os, subprocess, sys

logfile, command = sys.argv[1], sys.argv[2:]

with open(logfile, "ab") as log:
    subprocess.Popen(
        command,
        stdout=log,
        stderr=subprocess.STDOUT,
        stdin=subprocess.DEVNULL,
        start_new_session=True,
        cwd=os.getcwd(),
    )
' "$logfile" "$@"
    else
        nohup "$@" >"$logfile" 2>&1 </dev/null &
    fi
}

# 1. Pastikan server lokal hidup.
if ! curl -fsS -o /dev/null "http://127.0.0.1:$PORT/up" 2>/dev/null; then
    echo "[tunnel] Menjalankan server lokal di port $PORT..."

    PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-8}" \
        start_detached "$SERVE_LOG" "$PHP" artisan serve --host=0.0.0.0 --port="$PORT"

    for _ in $(seq 1 20); do
        sleep 1

        if curl -fsS -o /dev/null "http://127.0.0.1:$PORT/up" 2>/dev/null; then
            break
        fi
    done
fi

if ! curl -fsS -o /dev/null "http://127.0.0.1:$PORT/up" 2>/dev/null; then
    echo "[tunnel] Server lokal tidak merespons di port $PORT." >&2
    echo "[tunnel] Periksa $SERVE_LOG" >&2
    exit 1
fi

# 2. Pakai tunnel yang sudah berjalan bila URL masih dapat diakses.
if [ -f "$TUNNEL_LOG" ] && pgrep -f "cloudflared tunnel --url http://127.0.0.1:$PORT" >/dev/null 2>&1; then
    EXISTING_URL="$(grep -o 'https://[a-z0-9-]*\.trycloudflare\.com' "$TUNNEL_LOG" | tail -1 || true)"

    if [ -n "$EXISTING_URL" ] && curl -fsS -o /dev/null "$EXISTING_URL/up" 2>/dev/null; then
        echo "[tunnel] Memakai tunnel yang sudah berjalan."
        echo "[tunnel] URL publik: $EXISTING_URL"
        exit 0
    fi
fi

# 3. Mulai tunnel baru.
pkill -f "cloudflared tunnel --url http://127.0.0.1:$PORT" 2>/dev/null || true
: >"$TUNNEL_LOG"

echo "[tunnel] Membuka tunnel Cloudflare..."
start_detached "$TUNNEL_LOG" "$CLOUDFLARED" tunnel --url "http://127.0.0.1:$PORT" --no-autoupdate

URL=""

for _ in $(seq 1 30); do
    sleep 1
    URL="$(grep -o 'https://[a-z0-9-]*\.trycloudflare\.com' "$TUNNEL_LOG" | head -1 || true)"

    if [ -n "$URL" ]; then
        break
    fi
done

if [ -z "$URL" ]; then
    echo "[tunnel] Gagal mendapatkan URL tunnel. Periksa $TUNNEL_LOG" >&2
    exit 1
fi

# DNS quick tunnel kadang butuh beberapa detik untuk aktif.
for _ in $(seq 1 60); do
    if curl -fsS -o /dev/null "$URL/up" 2>/dev/null; then
        break
    fi
    sleep 2
done

if ! curl -fsS -o /dev/null "$URL/up" 2>/dev/null; then
    echo "[tunnel] URL diterima tetapi belum dapat diakses: $URL" >&2
    echo "[tunnel] Periksa koneksi internet dan $TUNNEL_LOG" >&2
    exit 1
fi

# 4. Samakan APP_URL dan QR dengan URL tunnel.
"$PHP" -r '
    $path = ".env";
    $url = $argv[1];
    $contents = file_get_contents($path);

    if ($contents === false) {
        fwrite(STDERR, "Tidak dapat membaca .env\n");
        exit(1);
    }

    $contents = preg_replace("/^APP_URL=.*$/m", "APP_URL=".$url, $contents, 1);
    file_put_contents($path, $contents);
' "$URL"

"$PHP" artisan qr:sync-url --url="$URL/daftar" >/dev/null

# 5. Cegah laptop tidur selama tunnel dipakai (khusus macOS).
if command -v caffeinate >/dev/null 2>&1 && ! pgrep -x caffeinate >/dev/null 2>&1; then
    nohup caffeinate -dimsu >/dev/null 2>&1 &
fi

echo "[tunnel] URL publik : $URL"
echo "[tunnel] Peserta    : $URL/daftar"
echo "[tunnel] Absensi    : $URL/absensi"
echo "[tunnel] Admin      : $URL/admin/login"
echo "[tunnel] QR sudah diarahkan ke $URL/daftar; QR absensi mengikuti $URL/absensi."
echo "[tunnel] Cetak ulang poster di /qr dan /absensi/qr. Biarkan laptop menyala."