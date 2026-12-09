<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Alamat landing page
    |--------------------------------------------------------------------------
    |
    | Alamat lengkap landing page, misalnya https://alkautsarceria.sch.id. Jika diisi, landing page (`/`, `/berita`)
    | hanya hidup di alamat ini, sedangkan sistem (masuk, panel staf, portal wali, daftar PPDB) hanya hidup di host
    | APP_URL (misalnya https://telaga.alkautsarceria.sch.id), dan alamat yang salah host dialihkan. Jika kosong,
    | seluruh aplikasi berjalan di satu alamat (lokal dan situs uji). Lihat docs/arsitektur.md, Alamat landing dan sistem.
    |
    */

    'alamat_landing' => env('LANDING_URL'),

];
