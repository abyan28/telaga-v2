<?php

namespace Tests\Feature\Surat;

use App\Enums\Surat\SumberDataSurat;
use App\Support\Surat\BerkasWord;
use App\Support\Surat\ContohTemplateSurat;
use App\Support\Surat\PenandaSurat;
use Illuminate\Validation\ValidationException;
use Tests\Support\BerkasWordUji;
use Tests\TestCase;

/**
 * Berkas Word surat (Task 14.31, arsi 6): pembacaan penanda, pengisian, dan pemeriksaan keamanan `.docx`.
 */
class BerkasWordTest extends TestCase
{
    use BerkasWordUji;

    private BerkasWord $word;

    protected function setUp(): void
    {
        parent::setUp();

        $this->word = app(BerkasWord::class);
    }

    /**
     * Pesan penolakan dari satu pemeriksaan.
     */
    private function pesanTolak(callable $aksi): string
    {
        try {
            $aksi();
        } catch (ValidationException $e) {
            return (string) collect($e->errors())->flatten()->first();
        }
        $this->fail('Seharusnya ditolak.');
    }

    public function test_penanda_yang_dipecah_beberapa_run_dan_di_kepala_halaman_tetap_terbaca(): void
    {
        $isi = $this->docx(['Nomor: $|{|nomor|}', 'Nama: ${nama_|murid}, ${nama_murid}'], kepala: '${nama_|sekolah}');

        $this->assertEqualsCanonicalizing(['nomor', 'nama_murid', 'nama_sekolah'], $this->word->penanda($isi));
    }

    public function test_mengisi_penanda_meng_escape_nilai_dan_membiarkan_penanda_lain(): void
    {
        $isi = $this->docx(['Nomor: ${nomor}', 'Nama: ${nama_|murid}', 'NISN: ${nisn}'], kepala: '${nama_sekolah}');

        $hasil = $this->word->isi($isi, ['nama_murid' => 'Ani & <Adik>', 'nisn' => null, 'nama_sekolah' => 'RA Uji']);
        $teks = $this->teksWord($hasil);

        $this->assertStringContainsString('Nama: Ani &amp; &lt;Adik&gt;', $teks, 'Nilai di-escape untuk XML.');
        $this->assertStringContainsString('NISN: -', $teks, 'Nilai kosong menjadi tanda hubung.');
        $this->assertStringContainsString('Nomor: ${nomor}', $teks, 'Penanda tanpa nilai dibiarkan.');
        $this->assertStringContainsString('RA Uji', $this->bagianWord($hasil, 'word/header1.xml'));
    }

    public function test_ttd_dibiarkan_diganti_ruang_kosong_atau_gambar(): void
    {
        $isi = $this->docx(['Kepala RA', '${ttd}', 'Ibu Kepala']);
        $png = (string) tempnam(sys_get_temp_dir(), 'png');
        imagepng(imagecreatetruecolor(40, 20), $png);

        $this->assertSame(['ttd'], $this->word->penanda($this->word->isi($isi, [])));
        $kosong = $this->word->isi($isi, [], '');
        $this->assertSame([], $this->word->penanda($kosong));
        $this->assertSame(2, substr_count($this->bagianWord($kosong, 'word/document.xml'), '<w:br/>'), 'Ruang untuk tanda tangan basah.');

        $bergambar = $this->word->isi($isi, [], $png);
        $this->assertSame([], $this->word->penanda($bergambar));
        $this->assertStringContainsString('height:2.2cm', $this->bagianWord($bergambar, 'word/document.xml'));
        $this->assertStringContainsString('image/png', $this->bagianWord($bergambar, '[Content_Types].xml'));
        @unlink($png);
    }

    public function test_berkas_berbahaya_atau_bukan_word_ditolak(): void
    {
        $sah = $this->docx(['${nomor}']);
        $this->word->periksa($sah);
        $this->assertSame($sah, $this->word->bacaUnggahan($this->unggahWord($sah)));

        $this->assertStringContainsString('.docx', $this->pesanTolak(fn () => $this->word->bacaUnggahan($this->unggahWord($sah, 'surat.docm'))));
        $this->assertStringContainsString('.docx', $this->pesanTolak(fn () => $this->word->bacaUnggahan($this->unggahWord($sah, 'surat.doc'))));
        $this->assertStringContainsString('makro', $this->pesanTolak(fn () => $this->word->periksa(
            $this->docx(['${nomor}'], jenisUtama: 'application/vnd.ms-word.document.macroEnabled.main+xml'),
        )));
        $this->assertStringContainsString('makro', $this->pesanTolak(fn () => $this->word->periksa(
            $this->docx(['${nomor}'], tambahan: ['word/vbaProject.bin' => 'makro']),
        )));
        $this->assertStringContainsString('bukan berkas Word', $this->pesanTolak(fn () => $this->word->periksa('bukan zip')));
        $this->assertStringContainsString('bukan berkas Word', $this->pesanTolak(fn () => $this->word->periksa($this->zip(['isi.txt' => 'halo']))));
        $this->assertStringContainsString('5 MB', $this->pesanTolak(fn () => $this->word->bacaUnggahan(
            $this->unggahWord(str_repeat('a', 5 * 1024 * 1024 + 1)),
        )));
    }

    public function test_zip_yang_membengkak_atau_terlalu_banyak_entri_ditolak(): void
    {
        $bom = $this->docx(['${nomor}'], tambahan: ['word/media/besar.bin' => str_repeat("\0", 3 * 1024 * 1024)]);
        $this->assertLessThan(100 * 1024, strlen($bom), 'Isi 3 MB termampat menjadi kecil.');
        $this->assertStringContainsString('terlalu besar', $this->pesanTolak(fn () => $this->word->periksa($bom)));

        $banyak = [];
        for ($i = 0; $i < 501; $i++) {
            $banyak["word/media/{$i}.txt"] = (string) $i;
        }
        $this->assertStringContainsString('terlalu banyak', $this->pesanTolak(fn () => $this->word->periksa($this->docx(['${nomor}'], tambahan: $banyak))));
    }

    public function test_aturan_penanda_menurut_sumber_data(): void
    {
        $this->assertNull(PenandaSurat::salah(['nomor', 'nama_murid', 'ttd:5cm:2cm', 'kota'], SumberDataSurat::Murid));
        $this->assertStringContainsString('${nomor}', (string) PenandaSurat::salah(['nama_murid'], SumberDataSurat::Murid));
        $this->assertStringContainsString('${nama_siswa} tidak dikenal', (string) PenandaSurat::salah(['nomor', 'nama_siswa'], SumberDataSurat::Murid));
        $this->assertStringContainsString('${nama_pegawai} tidak dapat dipakai pada surat murid', (string) PenandaSurat::salah(['nomor', 'nama_pegawai'], SumberDataSurat::Murid));
        $this->assertStringContainsString('${nis} tidak dapat dipakai pada surat tanpa data', (string) PenandaSurat::salah(['nomor', 'nis'], SumberDataSurat::Tanpa));
    }

    public function test_contoh_template_sah_untuk_sumber_datanya(): void
    {
        foreach (SumberDataSurat::cases() as $sumber) {
            $isi = app(ContohTemplateSurat::class)->buat($sumber);
            $this->word->periksa($isi);
            $penanda = $this->word->penanda($isi);

            $this->assertNull(PenandaSurat::salah($penanda, $sumber), $sumber->value);
            $this->assertEqualsCanonicalizing(array_keys(PenandaSurat::daftar($sumber)), $penanda, 'Contoh memuat semua penanda '.$sumber->value);
        }
    }
}
