<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\AturanPembayaran;
use App\Support\Keuangan\BukuTabungan;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Pembagian tabungan akhir tahun untuk satu anak (alur 7, Pembagian akhir tahun): potongan dicatat sebagai pembayaran
 * dari tabungan, sisanya sebagai penarikan tunai, keduanya bertanda pembagian akhir tahun, sampai saldo nol.
 */
class SerahkanTabungan
{
    public function __construct(
        private CatatLog $catat,
        private AturanPembayaran $aturan,
        private BukuTabungan $tabungan,
        private BayarDariTabungan $bayar,
        private TarikTabungan $tarik,
    ) {}

    /**
     * Menyerahkan tabungan dari isian: `tagihan` (id tagihan yang dipotong, boleh kosong), `akun_kas_id`, dan `penerima`
     * (wajib jika masih ada sisa untuk orang tua). Tanggalnya hari ini. Hasilnya potongan dan uang yang diterima.
     *
     * @param  array<string, mixed>  $data
     * @return array{potongan: int, diterima: int}
     */
    public function handle(Akun $pelaku, Murid $murid, array $data, ?string $kodeKelompok = null): array
    {
        Gate::forUser($pelaku)->authorize('tabungan.pembagian');

        $isian = Validator::make($data, [
            'tagihan' => ['nullable', 'array'],
            'tagihan.*' => ['integer'],
            'akun_kas_id' => ['required', 'integer'],
            'penerima' => ['nullable', 'string', 'max:100'],
        ], [], ['tagihan' => 'Potongan', 'akun_kas_id' => 'Akun Kas', 'penerima' => 'Penerima'])->validate();

        return DB::transaction(function () use ($pelaku, $murid, $isian, $kodeKelompok) {
            $akun = $this->aturan->akunAktif($isian['akun_kas_id']);
            $rekening = $this->tabungan->rekening($murid);

            if ($rekening->saldo <= 0) {
                throw ValidationException::withMessages(['penerima' => "Saldo tabungan {$murid->nama_lengkap} sudah nol."]);
            }

            $potongan = 0;

            if (filled($isian['tagihan'] ?? null)) {
                $tagihan = $this->aturan->kunciTagihan($isian['tagihan']);
                $potongan = $this->bayar->bayar($pelaku, $murid, $tagihan, $akun, true, $kodeKelompok)->jumlah;
            }

            $sisa = $rekening->fresh()->saldo ?? 0;

            if ($sisa > 0) {
                if (blank($isian['penerima'] ?? null)) {
                    throw ValidationException::withMessages(['penerima' => "Pilih penerima uang tabungan {$murid->nama_lengkap}."]);
                }

                $this->tarik->tarik($pelaku, $murid, $akun, today(), $sisa, (string) $isian['penerima'], 'Pembagian tabungan akhir tahun', true);
            }

            $this->catat->handle(
                AksiLog::TabunganPembagian,
                "menyerahkan tabungan {$murid->nama_lengkap}: potongan ".Rupiah::format($potongan).', diterima orang tua '.Rupiah::format($sisa),
                $murid,
                nilaiBaru: ['potongan' => $potongan, 'diterima' => $sisa, 'penerima' => $sisa > 0 ? trim((string) $isian['penerima']) : null, 'akun_kas' => $akun->nama],
                pelaku: $pelaku,
                kodeKelompok: $kodeKelompok,
            );

            return ['potongan' => $potongan, 'diterima' => $sisa];
        });
    }
}
