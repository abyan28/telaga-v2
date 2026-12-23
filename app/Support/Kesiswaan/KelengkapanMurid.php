<?php

namespace App\Support\Kesiswaan;

use App\Enums\Kesiswaan\StatusMurid;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use Illuminate\Database\Eloquent\Builder;

/**
 * Kelengkapan data murid Aktif untuk panel Kelengkapan Data (alur 4 dan 5, spec 5.5). Satu-satunya pembaca: daftar isian
 * EMIS beserta syarat kosong dan syarat berlaku ditulis sekali dalam SQL, lalu dipakai oleh hitungan per isian, ringkasan,
 * dan daftar murid yang masih kosong, sehingga ketiganya tidak dapat berbeda.
 *
 * Isian wajib sama dengan daftar wajib formulir PPDB dan data tambahan (Task 12.5) yang masuk EMIS, ditambah NIS untuk
 * murid Aktif. NISN terbit dari EMIS setelah murid didaftarkan, jadi NISN murid baru (Tanggal Aktif di tahun ajaran Aktif)
 * yang kosong ditandai "Menunggu EMIS" dan tidak dihitung sebagai kekurangan wajib (Task 14.15). NISN murid lama yang
 * kosong dihitung isian wajib (keputusan pemilik projek, 2026-12-23).
 * Isian detail ayah atau ibu hanya berlaku jika orang tua itu tidak Meninggal atau Tidak diketahui, namanya tetap
 * berlaku untuk yang Meninggal, dan isian wali hanya berlaku jika ayah dan ibu sama-sama demikian
 * (AturanIsianMurid::perluWali).
 */
class KelengkapanMurid
{
    /** Nama kelompok isian, berurutan seperti tab EMIS. */
    public const KELOMPOK_SISWA = 'Data Siswa';

    public const KELOMPOK_ORANG_TUA = 'Data Orang Tua';

    public const KELOMPOK_WALI = 'Data Wali';

    public const KELOMPOK_ALAMAT = 'Data Alamat';

    /** Yang melengkapi isian: petugas sekolah lewat Ubah Murid, atau wali lewat portal. */
    public const OLEH_SEKOLAH = 'sekolah';

    public const OLEH_WALI = 'wali';

    /**
     * NISN murid baru yang masih kosong: opsional di profil, tetapi di Kelengkapan Data ditunggu sekolah sebagai
     * "menunggu EMIS" (Task 14.23). NISN murid lama memakai kunci `nisn` dan termasuk isian wajib.
     */
    public const KUNCI_NISN = 'nisn_emis';

    /** Tanggal mulai tahun ajaran Aktif, sebagai batas murid baru. NULL bila tidak ada tahun ajaran Aktif. */
    private const MULAI_TAHUN_AKTIF = "(SELECT `tahun_ajaran`.`tanggal_mulai` FROM `tahun_ajaran` WHERE `tahun_ajaran`.`status` = 'aktif' ORDER BY `tahun_ajaran`.`tanggal_mulai` DESC LIMIT 1)";

    /** Orang tua tidak berlaku jika statusnya salah satu ini. */
    private const TIDAK_ADA = "'meninggal', 'tidak_diketahui'";

