#!/bin/bash
#
# Klik dua kali file ini untuk menyalakan server absensi + tunnel publik.
# Jendela Terminal akan menampilkan URL yang dapat dibuka peserta dan admin.

cd /Users/firsameyva/Documents/absensi || {
    echo "Folder aplikasi tidak ditemukan: /Users/firsameyva/Documents/absensi"
    read -r -p "Tekan Enter untuk menutup jendela ini..."
    exit 1
}

./scripts/tunnel.sh

echo
read -r -p "Tekan Enter untuk menutup jendela ini..."