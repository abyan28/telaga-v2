<?php

namespace App\Support\Impor;

use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\TahunAjaran;
use App\Support\Ekspor\PengikatNilaiAman;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Membuat berkas template impor data murid (arsi 6): lembar "Data Murid" berisi baris judul dan satu baris contoh,
 * lembar "Petunjuk", dan lembar tersembunyi "Pilihan" yang menjadi sumber dropdown kolom berpilihan dan kelas.
 */
class TemplateMurid
{
    /** Nama lembar yang dibaca saat impor. */
    public const LEMBAR_DATA = 'Data Murid';

    /** Nama murid pada baris contoh. Baris yang namanya ini dilewati saat impor. */
    public const NAMA_CONTOH = '(Contoh) Budi Santoso - hapus baris ini';

    /** Jumlah baris isian yang diberi dropdown dan format kolom. */
    public const BARIS_TERFORMAT = 500;

    /**
     * Membuat template untuk satu tahun ajaran (daftar kelasnya menjadi dropdown) dan mengembalikan isi berkas .xlsx.
     */
    public function buat(TahunAjaran $tahun): string
    {
        $buku = PengikatNilaiAman::bukuBaru();
        $buku->getProperties()->setTitle('Template Impor Murid');

        $data = $buku->getActiveSheet()->setTitle(self::LEMBAR_DATA);
        $petunjuk = $buku->createSheet()->setTitle('Petunjuk');
        $pilihan = $buku->createSheet()->setTitle('Pilihan');

        $daftar = $this->daftarPilihan($tahun);
        $this->isiPilihan($pilihan, $daftar);
        $this->isiData($data, $daftar);
        $this->isiPetunjuk($petunjuk, $tahun);

        $pilihan->setSheetState(Worksheet::SHEETSTATE_HIDDEN);
        $buku->setActiveSheetIndex(0);

        $jalur = tempnam(sys_get_temp_dir(), 'tmplmurid');
        (new Xlsx($buku))->save($jalur);
        $isi = (string) file_get_contents($jalur);
        @unlink($jalur);
        $buku->disconnectWorksheets();

        return $isi;
    }

    /**
     * Menulis daftar pilihan ke lembar tersembunyi, satu kolom per sumber pilihan, berurutan seperti `$daftar`.
     *
     * @param  array<string, list<string>>  $daftar
     */
    private function isiPilihan(Worksheet $lembar, array $daftar): void
    {
        $indeks = 1;

        foreach ($daftar as $nilaiNilai) {
            foreach ($nilaiNilai as $baris => $nilai) {
                $lembar->setCellValue([$indeks, $baris + 1], $nilai);
            }

            $indeks++;
        }
    }

    /**
     * Daftar pilihan per sumber: tiap enum dan kelas tahun ajaran. Kuncinya nama kelas enum atau 'kelas'.
     *
     * @return array<string, list<string>>
     */
    private function daftarPilihan(TahunAjaran $tahun): array
    {
        $hasil = [];

        foreach (KolomImporMurid::semua() as $kolom) {
            if (($kolom['tipe'] === 'pilihan') && ! isset($hasil[$kolom['enum']])) {
                $hasil[$kolom['enum']] = array_values($kolom['enum']::pilihan());
            }
        }

        $hasil['ya_tidak'] = ['Ya', 'Tidak'];
        $hasil['kelas'] = Kelas::query()->where('tahun_ajaran_id', $tahun->id)->orderBy('nama')->pluck('nama')->all();

        return $hasil;
    }

