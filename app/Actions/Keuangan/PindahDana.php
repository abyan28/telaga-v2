<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\JenisTransaksiKas;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\BukuKas;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/**
 * Memindahkan dana antar-akun kas (alur 7, Pencatatan kas), misalnya menyetor uang tunai ke bank. Dicatat sebagai
 * satu baris `pindah`, sehingga pengurangan dan penambahan terjadi bersamaan. Bukan uang masuk atau keluar.
 */
class PindahDana
{
    public function __construct(private CatatLog $catat, private BukuKas $buku) {}

    /**
     * Memindahkan dana dari isian: tanggal, akun_kas_id (asal), akun_kas_tujuan_id, nominal, keterangan.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data): TransaksiKas
    {
        Gate::forUser($pelaku)->authorize('kas.catat');

        $isian = Validator::make($data, [
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'akun_kas_id' => ['required', 'integer'],
            'akun_kas_tujuan_id' => ['required', 'integer', 'different:akun_kas_id'],
            'nominal' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal.before_or_equal' => 'Tanggal tidak boleh setelah hari ini.',
            'akun_kas_tujuan_id.different' => 'Akun tujuan harus berbeda dari akun asal.',
            'nominal.min' => 'Nominal minimal Rp1.',
        ], [
            'tanggal' => 'Tanggal', 'akun_kas_id' => 'Dari Akun', 'akun_kas_tujuan_id' => 'Ke Akun', 'nominal' => 'Nominal',
            'keterangan' => 'Keterangan',
        ])->validate();

        return DB::transaction(function () use ($pelaku, $isian) {
            $baris = $this->buku->catat([
                'tanggal' => $isian['tanggal'],
                'akun_kas_id' => (int) $isian['akun_kas_id'],
                'akun_kas_tujuan_id' => (int) $isian['akun_kas_tujuan_id'],
                'jenis' => JenisTransaksiKas::Pindah,
                'nominal' => (int) $isian['nominal'],
                'keterangan' => filled($isian['keterangan'] ?? null) ? trim((string) $isian['keterangan']) : null,
            ], $pelaku);

            $asal = AkunKas::query()->findOrFail($baris->akun_kas_id);
            $tujuan = AkunKas::query()->findOrFail($baris->akun_kas_tujuan_id);

            $this->catat->handle(
                AksiLog::KasPindah,
                'memindahkan '.Rupiah::format($baris->nominal)." dari {$asal->nama} ke {$tujuan->nama}",
                $baris,
                nilaiBaru: [
                    'tanggal' => $baris->tanggal->toDateString(),
                    'dari' => $asal->nama,
                    'ke' => $tujuan->nama,
                    'nominal' => $baris->nominal,
                    'keterangan' => $baris->keterangan,
                ],
                pelaku: $pelaku,
            );

            return $baris;
        });
    }
}
