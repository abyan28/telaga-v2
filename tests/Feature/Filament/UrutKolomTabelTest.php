<?php

namespace Tests\Feature\Filament;

use App\Actions\Wali\TautkanWali;
use App\Enums\Kesiswaan\HasilKenaikan;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Absensi\KehadiranPegawai;
use App\Filament\Pages\Kesiswaan\KelengkapanData;
use App\Filament\Pages\Kesiswaan\KenaikanKelas;
use App\Filament\Pages\Keuangan\MutasiAkun;
use App\Filament\Pages\Keuangan\PembagianAkhirTahun;
use App\Filament\Pages\Keuangan\RekapTunggakan;
use App\Filament\Pages\Rapor\PengukuranKelas;
use App\Filament\Pages\Rapor\PersetujuanRapor;
use App\Filament\Resources\Absensi\HariLibur\Pages\ManageHariLibur;
use App\Filament\Resources\Absensi\JenisKetidakhadiran\Pages\ManageJenisKetidakhadiran;
use App\Filament\Resources\Absensi\PengajuanIzin\Pages\ManagePengajuanIzin;
use App\Filament\Resources\Absensi\PengajuanKetidakhadiran\Pages\ManagePengajuanKetidakhadiran;
use App\Filament\Resources\Absensi\PerangkatAbsen\Pages\ManagePerangkatAbsen;
use App\Filament\Resources\Absensi\TitikAbsen\Pages\ManageTitikAbsen;
use App\Filament\Resources\Kesiswaan\AkunWali\Pages\ManageAkunWali;
use App\Filament\Resources\Kesiswaan\Kelas\Pages\ManageKelas;
use App\Filament\Resources\Kesiswaan\Murid\Pages\DaftarMurid;
use App\Filament\Resources\Kesiswaan\Murid\Pages\LihatMurid;
use App\Filament\Resources\Kesiswaan\Murid\RelationManagers\KeringananRelationManager;
use App\Filament\Resources\Kesiswaan\Murid\RelationManagers\PenempatanRelationManager;
use App\Filament\Resources\Kesiswaan\PenugasanGuru\Pages\ManagePenugasanGuru;
use App\Filament\Resources\Kesiswaan\TahunAjaran\Pages\ManageTahunAjaran;
use App\Filament\Resources\Keuangan\AkunKas\Pages\ManageAkunKas;
use App\Filament\Resources\Keuangan\JenisTagihan\Pages\ManageJenisTagihan;
use App\Filament\Resources\Keuangan\KategoriKas\Pages\ManageKategoriKas;
use App\Filament\Resources\Keuangan\KeringananMurid\Pages\ManageKeringananMurid;
use App\Filament\Resources\Keuangan\Pembayaran\Pages\ManagePembayaran;
use App\Filament\Resources\Keuangan\Penagihan\Pages\ManagePenagihan;
use App\Filament\Resources\Keuangan\Pengembalian\Pages\ManagePengembalian;
use App\Filament\Resources\Keuangan\SaldoTabungan\Pages\ManageSaldoTabungan;
use App\Filament\Resources\Keuangan\SetoranTabungan\Pages\ManageSetoranTabungan;
use App\Filament\Resources\Keuangan\Tagihan\Pages\ManageTagihan;
use App\Filament\Resources\Keuangan\TransaksiKas\Pages\ManageTransaksiKas;
use App\Filament\Resources\Pengumuman\Pengumuman\Pages\ManagePengumuman;
use App\Filament\Resources\Ppdb\CalonMurid\Pages\ManageCalonMurid;
use App\Filament\Resources\Ppdb\JenisDokumen\Pages\ManageJenisDokumen;
use App\Filament\Resources\Ppdb\Pendaftaran\Pages\ManagePendaftaran;
use App\Filament\Resources\Ppdb\PeriodePpdb\Pages\ManagePeriodePpdb;
use App\Filament\Resources\Rapor\ButirCapaian\Pages\ManageButirCapaian;
use App\Filament\Resources\Rapor\DaftarRapor\Pages\ManageDaftarRapor;
use App\Filament\Resources\Sistem\AkunStaf\Pages\ManageAkunStaf;
use App\Filament\Resources\Sistem\EmailGagal\Pages\ListEmailGagal;
use App\Filament\Resources\Sistem\LogAktivitas\Pages\ListLogAktivitas;
use App\Filament\Resources\Sistem\Pegawai\Pages\DaftarPegawai;
use App\Filament\Resources\Sistem\Peran\Pages\ManagePeran;
use App\Filament\Resources\Surat\JenisSurat\Pages\DaftarJenisSurat;
use App\Filament\Resources\Surat\Surat\Pages\DaftarSurat;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\RencanaKenaikan;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\Penagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Peran;
use Carbon\Carbon;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Semua kolom tabel panel staf dapat diurutkan naik dan turun (temuan setelah gerbang 2.8, docs/ui-ux.md bagian 2):
 * status menurut urutan alur, kolom daftar menurut nama pertama atau jumlah, dan kolom turunan lewat kueri urut sendiri.
 */
class UrutKolomTabelTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    private Akun $admin;

    private TahunAjaran $tahun;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-05-10 10:00:00');

        $this->admin = Akun::factory()->berperan(PeranBawaan::Admin)->create(['nama' => 'Admin Uji']);
        $this->actingAs($this->admin);
        $this->tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
    }

    /**
     * Setiap tabel beserta kolom yang sengaja tanpa urut (keputusan pemilik projek 2026-12-03).
     *
     * @return array<string, array{class-string, list<string>}>
     */
    public static function tabel(): array
    {
        return [
            'Murid' => [DaftarMurid::class, []],
            'Kelengkapan Data' => [KelengkapanData::class, []],
            'Kelas' => [ManageKelas::class, []],
            'Tahun Ajaran' => [ManageTahunAjaran::class, []],
            'Penugasan Guru' => [ManagePenugasanGuru::class, []],
            'Kenaikan Kelas' => [KenaikanKelas::class, []],
            'Akun Wali' => [ManageAkunWali::class, []],
            'Manajemen Akun' => [ManageAkunStaf::class, []],
            'Manajemen Peran' => [ManagePeran::class, []],
            'Pegawai' => [DaftarPegawai::class, []],
            'Log Aktivitas' => [ListLogAktivitas::class, ['keterangan']],
            'Email Gagal' => [ListEmailGagal::class, ['penerima', 'jenis', 'alasan']],
            'Daftar Tagihan' => [ManageTagihan::class, []],
            'Penagihan' => [ManagePenagihan::class, []],
            'Jenis Tagihan' => [ManageJenisTagihan::class, []],
            'Keringanan' => [ManageKeringananMurid::class, []],
            'Daftar Pembayaran' => [ManagePembayaran::class, []],
            'Pengembalian' => [ManagePengembalian::class, []],
            'Catatan Kas' => [ManageTransaksiKas::class, []],
            // Urutan Mutasi Akun tetap (tanggal, waktu dicatat, id) agar saldo berjalan selalu benar (Task 14.11).
            'Mutasi Akun' => [MutasiAkun::class, ['tanggal', 'keterangan', 'masuk', 'keluar', 'saldo']],
            'Akun Kas' => [ManageAkunKas::class, []],
            'Kategori Kas' => [ManageKategoriKas::class, []],
            'Saldo Tabungan' => [ManageSaldoTabungan::class, []],
            'Setoran Tabungan' => [ManageSetoranTabungan::class, []],
            'Pembagian Akhir Tahun' => [PembagianAkhirTahun::class, []],
            'Rekap Tunggakan' => [RekapTunggakan::class, []],
            'Periode PPDB' => [ManagePeriodePpdb::class, []],
            'Jenis Dokumen' => [ManageJenisDokumen::class, []],
            'Pendaftaran PPDB' => [ManagePendaftaran::class, []],
            'Calon Murid' => [ManageCalonMurid::class, []],
            'Hari Libur' => [ManageHariLibur::class, []],
            'Pengajuan Izin' => [ManagePengajuanIzin::class, []],
            'Pengumuman' => [ManagePengumuman::class, []],
            'Template Rapor' => [ManageButirCapaian::class, []],
            'Daftar Isian Rapor' => [ManageDaftarRapor::class, []],
            'Pengukuran Tumbuh Kembang' => [PengukuranKelas::class, []],
            'Persetujuan Rapor' => [PersetujuanRapor::class, []],
            'Titik Lokasi' => [ManageTitikAbsen::class, []],
            'Perangkat Absensi' => [ManagePerangkatAbsen::class, ['layar']],
            'Jenis Ketidakhadiran' => [ManageJenisKetidakhadiran::class, []],
            'Kehadiran Pegawai' => [KehadiranPegawai::class, []],
            'Pengajuan Ketidakhadiran' => [ManagePengajuanKetidakhadiran::class, []],
            'Surat Keluar' => [DaftarSurat::class, []],
            'Jenis Surat' => [DaftarJenisSurat::class, []],
        ];
    }

    /**
     * @param  class-string  $halaman
     * @param  list<string>  $tanpaUrut
     */
    #[DataProvider('tabel')]
    public function test_setiap_kolom_dapat_diurutkan_kecuali_yang_disepakati(string $halaman, array $tanpaUrut): void
    {
        $this->assertKolomDapatDiurutkan(Livewire::test($halaman)->instance(), $tanpaUrut);
    }

    /** Kolom yang urutannya memakai SQL sendiri dijalankan, bukan hanya dicek bendera sortable-nya. */
    public function test_urutan_kehadiran_pegawai_dan_surat_dapat_dijalankan(): void
    {
        $tabel = [
            KehadiranPegawai::class => ['status_hari', 'jam_masuk', 'jam_pulang', 'tanda', 'keterangan_hari'],
            DaftarSurat::class => ['jenis.nama', 'perihal', 'status'],
        ];

        foreach ($tabel as $halaman => $daftar) {
            foreach ($daftar as $kolom) {
                Livewire::test($halaman)->sortTable($kolom)->assertOk()->sortTable($kolom, 'desc')->assertOk();
            }
        }
    }

    public function test_setiap_kolom_riwayat_kelas_murid_dapat_diurutkan(): void
    {
        $murid = $this->buatMurid();

        $this->assertKolomDapatDiurutkan(
            Livewire::test(PenempatanRelationManager::class, ['ownerRecord' => $murid, 'pageClass' => LihatMurid::class])->instance(),
            [],
        );
    }

    public function test_setiap_kolom_tab_keringanan_murid_dapat_diurutkan_dan_dijalankan(): void
    {
        $murid = $this->buatMurid();
        $uji = Livewire::test(KeringananRelationManager::class, ['ownerRecord' => $murid, 'pageClass' => LihatMurid::class]);
        $this->assertKolomDapatDiurutkan($uji->instance(), []);

        foreach (['sasaran', 'persen', 'kategori', 'status', 'diajukanOleh.nama'] as $kolom) {
            $uji->sortTable($kolom)->assertOk()->sortTable($kolom, 'desc')->assertOk();
            Livewire::test(ManageKeringananMurid::class)->set('activeTab', 'semua')->sortTable($kolom)->assertOk();
        }
    }

    public function test_status_murid_diurutkan_menurut_alur(): void
    {
        $lulus = $this->buatMurid(['nama_lengkap' => 'Ani', 'status' => StatusMurid::Lulus]);
        $aktif = $this->buatMurid(['nama_lengkap' => 'Budi', 'status' => StatusMurid::Aktif]);
        $calon = $this->buatMurid(['nama_lengkap' => 'Cici', 'status' => StatusMurid::Calon]);

        Livewire::test(DaftarMurid::class)
            ->set('activeTab', 'semua')
            ->sortTable('status')
            ->assertCanSeeTableRecords([$calon, $aktif, $lulus], inOrder: true)
            ->sortTable('status', 'desc')
            ->assertCanSeeTableRecords([$lulus, $aktif, $calon], inOrder: true);
    }

    public function test_murid_diurutkan_menurut_kelas_hari_ini_dan_usia(): void
    {
        $a1 = $this->buatKelas($this->tahun, 'A1', 'A');
        $b1 = $this->buatKelas($this->tahun, 'B1', 'B');
        $diB = $this->buatMurid(['nama_lengkap' => 'Ani', 'tanggal_lahir' => '2021-03-01']);
        $diA = $this->buatMurid(['nama_lengkap' => 'Budi', 'tanggal_lahir' => '2022-03-01']);
        $tanpaKelas = $this->buatMurid(['nama_lengkap' => 'Cici', 'tanggal_lahir' => '2020-03-01']);
        $this->tempatkan($diB, $b1, '2026-07-12');
        $this->tempatkan($diA, $a1, '2026-07-12');

        Livewire::test(DaftarMurid::class)
            ->sortTable('kelas')
            ->assertCanSeeTableRecords([$diA, $diB, $tanpaKelas], inOrder: true)
            ->sortTable('kelas', 'desc')
            ->assertCanSeeTableRecords([$diB, $diA, $tanpaKelas], inOrder: true)
            ->sortTable('usia')
            ->assertCanSeeTableRecords([$diA, $diB, $tanpaKelas], inOrder: true);
    }

    public function test_kelas_diurutkan_menurut_tingkat_dan_wali_kelas(): void
    {
        $b1 = $this->buatKelas($this->tahun, 'B1', 'B');
        $a1 = $this->buatKelas($this->tahun, 'A1', 'A');
        $a2 = $this->buatKelas($this->tahun, 'A2', 'A');
        $this->buatPenugasan($b1, $this->buatGuru('Ahmad'), JenisPenugasan::WaliKelas, '2026-07-12');
        $this->buatPenugasan($a1, $this->buatGuru('Zahra'), JenisPenugasan::WaliKelas, '2026-07-12');
        // Penugasan yang sudah selesai tidak dihitung sebagai wali kelas hari ini.
        $this->buatPenugasan($a2, $this->buatGuru('Bela'), JenisPenugasan::WaliKelas, '2026-07-12', '2026-12-31');

        Livewire::test(ManageKelas::class)
            ->sortTable('tingkat.nama', 'desc')
            ->assertCanSeeTableRecords([$b1, $a1], inOrder: true)
            ->sortTable('wali')
            ->assertCanSeeTableRecords([$b1, $a1, $a2], inOrder: true)
            ->sortTable('wali', 'desc')
            ->assertCanSeeTableRecords([$a1, $b1, $a2], inOrder: true);
    }

    public function test_tahun_ajaran_diurutkan_menurut_status_alur_dan_semester(): void
    {
        $disiapkan = $this->buatTahun(2027);
        $selesai = $this->buatTahun(2025, StatusTahunAjaran::Selesai);

        Livewire::test(ManageTahunAjaran::class)
            ->sortTable('status')
            ->assertCanSeeTableRecords([$disiapkan, $this->tahun, $selesai], inOrder: true)
            ->sortTable('ganjil')
            ->assertCanSeeTableRecords([$selesai, $this->tahun, $disiapkan], inOrder: true)
            ->sortTable('genap', 'desc')
            ->assertCanSeeTableRecords([$disiapkan, $this->tahun, $selesai], inOrder: true);
    }

    public function test_penugasan_diurutkan_menurut_keadaan_alur(): void
    {
        $kelas = $this->buatKelas($this->tahun);
        $guru = $this->buatGuru();
        $selesai = $this->buatPenugasan($kelas, $guru, JenisPenugasan::GuruPendamping, '2026-07-12', '2026-12-31');
        $berlaku = $this->buatPenugasan($kelas, $guru, JenisPenugasan::WaliKelas, '2026-07-12');
        $belum = $this->buatPenugasan($kelas, $guru, JenisPenugasan::GuruPendamping, '2027-06-01');

        Livewire::test(ManagePenugasanGuru::class)
            ->sortTable('keadaan')
            ->assertCanSeeTableRecords([$belum, $berlaku, $selesai], inOrder: true)
            ->sortTable('jenis')
            ->assertCanSeeTableRecords([$berlaku, $selesai], inOrder: true);
    }

    public function test_kenaikan_kelas_diurutkan_menurut_jumlah_hitungan(): void
    {
        $tujuan = $this->buatTahun(2027);
        $b1Baru = $this->buatKelas($tujuan, 'B1', 'B');
        $a1 = $this->buatKelas($this->tahun, 'A1', 'A');
        $a2 = $this->buatKelas($this->tahun, 'A2', 'A');

        foreach (['Ani', 'Bela'] as $nama) {
            $this->tempatkan($this->buatMurid(['nama_lengkap' => $nama]), $a1, '2026-07-12');
        }

        $cici = $this->buatMurid(['nama_lengkap' => 'Cici']);
        $this->tempatkan($cici, $a2, '2026-07-12');
        RencanaKenaikan::query()->create(['murid_id' => $cici->id, 'tahun_ajaran_id' => $tujuan->id, 'hasil' => HasilKenaikan::Naik, 'kelas_tujuan_id' => $b1Baru->id]);

        Livewire::test(KenaikanKelas::class)
            ->sortTable('jumlah_murid')
            ->assertCanSeeTableRecords([$a2, $a1], inOrder: true)
            ->sortTable('naik', 'desc')
            ->assertCanSeeTableRecords([$a2, $a1], inOrder: true)
            ->sortTable('belum', 'desc')
            ->assertCanSeeTableRecords([$a1, $a2], inOrder: true);
    }

    public function test_akun_wali_diurutkan_menurut_nama_anak_pertama_dan_status_alur(): void
    {
        $zaki = $this->buatMurid(['nama_lengkap' => 'Zaki']);
        $ani = $this->buatMurid(['nama_lengkap' => 'Ani']);
        $bima = $this->buatMurid(['nama_lengkap' => 'Bima']);
        $budi = $this->buatMurid(['nama_lengkap' => 'Budi']);
        $waliZaki = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Wali A', 'status' => Akun::STATUS_NONAKTIF]);
        $waliAniBima = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Wali B', 'status' => Akun::STATUS_BELUM_AKTIF]);
        $waliBima = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Wali C', 'status' => Akun::STATUS_AKTIF]);
        app(TautkanWali::class)->handle($this->admin, $waliZaki, $zaki, kirimAktivasiUlang: false);
        app(TautkanWali::class)->handle($this->admin, $waliAniBima, $bima, kirimAktivasiUlang: false);
        app(TautkanWali::class)->handle($this->admin, $waliAniBima, $ani, kirimAktivasiUlang: false);
        // Satu murid satu akun wali (Task 14.13): Wali C memakai anak lain yang namanya sesudah Ani.
        app(TautkanWali::class)->handle($this->admin, $waliBima, $budi, kirimAktivasiUlang: false);

        Livewire::test(ManageAkunWali::class)
            ->sortTable('anak.nama_lengkap')
            ->assertCanSeeTableRecords([$waliAniBima, $waliBima, $waliZaki], inOrder: true)
            ->sortTable('status')
            ->assertCanSeeTableRecords([$waliBima, $waliAniBima, $waliZaki], inOrder: true);
    }

    public function test_akun_staf_diurutkan_menurut_peran_pertama_dan_status_alur(): void
    {
        $bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create(['status' => Akun::STATUS_NONAKTIF]);
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create(['status' => Akun::STATUS_BELUM_AKTIF]);

        $daftar = Livewire::test(ManageAkunStaf::class);
        $daftar->sortTable('peran.nama')
            ->assertCanSeeTableRecords([$this->admin, $bendahara, $guru], inOrder: true)
            ->sortTable('status')
            ->assertCanSeeTableRecords([$this->admin, $guru, $bendahara], inOrder: true);
    }

    public function test_peran_diurutkan_menurut_jumlah_izin_dengan_peran_terkunci_di_akhir(): void
    {
        $bukanWali = Peran::query()->where(fn ($q) => $q->whereNull('kode')->orWhere('kode', '!=', PeranBawaan::Wali->value));
        $terkunci = (clone $bukanWali)->where('dikunci', true)->get();
        $dapatDiubah = (clone $bukanWali)->where('dikunci', false)->withCount('barisIzin')->get()->sortBy([['baris_izin_count', 'asc'], ['nama', 'asc']])->values();

        Livewire::test(ManagePeran::class)
            ->sortTable('izin')
            ->assertCanSeeTableRecords($dapatDiubah->concat($terkunci), inOrder: true)
            ->sortTable('izin', 'desc')
            ->assertCanSeeTableRecords($terkunci->concat($dapatDiubah->reverse()), inOrder: true);
    }

    public function test_log_diurutkan_menurut_label_aksi_dan_nama_pelaku(): void
    {
        $zaki = Akun::factory()->berperan(PeranBawaan::Operator)->create(['nama' => 'Zaki']);
        $kode = [AksiLog::LoginGagal->value, AksiLog::TahunAjaranAktifkan->value, AksiLog::MuridTempatkan->value];
        $log = collect($kode)->map(fn (string $aksi): LogAktivitas => LogAktivitas::query()->create(['akun_id' => $zaki->id, 'aksi' => $aksi, 'keterangan' => 'uji']));
        $sistem = LogAktivitas::query()->create(['akun_id' => null, 'aksi' => AksiLog::LoginGagal->value, 'keterangan' => 'uji']);
        $olehAdmin = LogAktivitas::query()->create(['akun_id' => $this->admin->id, 'aksi' => AksiLog::LoginGagal->value, 'keterangan' => 'uji']);

        $menurutLabel = $log->sortBy(fn (LogAktivitas $satu): string => AksiLog::labelDari($satu->aksi))->values();

        Livewire::test(ListLogAktivitas::class)
            ->sortTable('aksi')
            ->assertCanSeeTableRecords($menurutLabel, inOrder: true)
            ->sortTable('pelaku')
            ->assertCanSeeTableRecords([$olehAdmin, $log[0], $sistem], inOrder: true);
    }

    public function test_tagihan_diurutkan_menurut_status_alur_dan_penagihan_menurut_sasaran(): void
    {
        $murid = $this->buatMurid();
        $jenis = JenisTagihan::berkode(KodeJenisTagihan::BiayaKegiatan);
        $buat = fn (string $nama, StatusTagihan $status, int $terbayar = 0): Tagihan => Tagihan::query()->create([
            'murid_id' => $murid->id, 'jenis_tagihan_id' => $jenis->id, 'nama' => $nama, 'nominal' => 100,
            'terbayar' => $terbayar, 'jatuh_tempo' => '2027-05-31', 'status' => $status,
        ]);
        $batal = $buat('A', StatusTagihan::Dibatalkan);
        $lunas = $buat('B', StatusTagihan::Lunas, 100);
        $belum = $buat('C', StatusTagihan::BelumDibayar);

        Livewire::test(ManageTagihan::class)
            ->sortTable('status')
            ->assertCanSeeTableRecords([$belum, $lunas, $batal], inOrder: true);

        $kelas = Penagihan::query()->create(['jenis_tagihan_id' => $jenis->id, 'nama' => 'X', 'nominal' => 1, 'jatuh_tempo' => '2027-05-31', 'sasaran' => ['label' => 'Kelas A1']]);
        $murid2 = Penagihan::query()->create(['jenis_tagihan_id' => $jenis->id, 'nama' => 'Y', 'nominal' => 1, 'jatuh_tempo' => '2027-05-31', 'sasaran' => ['label' => '2 murid dipilih']]);

        Livewire::test(ManagePenagihan::class)
            ->sortTable('sasaran')
            ->assertCanSeeTableRecords([$murid2, $kelas], inOrder: true);
    }

    /**
     * Setiap kolom harus dapat diurutkan, kecuali yang disebut di `$tanpaUrut`, dan yang disebut itu memang tanpa urut.
     *
     * @param  list<string>  $tanpaUrut
     */
    private function assertKolomDapatDiurutkan(Component $komponen, array $tanpaUrut): void
    {
        $this->assertInstanceOf(HasTable::class, $komponen);

        foreach ($komponen->getTable()->getColumns() as $nama => $satu) {
            $this->assertSame(! in_array($nama, $tanpaUrut, true), $satu->isSortable(), "Kolom {$nama}");
        }
    }
}