    /**
     * Daftar isian berurutan. `kosong` dan `berlaku` adalah syarat SQL atas tabel `murid`; `berlaku` kosong berarti
     * selalu berlaku.
     *
     * `oleh` menyebut siapa yang biasanya melengkapi: `wali` untuk isian Data Tambahan yang dilengkapi wali lewat portal
     * (KelengkapanDataTambahan), `sekolah` untuk lainnya (Task 14.23).
     *
     * @return list<array{kunci: string, nama: string, kelompok: string, wajib: bool, kosong: string, berlaku: string|null, oleh: string}>
     */
    public static function isian(): array
    {
        $isian = [];
        $diisiWali = [...array_keys(KelengkapanDataTambahan::WAJIB), ...array_keys(KelengkapanDataTambahan::WAJIB_WALI), 'ayah_kewarganegaraan', 'ayah_domisili', 'ibu_kewarganegaraan', 'ibu_domisili'];
        $tambah = function (string $kunci, string $nama, string $kelompok, bool $wajib, string $kosong, ?string $berlaku = null) use (&$isian, $diisiWali): void {
            $oleh = in_array($kunci, $diisiWali, true) ? self::OLEH_WALI : self::OLEH_SEKOLAH;
            $isian[] = compact('kunci', 'nama', 'kelompok', 'wajib', 'kosong', 'berlaku', 'oleh');
        };

        $s = self::KELOMPOK_SISWA;
        $tambah('nisn', 'NISN', $s, true, self::teks('nisn'), "(`murid`.`status` = 'aktif' AND ".self::muridLama().')');
        $tambah(self::KUNCI_NISN, 'NISN', $s, false, self::teks('nisn'), "(`murid`.`status` = 'aktif' AND ".self::muridBaru().')');
        $tambah('nik', 'NIK', $s, true, self::teks('nik'));
        $tambah('tempat_lahir', 'Tempat lahir', $s, true, self::teks('tempat_lahir'));
        $tambah('tanggal_lahir', 'Tanggal lahir', $s, true, self::nilai('tanggal_lahir'));
        $tambah('kewarganegaraan', 'Kewarganegaraan', $s, true, self::teks('kewarganegaraan'));
        $tambah('agama', 'Agama', $s, true, self::teks('agama'));
        $tambah('yang_membiayai', 'Yang membiayai sekolah', $s, true, self::teks('yang_membiayai'));
        $tambah('nis', 'NIS', $s, true, self::teks('nis'), "`murid`.`status` = 'aktif'");
        $tambah('anak_ke', 'Anak ke', $s, true, self::nilai('anak_ke'));
        $tambah('jumlah_saudara', 'Jumlah saudara kandung', $s, true, self::nilai('jumlah_saudara'));
        $tambah('cita_cita', 'Cita-cita', $s, true, self::teks('cita_cita'));
        $tambah('hobi', 'Hobi', $s, true, self::teks('hobi'));
        $tambah('kebutuhan_khusus', 'Kebutuhan khusus', $s, false, self::teks('kebutuhan_khusus'));
        $tambah('disabilitas', 'Disabilitas', $s, false, self::teks('disabilitas'));
        $tambah('riwayat_belajar', 'Riwayat belajar (pernah PAUD)', $s, true, self::teks('riwayat_belajar'));
        $tambah('imunisasi', 'Imunisasi', $s, false, '(`murid`.`imunisasi` IS NULL OR JSON_LENGTH(`murid`.`imunisasi`) = 0)');
        $tambah('no_kk', 'Nomor KK', $s, true, self::teks('no_kk'));
        $tambah('nama_kepala_keluarga', 'Nama kepala keluarga', $s, true, self::teks('nama_kepala_keluarga'));

        $o = self::KELOMPOK_ORANG_TUA;

        foreach (['ayah' => 'ayah', 'ibu' => 'ibu'] as $awalan => $nama) {
            $berlaku = "COALESCE(`murid`.`{$awalan}_status`, 'hidup') NOT IN (".self::TIDAK_ADA.')';
            $diketahui = "COALESCE(`murid`.`{$awalan}_status`, 'hidup') <> 'tidak_diketahui'";
            $tambah("{$awalan}_status", "Keadaan {$nama}", $o, true, self::teks("{$awalan}_status"));
            $tambah("{$awalan}_nama", "Nama {$nama}", $o, true, self::teks("{$awalan}_nama"), $diketahui);
            $tambah("{$awalan}_nik", "NIK {$nama}", $o, true, self::teks("{$awalan}_nik"), $berlaku);
            $tambah("{$awalan}_tempat_lahir", "Tempat lahir {$nama}", $o, true, self::teks("{$awalan}_tempat_lahir"), $berlaku);
            $tambah("{$awalan}_tanggal_lahir", "Tanggal lahir {$nama}", $o, true, self::nilai("{$awalan}_tanggal_lahir"), $berlaku);
            $tambah("{$awalan}_agama", "Agama {$nama}", $o, true, self::teks("{$awalan}_agama"), $berlaku);
            $tambah("{$awalan}_kewarganegaraan", "Kewarganegaraan {$nama}", $o, true, self::teks("{$awalan}_kewarganegaraan"), $berlaku);
            $tambah("{$awalan}_domisili", "Domisili {$nama}", $o, true, self::teks("{$awalan}_domisili"), $berlaku);
            $tambah("{$awalan}_pendidikan", "Pendidikan {$nama}", $o, true, self::teks("{$awalan}_pendidikan"), $berlaku);
            $tambah("{$awalan}_pekerjaan", "Pekerjaan {$nama}", $o, true, self::teks("{$awalan}_pekerjaan"), $berlaku);
            $tambah("{$awalan}_penghasilan", "Penghasilan {$nama}", $o, true, self::teks("{$awalan}_penghasilan"), $berlaku);
            $tambah("{$awalan}_no_hp", "Nomor HP {$nama}", $o, true, self::teks("{$awalan}_no_hp"), $berlaku);
        }

        $perluWali = '(`murid`.`ayah_status` IN ('.self::TIDAK_ADA.') AND `murid`.`ibu_status` IN ('.self::TIDAK_ADA.'))';

        foreach (KelengkapanDataTambahan::WAJIB_WALI as $kolom => $nama) {
            $kosong = $kolom === 'wali_tanggal_lahir' ? self::nilai($kolom) : self::teks($kolom);
            $tambah($kolom, ucfirst($nama), self::KELOMPOK_WALI, true, $kosong, $perluWali);
        }

        $a = self::KELOMPOK_ALAMAT;
        $tambah('status_tempat_tinggal', 'Status tempat tinggal', $a, true, self::teks('status_tempat_tinggal'));
        $tambah('transportasi', 'Transportasi ke sekolah', $a, true, self::teks('transportasi'));
        $tambah('jarak_ke_sekolah', 'Jarak tempat tinggal ke sekolah', $a, true, self::teks('jarak_ke_sekolah'));
        $tambah('waktu_tempuh', 'Waktu tempuh', $a, true, self::teks('waktu_tempuh'));
        $tambah('koordinat', 'Koordinat rumah', $a, true, '(`murid`.`lintang` IS NULL OR `murid`.`bujur` IS NULL)');
        $tambah('kode_wilayah', 'Desa/kelurahan', $a, true, self::teks('kode_wilayah'));
        $tambah('alamat_jalan', 'Alamat', $a, true, self::teks('alamat_jalan'));
        $tambah('alamat_rt', 'RT', $a, true, self::teks('alamat_rt'));
        $tambah('alamat_rw', 'RW', $a, true, self::teks('alamat_rw'));
        $tambah('kode_pos', 'Kode pos', $a, false, self::teks('kode_pos'));

        return $isian;
    }

