<?php

namespace App\Actions\Keuangan;

use App\Enums\Keuangan\JenisMutasiTabungan;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\MutasiTabungan;
use App\Models\Sistem\Akun;
use App\Support\Impor\PembacaExcel;
use App\Support\Impor\PilihanMuridImpor;
use App\Support\Keuangan\BukuKas;
use App\Support\Rupiah;
use Illuminate\Support\Facades\Gate;

/**
 * Memeriksa baris impor saldo awal tabungan tanpa menyimpan (alur 7, Tabungan murid; spec 3.8): satu saldo awal per
 * murid, nominal angka bulat lebih dari 0, dan tanggal mulai sudah ada. Pesan diawali "Baris N: ".
 */
class PeriksaImporSaldoTabungan
{
    /** Saldo terbesar satu anak. */
    private const MAKS_NOMINAL = 999_999_999;

    public function __construct(private BukuKas $buku) {}

    /**
     * Memeriksa semua baris keluaran PembacaSaldoTabungan.
     *
     * @param  list<array{nomor: int, nilai: array<string, string|null>}>  $baris
     * @return array{baris: list<array{nomor: int, murid: string, rincian: string, isian: array{murid_id: int, nominal: int}|null, kesalahan: list<string>, peringatan: list<string>}>, jumlah_kesalahan: int, tanggal: string|null}
     */
    public function handle(Akun $pelaku, array $baris): array
    {
        Gate::forUser($pelaku)->authorize('tabungan.impor_saldo_awal');

        $mulai = $this->buku->tanggalMulai();
        $terlihat = [];
        $hasil = [];
        $jumlah = 0;

        foreach ($baris as $satu) {
            $kesalahan = [];
            $murid = PilihanMuridImpor::cari($satu['nilai']['murid'] ?? null);
            $nominal = PembacaExcel::rupiah($satu['nilai']['saldo'] ?? null);

            if (is_string($murid)) {
                $kesalahan[] = $murid;
                $murid = null;
            } elseif (isset($terlihat[$murid->id])) {
                $kesalahan[] = "{$murid->nama_lengkap} sama dengan baris {$terlihat[$murid->id]}.";
            } else {
                $terlihat[$murid->id] = $satu['nomor'];

                if ($this->sudahAda($murid)) {
                    $kesalahan[] = "{$murid->nama_lengkap} sudah punya saldo awal. Batalkan dulu di halaman Saldo Tabungan jika salah.";
                }
            }

            if ($nominal === null || $nominal < 1 || $nominal > self::MAKS_NOMINAL) {
                $kesalahan[] = 'Saldo Awal harus angka bulat Rp1 sampai Rp'.number_format(self::MAKS_NOMINAL, 0, ',', '.').'.';
                $nominal = null;
            }

            if ($mulai === null) {
                $kesalahan[] = 'Tanggal mulai pembukuan belum ada. Buat akun kas dengan saldo awal per tanggal itu lebih dulu.';
            }

            $jumlah += count($kesalahan);
            $hasil[] = [
                'nomor' => $satu['nomor'],
                'murid' => $murid->nama_lengkap ?? (string) ($satu['nilai']['murid'] ?? '-'),
                'rincian' => 'Saldo awal '.Rupiah::format($nominal),
                'isian' => $kesalahan === [] && $murid !== null ? ['murid_id' => $murid->id, 'nominal' => $nominal] : null,
                'kesalahan' => array_map(fn (string $pesan): string => "Baris {$satu['nomor']}: {$pesan}", array_values(array_unique($kesalahan))),
                'peringatan' => [],
            ];
        }

        return ['baris' => $hasil, 'jumlah_kesalahan' => $jumlah, 'tanggal' => $mulai?->toDateString()];
    }

    /**
     * Apakah murid sudah punya saldo awal yang masih berlaku (bukan pembalik dan belum dibatalkan).
     */
    public static function sudahAda(Murid $murid): bool
    {
        return MutasiTabungan::query()
            ->whereHas('tabungan', fn ($t) => $t->where('murid_id', $murid->id))
            ->where('jenis', JenisMutasiTabungan::SaldoAwal)
            ->whereNull('membatalkan_id')
            ->whereDoesntHave('pembalik')
            ->exists();
    }
}
