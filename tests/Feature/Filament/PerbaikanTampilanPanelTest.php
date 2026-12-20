<?php

namespace Tests\Feature\Filament;

use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Absensi\KehadiranPegawai;
use App\Filament\Resources\Keuangan\AkunKas\Pages\ManageAkunKas;
use App\Filament\Support\Notifikasi;
use App\Models\Keuangan\AkunKas;
use App\Models\Sistem\Akun;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

/**
 * Perbaikan tampilan panel staf Task 14.2: aturan durasi notifikasi, tombol tambah tidak dobel, dan tooltip aksi baris.
 */
class PerbaikanTampilanPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifikasi_gagal_dan_peringatan_hilang_sendiri_dalam_sepuluh_detik(): void
    {
        $gagal = Notifikasi::gagal('Gagal', 'Isi')->toArray();
        $peringatan = Notifikasi::peringatan('Awas')->toArray();

        $this->assertSame(10_000, $gagal['duration']);
        $this->assertSame('danger', $gagal['status']);
        $this->assertSame(10_000, $peringatan['duration']);
        $this->assertSame('warning', $peringatan['status']);
        // Sukses memakai durasi bawaan Filament.
        $this->assertSame(6_000, Notification::make()->success()->title('Berhasil')->toArray()['duration']);
    }

    public function test_notifikasi_rinci_tetap_terbuka_sampai_ditutup(): void
    {
        $rinci = Notifikasi::rinci(Notification::make()->warning()->title('Dilewati'))->toArray();

        $this->assertSame('persistent', $rinci['duration']);
    }

    public function test_notifikasi_gagal_peringatan_dan_persistent_selalu_lewat_pembantu(): void
    {
        $pelanggaran = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('app'), RecursiveDirectoryIterator::SKIP_DOTS));

        foreach ($iterator as $berkas) {
            if ($berkas->getExtension() !== 'php' || $berkas->getFilename() === 'Notifikasi.php') {
                continue;
            }

            $isi = (string) file_get_contents($berkas->getPathname());

            if (! str_contains($isi, 'Notification::make()')) {
                continue;
            }

            preg_match_all('/Notification::make\(\)[^;]*;/s', $isi, $kecocokan);

            foreach ($kecocokan[0] as $pernyataan) {
                if (preg_match('/->(danger|warning|persistent)\(\)/', $pernyataan) === 1 && ! str_contains($pernyataan, 'Notifikasi::')) {
                    $pelanggaran[] = $berkas->getPathname();
                }
            }
        }

        $this->assertSame([], array_values(array_unique($pelanggaran)), 'Pakai App\Filament\Support\Notifikasi untuk notifikasi gagal, peringatan, atau persistent.');
    }

    public function test_tombol_catat_ketidakhadiran_tidak_dobel_setelah_tanggal_diganti(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());
        // Tombol halaman tampil di bilah alat kartu tabel (`telaga-dt-tambah`); bilah itu harus tergambar sekali.
        $hitung = fn (string $html): int => substr_count($html, 'class="telaga-dt-tambah"');

        $tes = Livewire::test(KehadiranPegawai::class);
        $this->assertSame(1, $hitung($tes->html()));

        $tes->set('data.tanggal', '2026-12-10');
        $this->assertSame(1, $hitung($tes->html()));

        $tes->set('data.tanggal', '2026-12-11');
        $this->assertSame(1, $hitung($tes->html()));
    }

    public function test_tooltip_aksi_baris_menyebut_aksi_yang_akan_dijalankan_sesuai_keadaan_baris(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create());
        AkunKas::query()->create(['nama' => 'Kas Lama', 'jenis' => 'tunai', 'aktif' => false, 'tanggal_saldo_awal' => '2027-01-01', 'saldo_awal' => 0]);

        $html = Livewire::test(ManageAkunKas::class)->html();

        // Akun yang sudah nonaktif ditawari "Aktifkan Kembali", bukan "Nonaktifkan" (catatan 174).
        $this->assertStringContainsString('Aktifkan Kembali', $html);
        $this->assertDoesNotMatchRegularExpression('/content:\s*(&quot;|")Nonaktifkan(&quot;|")/', $html);
    }
}
