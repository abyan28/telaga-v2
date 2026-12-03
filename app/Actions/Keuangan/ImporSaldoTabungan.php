<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\JenisMutasiTabungan;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\BukuTabungan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan impor saldo awal tabungan (alur 7, Tabungan murid; spec 3.8): satu mutasi `saldo_awal` per murid bertanggal
 * tanggal mulai, lewat BukuTabungan (boleh di bulan ditutup), tanpa baris kas karena uangnya sudah termasuk saldo awal
 * akun kas. Semua baris dalam satu transaksi, log memakai satu `kode_kelompok`.
 */
class ImporSaldoTabungan
{
    public function __construct(private PeriksaImporSaldoTabungan $periksa, private BukuTabungan $tabungan, private CatatLog $catat) {}

    /**
     * Memeriksa ulang baris di dalam transaksi, lalu menyimpan semuanya. Jika ada satu kesalahan, tidak ada yang
     * disimpan dan kesalahan dilempar sebagai ValidationException (kunci `impor`).
     *
     * @param  list<array{nomor: int, nilai: array<string, string|null>}>  $baris  keluaran PembacaSaldoTabungan
     * @return array{murid: int, total: int, kode_kelompok: string}
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, array $baris): array
    {
        Gate::forUser($pelaku)->authorize('tabungan.impor_saldo_awal');

        return DB::transaction(function () use ($pelaku, $baris): array {
            // Rekening setiap murid dikunci lebih dulu, agar dua impor bersamaan tidak memberi saldo awal ganda.
            $rekening = [];

            foreach ($this->idMurid($baris) as $id) {
                $rekening[$id] = $this->tabungan->rekening($id);
            }

            $pemeriksaan = $this->periksa->handle($pelaku, $baris);

            if ($pemeriksaan['jumlah_kesalahan'] > 0) {
                throw ValidationException::withMessages(['impor' => array_merge(...array_map(fn (array $b): array => $b['kesalahan'], $pemeriksaan['baris']))]);
            }

            $kode = (string) Str::uuid();
            $total = 0;

            foreach ($pemeriksaan['baris'] as $satu) {
                $isian = (array) $satu['isian'];
                $this->tabungan->catat($rekening[$isian['murid_id']] ?? $this->tabungan->rekening($isian['murid_id']), [
                    'tanggal' => $pemeriksaan['tanggal'],
                    'jenis' => JenisMutasiTabungan::SaldoAwal,
                    'nominal' => $isian['nominal'],
                    'keterangan' => 'Impor saldo awal',
                ], $pelaku);
                $total += $isian['nominal'];
            }

            $jumlah = count($pemeriksaan['baris']);
            $this->catat->handle(
                AksiLog::TabunganImporSaldoAwal,
                "mengimpor saldo awal tabungan {$jumlah} murid",
                nilaiBaru: ['murid' => $jumlah, 'total' => $total, 'tanggal' => $pemeriksaan['tanggal']],
                pelaku: $pelaku,
                kodeKelompok: $kode,
            );

            return ['murid' => $jumlah, 'total' => $total, 'kode_kelompok' => $kode];
        });
    }

    /**
     * Id murid yang dapat dibaca dari teks pilihan, urut agar kunci baris selalu berurutan sama.
     *
     * @param  list<array{nomor: int, nilai: array<string, string|null>}>  $baris
     * @return list<int>
     */
    private function idMurid(array $baris): array
    {
        $id = [];

        foreach ($baris as $satu) {
            if (preg_match('/#\s*(\d+)\s*$/u', (string) ($satu['nilai']['murid'] ?? ''), $cocok) === 1 && Murid::query()->whereKey((int) $cocok[1])->exists()) {
                $id[] = (int) $cocok[1];
            }
        }

        $id = array_values(array_unique($id));
        sort($id);

        return $id;
    }
}