    /**
     * Menulis lembar Data Murid: judul, satu baris contoh, format kolom, dan dropdown.
     *
     * @param  array<string, list<string>>  $daftar  daftar pilihan per sumber, sama dengan isi lembar Pilihan
     */
    private function isiData(Worksheet $lembar, array $daftar): void
    {
        $kolom = KolomImporMurid::semua();
        $urutanSumber = array_keys($daftar);
        $akhir = self::BARIS_TERFORMAT + 1;

        foreach ($kolom as $i => $satu) {
            $indeks = $i + 1;
            $huruf = Coordinate::stringFromColumnIndex($indeks);

            $lembar->setCellValue([$indeks, 1], $satu['judul']);
            $lembar->setCellValueExplicit([$indeks, 2], $satu['contoh'], DataType::TYPE_STRING);
            $lembar->getColumnDimension($huruf)->setWidth(max(14, mb_strlen($satu['judul']) + 4));

            $format = match ($satu['tipe']) {
                'angka_teks', 'email', 'teks' => NumberFormat::FORMAT_TEXT,
                'tanggal' => 'dd/mm/yyyy',
                default => null,
            };

            if ($format !== null) {
                $lembar->getStyle("{$huruf}2:{$huruf}{$akhir}")->getNumberFormat()->setFormatCode($format);
            }
        }

        $ujung = Coordinate::stringFromColumnIndex(count($kolom));
        $lembar->getStyle("A1:{$ujung}1")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9EAD3']],
            'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $lembar->getStyle("A2:{$ujung}2")->getFont()->setItalic(true)->getColor()->setRGB('7F7F7F');
        $lembar->freezePane('B2');

        // Kolom wajib diberi warna judul yang berbeda.
        foreach ($kolom as $i => $satu) {
            if ($satu['wajib'] ?? false) {
                $huruf = Coordinate::stringFromColumnIndex($i + 1);
                $lembar->getStyle("{$huruf}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F9CB9C');
            }
        }

        foreach ($kolom as $i => $satu) {
            $kunciSumber = match ($satu['tipe']) {
                'pilihan' => $satu['enum'],
                'ya_tidak' => 'ya_tidak',
                'kelas' => 'kelas',
                default => null,
            };

            if ($kunciSumber === null) {
                continue;
            }

            $kolomPilihan = array_search($kunciSumber, $urutanSumber, true);
            $jumlah = count($daftar[$kunciSumber] ?? []);

            if ($kolomPilihan === false || $jumlah === 0) {
                continue;
            }

            $hurufPilihan = Coordinate::stringFromColumnIndex($kolomPilihan + 1);
            $huruf = Coordinate::stringFromColumnIndex($i + 1);
            $validasi = new DataValidation;
            $validasi->setType(DataValidation::TYPE_LIST);
            $validasi->setErrorStyle(DataValidation::STYLE_STOP);
            $validasi->setAllowBlank(true);
            $validasi->setShowDropDown(true);
            $validasi->setShowErrorMessage(true);
            $validasi->setErrorTitle('Pilihan tidak dikenal');
            $validasi->setError('Pilih salah satu dari daftar.');
            $validasi->setFormula1("Pilihan!\${$hurufPilihan}\$1:\${$hurufPilihan}\${$jumlah}");
            $lembar->setDataValidation("{$huruf}2:{$huruf}{$akhir}", $validasi);
        }
    }

    /**
     * Menulis lembar Petunjuk.
     */
    private function isiPetunjuk(Worksheet $lembar, TahunAjaran $tahun): void
    {
        $baris = [
            ['Petunjuk Pengisian Template Impor Murid', true],
            ['', false],
            ["Tahun ajaran penempatan: {$tahun->nama}. Murid yang diimpor berstatus Aktif dan ditempatkan di kelasnya mulai {$tahun->tanggal_mulai->format('d/m/Y')}.", false],
            ['Isi data mulai baris 2 di lembar "Data Murid" dan hapus baris contoh. Paling banyak '.PembacaMurid::MAKS_BARIS.' murid per berkas.', false],
            ['Kolom berjudul oranye wajib diisi: Nama Lengkap, Jenis Kelamin, dan Kelas. Kolom lain boleh kosong dan dilengkapi nanti.', false],
            ['Kolom berpilihan (jenis kelamin, agama, kelas, pendidikan, dan sejenisnya) memakai daftar pilihan. Pilih dari daftar, jangan mengetik sendiri.', false],
            ['NIK harus 16 angka, Nomor KK 16 angka, NISN 10 angka, nomor HP 9 sampai 14 angka. Kolom angka sudah berformat teks agar angka nol di depan tidak hilang. Jangan mengubah formatnya.', false],
            ['Tanggal ditulis hari/bulan/tahun, misalnya 14/02/2021. Tanggal Aktif boleh kosong, dan akan diisi tanggal impor.', false],
            ['Alamat: tulis nama Desa/Kelurahan, Kecamatan, dan Kabupaten/Kota (bukan kode). Jika nama tidak cocok, kolom wilayah dikosongkan dan baris diberi peringatan, tetapi tetap dapat disimpan.', false],
            ['Akun wali: isi Nama Akun Wali dan Email Akun Wali agar akun wali dibuatkan (nomor HP-nya diambil dari kolom Nomor HP Ayah atau Nomor HP Ibu). Satu email menjadi satu akun yang tertaut ke semua anaknya. Email aktivasi tidak dikirim saat impor, tetapi dikirim dari halaman Akun Wali.', false],
            ['Impor hanya menambah murid baru. NIK, NISN, atau NIS yang sudah dipakai murid lain membuat baris itu ditolak. Jika ada satu kesalahan, tidak ada murid yang disimpan.', false],
        ];

        foreach ($baris as $i => [$teks, $tebal]) {
            $lembar->setCellValue([1, $i + 1], $teks);
            $lembar->getStyle('A'.($i + 1))->getFont()->setBold($tebal);
            $lembar->getStyle('A'.($i + 1))->getAlignment()->setWrapText(true);
        }

        $lembar->getColumnDimension('A')->setWidth(120);
    }
}
