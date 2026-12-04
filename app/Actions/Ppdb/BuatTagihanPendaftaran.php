<?php

namespace App\Actions\Ppdb;

use App\Actions\Keuangan\KabariTagihanBaru;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use App\Support\Pengaturan;
use Illuminate\Validation\ValidationException;

/**
 * Tagihan biaya pendaftaran PPDB (alur 5 langkah 1, alur 6 Pembuatan tagihan; spec 4.3). Belum punya murid sampai
 * anaknya diterima. Dipanggil di dalam transaksi pemanggil setelah baris pendaftaran dikunci.
 */
class BuatTagihanPendaftaran
{
    public function __construct(private Pengaturan $pengaturan, private KabariTagihanBaru $kabari) {}

    /**
     * Membuat tagihan biaya pendaftaran dengan nominal bawaan jenisnya dan jatuh tempo hari ini ditambah batas bayar.
     * Tidak membuat tagihan kedua jika pendaftaran sudah punya yang tidak Dibatalkan. `$kabari` mengirim TagihanBaru ke
     * akun pendaftar.
     *
     * @throws ValidationException
     */
    public function handle(Pendaftaran $pendaftaran, ?Akun $pelaku, bool $kabari = true): Tagihan
    {
        $ada = $pendaftaran->tagihanBiayaPendaftaran();

        if ($ada !== null) {
            return $ada;
        }

        $jenis = JenisTagihan::berkode(KodeJenisTagihan::BiayaPendaftaran);

        if (! $jenis->aktif || $jenis->nominal_bawaan === null) {
            throw ValidationException::withMessages(['formulir' => 'Jenis tagihan Biaya Pendaftaran belum aktif atau belum punya nominal. Hubungi sekolah.']);
        }

        $pendaftaran->loadMissing('periode.tahunAjaran');

        $tagihan = Tagihan::query()->create([
            'murid_id' => $pendaftaran->murid_id,
            'jenis_tagihan_id' => $jenis->id,
            'pendaftaran_id' => $pendaftaran->id,
            'nama' => $jenis->nama.' '.$pendaftaran->periode->nama(),
            'nominal' => $jenis->nominal_bawaan,
            'jatuh_tempo' => today()->addDays((int) $this->pengaturan->ambil(KunciPengaturan::BatasBayarBiayaPendaftaran))->toDateString(),
            'dibuat_oleh_id' => $pelaku?->id,
        ]);

        if ($kabari) {
            $this->kabari->handle([$tagihan]);
        }

        return $tagihan;
    }
}
