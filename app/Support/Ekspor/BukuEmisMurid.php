<?php

namespace App\Support\Ekspor;

use App\Actions\Kesiswaan\AturanIsianMurid;
use App\Enums\Kesiswaan\JenisImunisasi;
use App\Enums\Kesiswaan\RiwayatBelajar;
use App\Enums\Kesiswaan\StatusOrangTua;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\Wilayah;
use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Buku Excel ekspor EMIS murid (arsi 6, Ekspor Excel; spec 5.4), dua lembar:
 * - **Layar EMIS**: kolom mengikuti urutan layar isian siswa EMIS (tab Data Siswa, Data Orang Tua, lalu Data Alamat),
 *   hanya isian yang disimpan TELAGA, agar Operator dapat menyalinnya ke EMIS dari kiri ke kanan.
 * - **Daftar Siswa**: ringkas seperti ekspor Daftar Siswa EMIS (referensi/emis/laporan.md), nama kolomnya sama.
 *
 * NIK, NISN, nomor KK, dan nomor telepon ditulis sebagai teks agar angka nol di depan dan digit panjang tidak berubah.
 * Tanggal ditulis sebagai tanggal Excel, jumlah sebagai angka. Kolom wali terisi dari orang tua yang masih hidup (ayah
 * lebih dulu) jika wali tidak dicatat (alur 5, Data tambahan untuk EMIS).
 */
class BukuEmisMurid
{
    public const LEMBAR_LAYAR = 'Layar EMIS';

    public const LEMBAR_RINGKAS = 'Daftar Siswa';

    /** Isian wali dalam urutan layar EMIS, tanpa kewarganegaraan karena TELAGA tidak menyimpannya untuk wali. */
    private const ISIAN_WALI = ['nama', 'nik', 'tempat_lahir', 'tanggal_lahir', 'pendidikan', 'pekerjaan', 'penghasilan', 'no_hp'];

    /** @var array<string, string> Nama wilayah menurut kode, diisi sekali untuk semua murid yang diekspor. */
    private array $namaWilayah = [];

    /**
     * Tanggal acuan untuk umur (bawaan hari ini).
     */
    public function __construct(private readonly ?CarbonInterface $pada = null) {}

    /**
     * Judul kolom lembar Layar EMIS berurutan, sama dengan urutan isian di layar EMIS.
     *
     * @return list<string>
     */
    public static function judulLayar(): array
    {
        return array_map(fn (array $kolom): string => $kolom['judul'], self::kolomLayar());
    }

    /**
     * Judul kolom lembar Daftar Siswa berurutan, sama dengan ekspor Daftar Siswa EMIS.
     *
     * @return list<string>
     */
    public static function judulRingkas(): array
    {
        return ['No', 'Nama Lengkap', 'NISN', 'NIK', 'Tempat Lahir', 'Tanggal Lahir', 'Tingkat - Rombel', 'Umur', 'Status', 'Jenis Kelamin', 'Alamat', 'No Telepon', 'Kebutuhan Khusus', 'Disabilitas', 'Nomor KIP/PIP', 'Nama Ayah Kandung', 'Nama Ibu Kandung', 'Nama Wali'];
    }

    /**
     * Menyusun buku Excel untuk daftar murid. Murid harus sudah memuat `penempatanHariIni.kelas.tingkat`.
     *
     * @param  Collection<int, Murid>  $murid
     */
    public function susun(Collection $murid): Spreadsheet
    {
        $this->muatNamaWilayah($murid);

        $buku = PengikatNilaiAman::bukuBaru();
        $buku->getProperties()->setTitle('Ekspor EMIS Murid')->setCreator('TELAGA');
        $layar = $buku->getActiveSheet();
        $layar->setTitle(self::LEMBAR_LAYAR);
        $ringkas = $buku->createSheet();
        $ringkas->setTitle(self::LEMBAR_RINGKAS);

        $this->tulisLembar($layar, self::judulLayar(), $murid->map(fn (Murid $m): array => $this->barisLayar($m))->all(), $this->kolomTeksLayar(), $this->kolomTanggalLayar(), self::kelompokLayar());
        $this->tulisLembar($ringkas, self::judulRingkas(), $murid->values()->map(fn (Murid $m, int $i): array => $this->barisRingkas($m, $i + 1))->all(), ['C', 'D', 'L', 'O'], ['F'], []);

        $buku->setActiveSheetIndex(0);

        return $buku;
    }

