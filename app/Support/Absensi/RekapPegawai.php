<?php

namespace App\Support\Absensi;

use App\Enums\Absensi\StatusAbsensiPegawai;
use App\Models\Absensi\AbsensiPegawai;
use App\Models\Absensi\JenisKetidakhadiran;
use App\Models\Sistem\Akun;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Status harian, tanda, dan rekap absensi pegawai (alur 10). Hari berakhir jika tanggalnya sebelum hari ini.
 *
 * @phpstan-type Hari array{tanggal: Carbon, status: StatusAbsensiPegawai, catatan: AbsensiPegawai|null, tanda: list<string>}
 * @phpstan-type Jumlah array{hari_kerja: int, hadir: int, terlambat: int, pulang_cepat: int, tidak_pulang: int, tanpa_keterangan: int, jenis: array<int, int>}
 */
class RekapPegawai
{
    public const TERLAMBAT = 'Terlambat';

    public const PULANG_CEPAT = 'Pulang cepat';

    public const TIDAK_PULANG = 'Tidak absen pulang';

    public function __construct(private KalenderSekolah $kalender) {}

    /**
     * Tanda pada status Hadir beserta menitnya, misalnya "Terlambat 20 menit". Jam resmi dan toleransi diambil dari
     * salinan di catatan; menitnya dihitung dari jam resmi, bukan dari batas toleransi (keputusan 102).
     *
     * @return list<string>
     */
    public static function tanda(AbsensiPegawai $catatan): array
    {
        if ($catatan->jam_masuk === null) {
            return [];
        }

        $tanda = [];

        if ($catatan->menitTerlambat() > 0) {
            $tanda[] = self::TERLAMBAT.' '.$catatan->menitTerlambat().' menit';
        }

        if ($catatan->jam_pulang !== null) {
            if ($catatan->menitPulangCepat() > 0) {
                $tanda[] = self::PULANG_CEPAT.' '.$catatan->menitPulangCepat().' menit';
            }
        } elseif ($catatan->tanggal->toDateString() < today()->toDateString()) {
            $tanda[] = self::TIDAK_PULANG;
        }

        return $tanda;
    }

    /**
     * Status satu hari kerja dari catatannya (atau tanpa catatan).
     */
    public static function status(?AbsensiPegawai $catatan, CarbonInterface $tanggal): StatusAbsensiPegawai
    {
        return match (true) {
            $catatan?->jam_masuk !== null => StatusAbsensiPegawai::Hadir,
            $catatan?->jenis_ketidakhadiran_id !== null => StatusAbsensiPegawai::TidakHadir,
            $tanggal->toDateString() < today()->toDateString() => StatusAbsensiPegawai::TanpaKeterangan,
            default => StatusAbsensiPegawai::BelumAbsen,
        };
    }

