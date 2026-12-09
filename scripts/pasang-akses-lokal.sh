#!/usr/bin/env bash
#
# Memasang akses lokal tanpa port (port 80) melalui Apache XAMPP.
# Jalankan sekali dengan sudo:
#
#   sudo bash scripts/pasang-akses-lokal.sh
#
# Setelah terpasang:
#   - Laptop  : http://absensi.test
#   - HP/Wi-Fi: http://<IP-laptop>  (tanpa port)
#
# Apache XAMPP hanya meneruskan permintaan ke server aplikasi di 127.0.0.1:8010.

set -euo pipefail

if [ "$(id -u)" -ne 0 ]; then
    echo "Jalankan dengan sudo: sudo bash $0" >&2
    exit 1
fi

XAMPP_ROOT="/Applications/XAMPP/xamppfiles"
HTTPD_CONF="$XAMPP_ROOT/etc/httpd.conf"
VHOSTS="$XAMPP_ROOT/etc/extra/httpd-vhosts.conf"
APACHECTL="$XAMPP_ROOT/bin/apachectl"
HOSTS="/etc/hosts"
APP_PORT="${APP_PORT:-8010}"
IP="$(ipconfig getifaddr en0 2>/dev/null || ipconfig getifaddr en1 2>/dev/null || true)"

if [ ! -x "$APACHECTL" ] || [ ! -f "$VHOSTS" ]; then
    echo "[lokal] XAMPP tidak ditemukan di $XAMPP_ROOT." >&2
    exit 1
fi

if ! grep -qE "^LoadModule proxy_module " "$HTTPD_CONF"; then
    /usr/bin/sed -i '' -E \
        's|^#LoadModule proxy_module .*|LoadModule proxy_module modules/mod_proxy.so|' \
        "$HTTPD_CONF"
fi

if ! grep -qE "^LoadModule proxy_http_module " "$HTTPD_CONF"; then
    /usr/bin/sed -i '' -E \
        's|^#LoadModule proxy_http_module .*|LoadModule proxy_http_module modules/mod_proxy_http.so|' \
        "$HTTPD_CONF"
fi

BACKUP="$VHOSTS.absensi-backup-$(date +%Y%m%d-%H%M%S)"
cp "$VHOSTS" "$BACKUP"

# Hapus blok lama (jika ada), lalu letakkan blok absensi sebagai vhost pertama
# agar alamat IP laptop tetap diarahkan ke aplikasi meskipun IP berubah.
awk '
    /^# BEGIN absensi-lokal$/ { skip = 1; next }
    /^# END absensi-lokal$/   { skip = 0; next }
    ! skip { print }
' "$VHOSTS" > /tmp/absensi-vhosts-clean.conf

{
    echo "# BEGIN absensi-lokal"
    echo "# Akses lokal aplikasi absensi tanpa port (port 80)."
    echo "# Dibuat otomatis oleh scripts/pasang-akses-lokal.sh"
    echo "<VirtualHost *:80>"
    echo "    ServerName absensi.test"
    if [ -n "$IP" ]; then
        echo "    ServerAlias ${IP}"
    fi
    echo "    ProxyPreserveHost On"
    echo "    ProxyRequests Off"
    echo "    ProxyPass / http://127.0.0.1:${APP_PORT}/ retry=0"
    echo "    ProxyPassReverse / http://127.0.0.1:${APP_PORT}/"
    echo "    <Proxy *>"
    echo "        Require all granted"
    echo "    </Proxy>"
    echo "</VirtualHost>"
    echo "# END absensi-lokal"
    echo ""
    cat /tmp/absensi-vhosts-clean.conf
} > /tmp/absensi-vhosts-new.conf

cat /tmp/absensi-vhosts-new.conf > "$VHOSTS"

if ! grep -qE "^[^#]*[[:space:]]absensi\.test([[:space:]]|$)" "$HOSTS"; then
    {
        echo ""
        echo "# Aplikasi absensi lokal"
        echo "127.0.0.1 absensi.test"
        echo "::1 absensi.test"
    } >> "$HOSTS"
fi

"$APACHECTL" configtest

# apachectl XAMPP memakai bentuk "apachectl graceful", bukan "-k graceful".
"$APACHECTL" graceful

/usr/bin/dscacheutil -flushcache >/dev/null 2>&1 || true
/usr/bin/killall -HUP mDNSResponder >/dev/null 2>&1 || true

echo ""
echo "[lokal] Apache XAMPP dimuat ulang."
echo "[lokal] Laptop  : http://absensi.test"
if [ -n "$IP" ]; then
    echo "[lokal] HP/Wi-Fi: http://${IP}"
fi
echo "[lokal] Aplikasi tetap berjalan di 127.0.0.1:${APP_PORT}."
echo "[lokal] Cadangan konfigurasi: ${BACKUP}"