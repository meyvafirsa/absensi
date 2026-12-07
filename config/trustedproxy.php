<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Daftar alamat IP reverse proxy/load balancer yang dipercaya, dipisahkan
    | koma. Diperlukan agar aplikasi mengenali HTTPS dan IP klien asli saat
    | TLS diterminasi di proxy. Kosongkan bila server terhubung langsung.
    |
    | Contoh: TRUSTED_PROXIES=10.0.0.10,10.0.0.11
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
