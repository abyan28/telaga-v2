<?php

namespace App\Support\Kesiswaan;

use App\Enums\Ppdb\KodeJenisDokumen;
use App\Models\Kesiswaan\DokumenMurid;
use App\Models\Kesiswaan\Murid;
use App\Models\Ppdb\DokumenPendaftaran;

/**
 * Kartu Keluarga dan akta kelahiran yang berlaku untuk seorang murid: unggahan susulan (dokumen_murid) lebih dulu,
 * selebihnya berkas dari formulir PPDB murid itu (Task 12.14).
 */
class BerkasIdentitasMurid
{
    /** Jenis dokumen yang tampil di profil murid. */
    public const JENIS = [KodeJenisDokumen::KartuKeluarga, KodeJenisDokumen::AktaKelahiran];

    /**
     * Dokumen yang berlaku untuk satu jenis, atau null jika belum ada sama sekali.
     *
     * Mengembalikan juga ukuran berkas (byte) dan penanda PDF, untuk pratinjau di tab Dokumen (Task 14.20).
     *
     * @return array{nama: string, sumber: string, url: string, ukuran: int, pdf: bool}|null
     */
    public static function berlaku(Murid $murid, KodeJenisDokumen $jenis): ?array
    {
        $susulan = DokumenMurid::query()->where('murid_id', $murid->id)->where('jenis', $jenis)->first();

        if ($susulan !== null) {
            return [
                'nama' => $susulan->nama_berkas_asli,
                'sumber' => 'Unggahan setelah PPDB',
                'url' => route('berkas', ['jenis' => 'dokumen-murid', 'id' => $susulan->slug, 'v' => md5($susulan->berkas)]),
                'ukuran' => $susulan->ukuran,
                'pdf' => str_ends_with(strtolower($susulan->berkas), '.pdf'),
            ];
        }

        $ppdb = DokumenPendaftaran::query()
            ->whereHas('pendaftaran', fn ($kueri) => $kueri->where('murid_id', $murid->id))
            ->whereHas('jenisDokumen', fn ($kueri) => $kueri->where('kode', $jenis->value))
            ->latest('id')
            ->first();

        return $ppdb === null ? null : [
            'nama' => $ppdb->nama_berkas_asli,
            'sumber' => 'Formulir PPDB',
            'url' => route('berkas', ['jenis' => 'dokumen-pendaftaran', 'id' => $ppdb->slug]),
            'ukuran' => $ppdb->ukuran,
            'pdf' => str_ends_with(strtolower($ppdb->berkas), '.pdf'),
        ];
    }
}
