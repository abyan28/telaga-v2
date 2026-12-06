<?php

namespace App\Support\Keuangan;

use App\Enums\Keuangan\StatusTagihan;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\Tagihan;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rekap tunggakan (alur 6, Jatuh tempo dan tunggakan; spec 5.1): tagihan Belum dibayar atau Sebagian yang jatuh temponya
 * sudah lewat, dijumlahkan dari sisa `nominal - terbayar`. Tagihan Dibatalkan dan Lunas tidak ikut. Satu-satunya
 * pembaca rekap, dipakai halaman Rekap Tunggakan dan tesnya.
 */
class RekapTunggakan
{
    /** Syarat satu tagihan murid bertunggakan pada tanggal terikat `?`. */
    private const SYARAT = "t.murid_id = murid.id AND t.status IN ('belum_dibayar', 'sebagian') AND t.jatuh_tempo < ?";

    /** Rumus total sisa tagihan bertunggakan satu murid. Satu nilai terikat: tanggal. */
    public const RUMUS_TOTAL = 'COALESCE((SELECT SUM(t.nominal - t.terbayar) FROM tagihan t WHERE '.self::SYARAT.'), 0)';

    /** Rumus jumlah tagihan bertunggakan satu murid. Satu nilai terikat: tanggal. */
    public const RUMUS_JUMLAH = '(SELECT COUNT(*) FROM tagihan t WHERE '.self::SYARAT.')';

    /** Rumus jatuh tempo tertua dari tagihan bertunggakan satu murid. Satu nilai terikat: tanggal. */
    public const RUMUS_TERTUA = '(SELECT MIN(t.jatuh_tempo) FROM tagihan t WHERE '.self::SYARAT.')';

    /** Nama baris untuk murid bertunggakan yang tidak sedang punya kelas. */
    public const TANPA_KELAS = 'Tanpa kelas';

    /** Nama baris untuk tagihan pendaftar yang belum menjadi murid. */
    public const PENDAFTAR = 'Pendaftar PPDB (belum menjadi murid)';

    /**
     * Tanggal acuan: tagihan yang jatuh temponya sebelum tanggal ini yang dihitung (bawaan hari ini).
     */
    public function __construct(private readonly ?CarbonInterface $pada = null) {}

    /**
     * Tanggal acuan dalam bentuk teks untuk nilai terikat kueri.
     */
    public function tanggal(): string
    {
        return ($this->pada ?? today())->toDateString();
    }

    /**
     * Semua tagihan bertunggakan pada tanggal acuan.
     *
     * @return Builder<Tagihan>
     */
    public function kueriTagihan(): Builder
    {
        return Tagihan::query()->tunggakan($this->pada ?? today());
    }

    /**
     * Murid yang punya tunggakan, lengkap dengan kolom hitungan `total_tunggakan`, `jumlah_tunggakan`, dan
     * `tunggakan_tertua`, serta kelas hari ini.
     *
     * @return Builder<Murid>
     */
    public function kueriMurid(): Builder
    {
        $tanggal = $this->tanggal();

        return Murid::query()
            ->whereRaw(self::RUMUS_JUMLAH.' > 0', [$tanggal])
            ->select('murid.*')
            ->selectRaw(self::RUMUS_TOTAL.' AS total_tunggakan', [$tanggal])
            ->selectRaw(self::RUMUS_JUMLAH.' AS jumlah_tunggakan', [$tanggal])
            ->selectRaw(self::RUMUS_TERTUA.' AS tunggakan_tertua', [$tanggal])
            ->with('penempatanHariIni.kelas');
    }

    /**
     * Tagihan bertunggakan satu murid, dari jatuh tempo yang paling lama.
     *
     * @return Collection<int, Tagihan>
     */
    public function tagihanMurid(Murid $murid): Collection
    {
        return $this->kueriTagihan()->where('murid_id', $murid->id)->with('jenis')->orderBy('jatuh_tempo')->orderBy('id')->get();
    }

