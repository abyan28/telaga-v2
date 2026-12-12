<?php

use App\Support\Berkas\BuktiTransferBerkas;
use App\Support\Berkas\DokumenMuridBerkas;
use App\Support\Berkas\DokumenPendaftaranBerkas;
use App\Support\Berkas\FotoKegiatanBerkas;
use App\Support\Berkas\FotoMuridBerkas;
use App\Support\Berkas\FotoPegawaiBerkas;
use App\Support\Berkas\LampiranIzinBerkas;
use App\Support\Berkas\LampiranKetidakhadiranBerkas;
use App\Support\Berkas\LampiranPengumumanBerkas;
use App\Support\Berkas\NotaKasBerkas;
use App\Support\Berkas\PindaianSuratBerkas;

return [

    /*
    | Pemeriksa akses berkas privat (rute /berkas/{jenis}/{id}). Setiap jenis berkas menambahkan
    | pemeriksanya di sini saat tabelnya dibuat. Lihat App\Support\Berkas\PemeriksaBerkas.
    */
    'pemeriksa' => [
        FotoMuridBerkas::class,
        FotoPegawaiBerkas::class,
        BuktiTransferBerkas::class,
        NotaKasBerkas::class,
        DokumenPendaftaranBerkas::class,
        DokumenMuridBerkas::class,
        LampiranIzinBerkas::class,
        LampiranKetidakhadiranBerkas::class,
        LampiranPengumumanBerkas::class,
        FotoKegiatanBerkas::class,
        PindaianSuratBerkas::class,
    ],

];