    /**
     * Daftar kolom lembar Layar EMIS: judul, nama kelompok tab EMIS, dan cara membaca nilainya dari murid.
     *
     * @return list<array{judul: string, kelompok: string, teks?: bool, tanggal?: bool, nilai: callable(Murid, self): mixed}>
     */
    private static function kolomLayar(): array
    {
        $kolom = [];
        $tambah = function (string $kelompok, string $judul, callable $nilai, string $jenis = '') use (&$kolom): void {
            $kolom[] = ['judul' => $judul, 'kelompok' => $kelompok, 'teks' => $jenis === 'teks', 'tanggal' => $jenis === 'tanggal', 'nilai' => $nilai];
        };

        $siswa = 'Data Siswa';
        $tambah($siswa, 'Nama Lengkap', fn (Murid $m) => $m->nama_lengkap);
        $tambah($siswa, 'NISN', fn (Murid $m) => $m->nisn, 'teks');
        $tambah($siswa, 'NIK', fn (Murid $m) => $m->nik, 'teks');
        $tambah($siswa, 'Tempat Lahir', fn (Murid $m) => $m->tempat_lahir);
        $tambah($siswa, 'Tanggal Lahir', fn (Murid $m) => $m->tanggal_lahir, 'tanggal');
        $tambah($siswa, 'NIS Lokal', fn (Murid $m) => $m->nis, 'teks');
        $tambah($siswa, 'Kewarganegaraan', fn (Murid $m) => self::label($m->kewarganegaraan));
        $tambah($siswa, 'Jenis Kelamin', fn (Murid $m) => self::label($m->jenis_kelamin));
        $tambah($siswa, 'Jumlah Saudara', fn (Murid $m) => $m->jumlah_saudara);
        $tambah($siswa, 'Anak Ke', fn (Murid $m) => $m->anak_ke);
        $tambah($siswa, 'Agama', fn (Murid $m) => self::label($m->agama));
        $tambah($siswa, 'Cita-Cita', fn (Murid $m) => self::label($m->cita_cita));
        $tambah($siswa, 'Hobi', fn (Murid $m) => self::label($m->hobi));
        $tambah($siswa, 'Nomor Handphone', fn (Murid $m, ?self $buku = null) => self::telepon($m), 'teks');
        $tambah($siswa, 'Yang Membiayai Sekolah', fn (Murid $m) => self::label($m->yang_membiayai));
        $tambah($siswa, 'Kebutuhan Khusus', fn (Murid $m) => self::label($m->kebutuhan_khusus));
        $tambah($siswa, 'Disabilitas', fn (Murid $m) => self::label($m->disabilitas));
        $tambah($siswa, 'Pernah PAUD', fn (Murid $m) => $m->riwayat_belajar === null ? null : ($m->riwayat_belajar === RiwayatBelajar::Paud ? 'Ya' : 'Tidak'));

        foreach (JenisImunisasi::cases() as $jenis) {
            $tambah($siswa, 'Imunisasi '.$jenis->label(), fn (Murid $m) => $m->imunisasi === null ? null : (in_array($jenis->value, $m->imunisasi, true) ? 'Ya' : 'Tidak'));
        }

        $tambah($siswa, 'Nomor KIP', fn (Murid $m) => $m->nomor_kip, 'teks');
        $tambah($siswa, 'No KK', fn (Murid $m) => $m->no_kk, 'teks');
        $tambah($siswa, 'Nama Kepala Keluarga', fn (Murid $m) => $m->nama_kepala_keluarga);

        foreach (['ayah' => 'Ayah Kandung', 'ibu' => 'Ibu Kandung'] as $awalan => $nama) {
            $grup = "Data Orang Tua - {$nama}";
            $tambah($grup, "Nama Lengkap {$nama}", fn (Murid $m) => $m->{"{$awalan}_nama"});
            $tambah($grup, "Status {$nama}", fn (Murid $m) => self::label($m->{"{$awalan}_status"}));
            $tambah($grup, "Kewarganegaraan {$nama}", fn (Murid $m) => self::label($m->{"{$awalan}_kewarganegaraan"}));
            $tambah($grup, "NIK {$nama}", fn (Murid $m) => $m->{"{$awalan}_nik"}, 'teks');
            $tambah($grup, "Tempat Lahir {$nama}", fn (Murid $m) => $m->{"{$awalan}_tempat_lahir"});
            $tambah($grup, "Tanggal Lahir {$nama}", fn (Murid $m) => $m->{"{$awalan}_tanggal_lahir"}, 'tanggal');
            $tambah($grup, "Pendidikan Terakhir {$nama}", fn (Murid $m) => self::label($m->{"{$awalan}_pendidikan"}));
            $tambah($grup, "Pekerjaan Utama {$nama}", fn (Murid $m) => self::label($m->{"{$awalan}_pekerjaan"}));
            $tambah($grup, "Penghasilan Rata-rata per Bulan {$nama}", fn (Murid $m) => self::label($m->{"{$awalan}_penghasilan"}));
            $tambah($grup, "Nomor Handphone {$nama}", fn (Murid $m) => $m->{"{$awalan}_no_hp"}, 'teks');
        }

        $wali = 'Data Orang Tua - Wali';
        $judulWali = ['nama' => 'Nama Lengkap', 'nik' => 'NIK', 'tempat_lahir' => 'Tempat Lahir', 'tanggal_lahir' => 'Tanggal Lahir', 'pendidikan' => 'Pendidikan Terakhir', 'pekerjaan' => 'Pekerjaan Utama', 'penghasilan' => 'Penghasilan Rata-rata per Bulan', 'no_hp' => 'Nomor Handphone'];

        foreach (self::ISIAN_WALI as $isian) {
            $tambah($wali, "{$judulWali[$isian]} Wali", fn (Murid $m) => self::isianWali($m, $isian), in_array($isian, ['nik', 'no_hp'], true) ? 'teks' : ($isian === 'tanggal_lahir' ? 'tanggal' : ''));
        }

        $tambah($wali, 'Nomor KKS', fn (Murid $m) => $m->nomor_kks, 'teks');
        $tambah($wali, 'Nomor PKH', fn (Murid $m) => $m->nomor_pkh, 'teks');

        foreach (['ayah' => 'Ayah Kandung', 'ibu' => 'Ibu Kandung'] as $awalan => $nama) {
            $tambah("Data Alamat - {$nama}", "Domisili {$nama}", fn (Murid $m) => self::label($m->{"{$awalan}_domisili"}));
            $tambah("Data Alamat - {$nama}", "Alamat {$nama}", fn (Murid $m, ?self $buku = null) => $m->{"{$awalan}_alamat"} ?: $m->alamatLengkap());
        }

        $alamat = 'Data Alamat - Siswa';
        $tambah($alamat, 'Status Tempat Tinggal', fn (Murid $m) => self::label($m->status_tempat_tinggal));
        $tambah($alamat, 'Provinsi', fn (Murid $m, ?self $buku = null) => $buku?->wilayah($m->kode_wilayah, 2));
        $tambah($alamat, 'Kabupaten / Kota', fn (Murid $m, ?self $buku = null) => $buku?->wilayah($m->kode_wilayah, 5));
        $tambah($alamat, 'Kecamatan', fn (Murid $m, ?self $buku = null) => $buku?->wilayah($m->kode_wilayah, 8));
        $tambah($alamat, 'Kelurahan / Desa', fn (Murid $m, ?self $buku = null) => $buku?->wilayah($m->kode_wilayah, null));
        $tambah($alamat, 'RT', fn (Murid $m) => $m->alamat_rt, 'teks');
        $tambah($alamat, 'RW', fn (Murid $m) => $m->alamat_rw, 'teks');
        $tambah($alamat, 'Alamat', fn (Murid $m) => $m->alamat_jalan);
        $tambah($alamat, 'Koordinat Alamat', fn (Murid $m) => filled($m->lintang) && filled($m->bujur) ? "{$m->lintang}, {$m->bujur}" : null);
        $tambah($alamat, 'Kode Pos', fn (Murid $m) => $m->kode_pos, 'teks');
        $tambah($alamat, 'Jarak Tempat Tinggal - Madrasah', fn (Murid $m) => self::label($m->jarak_ke_sekolah));
        $tambah($alamat, 'Transportasi ke Sekolah', fn (Murid $m) => self::label($m->transportasi));
        $tambah($alamat, 'Waktu Tempuh', fn (Murid $m) => self::label($m->waktu_tempuh));

        return $kolom;
    }