    /**
     * Akun yang muncul di daftar pegawai pada rentang tanggal: wajib absen sejak sebelum rentang berakhir,
     * atau punya catatan di rentang itu. Hari sebelum penandaan bukan hari kerja pegawai (alur 10).
     *
     * @return Builder<Akun>
     */
    public function pegawai(CarbonInterface $mulai, CarbonInterface $selesai): Builder
    {
        return Akun::query()->where(fn (Builder $q) => $q
            ->where(fn (Builder $wajib) => $wajib->where('wajib_absen', true)
                ->where(fn (Builder $sejak) => $sejak->whereNull('wajib_absen_sejak')->orWhereDate('wajib_absen_sejak', '<=', $selesai->toDateString())))
            ->orWhereIn('akun.id', AbsensiPegawai::query()->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])->select('akun_id')));
    }

    /**
     * Hari kerja yang dihitung untuk satu pegawai dalam rentang tanggal, sampai hari ini: hari yang punya catatan,
     * ditambah hari yang sudah berakhir sejak ia ditandai wajib absen dan sebelum akunnya dinonaktifkan.
     *
     * @param  list<Carbon>|null  $hariKerja  hari kerja rentang itu jika sudah dihitung
     * @param  Collection<string, AbsensiPegawai>|null  $catatan  catatan pegawai itu per tanggal jika sudah diambil
     * @return list<Hari>
     */
    public function hari(Akun $pegawai, CarbonInterface $mulai, CarbonInterface $selesai, ?array $hariKerja = null, ?Collection $catatan = null): array
    {
        $hariIni = today()->toDateString();
        $hariKerja ??= $this->kalender->hariKerjaDalam($mulai, $selesai);
        $catatan ??= $this->catatan($mulai, $selesai, $pegawai->id)->get($pegawai->id, collect());
        $sejak = $pegawai->wajib_absen ? $pegawai->wajib_absen_sejak?->toDateString() : null;
        $nonaktif = $pegawai->status === Akun::STATUS_NONAKTIF ? $pegawai->dinonaktifkan_pada?->toDateString() : null;
        $hasil = [];

        foreach ($hariKerja as $tanggal) {
            $tgl = $tanggal->toDateString();

            if ($tgl > $hariIni) {
                break;
            }

            $baris = $catatan->get($tgl);
            $wajib = $sejak !== null && $tgl >= $sejak && $tgl < $hariIni && ($nonaktif === null || $tgl < $nonaktif);

            if ($baris === null && ! $wajib) {
                continue;
            }

            $hasil[] = ['tanggal' => $tanggal, 'status' => self::status($baris, $tanggal), 'catatan' => $baris, 'tanda' => $baris === null ? [] : self::tanda($baris)];
        }

        return $hasil;
    }

    /**
     * Jumlah rekap dari daftar hari satu pegawai.
     *
     * @param  list<Hari>  $hari
     * @return Jumlah
     */
    public static function jumlah(array $hari): array
    {
        $j = ['hari_kerja' => count($hari), 'hadir' => 0, 'terlambat' => 0, 'pulang_cepat' => 0, 'tidak_pulang' => 0, 'tanpa_keterangan' => 0, 'jenis' => []];

        foreach ($hari as $h) {
            if ($h['status'] === StatusAbsensiPegawai::Hadir) {
                $j['hadir']++;
            } elseif ($h['status'] === StatusAbsensiPegawai::TanpaKeterangan) {
                $j['tanpa_keterangan']++;
            } elseif ($h['status'] === StatusAbsensiPegawai::TidakHadir) {
                $id = (int) $h['catatan']?->jenis_ketidakhadiran_id;
                $j['jenis'][$id] = ($j['jenis'][$id] ?? 0) + 1;
            }

            $j['terlambat'] += (int) self::punyaTanda($h['tanda'], self::TERLAMBAT);
            $j['pulang_cepat'] += (int) self::punyaTanda($h['tanda'], self::PULANG_CEPAT);
            $j['tidak_pulang'] += (int) self::punyaTanda($h['tanda'], self::TIDAK_PULANG);
        }

        return $j;
    }

    /**
     * Apakah daftar tanda memuat jenis tanda itu, dengan atau tanpa menitnya.
     *
     * @param  list<string>  $tanda
     */
    private static function punyaTanda(array $tanda, string $jenis): bool
    {
        foreach ($tanda as $satu) {
            if (str_starts_with($satu, $jenis)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Rekap semua pegawai untuk satu bulan, beserta kolom jenis ketidakhadiran yang dipakai.
     *
     * @return array{jenis: Collection<int, JenisKetidakhadiran>, baris: list<array{pegawai: Akun, jumlah: Jumlah}>}
     */
    public function bulan(CarbonInterface $bulan): array
    {
        $mulai = Carbon::parse($bulan->format('Y-m-01'));
        $selesai = $mulai->copy()->endOfMonth()->startOfDay();
        $hariKerja = $this->kalender->hariKerjaDalam($mulai, $selesai);
        $catatan = $this->catatan($mulai, $selesai);
        $baris = [];
        $terpakai = [];

        foreach ($this->pegawai($mulai, $selesai)->orderBy('nama')->get() as $pegawai) {
            $jumlah = self::jumlah($this->hari($pegawai, $mulai, $selesai, $hariKerja, $catatan->get($pegawai->id, collect())));
            $terpakai = [...$terpakai, ...array_keys($jumlah['jenis'])];
            $baris[] = ['pegawai' => $pegawai, 'jumlah' => $jumlah];
        }

        $jenis = JenisKetidakhadiran::query()->where('aktif', true)->orWhereIn('id', $terpakai)->orderBy('urutan')->get();

        return ['jenis' => $jenis, 'baris' => $baris];
    }

    /**
     * Catatan dalam rentang, dikelompokkan per akun lalu per tanggal.
     *
     * @return Collection<int, Collection<string, AbsensiPegawai>>
     */
    public function catatan(CarbonInterface $mulai, CarbonInterface $selesai, ?int $akunId = null): Collection
    {
        $catatan = AbsensiPegawai::query()->with('jenisKetidakhadiran')
            ->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])
            ->when($akunId !== null, fn (Builder $q) => $q->where('akun_id', $akunId))
            ->get();
        $hasil = [];

        foreach ($catatan as $baris) {
            $hasil[$baris->akun_id][$baris->tanggal->toDateString()] = $baris;
        }

        return collect($hasil)->map(fn (array $milik): Collection => collect($milik));
    }
}
