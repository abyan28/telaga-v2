<?php

namespace App\Support\Keuangan;

use App\Enums\Keuangan\StatusTagihan;
use App\Models\Keuangan\Tagihan;
use App\Support\Rupiah;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aturan pembagian satu pembayaran ke tagihan-tagihannya (alur 6, Pembagian ke tagihan; spec 3.3). Dipakai semua
 * cara mencatat pembayaran, termasuk bayar dari tabungan. Tagihan yang diperiksa sebaiknya sudah dikunci pemanggil.
 */
class PembagianPembayaran
{
    /**
     * Mengurutkan tagihan dari yang paling lama: jatuh tempo paling awal, lalu id.
     *
     * @param  Collection<int, Tagihan>  $tagihan
     * @return Collection<int, Tagihan>
     */
    public static function urutkan(Collection $tagihan): Collection
    {
        return $tagihan->sortBy([
            fn (Tagihan $a, Tagihan $b): int => $a->jatuh_tempo->toDateString() <=> $b->jatuh_tempo->toDateString(),
            fn (Tagihan $a, Tagihan $b): int => $a->id <=> $b->id,
        ])->values();
    }

    /**
     * Usulan pembagian: mulai dari tagihan paling lama, setiap tagihan mendapat sisanya jika uang cukup. Jika tidak cukup,
     * tagihan yang boleh dicicil mendapat sisa uang, sedangkan yang tidak boleh dicicil dilewati. Dengan `$semuaBolehSebagian`
     * (bayar dari tabungan, keputusan 185), semua tagihan boleh mendapat sisa uang. Hasilnya id tagihan ke jumlah bagian,
     * hanya yang lebih dari 0. Uang yang tidak terbagi dibiarkan (pemeriksaan akan menolaknya).
     *
     * @param  Collection<int, Tagihan>  $tagihan
     * @return array<int, int>
     */
    public static function usulan(Collection $tagihan, int $jumlah, bool $semuaBolehSebagian = false): array
    {
        $hasil = [];
        $uang = max(0, $jumlah);

        foreach (self::urutkan($tagihan) as $satu) {
            $sisa = $satu->sisa();

            if ($uang <= 0 || $sisa <= 0) {
                continue;
            }

            if ($uang >= $sisa) {
                $hasil[$satu->id] = $sisa;
                $uang -= $sisa;
            } elseif ($semuaBolehSebagian || $satu->bolehDicicil()) {
                $hasil[$satu->id] = $uang;
                $uang = 0;
            }
        }

        return $hasil;
    }

    /**
     * Memeriksa bahwa semua tagihan masih dapat dibayar: tidak Dibatalkan dan belum Lunas.
     *
     * @param  Collection<int, Tagihan>  $tagihan
     *
     * @throws ValidationException
     */
    public static function periksaTagihan(Collection $tagihan, string $kunci = 'tagihan'): void
    {
        if ($tagihan->isEmpty()) {
            throw ValidationException::withMessages([$kunci => 'Pilih minimal satu tagihan.']);
        }

        foreach ($tagihan as $satu) {
            if (! in_array($satu->status, StatusTagihan::belumLunas(), true)) {
                throw ValidationException::withMessages([$kunci => "Tagihan {$satu->label()} berstatus {$satu->status->label()}, jadi tidak dapat dibayar."]);
            }
        }
    }

