<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Alamat tujuan QR
    |--------------------------------------------------------------------------
    |
    | Kosongkan di produksi agar QR mengikuti domain yang sedang dipakai
    | (APP_URL). Isi hanya saat pengembangan lokal, misalnya
    | http://192.168.1.10:8000/daftar, supaya QR tetap dapat dipindai
    | dari ponsel ketika panel admin dibuka lewat localhost.
    |
    */

    'target_url' => env('QR_TARGET_URL'),

    /*
    |--------------------------------------------------------------------------
    | Alamat tujuan QR absensi
    |--------------------------------------------------------------------------
    |
    | Kosongkan di produksi agar QR absensi mengikuti APP_URL. Isi hanya
    | saat pengembangan lokal, misalnya
    | http://192.168.1.10:8000/absensi.
    |
    */

    'attendance_target_url' => env('ATTENDANCE_QR_TARGET_URL'),

];
