#!/usr/bin/env bash
#
# Melepas akses lokal tanpa port dari Apache XAMPP.
# Jalankan dengan sudo:
#
#   sudo bash scripts/copot-akses-lokal.sh
#
# Data aplikasi, database, dan PDF tidak dihapus.

set -euo pipefail

if [ "$(id -u)" -ne 0 ]; then
    echo "Jalankan dengan sudo: sudo bash $0" >&2
    exit 1
fi

XAMPP_ROOT="/Applications/XAMPP/xamppfiles"
VHOSTS="$XAMPP_ROOT/etc/extra/httpd-vhosts.conf"
APACHECTL="$XAMPP_ROOT/bin/apachectl"
HOSTS="/etc/hosts"

if [ -f "$VHOSTS" ]; then
    awk '
        /^# BEGIN absensi-lokal$/ { skip = 1; next }
        /^# END absensi-lokal$/   { skip = 0; next }
        ! skip { print }
    ' "$VHOSTS" > /tmp/absensi-vhosts-clean.conf

    cat /tmp/absensi-vhosts-clean.conf > "$VHOSTS"
fi

if grep -q "absensi.test" "$HOSTS"; then
    /usr/bin/sed -i '' '/# Aplikasi absensi lokal/d' "$HOSTS"
    /usr/bin/sed -i '' '/absensi\.test/d' "$HOSTS"
fi

if [ -x "$APACHECTL" ]; then
    "$APACHECTL" configtest
    "$APACHECTL" graceful 2>/dev/null || true
fi

/usr/bin/dscacheutil -flushcache >/dev/null 2>&1 || true
/usr/bin/killall -HUP mDNSResponder >/dev/null 2>&1 || true

echo "[lokal] Akses tanpa port sudah dilepas."
echo "[lokal] Aplikasi masih dapat dibuka di http://127.0.0.1:8010 jika server berjalan."