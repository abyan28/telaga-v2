<?php

namespace Tests\Feature\Rapor;

use App\Support\Pengaturan;
use App\Support\Rapor\ContohRapor;
use App\Support\Rapor\KotakFoto;
use App\Support\Rapor\RaporPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Contoh PDF rapor (spec 7.1): ukuran foto di kotak, isi tampilan sesuai template, dan perintah pembuat contoh.
 */
class ContohRaporTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Foto lebar dibatasi lebar kotak, foto tegak dibatasi tinggi kotak, perbandingan sisi tetap.
     */
    public function test_ukuran_foto_muat_di_kotak_tanpa_terpotong(): void
    {
        [$lebar, $tinggi] = KotakFoto::ukuran(1280, 960, 56, 38);
        $this->assertEqualsWithDelta(50.67, $lebar, 0.01);
        $this->assertSame(38.0, $tinggi);
        $this->assertEqualsWithDelta(1280 / 960, $lebar / $tinggi, 0.01);

        [$lebar, $tinggi] = KotakFoto::ukuran(960, 1280, 56, 38);
        $this->assertSame(38.0, $tinggi);
        $this->assertEqualsWithDelta(28.5, $lebar, 0.01);

        [$lebar, $tinggi] = KotakFoto::ukuran(2000, 500, 56, 38);
        $this->assertSame(56.0, $lebar);
        $this->assertSame(14.0, $tinggi);
    }

    /**
     * Ukuran tak sah tidak menyebabkan pembagian dengan nol.
     */
    public function test_ukuran_foto_nol_dikembalikan_nol(): void
    {
        $this->assertSame([0.0, 0.0], KotakFoto::ukuran(0, 100, 56, 38));
        $this->assertSame([0.0, 0.0], KotakFoto::ukuran(100, 0, 56, 38));
    }

    /**
     * Tampilan memuat semua bagian template rapor 2026/2027 beserta lampiran 8 dimensi.
     */
    public function test_tampilan_memuat_semua_bagian_template(): void
    {
        $isi = ContohRapor::isi(app(Pengaturan::class));
        $html = view('cetak.rapor', ['isi' => $isi])->render();

        foreach ([
            'LAPORAN CAPAIAN PEMBELAJARAN ANAK', 'TAHUN PELAJARAN 2026/2027', 'Aisyah Contoh Pratama', 'FONDASI',
            'A. NILAI AGAMA DAN BUDI PEKERTI', 'B. JATI DIRI', 'C. DASAR-DASAR LITERASI',
            'TINGKAT KETERCAPAIAN', 'Berkembang Sangat Baik', 'Berkembang Sesuai Harapan', 'Mulai Berkembang',
            'DESKRIPSI KEGIATAN KOKURIKULER', 'DESKRIPSI PENILAIAN PANCA CINTA', 'Capaian Sangat Baik.',
            'REFLEKSI GURU', 'REFLEKSI ORANG TUA', 'PRESENSI DAN DDTK', 'Tanpa Keterangan', '105 Cm/Normal',
            'Orang Tua/Wali Murid', 'Wali kelas', 'Mengetahui', '19 Desember 2026',
            'Dokumentasi Kegiatan 8 Dimensi Profil Lulusan',
        ] as $teks) {
            $this->assertStringContainsString($teks, $html, "Teks \"{$teks}\" tidak ada di rapor.");
        }

        foreach (['Keimanan dan Ketaqwaan', 'Kewargaan', 'Penalaran Kritis', 'Kreativitas', 'Kolaborasi', 'Kemandirian', 'Kesehatan', 'Komunikasi'] as $dimensi) {
            $this->assertStringContainsString($dimensi, $html);
        }

        // 6 + 7 + 7 butir capaian di bagian A, B, dan C, masing-masing dengan satu tingkat.
        $this->assertSame(20, substr_count($html, 'class="tingkat">'));
        // Dimensi tanpa foto tetap mencetak kotak foto kosong: 8 kotak, 7 foto.
        $this->assertSame(8, substr_count($html, 'class="kotak-foto"'));
        $this->assertSame(7, substr_count($html, 'data:image/jpeg'));
    }

    /**
     * PDF dihasilkan, berhalaman banyak, dan setiap bagian template dimulai di halaman baru.
     */
    public function test_pdf_dihasilkan_dengan_sembilan_halaman(): void
    {
        $pdf = RaporPdf::buat(ContohRapor::isi(app(Pengaturan::class)))->output();

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(9, preg_match_all('~/Type\s*/Page[^s]~', $pdf));
    }

    /**
     * Perintah menulis contoh PDF ke lokasi yang diminta.
     */
    public function test_perintah_menulis_berkas_pdf(): void
    {
        $tujuan = sys_get_temp_dir().DIRECTORY_SEPARATOR.'telaga-contoh-rapor-'.uniqid().DIRECTORY_SEPARATOR.'rapor.pdf';

        try {
            $this->artisan('telaga:contoh-rapor', ['--ke' => $tujuan])->assertSuccessful();

            $this->assertFileExists($tujuan);
            $this->assertStringStartsWith('%PDF', (string) file_get_contents($tujuan));
        } finally {
            File::deleteDirectory(dirname($tujuan));
        }
    }
}
