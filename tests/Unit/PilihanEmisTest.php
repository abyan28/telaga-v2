<?php

namespace Tests\Unit;

use App\Enums\Kesiswaan\Agama;
use App\Enums\Kesiswaan\AlasanKeluar;
use App\Enums\Kesiswaan\CitaCita;
use App\Enums\Kesiswaan\Disabilitas;
use App\Enums\Kesiswaan\DomisiliOrangTua;
use App\Enums\Kesiswaan\Hobi;
use App\Enums\Kesiswaan\JarakKeSekolah;
use App\Enums\Kesiswaan\JenisImunisasi;
use App\Enums\Kesiswaan\KebutuhanKhusus;
use App\Enums\Kesiswaan\PekerjaanOrangTua;
use App\Enums\Kesiswaan\PendidikanOrangTua;
use App\Enums\Kesiswaan\PenghasilanOrangTua;
use App\Enums\Kesiswaan\StatusTempatTinggal;
use App\Enums\Kesiswaan\Transportasi;
use App\Enums\Kesiswaan\WaktuTempuh;
use App\Enums\Kesiswaan\YangMembiayai;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Pilihan isian murid sama dengan daftar di laporan penjelajahan EMIS (referensi/emis/laporan.md, 2026-12-06):
 * jumlah, urutan, dan nama tampilannya, serta panjang kode yang muat di kolom `murid` (docs/database.md).
 */