    /**
     * Murid Aktif, dibatasi ke satu kelas atau beberapa kelas (penempatan yang berlaku hari ini) jika `$kelasId` diisi.
     *
     * @param  int|list<int>|null  $kelasId
     * @return Builder<Murid>
     */
    public function dasar(int|array|null $kelasId = null): Builder
    {
        return Murid::query()
            ->where('murid.status', StatusMurid::Aktif)
            ->when($kelasId !== null, fn (Builder $q) => $q->whereIn(
                'murid.id',
                PenempatanKelas::query()->berlakuPada(now())->whereIn('kelas_id', (array) $kelasId)->select('murid_id'),
            ));
    }

    /**
     * Kunci isian wajib yang masih kosong (dan berlaku) pada satu murid, berapa pun statusnya. Dipakai lencana
     * kelengkapan pada tab profil murid (Task 11.7).
     *
     * @return list<string>
     */
    public function kunciWajibKosong(Murid $murid): array
    {
        $wajib = array_filter(self::isian(), fn (array $i): bool => $i['wajib']);
        $daftar = implode(', ', array_map(
            fn (array $i): string => 'CASE WHEN '.self::kosongEfektif($i)." THEN '{$i['kunci']}' END",
            $wajib,
        ));

        $hasil = Murid::query()->whereKey($murid->id)->selectRaw("CONCAT_WS('|', {$daftar}) AS kosong_daftar")->value('kosong_daftar');

        return blank($hasil) ? [] : explode('|', (string) $hasil);
    }

    /**
     * Kueri daftar murid dengan jumlah isian wajib kosong (`kosong_wajib`), jumlah isian opsional kosong
     * (`kosong_opsional`), dan kunci isian yang kosong dipisah `|` (`kosong_daftar`). Murid yang semua isiannya
     * terisi tetap ikut; pembatasan ke yang kosong dilakukan pemanggil. Untuk halaman Kelengkapan Data ditambah
     * `kosong_sekolah` (isian wajib sekolah ditambah NISN), `kosong_wali`, dan `kosong_utama` (jumlah keduanya).
     *
     * @param  int|list<int>|null  $kelasId
     * @return Builder<Murid>
     */
    public function kueriMurid(int|array|null $kelasId = null): Builder
    {
        $daftar = implode(', ', array_map(
            fn (array $i): string => 'CASE WHEN '.self::kosongEfektif($i)." THEN '{$i['kunci']}' END",
            self::isian(),
        ));

        return $this->dasar($kelasId)
            ->select('murid.*')
            ->selectRaw(self::rumusKosong(true).' AS kosong_wajib')
            ->selectRaw(self::rumusKosong(false).' AS kosong_opsional')
            ->selectRaw(self::rumusDitunggu(self::OLEH_SEKOLAH).' AS kosong_sekolah')
            ->selectRaw(self::rumusDitunggu(self::OLEH_WALI).' AS kosong_wali')
            ->selectRaw(self::rumusDitunggu().' AS kosong_utama')
            ->selectRaw("CONCAT_WS('|', {$daftar}) AS kosong_daftar");
    }

