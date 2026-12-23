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
use App\Support\Surat\BerkasWord;
use App\Support\Surat\DataIsianSurat;
use App\Support\Surat\GambarSurat;
use App\Support\Surat\NomorSurat;
use App\Support\Surat\PenandaSurat;
use App\Support\Surat\PenandaTangan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menerbitkan surat Draf (alur 11): memberi nomor, mengisi penanda terbit di berkas Word, dan menyimpan hasilnya sebagai
 * berkas terbit yang tidak pernah ditimpa. Izin `surat.kelola`.
 */
class TerbitkanSurat
{
    public function __construct(
        private AmbilNomorUrut $nomorUrut,
        private PenandaTangan $penanda,
        private Pengaturan $pengaturan,
        private DataIsianSurat $isian,
        private GambarSurat $gambar,
        private BerkasWord $word,
        private CatatLog $catat,
    ) {}

    /**
     * Menerbitkan satu surat. Nomor urut dan berkas terbit ikut batal jika penerbitan gagal, sehingga tidak ada celah.
     */
    public function handle(Akun $pelaku, Surat $surat): Surat
    {
        Gate::forUser($pelaku)->authorize('surat.kelola');

        $penanda = $this->penanda->sekarang();
        if ($penanda === null) {
            throw ValidationException::withMessages(['penanda' => 'Pilih dulu akun Kepala RA penanda tangan di Pengaturan.']);
        }

        return DB::transaction(function () use ($pelaku, $surat, $penanda): Surat {
            $surat = Surat::query()->with(['jenis', 'murid', 'pegawai'])->lockForUpdate()->findOrFail($surat->id);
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

            // Penanda terbit, lalu penanda data yang mungkin ditambahkan Operator di Draf diisi dari data sekarang.
            $nilai = [
                PenandaSurat::NOMOR => $nomor,
                PenandaSurat::TANGGAL => DataIsianSurat::tanggal($tanggal),
                'nama_penanda' => $penanda['nama'],
                'jabatan_penanda' => $penanda['jabatan'],
                'nuptk_penanda' => $penanda['nuptk'] ?? '-',
            ] + $this->isian->saatDraf($surat->murid, $surat->pegawai);

            $ttd = $this->gambar->gabungan($penanda['id']);
            try {
                $isi = $this->word->isi($this->word->baca($surat->berkas), $nilai, $ttd ?? '');
            } finally {
                if ($ttd !== null) {
                    @unlink($ttd);
                }
            }
            $lokasi = $this->word->simpan($isi, 'terbit');
            DB::afterRollBack(fn () => $this->word->hapus($lokasi));

            $surat->update([
                'status' => StatusSurat::Terbit,
                'nomor' => $nomor,
                'tanggal_surat' => $tanggal,
                'penanda_tangan_id' => $penanda['id'],
                'berkas_terbit' => $lokasi,
                'data_terbit' => [
                    'penanda' => ['nama' => $penanda['nama'], 'jabatan' => $penanda['jabatan'], 'nuptk' => $penanda['nuptk'] ?? '-'],
                    'gambar_ttd' => $ttd !== null,
                ],
                'diterbitkan_oleh_id' => $pelaku->id,
                'terbit_pada' => now(),
            ]);
            $this->catat->handle(AksiLog::SuratTerbit, "menerbitkan surat {$nomor}", $surat, nilaiBaru: ['nomor' => $nomor, 'jenis' => $surat->jenis->nama], pelaku: $pelaku);

            return $surat;
        });
    }
}
