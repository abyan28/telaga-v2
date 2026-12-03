<?php

use App\Support\Berkas\BuktiTransferBerkas;
use App\Support\Berkas\FotoMuridBerkas;

return [

    /*
    | Pemeriksa akses berkas privat (rute /berkas/{jenis}/{id}). Setiap jenis berkas menambahkan
    | pemeriksanya di sini saat tabelnya dibuat. Lihat App\Support\Berkas\PemeriksaBerkas.
    */
    'pemeriksa' => [
        FotoMuridBerkas::class,
        BuktiTransferBerkas::class,
    ],

];
