<?php

namespace App\Actions\Ppdb;

use App\Actions\Keuangan\BuatTagihan;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Empat tagihan biaya penerimaan saat pendaftaran diterima (alur 5 Saat diterima dan Biaya penerimaan; spec 4.3):
 * uang pangkal, baju seragam, mutu pendidikan, dan SPP bulan pertama tahun ajaran tujuan. Aman dijalankan ulang.
 */
class BuatTagihanPenerimaan
{
    /** Jenis tagihan penerimaan selain SPP, urut seperti di formulir kertas. */
    public const JENIS_SEKALI = [KodeJenisTagihan::UangPangkal, KodeJenisTagihan::BajuSeragam, KodeJenisTagihan::MutuPendidikan];

    /**
     * Membuat tagihan yang belum ada, semuanya berjatuh tempo `jatuh_tempo_uang_pangkal` periode, atau jatuh tempo yang
     * diisi Operator untuk pindahan (spec 4.4). Hasilnya keempat
     * tagihan yang berlaku untuk pendaftaran itu, baik yang baru maupun yang sudah ada.
     *
     * @return Collection<int, Tagihan>
     *
     * @throws ValidationException
     */
    public function handle(Pendaftaran $pendaftaran, Murid $murid, ?Akun $pelaku): Collection
    {
        $pendaftaran->loadMissing('periode.tahunAjaran');
        $periode = $pendaftaran->periode;
        $jatuhTempo = ($pendaftaran->jatuh_tempo_penerimaan ?? $periode->jatuh_tempo_uang_pangkal)->toDateString();
        $hasil = collect();

        foreach (self::JENIS_SEKALI as $kode) {
            $jenis = $this->jenisSiap($kode);
            $ada = Tagihan::query()
                ->where('pendaftaran_id', $pendaftaran->id)
                ->where('jenis_tagihan_id', $jenis->id)
                ->where('status', '<>', StatusTagihan::Dibatalkan)
                ->first();

            $hasil->push($ada ?? Tagihan::query()->create([
                'murid_id' => $murid->id,
                'jenis_tagihan_id' => $jenis->id,
                'pendaftaran_id' => $pendaftaran->id,
                'nama' => $jenis->nama,
                'nominal' => $jenis->nominal_bawaan,
                'jatuh_tempo' => $jatuhTempo,
                'dibuat_oleh_id' => $pelaku?->id,
            ]));
        }

        return $hasil->push($this->spp($pendaftaran, $murid, $jatuhTempo, $pelaku));
    }

    /**
     * SPP bulan pertama tahun ajaran tujuan. Jika murid sudah punya SPP bulan itu yang berlaku, itu yang dipakai. Jika
     * yang ada sudah Dibatalkan karena penerimaan dibuka kembali, SPP dibuat tanpa kolom bulan agar tidak bertabrakan
     * dengan kunci unik, dan SPP bulanan tetap tidak menagih bulan itu dua kali.
     */
    private function spp(Pendaftaran $pendaftaran, Murid $murid, string $jatuhTempo, ?Akun $pelaku): Tagihan
    {
        $jenis = $this->jenisSiap(KodeJenisTagihan::Spp);
        $bulan = $pendaftaran->periode->tahunAjaran->tanggal_mulai->copy()->startOfMonth();
        $nama = BuatTagihan::namaBulanan($jenis, $bulan);

        $milikPendaftaran = Tagihan::query()
            ->where('pendaftaran_id', $pendaftaran->id)
            ->where('jenis_tagihan_id', $jenis->id)
            ->where('status', '<>', StatusTagihan::Dibatalkan)
            ->first();

        if ($milikPendaftaran !== null) {
            return $milikPendaftaran;
        }

        $bulanItu = Tagihan::query()->where('murid_id', $murid->id)->where('jenis_tagihan_id', $jenis->id)->whereDate('bulan', $bulan)->first();

        if ($bulanItu !== null && $bulanItu->status !== StatusTagihan::Dibatalkan) {
            return $bulanItu;
        }

        return Tagihan::query()->create([
            'murid_id' => $murid->id,
            'jenis_tagihan_id' => $jenis->id,
            'pendaftaran_id' => $pendaftaran->id,
            'nama' => $nama,
            'bulan' => $bulanItu === null ? $bulan->toDateString() : null,
            'nominal' => $jenis->nominal_bawaan,
            'jatuh_tempo' => $jatuhTempo,
            'dibuat_oleh_id' => $pelaku?->id,
        ]);
    }

    /**
     * Jenis tagihan berkode yang aktif dan punya nominal bawaan. Jika tidak, penerimaan gagal dengan pesan jelas.
     *
     * @throws ValidationException
     */
    private function jenisSiap(KodeJenisTagihan $kode): JenisTagihan
    {
        $jenis = JenisTagihan::berkode($kode);

        if (! $jenis->aktif || $jenis->nominal_bawaan === null) {
            throw ValidationException::withMessages(['pendaftaran' => "Jenis tagihan {$jenis->nama} belum aktif atau belum punya nominal bawaan. Atur dulu di Jenis Tagihan."]);
        }

        return $jenis;
    }
}
