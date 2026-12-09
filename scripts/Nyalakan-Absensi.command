#!/bin/bash
#
# Klik dua kali file ini untuk menyalakan absensi dalam mode lokal.
# Tidak memakai hosting. Alamat tanpa port: http://absensi.test
# Peserta dapat membuka alamat IP laptop dari HP yang tersambung Wi-Fi yang sama.

cd /Users/firsameyva/Documents/absensi || {
    echo "Folder aplikasi tidak ditemukan: /Users/firsameyva/Documents/absensi"
    read -r -p "Tekan Enter untuk menutup jendela ini..."
    exit 1
}

./scripts/nyalakan-lokal.sh

echo
read -r -p "Tekan Enter untuk menutup jendela ini..."