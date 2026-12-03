<?php

namespace Tests\Feature\Beranda;

use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Support\Beranda\Sambutan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Kartu sambutan beranda (Task 1.11): salam dan ikon menurut jam, beserta hari, tanggal, dan jam.
 */
class SambutanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{int, string}>
     */
    public static function batasJam(): array
    {
        return [
            '00.00 malam' => [0, 'malam'],
            '03.59 masih malam' => [3, 'malam'],
            '04.00 pagi' => [4, 'pagi'],
            '10.59 masih pagi' => [10, 'pagi'],
            '11.00 siang' => [11, 'siang'],
            '14.59 masih siang' => [14, 'siang'],
            '15.00 sore' => [15, 'sore'],
            '17.59 masih sore' => [17, 'sore'],
            '18.00 malam' => [18, 'malam'],
            '23.00 malam' => [23, 'malam'],
        ];
    }

    #[DataProvider('batasJam')]
    public function test_kunci_waktu_mengikuti_jam(int $jam, string $diharapkan): void
    {
        $this->assertSame($diharapkan, Sambutan::kunciUntukJam($jam));
    }

    public function test_setiap_waktu_punya_salam_dan_ikon_sendiri(): void
    {
        $ikon = array_column(Sambutan::WAKTU, 'ikon');
        $salam = array_column(Sambutan::WAKTU, 'salam');

        $this->assertCount(4, array_unique($ikon));
        $this->assertCount(4, array_unique($salam));
    }

    public function test_beranda_menampilkan_salam_nama_depan_hari_dan_tanggal(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 8, 15, 0, 'Asia/Jakarta'));

        $akun = Akun::factory()->berperan(PeranBawaan::Admin)->create(['nama' => 'Siti Aminah']);

        $this->actingAs($akun)
            ->get('/staf')
            ->assertOk()
            ->assertSee('telaga-sambutan', false)
            ->assertSee('Selamat Pagi')
            ->assertSee('Siti')
            ->assertDontSee('Aminah,', false)
            ->assertSee('Kamis, 3 Desember 2026')
            ->assertSee('08:15:00');

        Carbon::setTestNow();
    }

    public function test_matahari_dan_bulan_tidak_terpotong_dan_tidak_menimpa_masjid(): void
    {
        // Ilustrasi ditambatkan ke kanan bawah, sehingga pada kartu satu baris pesan bagian atas gambar (y < 50) terpotong.
        // Cahaya matahari dan bulan berjari-jari 40. Masjid menempati x 248–334 mulai y 142.
        $css = (string) file_get_contents(resource_path('css/filament/staf/theme.css'));

        foreach (['' => 'pagi', "[data-waktu='siang']" => 'siang', "[data-waktu='sore']" => 'sore', "[data-waktu='malam']" => 'malam'] as $pemilih => $waktu) {
            preg_match('/\n\.telaga-sambutan'.preg_quote($pemilih, '/').' \{[^}]*--ill-benda-x: (\d+)px;\s*--ill-benda-y: (\d+)px;/', $css, $posisi);
            $this->assertCount(3, $posisi, "Posisi benda langit {$waktu} tidak ditemukan.");
            [, $x, $y] = array_map('intval', $posisi);

            $this->assertGreaterThanOrEqual(50, $y - 40, "Benda langit {$waktu} terpotong di tepi atas kartu.");
            $this->assertTrue($x + 40 < 248 || $y + 40 < 142, "Benda langit {$waktu} menimpa masjid.");
        }
    }

    public function test_kartu_sambutan_memuat_ilustrasi_dan_kepala_kartu_berikon(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create())
            ->get('/staf')
            ->assertOk()
            ->assertSee('telaga-ilustrasi', false)
            ->assertSee('ill-masjid', false)
            ->assertSeeInOrder(['fi-section-header', '<svg', 'fi-section-header-text-ctn'], false);
    }

    public function test_salam_malam_tampil_pada_jam_malam(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 20, 0, 0, 'Asia/Jakarta'));

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create())
            ->get('/staf')
            ->assertSee('data-waktu="malam"', false)
            ->assertSee('Selamat Malam');

        Carbon::setTestNow();
    }
}