    /**
     * Isian yang ditunggu di halaman Kelengkapan Data: semua isian wajib ditambah NISN (menunggu EMIS), dibatasi ke yang
     * dilengkapi sekolah atau wali jika `$oleh` diisi.
     *
     * @return list<array{kunci: string, nama: string, kelompok: string, wajib: bool, kosong: string, berlaku: string|null, oleh: string}>
     */
    public static function isianDitunggu(?string $oleh = null): array
    {
        return array_values(array_filter(
            self::isian(),
            fn (array $i): bool => ($i['wajib'] || $i['kunci'] === self::KUNCI_NISN) && ($oleh === null || $i['oleh'] === $oleh),
        ));
    }

    /**
     * Ekspresi SQL jumlah isian ditunggu yang masih kosong (lihat isianDitunggu()). Nol berarti murid itu lengkap.
     */
    public static function rumusDitunggu(?string $oleh = null): string
    {
        $bagian = array_map(fn (array $i): string => 'CASE WHEN '.self::kosongEfektif($i).' THEN 1 ELSE 0 END', self::isianDitunggu($oleh));

        return $bagian === [] ? '(0)' : '('.implode(' + ', $bagian).')';
    }

    /**
     * Syarat SQL "isian ini berlaku dan kosong" untuk satu kunci isian, dipakai saringan dari Rincian per Isian.
     * Kunci yang tidak dikenal menghasilkan syarat yang selalu salah.
     */
    public static function rumusKosongIsian(string $kunci): string
    {
        foreach (self::isian() as $isian) {
            if ($isian['kunci'] === $kunci) {
                return self::kosongEfektif($isian);
            }
        }

        return '(1 = 0)';
    }

    /**
     * Ekspresi SQL jumlah isian kosong yang berlaku, untuk isian wajib atau opsional. Dipakai kolom tabel, urutan, dan
     * syarat "ada yang kosong".
     */
    public static function rumusKosong(bool $wajib): string
    {
        $bagian = [];

        foreach (self::isian() as $isian) {
            if ($isian['wajib'] === $wajib) {
                $bagian[] = 'CASE WHEN '.self::kosongEfektif($isian).' THEN 1 ELSE 0 END';
            }
        }

        return '('.implode(' + ', $bagian).')';
    }

    /**
     * Hitungan per isian untuk murid Aktif (dibatasi kelas jika diisi): berapa yang berlaku, terisi, dan kosong.
     *
     * @param  int|list<int>|null  $kelasId
     * @return list<array{kunci: string, nama: string, kelompok: string, wajib: bool, oleh: string, berlaku: int, terisi: int, kosong: int, persen: int}>
     */
    public function hitungan(int|array|null $kelasId = null): array
    {
        $isian = self::isian();
        $bagian = [];

        foreach ($isian as $i => $satu) {
            $berlaku = $satu['berlaku'] ?? '1 = 1';
            $bagian[] = "SUM(CASE WHEN {$berlaku} THEN 1 ELSE 0 END) AS b{$i}";
            $bagian[] = "SUM(CASE WHEN {$berlaku} AND NOT ({$satu['kosong']}) THEN 1 ELSE 0 END) AS t{$i}";
        }

        $baris = $this->dasar($kelasId)->toBase()->selectRaw(implode(', ', $bagian))->first();
        $hasil = [];

        foreach ($isian as $i => $satu) {
            $berlaku = (int) ($baris->{"b{$i}"} ?? 0);
            $terisi = (int) ($baris->{"t{$i}"} ?? 0);

            $hasil[] = [
                'kunci' => $satu['kunci'],
                'nama' => $satu['nama'],
                'kelompok' => $satu['kelompok'],
                'wajib' => $satu['wajib'],
                'oleh' => $satu['oleh'],
                'berlaku' => $berlaku,
                'terisi' => $terisi,
                'kosong' => $berlaku - $terisi,
                'persen' => $berlaku === 0 ? 100 : (int) round($terisi * 100 / $berlaku),
            ];
        }

        return $hasil;
    }

