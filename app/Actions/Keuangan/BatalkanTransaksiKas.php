<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\BukuKas;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Membatalkan catatan kas manual dengan baris pembalik (alur 7, Koreksi). Baris dari pembayaran, pengembalian, atau
 * tabungan dibatalkan lewat catatan asalnya. Baris pembalik memakai tanggal baris asal, atau hari ini jika bulan
 * asalnya sudah ditutup.
 */
class BatalkanTransaksiKas
{
    public function __construct(private CatatLog $catat, private BukuKas $buku) {}

    /**
     * Membatalkan baris dengan alasan.
     */
    public function handle(Akun $pelaku, TransaksiKas $baris, ?string $alasan): TransaksiKas
    {
        Gate::forUser($pelaku)->authorize('kas.batal');

        $isian = Validator::make(['alasan' => $alasan], [
            'alasan' => ['required', 'string', 'max:255'],
        ], ['alasan.required' => 'Alasan pembatalan wajib diisi.'], ['alasan' => 'Alasan'])->validate();

        return DB::transaction(function () use ($pelaku, $baris, $isian) {
            $baris = TransaksiKas::query()->lockForUpdate()->findOrFail($baris->id);

            if ($baris->otomatis()) {
                throw ValidationException::withMessages(['alasan' => $this->asalOtomatis($baris)]);
            }

            $pembalik = $this->buku->batalkan($baris, trim((string) $isian['alasan']), $pelaku);

            $this->catat->handle(
                AksiLog::KasBatal,
                'membatalkan catatan kas '.mb_strtolower($baris->jenis->label()).' '.Rupiah::format($baris->nominal).' tanggal '.$baris->tanggal->format('d/m/Y'),
                $baris,
                nilaiBaru: ['pembalik_id' => $pembalik->id, 'tanggal_pembalik' => $pembalik->tanggal->toDateString(), 'alasan' => $pembalik->keterangan],
                pelaku: $pelaku,
            );

            return $pembalik;
        });
    }

    /**
     * Pesan untuk baris otomatis: sebutkan catatan asal yang harus dibatalkan.
     */
    private function asalOtomatis(TransaksiKas $baris): string
    {
        return match (true) {
            $baris->pembayaran_id !== null => 'Catatan ini dari pembayaran wali. Batalkan pembayarannya di halaman Pembayaran.',
            $baris->pengembalian_id !== null => 'Catatan ini dari pengembalian uang. Batalkan pengembaliannya di halaman Pengembalian.',
            default => 'Catatan ini dari tabungan. Batalkan lewat catatan tabungannya.',
        };
    }
}
