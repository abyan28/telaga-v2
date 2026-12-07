<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use App\Support\Ekspor\BukuDaftarGtk;
use App\Support\Ekspor\LembarExcel;
use Illuminate\Support\Facades\Gate;

/**
 * Excel Daftar GTK dari profil pegawai untuk membantu mengisi EMIS GTK (alur 10, spec 5.6). Hanya pemegang
 * `pegawai.kelola`. Setiap unduhan dicatat di log karena berkas memuat NIK dan NUPTK.
 */
class EksporDaftarGtk
{
    /**
     * Membuat berkas. Mengembalikan nama berkas, isi .xlsx, dan jumlah pegawai yang diekspor.
     *
     * @return array{berkas: string, isi: string, jumlah: int}
     */
    public function handle(Akun $pelaku): array
    {
        Gate::forUser($pelaku)->authorize('pegawai.kelola');

        $pegawai = BukuDaftarGtk::pegawai();
        $isi = LembarExcel::isi((new BukuDaftarGtk)->susun($pegawai));

        app(CatatLog::class)->handle(AksiLog::Ekspor, "mengunduh Excel Daftar GTK ({$pegawai->count()} pegawai)", null, null, null, ['jumlah' => $pegawai->count()], $pelaku);

        return ['berkas' => 'daftar-gtk-'.now()->format('Y-m-d').'.xlsx', 'isi' => $isi, 'jumlah' => $pegawai->count()];
    }
}