    /**
     * Nama kelompok tab EMIS setiap kolom lembar Layar EMIS, untuk baris pengelompokan di atas judul kolom.
     *
     * @return list<string>
     */
    private static function kelompokLayar(): array
    {
        return array_map(fn (array $kolom): string => $kolom['kelompok'], self::kolomLayar());
    }

    /**
     * Huruf kolom lembar Layar EMIS yang berisi teks (bukan angka).
     *
     * @return list<string>
     */
    private function kolomTeksLayar(): array
    {
        $huruf = [];

        foreach (self::kolomLayar() as $i => $kolom) {
            if ($kolom['teks'] ?? false) {
                $huruf[] = Coordinate::stringFromColumnIndex($i + 1);
            }
        }

        return $huruf;
    }

    /**
     * Huruf kolom lembar Layar EMIS yang berisi tanggal.
     *
     * @return list<string>
     */
    private function kolomTanggalLayar(): array
    {
        $huruf = [];

        foreach (self::kolomLayar() as $i => $kolom) {
            if ($kolom['tanggal'] ?? false) {
                $huruf[] = Coordinate::stringFromColumnIndex($i + 1);
            }
        }

        return $huruf;
    }

    /**
     * Satu baris lembar Layar EMIS, berurutan seperti judulLayar().
     *
     * @return list<mixed>
     */
    public function barisLayar(Murid $murid): array
    {
        return array_map(fn (array $kolom): mixed => $kolom['nilai']($murid, $this), self::kolomLayar());
    }

