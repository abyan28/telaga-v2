<?php

namespace App\Support\Ppdb;

use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\Pendaftaran;
use App\Support\Pengaturan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Hitungan biaya penerimaan satu pendaftaran Diterima (alur 5 Biaya penerimaan dan NIS; spec 4.5): dasar hitung persen,
 * jumlah terbayar, syarat menjadi Aktif, dan kelompok "sudah membayar sebagian" atau "belum membayar". Versi kueri
 * (`saring`, `sqlTerbayar`) dipakai tabel Calon Murid dan aktivasi tahun ajaran, dengan aturan yang sama.
 */
final class BiayaPenerimaan
{
    public const MEMENUHI = 'memenuhi';

    public const DIKECUALIKAN = 'dikecualikan';

    public const SEBAGIAN = 'sebagian';

    public const BELUM_MEMBAYAR = 'belum_membayar';

    /** Tagihan biaya penerimaan selain biaya pendaftaran, urut menanggung potongan pengunduran diri (alur 5). */
    public const URUTAN = [KodeJenisTagihan::UangPangkal, KodeJenisTagihan::BajuSeragam, KodeJenisTagihan::MutuPendidikan, KodeJenisTagihan::Spp];

    /**
     * @param  Collection<int, Tagihan>  $tagihan  kelima jenis tagihan pendaftaran ini, termasuk yang Dibatalkan
     */
    private function __construct(public readonly Pendaftaran $pendaftaran, public readonly Collection $tagihan, public readonly int $persenSyarat) {}

    /**
     * Hitungan untuk satu pendaftaran. Persen syarat bawaannya dari pengaturan.
     */
    public static function untuk(Pendaftaran $pendaftaran, ?int $persenSyarat = null): self
    {
        $tagihan = Tagihan::query()
            ->with(['jenis', 'murid', 'pendaftaran'])
            ->where('pendaftaran_id', $pendaftaran->id)
            ->whereHas('jenis', fn (Builder $jenis) => $jenis->whereIn('kode', self::kode()))
            ->orderBy('id')
            ->get();

        return new self($pendaftaran, $tagihan, $persenSyarat ?? self::persenSyaratAktif());
    }

    /**
     * Persen syarat menjadi Aktif dari pengaturan (bawaan 30).
     */
    public static function persenSyaratAktif(): int
    {
        return (int) app(Pengaturan::class)->ambil(KunciPengaturan::PersenSyaratAktif);
    }

    /**
     * Kode kelima jenis biaya penerimaan, termasuk biaya pendaftaran.
     *
     * @return list<string>
     */
    public static function kode(): array
    {
        return array_map(fn (KodeJenisTagihan $k): string => $k->value, [KodeJenisTagihan::BiayaPendaftaran, ...self::URUTAN]);
    }

    /**
     * Dasar hitung persen: total yang disimpan saat diterima (spec 4.3), 0 jika belum diterima.
     */
    public function dasar(): int
    {
        return (int) $this->pendaftaran->total_biaya_penerimaan;
    }

    /**
     * Jumlah yang sudah dibayar Sah pada kelima tagihan, dikurangi pengembaliannya.
     */
    public function terbayar(): int
    {
        return (int) $this->tagihan->sum('terbayar');
    }

    /**
     * Terbayar minimal agar memenuhi syarat (persen × dasar, dibulatkan ke atas), atau null untuk pindahan yang wajib lunas.
     */
    public function minimal(): ?int
    {
        return $this->pendaftaran->jenis === JenisPendaftaran::Pindahan ? null : intdiv($this->persenSyarat * $this->dasar() + 99, 100);
    }

    /**
     * Persen terbayar terhadap dasar, dibulatkan ke bawah.
     */
    public function persen(): int
    {
        return $this->dasar() > 0 ? intdiv($this->terbayar() * 100, $this->dasar()) : 0;
    }

    /**
     * Syarat pembayaran: PPDB dan peralihan minimal persen syarat; pindahan semua tagihan yang berlaku Lunas.
     */
    public function memenuhiSyarat(): bool
    {
        $minimal = $this->minimal();

        if ($minimal !== null) {
            return $this->dasar() > 0 && $this->terbayar() >= $minimal;
        }

        $berlaku = $this->tagihan->where('status', '<>', StatusTagihan::Dibatalkan);

        return $berlaku->isNotEmpty() && $berlaku->every(fn (Tagihan $t): bool => $t->terbayar >= $t->nominal);
    }