    /**
     * Ringkasan: total sisa, jumlah tagihan, dan jumlah anak (murid dan pendaftar yang belum menjadi murid).
     *
     * @return array{total: int, tagihan: int, anak: int, pendaftar_total: int, pendaftar_tagihan: int}
     */
    public function ringkasan(): array
    {
        $murid = $this->kueriTagihan()->whereNotNull('murid_id')
            ->selectRaw('COUNT(*) AS tagihan, COUNT(DISTINCT murid_id) AS anak, COALESCE(SUM(nominal - terbayar), 0) AS total')
            ->toBase()->first();
        $pendaftar = $this->kueriTagihan()->whereNull('murid_id')
            ->selectRaw('COUNT(*) AS tagihan, COUNT(DISTINCT pendaftaran_id) AS anak, COALESCE(SUM(nominal - terbayar), 0) AS total')
            ->toBase()->first();

        return [
            'total' => (int) $murid->total + (int) $pendaftar->total,
            'tagihan' => (int) $murid->tagihan + (int) $pendaftar->tagihan,
            'anak' => (int) $murid->anak + (int) $pendaftar->anak,
            'pendaftar_total' => (int) $pendaftar->total,
            'pendaftar_tagihan' => (int) $pendaftar->tagihan,
        ];
    }

    /**
     * Rekap per kelas menurut penempatan yang berlaku pada tanggal acuan: nama kelas, jumlah anak, jumlah tagihan, dan
     * total sisa. Baris Tanpa kelas dan Pendaftar PPDB selalu paling bawah. Seorang murid hanya berada di satu kelas
     * pada satu waktu (alur 4), sehingga penggabungan tidak menggandakan tagihan.
     *
     * @return Collection<int, array{kelas: string, anak: int, tagihan: int, total: int}>
     */
    public function perKelas(): Collection
    {
        $tanggal = $this->tanggal();

        $baris = DB::table('tagihan AS t')
            ->leftJoin('penempatan_kelas AS p', fn ($j) => $j->on('p.murid_id', '=', 't.murid_id')
                ->where('p.tanggal_mulai', '<=', $tanggal)
                ->where(fn ($w) => $w->whereNull('p.tanggal_selesai')->orWhere('p.tanggal_selesai', '>=', $tanggal)))
            ->leftJoin('kelas AS k', 'k.id', '=', 'p.kelas_id')
            ->whereNotNull('t.murid_id')
            ->whereIn('t.status', array_map(fn (StatusTagihan $s): string => $s->value, StatusTagihan::belumLunas()))
            ->where('t.jatuh_tempo', '<', $tanggal)
            ->groupBy('k.id', 'k.nama')
            ->selectRaw('k.nama AS kelas, COUNT(DISTINCT t.murid_id) AS anak, COUNT(*) AS tagihan, SUM(t.nominal - t.terbayar) AS total')
            ->get()
            ->map(fn (object $r): array => ['kelas' => (string) ($r->kelas ?? self::TANPA_KELAS), 'anak' => (int) $r->anak, 'tagihan' => (int) $r->tagihan, 'total' => (int) $r->total]);

        $ringkasan = $this->ringkasan();

        if ($ringkasan['pendaftar_tagihan'] > 0) {
            $pendaftar = $this->kueriTagihan()->whereNull('murid_id')->distinct()->count('pendaftaran_id');
            $baris->push(['kelas' => self::PENDAFTAR, 'anak' => $pendaftar, 'tagihan' => $ringkasan['pendaftar_tagihan'], 'total' => $ringkasan['pendaftar_total']]);
        }

        $terakhir = [self::TANPA_KELAS, self::PENDAFTAR];

        return $baris
            ->sortBy(fn (array $r): string => (in_array($r['kelas'], $terakhir, true) ? '1' : '0').mb_strtolower($r['kelas']))
            ->values();
    }
}
