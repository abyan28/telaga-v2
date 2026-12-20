<?php

namespace Tests\Feature\Kesiswaan;

use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Support\Impor\BerkasImporTidakSah;
use App\Support\Impor\KolomImporMurid;
use App\Support\Impor\PembacaMurid;
use App\Support\Impor\TemplateMurid;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Support\BerkasImporUji;
use Tests\Support\DataAkademikUji;
use Tests\TestCase;

/**
 * Template dan pembaca berkas impor murid (spec 2.5).
 */
class ImporMuridBerkasTest extends TestCase
{
    use BerkasImporUji;
    use DataAkademikUji;
    use RefreshDatabase;

    /** Membuka template hasil TemplateMurid sebagai Spreadsheet. */
    private function bukaTemplate(string $isi): Spreadsheet
    {
        $jalur = tempnam(sys_get_temp_dir(), 'tmpl').'.xlsx';
        file_put_contents($jalur, $isi);

        return IOFactory::load($jalur);
    }

    public function test_template_berisi_judul_contoh_petunjuk_dan_dropdown(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->buatKelas($tahun, 'A1');
        $this->buatKelas($tahun, 'B2', 'B');
        $tahunLain = $this->buatTahun(2027);
        $this->buatKelas($tahunLain, 'A9');

        $isiBerkas = app(TemplateMurid::class)->buat($tahun);

        // Panah dropdown harus tampil di sel: showDropDown="1" di berkas .xlsx justru menyembunyikannya (catatan 188).
        $jalur = tempnam(sys_get_temp_dir(), 'tmpl').'.xlsx';
        file_put_contents($jalur, $isiBerkas);
        $zip = new \ZipArchive;
        $zip->open($jalur);
        $lembarData = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        $this->assertStringContainsString('type="list"', $lembarData);
        $this->assertStringNotContainsString('showDropDown="1"', $lembarData);

        $buku = $this->bukaTemplate($isiBerkas);

        $this->assertSame([TemplateMurid::LEMBAR_DATA, 'Petunjuk', 'Pilihan'], $buku->getSheetNames());
        $this->assertSame(Worksheet::SHEETSTATE_HIDDEN, $buku->getSheetByName('Pilihan')->getSheetState());

        $data = $buku->getSheetByName(TemplateMurid::LEMBAR_DATA);
        $this->assertSame('Nama Lengkap', $data->getCell('A1')->getValue());
        $this->assertSame(TemplateMurid::NAMA_CONTOH, $data->getCell('A2')->getValue());
        $this->assertStringContainsString('2026/2027', (string) $buku->getSheetByName('Petunjuk')->getCell('A3')->getValue());

        // Kolom berpilihan (jenis kelamin, kolom C) dan kelas punya dropdown.
        $validasi = $data->getDataValidationCollection();
        $this->assertArrayHasKey('C2:C501', $validasi);
        $this->assertSame('list', $validasi['C2:C501']->getType());
        $this->assertGreaterThan(10, count($validasi));

        // Daftar kelas hanya dari tahun ajaran yang dipilih.
        $pilihan = [];
        foreach ($buku->getSheetByName('Pilihan')->toArray() as $baris) {
            foreach ($baris as $isi) {
                $pilihan[] = $isi;
            }
        }
        $this->assertContains('A1', $pilihan);
        $this->assertContains('B2', $pilihan);
        $this->assertNotContains('A9', $pilihan);
        $this->assertContains('Laki-laki', $pilihan);
    }

    public function test_template_yang_diisi_dapat_dibaca_kembali_tanpa_baris_contoh(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $buku = $this->bukaTemplate(app(TemplateMurid::class)->buat($tahun));
        $buku->getSheetByName(TemplateMurid::LEMBAR_DATA)->setCellValueExplicit('A3', 'Bima', 's');
        $buku->getSheetByName(TemplateMurid::LEMBAR_DATA)->setCellValueExplicit('C3', 'Laki-laki', 's');
        $jalur = tempnam(sys_get_temp_dir(), 'isi').'.xlsx';
        (new Xlsx($buku))->save($jalur);

        $baris = app(PembacaMurid::class)->baca($jalur);

        $this->assertCount(1, $baris);
        $this->assertSame(3, $baris[0]['nomor']);
        $this->assertSame('Bima', $baris[0]['nilai']['nama_lengkap']);
    }

    public function test_pembaca_mengubah_sel_menjadi_teks_dan_melewati_baris_kosong(): void
    {
        $jalur = $this->tulisBerkasImpor([
            $this->barisImpor(['nik' => '3215010101200001', 'alamat_rt' => '01']),
            null,
            $this->barisImpor(['nama_lengkap' => 'Bima']),
        ]);

        $baris = app(PembacaMurid::class)->baca($jalur);

        $this->assertCount(2, $baris);
        $this->assertSame([2, 4], array_column($baris, 'nomor'));
        $this->assertSame('3215010101200001', $baris[0]['nilai']['nik']);
        $this->assertSame('01', $baris[0]['nilai']['alamat_rt']);
        $this->assertNull($baris[0]['nilai']['nisn']);
        $this->assertSame('Bima', $baris[1]['nilai']['nama_lengkap']);
    }