    /**
     * Apakah syarat pembayarannya dikecualikan Operator.
     */
    public function dikecualikan(): bool
    {
        return $this->pendaftaran->dikecualikan_pada !== null;
    }

    /**
     * Boleh mendapat NIS dan menjadi Aktif: memenuhi syarat atau dikecualikan.
     */
    public function bolehAktif(): bool
    {
        return $this->memenuhiSyarat() || $this->dikecualikan();
    }

    /**
     * Apakah salah satu dari empat tagihan selain biaya pendaftaran sudah punya uang masuk.
     */
    public function sudahMembayarPenerimaan(): bool
    {
        return $this->tagihanPenerimaan(denganDibatalkan: true)->contains(fn (Tagihan $t): bool => $t->terbayar > 0);
    }

    /**
     * Kelompok untuk tabel dan aktivasi: memenuhi, dikecualikan, sudah membayar sebagian, atau belum membayar.
     */
    public function kelompok(): string
    {
        return match (true) {
            $this->memenuhiSyarat() => self::MEMENUHI,
            $this->dikecualikan() => self::DIKECUALIKAN,
            $this->sudahMembayarPenerimaan() => self::SEBAGIAN,
            default => self::BELUM_MEMBAYAR,
        };
    }

    /**
     * Label kelompok untuk dibaca pengguna. Pindahan yang belum lunas ditandai wajib lunas.
     */
    public function labelKelompok(): string
    {
        $label = self::label($this->kelompok());

        return $this->minimal() === null && ! $this->memenuhiSyarat() ? "{$label} (wajib lunas)" : $label;
    }

    /**
     * Label satu kelompok.
     */
    public static function label(string $kelompok): string
    {
        return match ($kelompok) {
            self::MEMENUHI => 'Memenuhi',
            self::DIKECUALIKAN => 'Dikecualikan',
            self::SEBAGIAN => 'Sudah membayar sebagian',
            default => 'Belum membayar',
        };
    }

    /**
     * Tagihan biaya pendaftaran yang berlaku.
     */
    public function biayaPendaftaran(): ?Tagihan
    {
        return $this->tagihan->first(fn (Tagihan $t): bool => $t->status !== StatusTagihan::Dibatalkan && $t->jenis->kode === KodeJenisTagihan::BiayaPendaftaran);
    }

    /**
     * Empat tagihan selain biaya pendaftaran, urut uang pangkal, baju seragam, mutu pendidikan, lalu SPP.
     *
     * @return Collection<int, Tagihan>
     */
    public function tagihanPenerimaan(bool $denganDibatalkan = false): Collection
    {
        $urutan = array_flip(array_map(fn (KodeJenisTagihan $k): string => $k->value, self::URUTAN));

        return $this->tagihan
            ->filter(fn (Tagihan $t): bool => isset($urutan[$t->jenis->kode->value]) && ($denganDibatalkan || $t->status !== StatusTagihan::Dibatalkan))
            ->sortBy(fn (Tagihan $t): int => $urutan[$t->jenis->kode->value] * 1_000_000_000 + $t->id)
            ->values();
    }

    /**
     * Kelebihan bayar pengunduran diri yang belum dikembalikan: terbayar dikurangi potongan, minimal 0.
     */
    public function kelebihan(): int
    {
        $potongan = $this->pendaftaran->nominal_potongan;

        return $potongan === null ? 0 : max(0, $this->terbayar() - $potongan);
    }

    /**
     * Ekspresi SQL jumlah terbayar kelima tagihan untuk baris `pendaftaran`.
     */
    public static function sqlTerbayar(): string
    {
        return '(SELECT COALESCE(SUM(t.terbayar), 0) FROM tagihan t JOIN jenis_tagihan j ON j.id = t.jenis_tagihan_id'
            .' WHERE t.pendaftaran_id = pendaftaran.id AND j.kode IN ('.self::daftarSql(self::kode()).'))';
    }

