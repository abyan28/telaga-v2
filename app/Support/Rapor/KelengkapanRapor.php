<?php

namespace App\Support\Rapor;

use App\Enums\Rapor\JenisDaftarRapor;
use App\Enums\Rapor\JenisRapor;
use App\Models\Rapor\BagianCapaian;
use App\Models\Rapor\BagianHafalan;
use App\Models\Rapor\DaftarRapor;
use App\Models\Rapor\Pengukuran;
use App\Models\Rapor\Rapor;
use App\Support\Absensi\RekapAbsensi;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Kelengkapan isian draf rapor (alur 9, Penyusunan). Rapor tidak dapat diajukan selama masih ada isian kosong: tingkat
 * setiap butir, capaian kokurikuler anak, predikat dan deskripsi setiap aspek Panca Cinta, refleksi guru, dan teks capaian
 * setiap dimensi di lampiran. Foto lampiran tidak wajib. Ditambah (spec 7.4): tidak ada hari Belum diisi dari awal
 * semester sampai tanggal akhir hitung (atau hari ini, mana yang lebih dulu), dan anak sudah punya pengukuran tumbuh
 * kembang semester itu (alur 9, Kehadiran di rapor dan Pengukuran tumbuh kembang).
 * Yang dihitung hanya butir dan isian yang aktif di tahun ajaran rapor.
 *
 * Rapor hafalan (alur 9, Rapor hafalan): semua butir aktif kelompoknya dinilai, baris Qiraati dan catatan guru terisi.
 */
class KelengkapanRapor
{
    /**
     * Daftar kalimat isian yang masih kosong. Kosong berarti lengkap.
     *
     * @return list<string>
     */
    public static function kekurangan(Rapor $rapor): array
    {
        return array_column(self::periksa($rapor), 'kalimat');
    }

    /**
     * Isian yang kosong beserta bobotnya (banyak isian wajib yang dicakup kalimat itu).
     *
     * @return list<array{kalimat: string, bobot: int}>
     */
    private static function periksa(Rapor $rapor): array
    {
        if ($rapor->jenis === JenisRapor::Hafalan) {
            return self::periksaHafalan($rapor);
        }

        $rapor->loadMissing(['semester', 'murid']);
        $tahunId = $rapor->semester->tahun_ajaran_id;
        $sudahDinilai = $rapor->capaian()->pluck('butir_capaian_id')->all();
        $kurang = [];

        foreach (BagianCapaian::query()->where('tahun_ajaran_id', $tahunId)->orderBy('urutan')->get() as $bagian) {
            $belum = $bagian->butir()->where('aktif', true)->whereNotIn('id', $sudahDinilai)->count();

            if ($belum > 0) {
                $kurang[] = ['kalimat' => "Bagian {$bagian->kode}: {$belum} butir belum dinilai.", 'bobot' => $belum];
            }
        }

        if (blank($rapor->capaian_kokurikuler)) {
            $kurang[] = ['kalimat' => 'Capaian kokurikuler anak belum diisi.', 'bobot' => 1];
        }

        $pancaCinta = $rapor->pancaCinta()->get()->keyBy('aspek_id');

        foreach (self::daftar($tahunId, JenisDaftarRapor::AspekPancaCinta) as $aspek) {
            $isi = $pancaCinta->get($aspek->id);

            if ($isi === null || $isi->predikat_id === null || blank($isi->deskripsi)) {
                $kurang[] = ['kalimat' => "Panca Cinta {$aspek->nama}: predikat dan deskripsi belum lengkap.", 'bobot' => 1];
            }
        }

        if (blank($rapor->refleksi_guru)) {
            $kurang[] = ['kalimat' => 'Refleksi guru belum diisi.', 'bobot' => 1];
        }

        $lampiran = $rapor->lampiran()->get()->keyBy('dimensi_id');

        foreach (self::daftar($tahunId, JenisDaftarRapor::DimensiProfil) as $dimensi) {
            if (blank($lampiran->get($dimensi->id)?->capaian)) {
                $kurang[] = ['kalimat' => "Lampiran {$dimensi->nama}: teks capaian belum diisi.", 'bobot' => 1];
            }
        }

        $sampai = min(AturanRapor::akhirHitung($rapor->semester), CarbonImmutable::today());
        $belum = app(RekapAbsensi::class)->perMuridSemester($rapor->murid, $rapor->semester, $sampai)['belum'];

        if ($belum > 0) {
            $kurang[] = ['kalimat' => "Absensi: {$belum} hari Belum diisi sampai {$sampai->format('d/m/Y')}.", 'bobot' => 1];
        }

        if (Pengukuran::untukRapor($rapor->murid, $rapor->semester) === null) {
            $kurang[] = ['kalimat' => 'Pengukuran tumbuh kembang semester ini belum dicatat.', 'bobot' => 1];
        }

        return $kurang;
    }