    /**
     * Ringkasan dalam satu kueri: jumlah murid Aktif, yang semua isian wajibnya terisi (`wajibLengkap`, dipakai grafik
     * beranda), yang semua isiannya terisi (`semuaLengkap`), dan untuk halaman Kelengkapan Data (Task 14.23): yang
     * isian ditunggunya terisi (`lengkap`, termasuk NISN), yang menunggu sekolah, menunggu wali, dan menunggu keduanya.
     *
     * @param  int|list<int>|null  $kelasId
     * @return array{murid: int, wajibLengkap: int, semuaLengkap: int, lengkap: int, menungguSekolah: int, menungguWali: int, keduanya: int}
     */
    public function ringkasan(int|array|null $kelasId = null): array
    {
        $wajib = self::rumusKosong(true);
        $opsional = self::rumusKosong(false);
        $sekolah = self::rumusDitunggu(self::OLEH_SEKOLAH);
        $wali = self::rumusDitunggu(self::OLEH_WALI);

        $baris = $this->dasar($kelasId)->toBase()->selectRaw(implode(', ', [
            'COUNT(*) AS jumlah',
            "COALESCE(SUM(CASE WHEN {$wajib} = 0 THEN 1 ELSE 0 END), 0) AS wajib_lengkap",
            "COALESCE(SUM(CASE WHEN {$wajib} + {$opsional} = 0 THEN 1 ELSE 0 END), 0) AS semua_lengkap",
            "COALESCE(SUM(CASE WHEN {$sekolah} + {$wali} = 0 THEN 1 ELSE 0 END), 0) AS lengkap",
            "COALESCE(SUM(CASE WHEN {$sekolah} > 0 THEN 1 ELSE 0 END), 0) AS menunggu_sekolah",
            "COALESCE(SUM(CASE WHEN {$wali} > 0 THEN 1 ELSE 0 END), 0) AS menunggu_wali",
            "COALESCE(SUM(CASE WHEN {$sekolah} > 0 AND {$wali} > 0 THEN 1 ELSE 0 END), 0) AS keduanya",
        ]))->first();

        return [
            'murid' => (int) ($baris->jumlah ?? 0),
            'wajibLengkap' => (int) ($baris->wajib_lengkap ?? 0),
            'semuaLengkap' => (int) ($baris->semua_lengkap ?? 0),
            'lengkap' => (int) ($baris->lengkap ?? 0),
            'menungguSekolah' => (int) ($baris->menunggu_sekolah ?? 0),
            'menungguWali' => (int) ($baris->menunggu_wali ?? 0),
            'keduanya' => (int) ($baris->keduanya ?? 0),
        ];
    }

    /**
     * Nama isian yang kosong dari kolom `kosong_daftar`, wajib lebih dulu lalu opsional, masing-masing berurutan seperti isian().
     *
     * @return list<array{nama: string, wajib: bool}>
     */
    public static function namaKosong(?string $daftar): array
    {
        if (blank($daftar)) {
            return [];
        }

        $kunci = explode('|', $daftar);
        $hasil = [];

        foreach ([true, false] as $wajib) {
            foreach (self::isian() as $isian) {
                if ($isian['wajib'] === $wajib && in_array($isian['kunci'], $kunci, true)) {
                    $hasil[] = ['nama' => $isian['nama'], 'wajib' => $wajib];
                }
            }
        }

        return $hasil;
    }

    /**
     * Syarat SQL "isian ini berlaku dan kosong" untuk satu isian.
     *
     * @param  array{kosong: string, berlaku: string|null}  $isian
     */
    private static function kosongEfektif(array $isian): string
    {
        return $isian['berlaku'] === null ? $isian['kosong'] : "({$isian['berlaku']} AND {$isian['kosong']})";
    }

    /**
     * Syarat SQL murid lama: ada tahun ajaran Aktif dan Tanggal Aktif murid kosong atau sebelum tahun itu dimulai.
     */
    private static function muridLama(): string
    {
        $mulai = self::MULAI_TAHUN_AKTIF;

        return "({$mulai} IS NOT NULL AND (`murid`.`tanggal_aktif` IS NULL OR `murid`.`tanggal_aktif` < {$mulai}))";
    }

    /**
     * Syarat SQL murid baru, kebalikan murid lama: Tanggal Aktif di tahun ajaran Aktif, atau belum ada tahun ajaran Aktif
     * sehingga belum ada patokan.
     */
    private static function muridBaru(): string
    {
        $mulai = self::MULAI_TAHUN_AKTIF;

        return "({$mulai} IS NULL OR `murid`.`tanggal_aktif` >= {$mulai})";
    }

    /**
     * Syarat kosong untuk kolom teks: NULL atau teks kosong.
     */
    private static function teks(string $kolom): string
    {
        return "(`murid`.`{$kolom}` IS NULL OR `murid`.`{$kolom}` = '')";
    }

    /**
     * Syarat kosong untuk kolom tanggal atau angka: NULL.
     */
    private static function nilai(string $kolom): string
    {
        return "(`murid`.`{$kolom}` IS NULL)";
    }
}
