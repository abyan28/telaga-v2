<?php

namespace App\Support\Keuangan;

use App\Enums\Keuangan\JenisTransaksiKas;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\KategoriKas;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Keuangan\TutupBuku;
use App\Models\Sistem\Akun;
use App\Support\Rupiah;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Buku besar kas (alur 7; db transaksi_kas; spec 3.5): satu-satunya jalan menambah baris `transaksi_kas`, penghitung
 * saldo akun, dan pembaca tutup buku. Baris tidak pernah diubah atau dihapus; pembatalan menambah baris pembalik.
 */
class BukuKas
{
    /**
     * Rumus SQL perubahan saldo akun `akun_kas.id` dari buku besar: baris asal menambah atau mengurangi menurut
     * jenisnya, pindah dana masuk ke akun tujuan, dan baris pembalik bertanda kebalikan. Dipakai saldo() dan kolom
     * Saldo di halaman Akun Kas.
     */
    public static function rumusMutasi(?string $sampaiTanggal = null): string
    {
        $tanggal = $sampaiTanggal === null ? '' : ' AND t.tanggal <= '.DB::getPdo()->quote($sampaiTanggal);

        return "COALESCE((SELECT SUM(t.nominal
                * (CASE WHEN t.membatalkan_id IS NULL THEN 1 ELSE -1 END)
                * (CASE WHEN t.akun_kas_id <> akun_kas.id THEN 1 WHEN t.jenis IN ('masuk', 'titipan_masuk') THEN 1 ELSE -1 END))
            FROM transaksi_kas t
            WHERE (t.akun_kas_id = akun_kas.id OR t.akun_kas_tujuan_id = akun_kas.id){$tanggal}), 0)";
    }

    /**
     * Saldo akun: saldo awal ditambah semua baris buku besar akun itu, sampai tanggal tertentu jika diisi.
     */
    public function saldo(AkunKas|int $akun, ?CarbonInterface $sampai = null): int
    {
        $id = $akun instanceof AkunKas ? $akun->id : $akun;

        return (int) DB::table('akun_kas')
            ->where('akun_kas.id', $id)
            ->selectRaw('akun_kas.saldo_awal + '.self::rumusMutasi($sampai?->toDateString()).' AS saldo')
            ->value('saldo');
    }

    /**
     * Apakah bulan tanggal ini sudah ditutup bukunya. Satu-satunya pembaca tutup buku (dipakai juga 3.6 dan 3.7).
     */
    public function bulanDitutup(CarbonInterface $tanggal): bool
    {
        return TutupBuku::query()->whereDate('bulan', $tanggal->copy()->startOfMonth()->toDateString())->exists();
    }

    /**
     * Tanggal baris pembalik: tanggal baris asal jika bulannya belum ditutup, selain itu hari ini (alur 7).
     */
    public function tanggalPembalik(CarbonInterface $asal): Carbon
    {
        return $this->bulanDitutup($asal) ? today() : Carbon::parse($asal)->startOfDay();
    }

    /**
     * Tanggal mulai: tanggal saldo awal akun kas yang paling awal. Kosong jika belum ada akun kas.
     */
    public function tanggalMulai(): ?Carbon
    {
        $tanggal = AkunKas::query()->min('tanggal_saldo_awal');

        return $tanggal === null ? null : Carbon::parse($tanggal);
    }

    /**
     * Menambah satu baris buku besar setelah memeriksa jenis, kategori, akun, tanggal, dan saldo. Harus dipanggil di
     * dalam transaksi pemanggil; akun yang tersentuh dikunci sampai transaksi selesai. Saldo akun yang berkurang
     * tidak boleh menjadi kurang dari nol (spec 3.5 Keputusan 2); pesannya memakai kunci `$kunci`.
     *
     * @param  array<string, mixed>  $kolom  kolom transaksi_kas tanpa `dicatat_oleh_id`
     */
    public function catat(array $kolom, Akun $pelaku, string $kunci = 'nominal'): TransaksiKas
    {
        return DB::transaction(function () use ($kolom, $pelaku, $kunci) {
            $jenis = $kolom['jenis'] instanceof JenisTransaksiKas ? $kolom['jenis'] : JenisTransaksiKas::from((string) $kolom['jenis']);
            $tanggal = Carbon::parse($kolom['tanggal'])->startOfDay();
            $pembalik = ($kolom['membatalkan_id'] ?? null) !== null;
            $akun = $this->kunciAkun([(int) $kolom['akun_kas_id'], (int) ($kolom['akun_kas_tujuan_id'] ?? 0)]);
            $asal = $akun->get((int) $kolom['akun_kas_id']);
            $tujuan = isset($kolom['akun_kas_tujuan_id']) ? $akun->get((int) $kolom['akun_kas_tujuan_id']) : null;

            if ($asal === null) {
                throw ValidationException::withMessages(['akun_kas_id' => 'Akun kas tidak ditemukan.']);
            }

            $this->periksaJenis($jenis, $kolom, $tujuan);

            foreach (array_filter([$asal, $tujuan]) as $satu) {
                if (! $satu->aktif) {
                    throw ValidationException::withMessages([$satu === $asal ? 'akun_kas_id' : 'akun_kas_tujuan_id' => "Akun kas {$satu->nama} nonaktif. Aktifkan lebih dulu."]);
                }

                if ($tanggal->lt($satu->tanggal_saldo_awal)) {
                    throw ValidationException::withMessages(['tanggal' => "Tanggal tidak boleh sebelum tanggal saldo awal akun {$satu->nama} ({$satu->tanggal_saldo_awal->format('d/m/Y')})."]);
                }
            }

            if ($tanggal->gt(today())) {
                throw ValidationException::withMessages(['tanggal' => 'Tanggal tidak boleh setelah hari ini.']);
            }

            if ($this->bulanDitutup($tanggal)) {
                throw ValidationException::withMessages(['tanggal' => 'Buku bulan '.$tanggal->translatedFormat('F Y').' sudah ditutup. Pakai tanggal di bulan yang belum ditutup.']);
            }

            $baris = TransaksiKas::query()->create([...$kolom, 'jenis' => $jenis, 'tanggal' => $tanggal->toDateString(), 'dicatat_oleh_id' => $pelaku->id]);

            $berkurang = $this->akunBerkurang($jenis, $pembalik, $asal, $tujuan);
            $saldo = $this->saldo($berkurang);

            if ($saldo < 0) {
                throw ValidationException::withMessages([$kunci => "Saldo akun {$berkurang->nama} akan menjadi ".Rupiah::format($saldo).'. Saldo akun kas tidak boleh kurang dari nol. Jika ada uang masuk yang belum diketik, catat lebih dulu.']);
            }

            return $baris;
        });
    }

    /**
     * Membatalkan satu baris dengan menambah baris pembalik: jenis, akun, kategori, sumber, dan nominal sama, dengan
     * alasan sebagai keterangan. Baris pembalik, atau baris yang sudah dibatalkan, ditolak.
     */
    public function batalkan(TransaksiKas $asal, string $alasan, Akun $pelaku, string $kunci = 'alasan'): TransaksiKas
    {
        return DB::transaction(function () use ($asal, $alasan, $pelaku, $kunci) {
            $asal = TransaksiKas::query()->lockForUpdate()->findOrFail($asal->id);

            if ($asal->adalahPembalik()) {
                throw ValidationException::withMessages([$kunci => 'Catatan koreksi tidak dapat dibatalkan.']);
            }

            if ($asal->pembalik()->exists()) {
                throw ValidationException::withMessages([$kunci => 'Catatan ini sudah dibatalkan.']);
            }

            return $this->catat([
                'tanggal' => $this->tanggalPembalik($asal->tanggal),
                'akun_kas_id' => $asal->akun_kas_id,
                'jenis' => $asal->jenis,
                'akun_kas_tujuan_id' => $asal->akun_kas_tujuan_id,
                'kategori_kas_id' => $asal->kategori_kas_id,
                'nominal' => $asal->nominal,
                'keterangan' => $alasan,
                'pembayaran_id' => $asal->pembayaran_id,
                'pengembalian_id' => $asal->pengembalian_id,
                'setoran_tabungan_id' => $asal->setoran_tabungan_id,
                'mutasi_tabungan_id' => $asal->mutasi_tabungan_id,
                'membatalkan_id' => $asal->id,
            ], $pelaku, $kunci);
        });
    }

    /**
     * Mengunci akun kas yang tersentuh, urut id agar dua transaksi bersamaan tidak saling menunggu.
     *
     * @param  list<int>  $id
     * @return Collection<int, AkunKas>
     */
    private function kunciAkun(array $id): Collection
    {
        return AkunKas::query()
            ->whereKey(array_values(array_unique(array_filter($id))))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }

    /**
     * Memeriksa kolom menurut jenis (db transaksi_kas): masuk dan keluar wajib kategori searah tanpa akun tujuan,
     * pindah wajib akun tujuan yang berbeda tanpa kategori, titipan tanpa keduanya. Nominal lebih dari 0.
     *
     * @param  array<string, mixed>  $kolom
     */
    private function periksaJenis(JenisTransaksiKas $jenis, array $kolom, ?AkunKas $tujuan): void
    {
        if (! is_int($kolom['nominal'] ?? null) || $kolom['nominal'] < 1) {
            throw ValidationException::withMessages(['nominal' => 'Nominal minimal Rp1.']);
        }

        $arah = $jenis->arahKategori();
        $idKategori = $kolom['kategori_kas_id'] ?? null;

        if ($arah !== null) {
            $kategori = $idKategori === null ? null : KategoriKas::query()->find($idKategori);

            if ($kategori === null || $kategori->arah !== $arah) {
                throw ValidationException::withMessages(['kategori_kas_id' => "Pilih kategori uang {$arah->value}."]);
            }
        } elseif ($idKategori !== null) {
            throw ValidationException::withMessages(['kategori_kas_id' => "{$jenis->label()} tidak memakai kategori."]);
        }

        if ($jenis === JenisTransaksiKas::Pindah) {
            if ($tujuan === null || $tujuan->id === (int) $kolom['akun_kas_id']) {
                throw ValidationException::withMessages(['akun_kas_tujuan_id' => 'Pilih akun tujuan yang berbeda dari akun asal.']);
            }
        } elseif (($kolom['akun_kas_tujuan_id'] ?? null) !== null) {
            throw ValidationException::withMessages(['akun_kas_tujuan_id' => 'Akun tujuan hanya untuk pindah dana.']);
        }
    }

    /**
     * Akun yang saldonya berkurang karena baris ini: akun utama untuk baris bertanda minus, akun tujuan untuk
     * pembalik pindah dana. Untuk baris yang menambah saldo, akun utamanya (pemeriksaannya selalu lolos).
     */
    private function akunBerkurang(JenisTransaksiKas $jenis, bool $pembalik, AkunKas $asal, ?AkunKas $tujuan): AkunKas
    {
        if ($jenis === JenisTransaksiKas::Pindah && $pembalik && $tujuan !== null) {
            return $tujuan;
        }

        return $asal;
    }
}