class PilihanEmisTest extends TestCase
{
    /**
     * @return array<string, array{class-string, list<string>, int}>
     */
    public static function daftarPilihan(): array
    {
        return [
            'agama' => [Agama::class, ['Islam', 'Kristen Protestan', 'Katolik', 'Hindu', 'Buddha', 'Kong hu cu'], 20],
            'pendidikan' => [PendidikanOrangTua::class, [
                'SD/Sederajat', 'SMP/Sederajat', 'SMA/Sederajat', 'D1', 'D2', 'D3', 'D4/S1', 'S2', 'S3', 'Tidak Bersekolah', 'Lainnya',
            ], 20],
            'pekerjaan' => [PekerjaanOrangTua::class, [
                'Tidak Bekerja', 'Pensiunan', 'PNS', 'TNI/Polisi', 'Guru/Dosen', 'Pegawai Swasta', 'Wiraswasta',
                'Pengacara/Jaksa/Hakim/Notaris', 'Seniman/Pelukis/Artis/Sejenis', 'Dokter/Bidan/Perawat', 'Pilot/Pramugara',
                'Pedagang', 'Petani/Peternak', 'Nelayan', 'Buruh (Tani/Pabrik/Bangunan)', 'Sopir/Masinis/Kondektur', 'Politikus', 'Lainnya',
            ], 30],
            'penghasilan' => [PenghasilanOrangTua::class, [
                'Di bawah Rp800.000', 'Rp800.001 - Rp1.200.000', 'Rp1.200.001 - Rp1.800.000', 'Rp1.800.001 - Rp2.500.000',
                'Rp2.500.001 - Rp3.500.000', 'Rp3.500.001 - Rp4.800.000', 'Rp4.800.001 - Rp6.500.000', 'Rp6.500.001 - Rp10.000.000',
                'Rp10.000.001 - Rp20.000.000', 'Di atas Rp20.000.000',
            ], 20],
            'yang membiayai' => [YangMembiayai::class, ['Orang Tua', 'Wali/Orang Tua Asuh', 'Tanggungan Sendiri', 'Lainnya'], 20],
            'status tempat tinggal' => [StatusTempatTinggal::class, [
                'Tinggal dengan Ayah Kandung', 'Tinggal dengan Ibu Kandung', 'Tinggal dengan Wali', 'Ikut Saudara/Kerabat', 'Asrama Madrasah',
                'Kontrak/Kost', 'Tinggal di Asrama Pesantren', 'Panti Asuhan', 'Rumah Singgah', 'Lainnya',
            ], 30],
            'transportasi' => [Transportasi::class, [
                'Jalan Kaki', 'Sepeda', 'Sepeda Motor', 'Mobil Pribadi', 'Antar Jemput Sekolah', 'Angkutan Umum', 'Perahu/Sampan',
                'Kendaraan Pribadi', 'Kereta Api', 'Ojek', 'Andong/Bendi/Sado/Dokar/Delman/Becak', 'Lainnya',
            ], 30],
            'jarak' => [JarakKeSekolah::class, ['Kurang dari 5 km', 'Antara 5 – 10 Km', 'Antara 11 – 20 Km', 'Antara 21 – 30 Km', 'Lebih dari 30 Km'], 20],
            'waktu tempuh' => [WaktuTempuh::class, ['1-10 menit', '10-19 menit', '20-29 menit', '30-39 menit', '1-2 jam', '> 2 jam'], 20],
            'kebutuhan khusus' => [KebutuhanKhusus::class, [
                'Tidak Ada', 'Lamban Belajar', 'Kesulitan Belajar spesifik', 'Gangguan komunikasi',
                'Berbakat/memiliki kemampuan dan kecerdasan luar biasa', 'Lainnya',
            ], 30],
            'disabilitas' => [Disabilitas::class, [
                'Tidak Ada', 'Tuna Netra', 'Tuna Rungu', 'Tuna Wicara', 'Tuna Daksa', 'Tuna Grahita', 'Tuna Laras', 'Lainnya',
            ], 30],
            'cita-cita' => [CitaCita::class, [
                'PNS', 'TNI/Polri', 'Guru/Dosen', 'Dokter', 'Politikus', 'Wiraswasta', 'Seniman/Artis', 'Ilmuwan', 'Agamawan', 'Lainnya',
            ], 20],
            'domisili orang tua' => [DomisiliOrangTua::class, ['Dalam negeri', 'Luar negeri'], 20],
            'imunisasi' => [JenisImunisasi::class, ['Hepatitis B', 'Polio', 'BCG', 'Campak', 'DPT', 'COVID-19'], 20],
            'hobi' => [Hobi::class, ['Olahraga', 'Kesenian', 'Membaca', 'Menulis', 'Jalan-jalan', 'Lainnya'], 20],
            'alasan keluar' => [AlasanKeluar::class, [
                'Kendala ekonomi', 'Kendala akademik', 'Sakit', 'Ikut pindah orang tua', 'Kurang perhatian orang tua',
                'Pengaruh teman atau lingkungan', 'Hilang atau tidak ada kabar', 'Lainnya',
            ], 30],
        ];
    }

    /**
     * @param  class-string  $enum
     * @param  list<string>  $label
     */
    #[DataProvider('daftarPilihan')]
    public function test_pilihan_sama_dengan_daftar_emis(string $enum, array $label, int $panjangKolom): void
    {
        $this->assertSame($label, array_values($enum::pilihan()));
        $this->assertCount(count($label), $enum::kode());

        foreach ($enum::kode() as $kode) {
            $this->assertLessThanOrEqual($panjangKolom, strlen($kode), "Kode {$kode} lebih panjang dari kolomnya.");
        }
    }

    public function test_kebutuhan_khusus_dan_disabilitas_berawal_tidak_ada(): void
    {
        $this->assertSame('tidak_ada', KebutuhanKhusus::cases()[0]->value);
        $this->assertSame('tidak_ada', Disabilitas::cases()[0]->value);
    }

    public function test_pencarian_dari_teks_mengenali_label_emis_untuk_impor(): void
    {
        $this->assertSame(PekerjaanOrangTua::Hukum, PekerjaanOrangTua::dariTeks('pengacara/jaksa/hakim/notaris'));
        $this->assertSame(Agama::Kristen, Agama::dariTeks('Kristen Protestan'));
        $this->assertNull(PekerjaanOrangTua::dariTeks('Karyawan swasta'));
    }
}
