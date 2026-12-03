<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\JenisMutasiTabungan;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\MutasiTabungan;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\BukuTabungan;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Membatalkan saldo awal tabungan yang salah ketik saat impor (spec 3.8, Keputusan 2): baris pembalik di buku besar
 * tabungan, tanpa baris kas. Ditolak jika saldo anak akan kurang dari nol karena tabungannya sudah terpakai. Setelah
 * itu saldo awal anak itu dapat diimpor ulang.
 */
class BatalkanSaldoAwalTabungan
{
    public function __construct(private CatatLog $catat, private BukuTabungan $tabungan) {}

    /**
     * Membatalkan satu mutasi saldo awal dengan alasan.
     */
    public function handle(Akun $pelaku, MutasiTabungan $mutasi, ?string $alasan): MutasiTabungan
    {
        Gate::forUser($pelaku)->authorize('tabungan.batal');

        $isian = Validator::make(['alasan' => $alasan], [
            'alasan' => ['required', 'string', 'max:255'],
        ], ['alasan.required' => 'Alasan pembatalan wajib diisi.'], ['alasan' => 'Alasan'])->validate();
        $alasan = trim((string) $isian['alasan']);

        if ($mutasi->jenis !== JenisMutasiTabungan::SaldoAwal) {
            throw ValidationException::withMessages(['alasan' => 'Hanya saldo awal yang dibatalkan di sini.']);
        }

        return DB::transaction(function () use ($pelaku, $mutasi, $alasan) {
            $pembalik = $this->tabungan->batalkan($mutasi, $alasan, $pelaku);
            $murid = $mutasi->tabungan()->with('murid')->firstOrFail()->murid;

            $this->catat->handle(
                AksiLog::TabunganBatal,
                'membatalkan saldo awal tabungan '.Rupiah::format($mutasi->nominal)." {$murid->nama_lengkap}",
                $mutasi,
                nilaiBaru: ['alasan' => $alasan],
                pelaku: $pelaku,
            );

            return $pembalik;
        });
    }
}
