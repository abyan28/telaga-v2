<?php

namespace App\Actions\Surat;

use App\Actions\Sistem\AmbilNomorUrut;
use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\KunciPengaturan;
use App\Enums\Surat\StatusSurat;
use App\Models\Sistem\Akun;
use App\Models\Surat\Surat;
use App\Support\Pengaturan;
use App\Support\Surat\DataIsianSurat;
use App\Support\Surat\HtmlSurat;
use App\Support\Surat\IsianSurat;
use App\Support\Surat\KopSurat;
use App\Support\Surat\NomorSurat;
use App\Support\Surat\PenandaTangan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menerbitkan surat Draf (alur 11): memberi nomor dan menyimpan salinan isi, kop, serta penanda tangan. Izin
 * `surat.kelola`.
 */
class TerbitkanSurat
{
    public function __construct(
        private AmbilNomorUrut $nomorUrut,
        private PenandaTangan $penanda,
        private KopSurat $kop,
        private Pengaturan $pengaturan,
        private CatatLog $catat,
    ) {}

    /**
     * Menerbitkan satu surat. Nomor urut ikut batal jika penerbitan gagal, sehingga tidak ada celah.
     */
    public function handle(Akun $pelaku, Surat $surat): Surat
    {
        Gate::forUser($pelaku)->authorize('surat.kelola');

        $penanda = $this->penanda->sekarang();

        if ($penanda === null) {
            throw ValidationException::withMessages(['penanda' => 'Pilih dulu akun Kepala RA penanda tangan di Pengaturan.']);
        }

        $kop = $this->kop->data();

        return DB::transaction(function () use ($pelaku, $surat, $penanda, $kop): Surat {
            $surat = Surat::query()->with('jenis')->lockForUpdate()->findOrFail($surat->id);

            if ($surat->status !== StatusSurat::Draf) {
                throw ValidationException::withMessages(['status' => 'Surat ini sudah diterbitkan atau dibatalkan.']);
            }

            $tanggal = today();
            $urut = $this->nomorUrut->handle(NomorSurat::kunciUrut($tanggal));
            $nomor = NomorSurat::susun((string) $this->pengaturan->ambil(KunciPengaturan::FormatNomorSurat), $urut, $surat->jenis->kode, $tanggal);

            if (mb_strlen($nomor) > 60) {
                throw ValidationException::withMessages(['nomor' => 'Nomor surat lebih dari 60 huruf. Pendekkan format nomor surat di Pengaturan.']);
            }

            if (Surat::query()->where('nomor', $nomor)->exists()) {
                throw ValidationException::withMessages(['nomor' => "Nomor {$nomor} sudah dipakai. Periksa format nomor surat di Pengaturan."]);
            }

            $isi = HtmlSurat::isi($surat->isi, [
                IsianSurat::NOMOR => $nomor,
                IsianSurat::TANGGAL => DataIsianSurat::tanggal($tanggal),
                'nama_kepala' => $penanda['nama'],
                'nuptk_kepala' => $penanda['nuptk'] ?? '-',
            ]);

            // Isian lain yang disisipkan Operator di Draf diisi dari data sekarang.
            $isi = HtmlSurat::isi($isi, app(DataIsianSurat::class)->saatDraf($surat->murid, $surat->pegawai));

            $surat->update([
                'status' => StatusSurat::Terbit,
                'nomor' => $nomor,
                'tanggal_surat' => $tanggal,
                'penanda_tangan_id' => $penanda['id'],
                'isi_terbit' => [
                    'isi' => $isi,
                    'kop' => $kop,
                    'ukuran_kertas' => $surat->ukuran_kertas->value,
                    'penanda' => ['nama' => $penanda['nama'], 'jabatan' => $penanda['jabatan'], 'nuptk' => $penanda['nuptk'] ?? '-'],
                ],
                'diterbitkan_oleh_id' => $pelaku->id,
                'terbit_pada' => now(),
            ]);

            $this->catat->handle(AksiLog::SuratTerbit, "menerbitkan surat {$nomor}", $surat, nilaiBaru: ['nomor' => $nomor, 'jenis' => $surat->jenis->nama], pelaku: $pelaku);

            return $surat;
        });
    }
}
