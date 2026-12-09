<?php

namespace App\Actions\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Absensi\AbsensiKelas;
use App\Models\Absensi\AbsensiMurid;
use App\Models\Absensi\HariLibur;
use App\Models\Sistem\Akun;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Menambah atau mengubah hari libur (alur 8). Jika rentang yang dijadikan libur sudah berisi absensi, sistem meminta
 * konfirmasi lalu menghapus absensi pada tanggal itu. Penghitungan dan penghapusannya ada di `jumlahAbsensi()` dan `hapusAbsensi()`.
 */
class SimpanHariLibur
{
    public function __construct(private CatatLog $catat, private ProsesPengajuanIzin $pengajuanIzin) {}

    /**
     * Menyimpan hari libur dari isian. `$hapusAbsensi` bernilai true setelah pengguna mengonfirmasi penghapusan absensi.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data, ?HariLibur $hariLibur = null, bool $hapusAbsensi = false): HariLibur
    {
        Gate::forUser($pelaku)->authorize('absensi.hari_libur');

        $isian = Validator::make($data, [
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'keterangan' => ['required', 'string', 'max:150'],
            'pegawai_tetap_masuk' => ['boolean'],
        ], [
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ], ['tanggal_mulai' => 'Tanggal mulai', 'tanggal_selesai' => 'Tanggal selesai', 'keterangan' => 'Keterangan'])->validate();

        $mulai = Carbon::parse($isian['tanggal_mulai']);
        $selesai = Carbon::parse($isian['tanggal_selesai']);
        $terdampak = $this->jumlahAbsensi($mulai, $selesai);

        if ($terdampak > 0 && ! $hapusAbsensi) {
            throw ValidationException::withMessages(['tanggal_mulai' => "Sudah ada {$terdampak} catatan absensi pada tanggal itu. Konfirmasi penghapusannya lebih dulu."]);
        }

        $kolom = [
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_selesai' => $selesai->toDateString(),
            'keterangan' => trim((string) $isian['keterangan']),
            'pegawai_tetap_masuk' => (bool) ($isian['pegawai_tetap_masuk'] ?? false),
        ];

        return DB::transaction(function () use ($pelaku, $hariLibur, $kolom, $mulai, $selesai, $terdampak) {
            if ($terdampak > 0) {
                $this->hapusAbsensi($mulai, $selesai);
            }

            if ($hariLibur === null) {
                $hariLibur = HariLibur::query()->create($kolom + ['dibuat_oleh_id' => $pelaku->id]);
                $this->catat->handle(AksiLog::HariLiburSimpan, "menambah hari libur {$hariLibur->keterangan}", $hariLibur, nilaiBaru: $kolom, dataTambahan: $this->dataTambahan($terdampak), pelaku: $pelaku);

                return $hariLibur;
            }

            $hariLibur = HariLibur::query()->lockForUpdate()->findOrFail($hariLibur->id);
            $lama = $this->ringkas($hariLibur);
            $rentangLama = [$hariLibur->tanggal_mulai->copy(), $hariLibur->tanggal_selesai->copy()];
            $hariLibur->update($kolom);
            // Tanggal yang tidak lagi libur kembali menerima pengajuan izin yang sudah Diterima (T13 Task 10.3).
            $this->pengajuanIzin->terapkanUlang($rentangLama[0], $rentangLama[1]);
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, $this->ringkas($hariLibur->refresh()));

            if ($nilaiLama !== [] || $nilaiBaru !== [] || $terdampak > 0) {
                $this->catat->handle(AksiLog::HariLiburSimpan, "mengubah hari libur {$hariLibur->keterangan}", $hariLibur, $nilaiLama, $nilaiBaru, $this->dataTambahan($terdampak), $pelaku);
            }

            return $hariLibur;
        });
    }

    /**
     * Banyak catatan absensi (murid dan penanda kelas) pada rentang tanggal.
     */
    public function jumlahAbsensi(Carbon $mulai, Carbon $selesai): int
    {
        $rentang = [$mulai->toDateString(), $selesai->toDateString()];

        return AbsensiMurid::query()->whereBetween('tanggal', $rentang)->count()
            + AbsensiKelas::query()->whereBetween('tanggal', $rentang)->count();
    }

    /**
     * Menghapus absensi kelas dan murid pada rentang tanggal.
     */
    private function hapusAbsensi(Carbon $mulai, Carbon $selesai): void
    {
        $rentang = [$mulai->toDateString(), $selesai->toDateString()];

        AbsensiMurid::query()->whereBetween('tanggal', $rentang)->delete();
        AbsensiKelas::query()->whereBetween('tanggal', $rentang)->delete();
    }

    /**
     * Keterangan tambahan log bila ada absensi yang ikut terhapus.
     *
     * @return array<string, int>|null
     */
    private function dataTambahan(int $terdampak): ?array
    {
        return $terdampak > 0 ? ['absensi_dihapus' => $terdampak] : null;
    }

    /**
     * Kolom hari libur yang dicatat di log.
     *
     * @return array<string, scalar>
     */
    private function ringkas(HariLibur $hariLibur): array
    {
        return [
            'tanggal_mulai' => $hariLibur->tanggal_mulai->toDateString(),
            'tanggal_selesai' => $hariLibur->tanggal_selesai->toDateString(),
            'keterangan' => $hariLibur->keterangan,
            'pegawai_tetap_masuk' => $hariLibur->pegawai_tetap_masuk,
        ];
    }
}
