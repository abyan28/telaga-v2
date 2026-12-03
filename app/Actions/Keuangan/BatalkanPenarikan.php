<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\JenisMutasiTabungan;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\MutasiTabungan;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\BukuKas;
use App\Support\Keuangan\BukuTabungan;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Membatalkan penarikan tunai yang salah catat (alur 7, Koreksi): baris pembalik di buku besar tabungan dan kas,
 * sehingga saldo tabungan dan saldo akun kembali.
 */
class BatalkanPenarikan
{
    public function __construct(private CatatLog $catat, private BukuTabungan $tabungan, private BukuKas $kas) {}

    /**
     * Membatalkan satu mutasi penarikan dengan alasan.
     */
    public function handle(Akun $pelaku, MutasiTabungan $mutasi, ?string $alasan): MutasiTabungan
    {
        Gate::forUser($pelaku)->authorize('tabungan.batal');

        $isian = Validator::make(['alasan' => $alasan], [
            'alasan' => ['required', 'string', 'max:255'],
        ], ['alasan.required' => 'Alasan pembatalan wajib diisi.'], ['alasan' => 'Alasan'])->validate();
        $alasan = trim((string) $isian['alasan']);

        if ($mutasi->jenis !== JenisMutasiTabungan::Penarikan) {
            throw ValidationException::withMessages(['alasan' => 'Hanya penarikan tunai yang dibatalkan di sini. Setoran dibatalkan di halaman Setoran, pembayaran di halaman Pembayaran.']);
        }

        return DB::transaction(function () use ($pelaku, $mutasi, $alasan) {
            $baris = TransaksiKas::query()->where('mutasi_tabungan_id', $mutasi->id)->whereNull('membatalkan_id')->whereDoesntHave('pembalik')->get();
            $pembalik = $this->tabungan->batalkan($mutasi, $alasan, $pelaku);

            foreach ($baris as $satu) {
                $this->kas->batalkan($satu, $alasan, $pelaku);
            }

            $murid = $mutasi->tabungan()->with('murid')->firstOrFail()->murid;
            $this->catat->handle(
                AksiLog::TabunganBatal,
                'membatalkan penarikan tabungan '.Rupiah::format($mutasi->nominal)." {$murid->nama_lengkap} oleh {$mutasi->penerima}",
                $mutasi,
                nilaiBaru: ['alasan' => $alasan],
                pelaku: $pelaku,
            );

            return $pembalik;
        });
    }
}