    /**
     * Satu baris lembar Daftar Siswa, berurutan seperti judulRingkas().
     *
     * @return list<mixed>
     */
    public function barisRingkas(Murid $murid, int $nomor): array
    {
        $kelas = $murid->penempatanHariIni?->kelas;

        return [
            $nomor,
            $murid->nama_lengkap,
            $murid->nisn,
            $murid->nik,
            $murid->tempat_lahir,
            $murid->tanggal_lahir,
            $kelas === null ? null : trim(($kelas->tingkat->nama ?? '').' - '.$kelas->nama, ' -'),
            $this->umur($murid),
            self::label($murid->status),
            self::label($murid->jenis_kelamin),
            $murid->alamatLengkap(),
            self::telepon($murid),
            self::label($murid->kebutuhan_khusus),
            self::label($murid->disabilitas),
            $murid->nomor_kip,
            $murid->ayah_nama,
            $murid->ibu_nama,
            self::isianWali($murid, 'nama'),
        ];
    }

    /**
     * Umur seperti di EMIS: "5 th, 8 bln", atau kosong jika tanggal lahir belum diisi.
     */
    public function umur(Murid $murid): ?string
    {
        if ($murid->tanggal_lahir === null) {
            return null;
        }

        $selisih = $murid->tanggal_lahir->diff($this->pada ?? today());

        return "{$selisih->y} th, {$selisih->m} bln";
    }

    /**
     * Isian wali: dari kolom wali jika wali tersendiri diperlukan (ayah dan ibu sama-sama meninggal atau tidak
     * diketahui), selain itu dari orang tua yang masih hidup, ayah lebih dulu (alur 5).
     */
    public static function isianWali(Murid $murid, string $isian): mixed
    {
        $perluWali = AturanIsianMurid::perluWali([
            'ayah_status' => $murid->ayah_status?->value,
            'ibu_status' => $murid->ibu_status?->value,
        ]);

        if ($perluWali) {
            $nilai = $murid->{"wali_{$isian}"};
        } else {
            $dariAyah = ! in_array($murid->ayah_status, [StatusOrangTua::Meninggal, StatusOrangTua::TidakDiketahui], true);
            $nilai = $murid->{($dariAyah ? 'ayah' : 'ibu')."_{$isian}"};
        }

        return $nilai instanceof BackedEnum ? self::label($nilai) : $nilai;
    }

    /**
     * Nomor telepon yang tampil sebagai nomor siswa: TELAGA tidak menyimpan nomor anak, jadi nomor ayah, lalu ibu,
     * lalu wali.
     */
    private static function telepon(Murid $murid): ?string
    {
        foreach ([$murid->ayah_no_hp, $murid->ibu_no_hp, $murid->wali_no_hp] as $nomor) {
            if (filled($nomor)) {
                return (string) $nomor;
            }
        }

        return null;
    }

