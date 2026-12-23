<?php

namespace Tests\Feature\Sistem;

use App\Enums\Sistem\Izin;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Setiap izin dites untuk peran yang boleh dan yang ditolak, sesuai tabel
 * Izin bawaan per peran di alur 1. Harapan ditulis ulang di sini (bukan dibaca
 * dari PeranBawaan) agar kesalahan di kode tidak ikut membenarkan dirinya sendiri.
 */
class IzinPeranTest extends TestCase
{
    use RefreshDatabase;

    /** O = Operator, K = Kepala RA, B = Bendahara, G = Guru. Kosong = hanya Admin. */
    private const HARAPAN = [
        'log_aktivitas.lihat' => 'K',
        'pengaturan.ubah' => '',
        'akun_staf.kelola' => '',
        'email_gagal.kelola' => '',
        'akun_wali.lihat' => 'OK',
        'akun_wali.kelola' => 'O',
        'akademik.lihat' => 'OK',
        'akademik.kelola' => 'O',
        'murid.lihat' => 'OKB',
        'murid.lihat_kelas' => 'G',
        'murid.ubah' => 'O',
        'murid.ubah_kelas' => 'G',
        'murid.impor' => 'O',
        'murid.ekspor' => 'O',
        'ppdb.lihat' => 'OKB',
        'ppdb.periode' => 'O',
        'ppdb.terima' => 'O',
        'ppdb.daftarkan' => 'O',
        'ppdb.pengunduran_diri' => 'O',
        'ppdb.nis' => 'O',
        'ppdb.pengecualian_tunggakan' => 'OKB',
        'tagihan.lihat' => 'KB',
        'tagihan.kelola' => 'B',
        'tagihan.keringanan' => 'OKB',
        'tagihan.impor_saldo_awal' => 'B',
        'keringanan.ajukan' => 'OB',
        'keringanan.setujui' => 'K',
        'pembayaran.lihat' => 'KB',
        'pembayaran.catat' => 'B',
        'pembayaran.verifikasi' => 'B',
        'pembayaran.batal' => 'B',
        'pembayaran.pengembalian' => 'B',
        'kas.lihat' => 'KB',
        'kas.atur' => 'B',
        'kas.catat' => 'B',
        'kas.batal' => 'B',
        'tabungan.lihat' => 'KB',
        'tabungan.lihat_kelas' => 'G',
        'tabungan.setor_kelas' => 'G',
        'tabungan.posting' => 'B',
        'tabungan.transaksi' => 'B',
        'tabungan.pembagian' => 'B',
        'tabungan.batal' => 'B',
        'tabungan.impor_saldo_awal' => 'B',
        'laporan_keuangan.lihat' => 'KB',
        'absensi.lihat' => 'OK',
        'absensi.catat_kelas' => 'G',
        'absensi.koreksi' => 'O',
        'absensi.proses_izin_kelas' => 'G',
        'absensi.proses_izin' => 'O',
        'absensi.hari_libur' => 'O',
        'pengumuman.kirim' => 'OK',
        'pengumuman.kirim_kelas' => 'G',
        'pengumuman.tarik' => 'K',
        'rapor.isi_kelas' => 'G',
        'rapor.setujui' => 'K',
        'rapor.jadwal' => 'O',
        'rapor.lihat' => 'OK',
        'rapor.atur' => 'OK',
        'rapor.buku_induk' => 'OK',
        'pengukuran.catat_kelas' => 'G',
        'pengukuran.lihat' => 'OK',
        'absensi_pegawai.lihat' => 'K',
        'absensi_pegawai.koreksi' => 'O',
        'absensi_pegawai.proses_pengajuan' => 'K',
        'absensi_pegawai.atur' => '',
        // Hanya akun perangkat absensi (peran buatan Admin), tidak dipegang peran bawaan mana pun.
        'absensi_pegawai.layar_kartu' => '',
        'surat.lihat' => 'OK',
        'surat.kelola' => 'O',
        'surat.atur' => '',
        'pegawai.kelola' => 'OK',
        'situs.kelola' => 'O',
        'ekspor.data_lengkap' => 'OKBG',
    ];

    /**
     * Peran yang diuji beserta hurufnya di tabel HARAPAN.
     *
     * @return array<string, array{PeranBawaan, string}>
     */
    public static function peranStaf(): array
    {
        return [
            'Operator' => [PeranBawaan::Operator, 'O'],
            'Kepala RA' => [PeranBawaan::KepalaRa, 'K'],
            'Bendahara' => [PeranBawaan::Bendahara, 'B'],
            'Guru' => [PeranBawaan::Guru, 'G'],
        ];
    }

    public function test_tabel_harapan_mencakup_semua_izin_di_kode(): void
    {
        $this->assertEqualsCanonicalizing(array_keys(self::HARAPAN), array_column(Izin::cases(), 'value'));
    }

    public function test_setiap_izin_punya_modul_dan_label(): void
    {
        $jumlah = array_sum(array_map('count', Izin::perModul()));

        $this->assertSame(count(Izin::cases()), $jumlah);
        $this->assertCount(19, Izin::perModul());

        foreach (Izin::cases() as $izin) {
            $this->assertNotSame('', $izin->label(), $izin->value);
        }
    }

    #[DataProvider('peranStaf')]
    public function test_izin_bawaan_peran_staf(PeranBawaan $kode, string $huruf): void
    {
        $akun = Akun::factory()->berperan($kode)->create();

        foreach (self::HARAPAN as $izin => $pemegang) {
            $harapan = str_contains($pemegang, $huruf);

            $this->assertSame($harapan, $akun->punyaIzin(Izin::from($izin)), "{$kode->nama()} – {$izin}");
            $this->assertSame($harapan, $akun->can($izin), "Gate {$kode->nama()} – {$izin}");
        }
    }

    public function test_admin_memegang_semua_izin(): void
    {
        $akun = Akun::factory()->berperan(PeranBawaan::Admin)->create();

        foreach (Izin::cases() as $izin) {
            $this->assertTrue($akun->can($izin->value), $izin->value);
        }
    }

    public function test_wali_dan_akun_tanpa_peran_tidak_memegang_izin_staf(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $tanpaPeran = Akun::factory()->create();

        foreach (Izin::cases() as $izin) {
            $this->assertFalse($wali->can($izin->value), "Wali – {$izin->value}");
            $this->assertFalse($tanpaPeran->can($izin->value), "Tanpa peran – {$izin->value}");
        }
    }

    public function test_akun_dengan_dua_peran_mendapat_gabungan_izinnya(): void
    {
        $akun = Akun::factory()->berperan(PeranBawaan::Guru, PeranBawaan::Bendahara)->create();

        $this->assertTrue($akun->can('absensi.catat_kelas'));
        $this->assertTrue($akun->can('pembayaran.verifikasi'));
        $this->assertFalse($akun->can('ppdb.terima'));
    }

    public function test_pemeriksaan_izin_berulang_tidak_menambah_query(): void
    {
        $akun = Akun::factory()->berperan(PeranBawaan::Bendahara)->create()->fresh();
        $akun->punyaIzin(Izin::KasCatat);

        $this->expectsDatabaseQueryCount(0);

        foreach (Izin::cases() as $izin) {
            $akun->punyaIzin($izin);
        }
    }
}