    /**
     * Kemajuan pengisian: jumlah isian wajib yang sudah terisi dari seluruhnya. Satu butir, satu aspek Panca Cinta, satu
     * dimensi, kokurikuler, refleksi, kehadiran, dan pengukuran masing-masing dihitung satu.
     *
     * @return array{terisi: int, total: int}
     */
    public static function kemajuan(Rapor $rapor): array
    {
        if ($rapor->jenis === JenisRapor::Hafalan) {
            $total = self::bagianHafalan($rapor)->sum(fn (BagianHafalan $b): int => $b->butir->count()) + 2;
            $belum = array_sum(array_column(self::periksaHafalan($rapor), 'bobot'));

            return ['terisi' => max($total - $belum, 0), 'total' => $total];
        }

        $rapor->loadMissing('semester');
        $tahunId = $rapor->semester->tahun_ajaran_id;

        $butir = BagianCapaian::query()->where('tahun_ajaran_id', $tahunId)->get()
            ->sum(fn (BagianCapaian $b): int => $b->butir()->where('aktif', true)->count());
        $total = $butir + self::daftar($tahunId, JenisDaftarRapor::AspekPancaCinta)->count() + self::daftar($tahunId, JenisDaftarRapor::DimensiProfil)->count() + 4;
        $belum = array_sum(array_column(self::periksa($rapor), 'bobot'));

        return ['terisi' => max($total - $belum, 0), 'total' => $total];
    }

    /**
     * Isian rapor hafalan yang masih kosong beserta bobotnya.
     *
     * @return list<array{kalimat: string, bobot: int}>
     */
    private static function periksaHafalan(Rapor $rapor): array
    {
        $sudahDinilai = $rapor->nilaiHafalan()->pluck('butir_hafalan_id')->all();
        $bagian = self::bagianHafalan($rapor);
        $kurang = [];

        if ($bagian->sum(fn (BagianHafalan $b): int => $b->butir->count()) === 0) {
            $kurang[] = ['kalimat' => 'Butir hafalan kelompok ini belum disusun di halaman Butir Hafalan.', 'bobot' => 0];
        }

        foreach ($bagian as $satu) {
            $belum = $satu->butir->whereNotIn('id', $sudahDinilai)->count();

            if ($belum > 0) {
                $kurang[] = ['kalimat' => "Bagian {$satu->kode}: {$belum} butir belum dinilai.", 'bobot' => $belum];
            }
        }

        if (blank($rapor->qiraati)) {
            $kurang[] = ['kalimat' => 'Qiraati (jilid dan halaman) belum diisi.', 'bobot' => 1];
        }

        if (blank($rapor->catatan_hafalan)) {
            $kurang[] = ['kalimat' => 'Catatan guru belum diisi.', 'bobot' => 1];
        }

        return $kurang;
    }

    /**
     * Bagian hafalan kelompok dan tahun ajaran rapor beserta butir aktifnya.
     *
     * @return Collection<int, BagianHafalan>
     */
    private static function bagianHafalan(Rapor $rapor): Collection
    {
        $rapor->loadMissing(['semester', 'kelas']);

        return BagianHafalan::query()->where('tahun_ajaran_id', $rapor->semester->tahun_ajaran_id)->where('tingkat_id', $rapor->kelas->tingkat_id)
            ->with(['butir' => fn ($b) => $b->where('aktif', true)])->orderBy('urutan')->get();
    }

    /**
     * Isian aktif satu jenis di tahun ajaran, berurutan.
     *
     * @return Collection<int, DaftarRapor>
     */
    private static function daftar(int $tahunId, JenisDaftarRapor $jenis)
    {
        return DaftarRapor::query()->where('tahun_ajaran_id', $tahunId)->aktif()->jenis($jenis)->get();
    }
}
