<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan impor tunggakan lama (alur 6, Saldo awal saat sistem mulai dipakai; spec 3.8): semua baris dalam satu
 * transaksi sebagai tagihan bertanda saldo awal, tanpa penagihan, tanpa kabar ke wali (Keputusan 1), dan tanpa baris
 * kas. Log memakai satu `kode_kelompok`.
 */
class ImporTunggakan
{
    public function __construct(private PeriksaImporTunggakan $periksa, private CatatLog $catat) {}

    /**
     * Memeriksa ulang baris di dalam transaksi, lalu menyimpan semuanya. Jika ada satu kesalahan, tidak ada yang
     * disimpan dan kesalahan dilempar sebagai ValidationException (kunci `impor`). Hasilnya jumlah tagihan dan
     * totalnya.
     *
     * @param  list<array{nomor: int, nilai: array<string, string|null>}>  $baris  keluaran PembacaTunggakan
     * @return array{tagihan: int, total: int, kode_kelompok: string}
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, array $baris): array
    {
        Gate::forUser($pelaku)->authorize('tagihan.impor_saldo_awal');

        return DB::transaction(function () use ($pelaku, $baris): array {
            // Jenis tagihan dikunci agar dua impor bersamaan tidak membuat tagihan sekali yang sama dua kali.
            JenisTagihan::query()->lockForUpdate()->get(['id']);
            $pemeriksaan = $this->periksa->handle($pelaku, $baris);

            if ($pemeriksaan['jumlah_kesalahan'] > 0) {
                throw ValidationException::withMessages(['impor' => array_merge(...array_map(fn (array $b): array => $b['kesalahan'], $pemeriksaan['baris']))]);
            }

            $kode = (string) Str::uuid();
            $total = 0;

            foreach ($pemeriksaan['baris'] as $satu) {
                $isian = (array) $satu['isian'];
                Tagihan::query()->create([
                    ...$isian,
                    'terbayar' => 0,
                    'status' => StatusTagihan::BelumDibayar,
                    'saldo_awal' => true,
                    'dibuat_oleh_id' => $pelaku->id,
                ]);
                $total += (int) $isian['nominal'];
            }

            $jumlah = count($pemeriksaan['baris']);
            $this->catat->handle(
                AksiLog::TagihanImporSaldoAwal,
                "mengimpor {$jumlah} tunggakan lama",
                nilaiBaru: ['tagihan' => $jumlah, 'total' => $total],
                pelaku: $pelaku,
                kodeKelompok: $kode,
            );

            return ['tagihan' => $jumlah, 'total' => $total, 'kode_kelompok' => $kode];
        });
    }
}