    /**
     * Nama pilihan isian (enum), atau kosong jika belum diisi.
     */
    private static function label(mixed $pilihan): ?string
    {
        return $pilihan !== null && method_exists($pilihan, 'label') ? $pilihan->label() : null;
    }

    /**
     * Nama wilayah pada tingkat tertentu dari kode desa: 2 untuk provinsi, 5 kabupaten/kota, 8 kecamatan, kosong untuk desa.
     */
    public function wilayah(?string $kode, ?int $panjang): ?string
    {
        if (blank($kode)) {
            return null;
        }

        return $this->namaWilayah[$panjang === null ? $kode : substr($kode, 0, $panjang)] ?? null;
    }

    /**
     * Mengambil semua nama wilayah yang dibutuhkan dengan satu kueri.
     *
     * @param  Collection<int, Murid>  $murid
     */
    private function muatNamaWilayah(Collection $murid): void
    {
        $kode = [];

        foreach ($murid->pluck('kode_wilayah')->filter() as $desa) {
            foreach ([2, 5, 8] as $panjang) {
                $kode[substr((string) $desa, 0, $panjang)] = true;
            }

            $kode[(string) $desa] = true;
        }

        $this->namaWilayah = $kode === [] ? [] : Wilayah::query()->whereIn('kode', array_keys($kode))->pluck('nama', 'kode')->all();
    }

    /**
     * Menulis satu lembar: baris kelompok (jika ada), baris judul tebal yang dibekukan, lalu data. Kolom teks ditulis
     * sebagai teks dan kolom tanggal sebagai tanggal Excel.
     *
     * @param  list<string>  $judul
     * @param  list<list<mixed>>  $baris
     * @param  list<string>  $kolomTeks
     * @param  list<string>  $kolomTanggal
     * @param  list<string>  $kelompok
     */
    private function tulisLembar(Worksheet $lembar, array $judul, array $baris, array $kolomTeks, array $kolomTanggal, array $kelompok): void
    {
        $jumlahKolom = count($judul);
        $akhir = Coordinate::stringFromColumnIndex(max($jumlahKolom, 1));
        $barisJudul = 1;

        if ($kelompok !== []) {
            $barisJudul = 2;

            foreach ($kelompok as $i => $nama) {
                $sebelumnya = $kelompok[$i - 1] ?? null;
                $lembar->setCellValue([$i + 1, 1], $nama === $sebelumnya ? null : $nama);
            }

            $lembar->getStyle("A1:{$akhir}1")->applyFromArray([
                'font' => ['bold' => true, 'italic' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EAF1DD']],
            ]);
        }

        foreach ($judul as $i => $teks) {
            $lembar->setCellValue([$i + 1, $barisJudul], $teks);
            $lembar->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setAutoSize(true);
        }

        $lembar->getStyle("A{$barisJudul}:{$akhir}{$barisJudul}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9EAD3']],
            'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $lembar->freezePane('A'.($barisJudul + 1));

        foreach ($baris as $b => $isi) {
            foreach ($isi as $k => $nilai) {
                $huruf = Coordinate::stringFromColumnIndex($k + 1);
                $sel = $huruf.($barisJudul + 1 + $b);

                if ($nilai === null || $nilai === '') {
                    continue;
                }

                if ($nilai instanceof CarbonInterface && in_array($huruf, $kolomTanggal, true)) {
                    $lembar->setCellValue($sel, Date::PHPToExcel($nilai));
                    $lembar->getStyle($sel)->getNumberFormat()->setFormatCode('dd/mm/yyyy');
                } elseif (in_array($huruf, $kolomTeks, true)) {
                    $lembar->setCellValueExplicit($sel, (string) $nilai, DataType::TYPE_STRING);
                    $lembar->getStyle($sel)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
                } elseif ($nilai instanceof CarbonInterface) {
                    $lembar->setCellValue($sel, $nilai->format('d/m/Y'));
                } elseif (is_string($nilai) && str_starts_with($nilai, '=')) {
                    // Isian pengguna berawalan `=` ditulis sebagai teks agar tidak menjadi rumus Excel (injeksi rumus).
                    $lembar->setCellValueExplicit($sel, $nilai, DataType::TYPE_STRING);
                } else {
                    $lembar->setCellValue($sel, $nilai);
                }
            }
        }
    }
}