    public function test_sel_tanggal_excel_menjadi_y_m_d_dan_angka_besar_tidak_berubah_ke_notasi_ilmiah(): void
    {
        $jalur = $this->tulisBerkasImpor([$this->barisImpor()]);
        $buku = IOFactory::load($jalur);
        $sheet = $buku->getActiveSheet();
        $kolomTanggal = array_search('tanggal_lahir', array_column(KolomImporMurid::semua(), 'kunci'), true) + 1;
        $kolomNik = array_search('nik', array_column(KolomImporMurid::semua(), 'kunci'), true) + 1;
        $sheet->setCellValue([$kolomTanggal, 2], Date::convertIsoDate('2021-02-14'));
        $sheet->getStyle([$kolomTanggal, 2])->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $sheet->setCellValue([$kolomNik, 2], 3215010101200001);
        (new Xlsx($buku))->save($jalur);

        $nilai = app(PembacaMurid::class)->baca($jalur)[0]['nilai'];

        $this->assertSame('2021-02-14', $nilai['tanggal_lahir']);
        $this->assertSame('3215010101200001', $nilai['nik']);
    }

    public function test_berkas_csv_yang_diganti_nama_ditolak_dari_isinya(): void
    {
        $jalur = tempnam(sys_get_temp_dir(), 'csv').'.xlsx';
        file_put_contents($jalur, "Nama Lengkap,Jenis Kelamin\nBudi,Laki-laki\n");

        $this->expectException(BerkasImporTidakSah::class);
        $this->expectExceptionMessage('harus berformat .xlsx');
        app(PembacaMurid::class)->baca($jalur);
    }

    public function test_berkas_rusak_ditolak_dengan_pesan_jelas(): void
    {
        $jalur = tempnam(sys_get_temp_dir(), 'rusak').'.xlsx';
        file_put_contents($jalur, "PK\x03\x04 bukan arsip yang sah");

        $this->expectException(BerkasImporTidakSah::class);
        $this->expectExceptionMessage('tidak dapat dibaca');
        app(PembacaMurid::class)->baca($jalur);
    }

    public function test_berkas_lebih_dari_5_mb_ditolak(): void
    {
        $jalur = tempnam(sys_get_temp_dir(), 'besar').'.xlsx';
        file_put_contents($jalur, "PK\x03\x04".str_repeat('x', PembacaMurid::MAKS_BYTE));

        $this->expectException(BerkasImporTidakSah::class);
        $this->expectExceptionMessage('lebih dari 5 MB');
        app(PembacaMurid::class)->baca($jalur);
    }

    public function test_lebih_dari_500_baris_ditolak_dan_tepat_500_diterima(): void
    {
        $baris = array_fill(0, PembacaMurid::MAKS_BARIS, $this->barisImpor());

        $this->assertCount(500, app(PembacaMurid::class)->baca($this->tulisBerkasImpor($baris)));

        $this->expectException(BerkasImporTidakSah::class);
        $this->expectExceptionMessage('lebih dari 500 baris');
        app(PembacaMurid::class)->baca($this->tulisBerkasImpor([...$baris, $this->barisImpor()]));
    }

    public function test_lembar_atau_kolom_wajib_yang_hilang_ditolak(): void
    {
        try {
            app(PembacaMurid::class)->baca($this->tulisBerkasImpor([$this->barisImpor()], 'Lembar Lain'));
            $this->fail('Seharusnya ditolak.');
        } catch (BerkasImporTidakSah $e) {
            $this->assertStringContainsString('Lembar "Data Murid" tidak ditemukan', $e->getMessage());
        }

        $this->expectException(BerkasImporTidakSah::class);
        $this->expectExceptionMessage('Kolom "Kelas" tidak ditemukan');
        app(PembacaMurid::class)->baca($this->tulisBerkasImpor([$this->barisImpor()], tanpaKolom: ['kelas']));
    }

    public function test_berkas_tanpa_baris_data_ditolak(): void
    {
        $this->expectException(BerkasImporTidakSah::class);
        $this->expectExceptionMessage('tidak berisi baris data');
        app(PembacaMurid::class)->baca($this->tulisBerkasImpor([]));
    }

    public function test_berkas_yang_tidak_ada_ditolak(): void
    {
        $this->expectException(BerkasImporTidakSah::class);
        app(PembacaMurid::class)->baca(sys_get_temp_dir().'/tidak-ada-berkas.xlsx');
    }
}