    /**
     * Semua tagihan dalam satu pembayaran milik satu murid, atau milik beberapa murid yang tertaut ke akun wali yang sama
     * (alur 6: termasuk tagihan beberapa anak dari wali yang sama). Tagihan tanpa murid (biaya pendaftaran PPDB) hanya
     * boleh dibayar bersama tagihan pendaftaran yang sama (spec 4.3).
     *
     * @param  Collection<int, Tagihan>  $tagihan
     *
     * @throws ValidationException
     */
    public static function periksaSatuKeluarga(Collection $tagihan, string $kunci = 'tagihan'): void
    {
        if ($tagihan->contains(fn (Tagihan $t): bool => $t->murid_id === null)) {
            $satuPendaftaran = $tagihan->every(fn (Tagihan $t): bool => $t->murid_id === null)
                && $tagihan->pluck('pendaftaran_id')->unique()->count() === 1;

            if (! $satuPendaftaran) {
                throw ValidationException::withMessages([$kunci => 'Biaya pendaftaran PPDB dibayar tersendiri, tidak digabung dengan tagihan murid atau pendaftaran lain.']);
            }

            return;
        }

        $murid = $tagihan->pluck('murid_id')->unique()->values();

        if ($murid->count() <= 1) {
            return;
        }

        $adaWaliBersama = DB::table('wali_murid')
            ->whereIn('murid_id', $murid->all())
            ->groupBy('akun_id')
            ->havingRaw('COUNT(DISTINCT murid_id) = ?', [$murid->count()])
            ->exists();

        if (! $adaWaliBersama) {
            throw ValidationException::withMessages([$kunci => 'Satu pembayaran hanya untuk tagihan satu murid, atau beberapa anak dari wali yang sama.']);
        }
    }

    /**
     * Memeriksa pembagian terhadap sisa terkini dan mengembalikan pembagian yang bersih (id tagihan ke jumlah, hanya
     * yang lebih dari 0). Bagian 0 berarti tagihan itu tidak ikut dibayar.
     *
     * @param  Collection<int, Tagihan>  $tagihan  tagihan yang boleh menerima bagian
     * @param  array<array-key, mixed>  $pembagian  id tagihan ke jumlah bagian
     * @return array<int, int>
     *
     * @throws ValidationException
     */
    public static function periksa(Collection $tagihan, array $pembagian, int $jumlah, string $kunci = 'pembagian'): array
    {
        $perId = $tagihan->keyBy('id');
        $totalSisa = $tagihan->sum(fn (Tagihan $t): int => $t->sisa());

        if ($jumlah > $totalSisa) {
            throw ValidationException::withMessages([$kunci => 'Jumlah bayar '.Rupiah::format($jumlah).' melebihi total sisa tagihan yang dipilih, '.Rupiah::format($totalSisa).'. Tidak ada saldo titipan.']);
        }

        $bersih = [];

        foreach ($pembagian as $id => $bagian) {
            $satu = $perId->get((int) $id);

            if ($satu === null) {
                throw ValidationException::withMessages([$kunci => 'Pembagian hanya boleh ke tagihan yang dipilih.']);
            }

            if (! is_numeric($bagian) || (int) $bagian != $bagian || (int) $bagian < 0) {
                throw ValidationException::withMessages([$kunci => "Bagian untuk {$satu->label()} harus angka bulat, paling kecil 0."]);
            }

            $bagian = (int) $bagian;

            if ($bagian === 0) {
                continue;
            }

            if ($bagian > $satu->sisa()) {
                throw ValidationException::withMessages([$kunci => "Bagian untuk {$satu->label()} melebihi sisanya, ".Rupiah::format($satu->sisa()).'.']);
            }

            if (! $satu->bolehDicicil() && $bagian !== $satu->sisa()) {
                throw ValidationException::withMessages([$kunci => "{$satu->label()} tidak boleh dicicil, jadi bagiannya harus ".Rupiah::format($satu->sisa()).'.']);
            }

            $bersih[$satu->id] = $bagian;
        }

        if ($bersih === []) {
            // Usulan otomatis mengosongkan bagian tagihan yang tidak boleh dicicil bila uangnya kurang; jelaskan sebabnya.
            $tidakBolehCicil = $tagihan->first(fn (Tagihan $t): bool => ! $t->bolehDicicil() && $t->sisa() > $jumlah);

            if ($tidakBolehCicil !== null) {
                throw ValidationException::withMessages([$kunci => "{$tidakBolehCicil->label()} tidak boleh dicicil, jadi jumlah bayarnya harus ".Rupiah::format($tidakBolehCicil->sisa()).'.']);
            }

            throw ValidationException::withMessages([$kunci => 'Pembagian belum diisi.']);
        }

        $total = array_sum($bersih);

        if ($total !== $jumlah) {
            throw ValidationException::withMessages([$kunci => 'Jumlah pembagian '.Rupiah::format($total).' harus sama dengan jumlah bayar '.Rupiah::format($jumlah).'.']);
        }

        return $bersih;
    }
}
