<?php

namespace App\Actions\Keuangan;

use App\Models\Keuangan\Penagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\AturanPembayaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Bayar sekaligus dari tabungan untuk semua tagihan satu penagihan yang belum lunas (alur 7, Bayar tagihan dari
 * tabungan). Setiap murid satu pembayaran. Murid yang tidak dapat dibayar dilewati beserta alasannya.
 */
class BayarPenagihanDariTabungan
{
    public function __construct(private AturanPembayaran $aturan, private BayarDariTabungan $bayar) {}

    /**
     * Membayar semua tagihan penagihan yang belum lunas dari tabungan muridnya, ke akun kas `$idAkun` (kosong = akun
     * tabungan bawaan). Hasilnya jumlah murid yang dibayar dan daftar murid yang dilewati (nama => alasan).
     *
     * @return array{dibayar: int, dilewati: array<string, string>}
     */
    public function handle(Akun $pelaku, Penagihan $penagihan, mixed $idAkun = null): array
    {
        Gate::forUser($pelaku)->authorize('tabungan.transaksi');

        $akun = $this->aturan->akunTabungan($idAkun);
        $tagihan = Tagihan::query()
            ->where('penagihan_id', $penagihan->id)
            ->belumLunas()
            ->with('murid')
            ->get()
            ->sortBy(fn (Tagihan $t): string => (string) $t->murid?->nama_lengkap);

        if ($tagihan->isEmpty()) {
            throw ValidationException::withMessages(['penagihan' => 'Semua tagihan di tagihan massal ini sudah lunas atau dibatalkan.']);
        }

        $kode = (string) Str::uuid();
        $hasil = ['dibayar' => 0, 'dilewati' => []];

        foreach ($tagihan as $satu) {
            $murid = $satu->murid;

            try {
                // Setiap murid di transaksinya sendiri, agar murid yang ditolak tidak membatalkan murid lain.
                DB::transaction(fn () => $this->bayar->bayar($pelaku, $murid, $this->aturan->kunciTagihan([$satu->id]), $akun, kodeKelompok: $kode));
                $hasil['dibayar']++;
            } catch (ValidationException $e) {
                $hasil['dilewati'][$murid->nama_lengkap] = (string) collect($e->errors())->flatten()->first();
            }
        }

        return $hasil;
    }
}
