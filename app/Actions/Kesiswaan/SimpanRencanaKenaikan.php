<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\HasilKenaikan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Kesiswaan\RencanaKenaikan;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan hasil alat kenaikan kelas untuk satu kelas asal (alur 4, spec 2.6). Rencana baru berlaku saat tahun
 * tujuan diaktifkan (TerapkanRencanaKenaikan). Satu baris yang salah membatalkan seluruh penyimpanan.
 */
class SimpanRencanaKenaikan
{
    public function __construct(private CatatLog $catat, private DaftarKenaikanKelas $daftar) {}

    /**
     * Menambah, mengubah, atau menghapus rencana murid kelas asal. `$rencana` berisi
     * `murid_id => ['hasil' => 'naik'|'tinggal_kelas'|'lulus'|null, 'kelas_tujuan_id' => int|null]`.
     * Hasil kosong menghapus rencana murid itu. Mengembalikan jumlah murid yang rencananya berubah.
     *
     * @param  array<int|string, array{hasil?: string|null, kelas_tujuan_id?: int|string|null}>  $rencana
     */
    public function handle(Akun $pelaku, Kelas $asal, array $rencana): int
    {
        Gate::forUser($pelaku)->authorize('akademik.kelola');

        return DB::transaction(function () use ($pelaku, $asal, $rencana): int {
            $asal = Kelas::query()->with(['tahunAjaran', 'tingkat'])->findOrFail($asal->id);
            $tujuan = TahunAjaran::tujuanKenaikan();

            if ($asal->tahunAjaran->status !== StatusTahunAjaran::Aktif) {
                throw ValidationException::withMessages(['kelas' => "Kenaikan kelas hanya dari kelas tahun ajaran Aktif. Kelas {$asal->nama} ada di tahun ajaran {$asal->tahunAjaran->nama}."]);
            }

            // Baris tahun tujuan dikunci agar penyimpanan tidak berselang dengan aktivasinya.
            $tujuan = $tujuan === null ? null : TahunAjaran::query()->lockForUpdate()->find($tujuan->id);

            if ($tujuan === null || $tujuan->status !== StatusTahunAjaran::Disiapkan) {
                throw ValidationException::withMessages(['tahun' => 'Belum ada tahun ajaran berikutnya yang Disiapkan. Buat tahun ajaran berikutnya lebih dulu.']);
            }

            $peta = $this->daftar->petaKelasAsal($asal->tahunAjaran);
            $idMurid = array_map('intval', array_keys($rencana));
            $murid = Murid::query()->whereIn('id', $idMurid)->lockForUpdate()->get()->keyBy('id');
            $lama = RencanaKenaikan::query()->where('tahun_ajaran_id', $tujuan->id)->whereIn('murid_id', $idMurid)->get()->keyBy('murid_id');
            $sudahDitempatkan = PenempatanKelas::query()
                ->whereIn('murid_id', $idMurid)
                ->whereHas('kelas', fn ($k) => $k->where('tahun_ajaran_id', $tujuan->id))
                ->with('kelas')
                ->get()
                ->keyBy('murid_id');

            $hasilBoleh = $this->daftar->pilihanHasil($asal);
            $kelasBoleh = $this->daftar->pilihanKelasTujuan($asal, $tujuan);
            $kesalahan = [];
            $baru = [];

            foreach ($rencana as $id => $isian) {
                $id = (int) $id;
                $nama = $murid->get($id)->nama_lengkap ?? "nomor {$id}";

                if (($peta[$id] ?? null) !== $asal->id) {
                    $kesalahan["rencana.{$id}"] = "Murid {$nama} bukan murid Aktif kelas {$asal->nama}.";

                    continue;
                }

                $teksHasil = $isian['hasil'] ?? null;

                if ($teksHasil === null || $teksHasil === '') {
                    $baru[$id] = null;

                    continue;
                }

                $hasil = HasilKenaikan::tryFrom((string) $teksHasil);

                if ($hasil === null || ! in_array($hasil, $hasilBoleh, true)) {
                    $kesalahan["rencana.{$id}"] = $asal->tingkat->adalahAkhir()
                        ? "Murid {$nama} di tingkat akhir hanya dapat Lulus atau Tinggal kelas."
                        : "Murid {$nama} di {$asal->tingkat->nama} selalu naik ke tingkat berikutnya.";

                    continue;
                }

                $kelasTujuan = null;

                if ($hasil->butuhKelas()) {
                    $kelasTujuan = filled($isian['kelas_tujuan_id'] ?? null) ? (int) $isian['kelas_tujuan_id'] : null;

                    if ($kelasTujuan === null) {
                        $kesalahan["rencana.{$id}"] = "Pilih kelas tujuan untuk {$nama}.";

                        continue;
                    }

                    if (! array_key_exists($kelasTujuan, $kelasBoleh)) {
                        $tingkat = $this->daftar->tingkatTujuan($asal)->nama ?? 'tingkat berikutnya';
                        $kesalahan["rencana.{$id}"] = "Kelas tujuan {$nama} harus kelas {$tingkat} di tahun ajaran {$tujuan->nama}.";

                        continue;
                    }

                    if ($sudahDitempatkan->has($id)) {
                        $kesalahan["rencana.{$id}"] = "Murid {$nama} sudah ditempatkan di kelas {$sudahDitempatkan->get($id)->kelas->nama} tahun ajaran {$tujuan->nama}. Hapus penempatan itu dulu jika ingin memakai alat kenaikan.";

                        continue;
                    }
                }

                $baru[$id] = ['hasil' => $hasil, 'kelas_tujuan_id' => $kelasTujuan];
            }

            if ($kesalahan !== []) {
                throw ValidationException::withMessages($kesalahan);
            }

            $nilaiLama = [];
            $nilaiBaru = [];

            foreach ($baru as $id => $isi) {
                $sebelum = $lama->get($id);
                $teksLama = $sebelum === null ? null : $this->teks($sebelum->hasil, $sebelum->kelas_tujuan_id, $kelasBoleh);
                $teksBaru = $isi === null ? null : $this->teks($isi['hasil'], $isi['kelas_tujuan_id'], $kelasBoleh);

                if ($teksLama === $teksBaru) {
                    continue;
                }

                if ($isi === null) {
                    $sebelum?->delete();
                } else {
                    RencanaKenaikan::query()->updateOrCreate(
                        ['murid_id' => $id, 'tahun_ajaran_id' => $tujuan->id],
                        ['hasil' => $isi['hasil'], 'kelas_tujuan_id' => $isi['kelas_tujuan_id']],
                    );
                }

                $kunci = $murid->get($id)->nama_lengkap;
                $kunci = array_key_exists($kunci, $nilaiBaru) ? "{$kunci} ({$id})" : $kunci;
                $nilaiLama[$kunci] = $teksLama;
                $nilaiBaru[$kunci] = $teksBaru;
            }

            if ($nilaiBaru !== []) {
                $this->catat->handle(
                    AksiLog::KenaikanSimpan,
                    'menyimpan rencana kenaikan kelas '.$asal->nama." ({$asal->tahunAjaran->nama} ke {$tujuan->nama}) untuk ".count($nilaiBaru).' murid',
                    $asal,
                    nilaiLama: $nilaiLama,
                    nilaiBaru: $nilaiBaru,
                    pelaku: $pelaku,
                );
            }

            return count($nilaiBaru);
        });
    }

    /**
     * Teks rencana untuk log dan perbandingan, misalnya "Naik ke B1" atau "Lulus".
     *
     * @param  array<int, string>  $namaKelas
     */
    private function teks(HasilKenaikan $hasil, ?int $kelasId, array $namaKelas): string
    {
        if (! $hasil->butuhKelas()) {
            return $hasil->label();
        }

        $kelas = $namaKelas[$kelasId] ?? Kelas::query()->whereKey($kelasId)->value('nama') ?? '-';

        return "{$hasil->label()} ke {$kelas}";
    }
}
