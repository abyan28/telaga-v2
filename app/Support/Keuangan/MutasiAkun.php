<?php

namespace App\Support\Keuangan;

use App\Enums\Keuangan\JenisTransaksiKas;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\TransaksiKas;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Mutasi satu akun kas dalam satu periode seperti mutasi rekening bank (alur 7, Mutasi Akun; Task 14.11): saldo awal,
 * baris per baris dengan saldo berjalan, dan saldo akhir. Dibaca dari buku besar `transaksi_kas` tanpa mengubahnya.
 * Urutan tetap tanggal naik, waktu dicatat, lalu id, supaya saldo berjalan selalu benar. Saldo berjalan dihitung
 * fungsi jendela SQL di subkueri, sehingga tiap baris punya saldo yang benar di halaman tabel mana pun.
 */
class MutasiAkun
{
    /** Pengali tanda baris pembalik: baris asal 1, baris pembalik -1. */
    private const TANDA_PEMBALIK = 'CASE WHEN t.membatalkan_id IS NULL THEN 1 ELSE -1 END';

    /**
     * Ringkasan periode: saldo awal, uang masuk dan keluar (bersih dari koreksi, termasuk titipan tabungan yang
     * mengubah saldo akun), pindah dana bersih, dan saldo akhir. `saldoAwal + masuk - keluar + pindahBersih = saldoAkhir`.
     *
     * @return array{saldoAwal: int, masuk: int, keluar: int, titipanMasuk: int, titipanKeluar: int, pindahBersih: int, saldoAkhir: int}
     */
    public function handle(AkunKas $akun, CarbonInterface $dari, CarbonInterface $sampai): array
    {
        [$awal, $akhir] = [Carbon::parse($dari)->startOfDay(), Carbon::parse($sampai)->startOfDay()];

        $perJenis = DB::table('transaksi_kas AS t')
            ->where(fn ($q) => $q->where('t.akun_kas_id', $akun->id)->orWhere('t.akun_kas_tujuan_id', $akun->id))
            ->whereBetween('t.tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->groupBy('t.jenis')
            ->selectRaw('t.jenis, COALESCE(SUM(t.nominal * ('.self::TANDA_PEMBALIK.') * (CASE WHEN t.akun_kas_id = ? THEN 1 ELSE -1 END)), 0) AS jumlah', [$akun->id])
            ->pluck('jumlah', 'jenis');

        $masuk = (int) ($perJenis['masuk'] ?? 0);
        $keluar = (int) ($perJenis['keluar'] ?? 0);
        $titipanMasuk = (int) ($perJenis['titipan_masuk'] ?? 0);
        $titipanKeluar = (int) ($perJenis['titipan_keluar'] ?? 0);
        // Pindah dana dihitung dari sisi akun tujuan bertanda +, dari sisi akun asal bertanda −.
        $pindahBersih = $this->pindahBersih($akun, $awal, $akhir);

        $saldoAwal = $this->saldoAwal($akun, $awal);

        return [
            'saldoAwal' => $saldoAwal,
            'masuk' => $masuk + $titipanMasuk,
            'keluar' => $keluar + $titipanKeluar,
            'titipanMasuk' => $titipanMasuk,
            'titipanKeluar' => $titipanKeluar,
            'pindahBersih' => $pindahBersih,
            'saldoAkhir' => $saldoAwal + $masuk + $titipanMasuk - $keluar - $titipanKeluar + $pindahBersih,
        ];
    }

    /**
     * Saldo akun tepat sebelum tanggal `$awal`: saldo awal akun ditambah buku besar sampai sehari sebelumnya. Akun yang
     * saldo awalnya bertanggal di dalam periode tetap memakai saldo awalnya sebagai saldo awal periode, karena sebelum
     * tanggal itu tidak ada catatan (BukuKas::catat menolaknya).
     */
    public function saldoAwal(AkunKas $akun, CarbonInterface $awal): int
    {
        return app(BukuKas::class)->saldo($akun, Carbon::parse($awal)->subDay());
    }

    /**
     * Kueri baris mutasi periode itu dengan kolom tambahan `delta` (perubahan saldo akun), `kolom_arah`
     * (`masuk` atau `keluar`, kolom tampilnya), dan `saldo` (saldo berjalan). Dapat dipakai tabel Filament dan unduhan.
     *
     * @return Builder<TransaksiKas>
     */
    public function kueri(AkunKas $akun, CarbonInterface $dari, CarbonInterface $sampai): Builder
    {
        $awal = Carbon::parse($dari)->startOfDay();
        $akhir = Carbon::parse($sampai)->startOfDay();
        $saldoAwal = $this->saldoAwal($akun, $awal);

        $dalam = DB::table('transaksi_kas AS t')
            ->where(fn ($q) => $q->where('t.akun_kas_id', $akun->id)->orWhere('t.akun_kas_tujuan_id', $akun->id))
            ->whereBetween('t.tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->selectRaw(
                't.*, (t.nominal * ('.self::TANDA_PEMBALIK.') * (CASE WHEN t.akun_kas_id <> ? THEN 1 WHEN t.jenis IN (\'masuk\', \'titipan_masuk\') THEN 1 ELSE -1 END)) AS delta',
                [$akun->id],
            );

        $dengan = DB::query()->fromSub($dalam, 'm')->selectRaw(
            'm.*, ? + SUM(m.delta) OVER (ORDER BY m.tanggal, m.created_at, m.id ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW) AS saldo',
            [$saldoAwal],
        );

        return TransaksiKas::query()
            ->fromSub($dengan, 'transaksi_kas')
            ->select('transaksi_kas.*')
            ->orderBy('transaksi_kas.tanggal')
            ->orderBy('transaksi_kas.created_at')
            ->orderBy('transaksi_kas.id');
    }

    /**
     * Kolom tampil sebuah baris bagi akun itu: `masuk` atau `keluar`, dan tanda nominalnya. Uang masuk dan titipan masuk
     * di kolom Masuk, uang keluar dan titipan keluar di kolom Keluar, pindah dana dari akun ini di Keluar dan pindah
     * dana dari akun lain di Masuk. Baris pembalik tetap di kolom baris asalnya dengan tanda minus (sama dengan Catatan Kas).
     *
     * @return array{arah: string, tanda: string}
     */
    public static function tampil(TransaksiKas $baris, int $akunId): array
    {
        $masuk = match ($baris->jenis) {
            JenisTransaksiKas::Masuk, JenisTransaksiKas::TitipanMasuk => true,
            JenisTransaksiKas::Pindah => $baris->akun_kas_id !== $akunId,
            default => false,
        };

        return ['arah' => $masuk ? 'masuk' : 'keluar', 'tanda' => ($baris->adalahPembalik() || ! $masuk) ? '−' : '+'];
    }

    /**
     * Teks utama keterangan baris: keterangan yang diketik, atau nama jenis bila kosong.
     */
    public static function uraian(TransaksiKas $baris): string
    {
        return filled($baris->keterangan) ? (string) $baris->keterangan : $baris->jenis->label();
    }

    /**
     * Baris kedua keterangan: tanda koreksi, kategori, sumber (nomor kuitansi dan nama anak), dan arah pindah dana,
     * dipisah titik tengah. Kosong bila tidak ada yang dapat ditulis. Butuh relasi `pembalik`, `kategori`,
     * `akunKas`, `akunKasTujuan`, dan `pembayaran.tagihan.murid` yang sudah dimuat.
     */
    public static function rincian(TransaksiKas $baris): ?string
    {
        $bagian = array_filter([
            $baris->adalahPembalik() ? 'Koreksi' : null,
            $baris->kategori?->nama,
            match (true) {
                $baris->pembayaran_id !== null => trim('Pembayaran '.$baris->pembayaran?->nomor_kuitansi.' · '.$baris->pembayaran?->namaMurid(), ' ·'),
                $baris->pengembalian_id !== null => 'Pengembalian',
                $baris->setoran_tabungan_id !== null, $baris->mutasi_tabungan_id !== null => 'Tabungan',
                default => null,
            },
            $baris->akunKasTujuan === null ? null : "{$baris->akunKas->nama} → {$baris->akunKasTujuan->nama}",
        ]);

        return $bagian === [] ? null : implode(' · ', $bagian);
    }

    /** Relasi yang harus dimuat sebelum rincian() dipakai. */
    public const RELASI = ['akunKas', 'akunKasTujuan', 'kategori', 'pembalik', 'pembayaran.tagihan.murid', 'pembayaran.tagihan.pendaftaran'];

    /**
     * Pindah dana bersih akun itu dalam periode: yang masuk dari akun lain dikurangi yang keluar ke akun lain, baris pembalik terbalik.
     */
    private function pindahBersih(AkunKas $akun, CarbonInterface $awal, CarbonInterface $akhir): int
    {
        return (int) DB::table('transaksi_kas AS t')
            ->where('t.jenis', 'pindah')
            ->where(fn ($q) => $q->where('t.akun_kas_id', $akun->id)->orWhere('t.akun_kas_tujuan_id', $akun->id))
            ->whereBetween('t.tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->selectRaw('COALESCE(SUM(t.nominal * ('.self::TANDA_PEMBALIK.') * (CASE WHEN t.akun_kas_id = ? THEN -1 ELSE 1 END)), 0) AS jumlah', [$akun->id])
            ->value('jumlah');
    }
}