    /**
     * Menyaring pendaftaran menurut kelompok, setara dengan `kelompok()`. Kelompok memenuhi ikut memuat yang dikecualikan
     * jika `$denganDikecualikan`, karena keduanya sama-sama boleh menjadi Aktif.
     *
     * @param  Builder<Pendaftaran>  $query
     * @return Builder<Pendaftaran>
     */
    public static function saring(Builder $query, string $kelompok, ?int $persenSyarat = null, bool $denganDikecualikan = false): Builder
    {
        $memenuhi = self::sqlMemenuhi($persenSyarat ?? self::persenSyaratAktif());
        $sebagian = self::sqlSebagian();

        return match ($kelompok) {
            self::MEMENUHI => $denganDikecualikan
                ? $query->where(fn (Builder $q) => $q->whereRaw($memenuhi)->orWhereNotNull('pendaftaran.dikecualikan_pada'))
                : $query->whereRaw($memenuhi),
            self::DIKECUALIKAN => $query->whereRaw("NOT {$memenuhi}")->whereNotNull('pendaftaran.dikecualikan_pada'),
            self::SEBAGIAN => $query->whereRaw("NOT {$memenuhi}")->whereNull('pendaftaran.dikecualikan_pada')->whereRaw($sebagian),
            default => $query->whereRaw("NOT {$memenuhi}")->whereNull('pendaftaran.dikecualikan_pada')->whereRaw("NOT {$sebagian}"),
        };
    }

    /**
     * Ekspresi SQL urutan kelompok untuk mengurutkan kolom Syarat: memenuhi, dikecualikan, sebagian, belum membayar.
     */
    public static function sqlUrutKelompok(?int $persenSyarat = null): string
    {
        $memenuhi = self::sqlMemenuhi($persenSyarat ?? self::persenSyaratAktif());

        return "(CASE WHEN {$memenuhi} THEN 1 WHEN pendaftaran.dikecualikan_pada IS NOT NULL THEN 2 WHEN ".self::sqlSebagian().' THEN 3 ELSE 4 END)';
    }

    /**
     * Ekspresi SQL "sudah membayar sebagian": salah satu dari empat tagihan selain biaya pendaftaran punya uang masuk.
     */
    private static function sqlSebagian(): string
    {
        return 'EXISTS (SELECT 1 FROM tagihan t JOIN jenis_tagihan j ON j.id = t.jenis_tagihan_id WHERE t.pendaftaran_id = pendaftaran.id'
            .' AND t.terbayar > 0 AND j.kode IN ('.self::daftarSql(array_map(fn (KodeJenisTagihan $k): string => $k->value, self::URUTAN)).'))';
    }

    /**
     * Ekspresi SQL syarat pembayaran, setara dengan `memenuhiSyarat()`.
     */
    private static function sqlMemenuhi(int $persen): string
    {
        $pindahan = JenisPendaftaran::Pindahan->value;
        $dibatalkan = StatusTagihan::Dibatalkan->value;
        $kode = self::daftarSql(self::kode());
        $berlaku = "FROM tagihan t JOIN jenis_tagihan j ON j.id = t.jenis_tagihan_id WHERE t.pendaftaran_id = pendaftaran.id AND j.kode IN ({$kode}) AND t.status <> '{$dibatalkan}'";

        return "(CASE WHEN pendaftaran.jenis = '{$pindahan}'"
            ." THEN EXISTS (SELECT 1 {$berlaku}) AND NOT EXISTS (SELECT 1 {$berlaku} AND t.terbayar < t.nominal)"
            .' ELSE COALESCE(pendaftaran.total_biaya_penerimaan, 0) > 0 AND '.self::sqlTerbayar()." * 100 >= {$persen} * COALESCE(pendaftaran.total_biaya_penerimaan, 0) END)";
    }

    /**
     * Daftar nilai teks bawaan sistem (bukan isian pengguna) untuk `IN (...)`.
     *
     * @param  list<string>  $nilai
     */
    private static function daftarSql(array $nilai): string
    {
        return implode(', ', array_map(fn (string $n): string => "'".str_replace("'", "''", $n)."'", $nilai));
    }
}
