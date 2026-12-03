<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Sistem\CatatLog;
use App\Actions\Wali\BuatAkunWali;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan hasil impor murid dari Excel (spec 2.5): semua baris atau tidak sama sekali. Setiap baris menjadi murid Aktif
 * yang ditempatkan di kelasnya, dan baris beremail membuat atau menautkan akun wali tanpa mengirim email aktivasi
 * (pengirimannya lewat aksi massal di Akun Wali). Semua log memakai satu `kode_kelompok`.
 */
class ImporMurid
{
    public function __construct(
        private PeriksaImporMurid $periksa,
        private SimpanMurid $simpanMurid,
        private TempatkanMurid $tempatkan,
        private BuatAkunWali $buatAkunWali,
        private CatatLog $catat,
    ) {}

    /**
     * Memeriksa ulang baris di dalam transaksi (data dapat berubah sejak pratinjau), lalu menyimpan semuanya. Jika ada
     * satu kesalahan, tidak ada yang disimpan dan kesalahan dilempar sebagai ValidationException (kunci `impor`).
     * Hasilnya jumlah murid, akun wali baru, dan murid yang ditautkan ke akun wali yang sudah ada.
     *
     * @param  list<array{nomor: int, nilai: array<string, string|null>}>  $baris  keluaran PembacaMurid
     * @return array{murid: int, akun_baru: int, akun_ada: int, kode_kelompok: string}
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, TahunAjaran $tahun, array $baris): array
    {
        Gate::forUser($pelaku)->authorize('murid.impor');

        return DB::transaction(function () use ($pelaku, $tahun, $baris): array {
            $tahun = TahunAjaran::query()->lockForUpdate()->findOrFail($tahun->id);

            if ($tahun->terkunci()) {
                throw ValidationException::withMessages(['impor' => "Tahun ajaran {$tahun->nama} sudah Selesai dan datanya dikunci."]);
            }

            $pemeriksaan = $this->periksa->handle($pelaku, $tahun, $baris);

            if ($pemeriksaan['jumlah_kesalahan'] > 0) {
                $pesan = [];

                foreach ($pemeriksaan['baris'] as $satu) {
                    array_push($pesan, ...$satu['kesalahan']);
                }

                throw ValidationException::withMessages(['impor' => $pesan]);
            }

            $kode = (string) Str::uuid();
            $tanggalMulai = CarbonImmutable::parse($tahun->tanggal_mulai->toDateString());
            $akunBaru = 0;
            $akunAda = 0;
            $akunDiproses = [];

            foreach ($pemeriksaan['baris'] as $satu) {
                $murid = $this->simpanMurid->buat($pelaku, $satu['isian'], $kode);
                $this->tempatkan->handle($pelaku, $murid, Kelas::query()->findOrFail($satu['kelas_id']), $tanggalMulai, $kode);

                if ($satu['wali'] === null) {
                    continue;
                }

                $akun = $this->buatAkunWali->handle($pelaku, $satu['wali'], [$murid], kirim: false, kodeKelompok: $kode);

                // Satu akun dihitung sekali, walau menjadi wali beberapa anak di berkas yang sama.
                if (! isset($akunDiproses[$akun->id])) {
                    $akunDiproses[$akun->id] = true;
                    $akun->wasRecentlyCreated ? $akunBaru++ : $akunAda++;
                }
            }

            $this->catat->handle(
                AksiLog::MuridImpor,
                'mengimpor '.count($pemeriksaan['baris'])." murid ke tahun ajaran {$tahun->nama}",
                $tahun,
                nilaiBaru: ['murid' => count($pemeriksaan['baris']), 'akun_wali_baru' => $akunBaru, 'tahun_ajaran' => $tahun->nama],
                pelaku: $pelaku,
                kodeKelompok: $kode,
            );

            return ['murid' => count($pemeriksaan['baris']), 'akun_baru' => $akunBaru, 'akun_ada' => $akunAda, 'kode_kelompok' => $kode];
        });
    }
}
