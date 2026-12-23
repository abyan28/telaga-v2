<?php

namespace Database\Seeders;

use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Data fiktif dalam jumlah besar, setara beberapa tahun pemakaian, hanya untuk mengukur performa (Task 10.2).
 * Baris ditulis langsung ke tabel agar cepat, sehingga saldo dan log tidak konsisten seperti hasil action.
 * Jalankan di database terpisah setelah `migrate:fresh --seed`, tidak di database pengembangan sehari-hari:
 * `DB_DATABASE=telaga_ukur php artisan db:seed --class=UkurPerformaContohSeeder`.
 */
class UkurPerformaContohSeeder extends Seeder
{
    private const MURID_AKTIF = 200;

    private const MURID_LAMA = 400;

    /** @var array<int, int> id kelas tahun ajaran Aktif */
    private array $kelas = [];

    /** @var array<int, int> id murid aktif => id kelasnya */
    private array $muridAktif = [];

    /** @var list<int> */
    private array $murid = [];

    /** @var list<int> */
    private array $wali = [];

    /** @var list<int> */
    private array $staf = [];

    private CarbonImmutable $hariIni;

    /**
     * Menolak berjalan di produksi atau di database pengembangan, lalu mengisi setiap modul.
     */
    public function run(): void
    {
        if (app()->isProduction() || ! str_contains((string) DB::connection()->getDatabaseName(), 'ukur')) {
            throw new RuntimeException('Seeder ukur hanya untuk database yang namanya memuat "ukur".');
        }

        mt_srand(10);
        $this->hariIni = CarbonImmutable::today();

        DB::transaction(function (): void {
            $this->orang();
            $this->keuangan();
            $this->tabungan();
            $this->absensi();
            $this->surat();
            $this->lainnya();
        });
    }

    /**
     * Akun guru dan wali, kelas tambahan, murid, tautan wali, dan penempatan kelas.
     */
    private function orang(): void
    {
        $sandi = Hash::make('password');
        $tahun = DB::table('tahun_ajaran')->where('status', 'aktif')->first();

        foreach ([[1, 'A2'], [1, 'A3'], [2, 'B2'], [2, 'B3']] as [$tingkat, $nama]) {
            DB::table('kelas')->insert(['tahun_ajaran_id' => $tahun->id, 'tingkat_id' => $tingkat, 'nama' => $nama]);
        }

        $this->kelas = DB::table('kelas')->where('tahun_ajaran_id', $tahun->id)->pluck('id')->all();

        $guru = Peran::query()->where('kode', 'guru')->value('id');

        foreach (range(1, 15) as $i) {
            $id = DB::table('akun')->insertGetId(['nama' => "Guru Ukur {$i}", 'username' => "guruukur{$i}", 'email' => "guruukur{$i}@contoh.test", 'password' => $sandi, 'status' => Akun::STATUS_AKTIF, 'wajib_absen' => true, 'wajib_absen_sejak' => $tahun->tanggal_mulai, 'created_at' => now()]);
            DB::table('akun_peran')->insert(['akun_id' => $id, 'peran_id' => $guru]);
            DB::table('pegawai')->insert(['nama' => "Guru Ukur {$i}", 'akun_id' => $id, 'jenis_kelamin' => 'P', 'tanggal_lahir' => '1990-01-01']);
        }

        foreach ($this->kelas as $i => $kelas) {
            DB::table('penugasan_guru')->insert(['kelas_id' => $kelas, 'akun_id' => Akun::query()->where('username', 'guruukur'.($i + 1))->value('id'), 'jenis' => 'wali_kelas', 'tanggal_mulai' => $tahun->tanggal_mulai]);
        }

        // Akun `guru` contoh ikut memegang satu kelas, agar halaman Guru terisi.
        DB::table('penugasan_guru')->insert(['kelas_id' => $this->kelas[0], 'akun_id' => Akun::query()->where('username', 'guru')->value('id'), 'jenis' => 'guru_pendamping', 'tanggal_mulai' => $tahun->tanggal_mulai]);

        $this->staf = DB::table('akun_peran')->where('peran_id', '!=', Peran::query()->where('kode', 'wali')->value('id'))->distinct()->pluck('akun_id')->all();
        $peranWali = Peran::query()->where('kode', 'wali')->value('id');
        $waliContoh = (int) Akun::query()->where('username', 'wali')->value('id');

        foreach (range(1, self::MURID_AKTIF + self::MURID_LAMA) as $i) {
            $aktif = $i <= self::MURID_AKTIF;
            $murid = DB::table('murid')->insertGetId([
                'slug' => Str::lower(Str::random(12)), 'nis' => sprintf('UKR%05d', $i), 'nik' => sprintf('32159%011d', $i), 'nama_lengkap' => 'Murid Ukur '.sprintf('%03d', $i),
                'jenis_kelamin' => $i % 2 ? 'L' : 'P', 'agama' => 'islam', 'tempat_lahir' => 'Karawang', 'tanggal_lahir' => $this->hariIni->subYears($aktif ? 5 : 8)->subDays($i % 300)->toDateString(),
                'status' => $aktif ? 'aktif' : 'lulus', 'tanggal_aktif' => $aktif ? $tahun->tanggal_mulai : '2022-07-08', 'tanggal_keluar' => $aktif ? null : '2025-06-20', 'created_at' => now(),
            ]);
            $this->murid[] = $murid;

            $wali = DB::table('akun')->insertGetId(['nama' => "Wali Ukur {$i}", 'username' => "waliukur{$i}", 'email' => "waliukur{$i}@contoh.test", 'password' => $sandi, 'status' => $aktif ? Akun::STATUS_AKTIF : Akun::STATUS_NONAKTIF, 'created_at' => now()]);
            DB::table('akun_peran')->insert(['akun_id' => $wali, 'peran_id' => $peranWali]);
            // Satu murid satu akun wali (Task 14.13): dua murid aktif pertama milik akun `wali`, sisanya milik akunnya sendiri.
            DB::table('wali_murid')->insert(['akun_id' => $aktif && $i <= 2 ? $waliContoh : $wali, 'murid_id' => $murid]);
            $this->wali[] = $wali;

            if ($aktif) {
                $kelas = $this->kelas[$i % count($this->kelas)];
                $this->muridAktif[$murid] = $kelas;
                DB::table('penempatan_kelas')->insert(['murid_id' => $murid, 'kelas_id' => $kelas, 'tanggal_mulai' => $tahun->tanggal_mulai]);
            }
        }

        $this->wali[] = $waliContoh;
    }

    /**
     * SPP bulanan (24 bulan untuk murid aktif, 12 bulan untuk murid lama), pembayarannya, dan baris kas.
     * Sekitar 10% tagihan dibiarkan belum dibayar sebagai tunggakan, dan sebagian bukti Menunggu verifikasi.
     */
    private function keuangan(): void
    {
        $spp = DB::table('jenis_tagihan')->where('kode', 'spp')->value('id');
        $kategori = DB::table('kategori_kas')->where('jenis_tagihan_id', $spp)->value('id');
        $keluar = DB::table('kategori_kas')->where('arah', 'keluar')->value('id');
        $bendahara = (int) Akun::query()->where('username', 'bendahara')->value('id');
        $tunai = DB::table('akun_kas')->where('jenis', 'tunai')->value('id');
        $bank = DB::table('akun_kas')->where('jenis', 'bank')->value('id');
        $nomor = 0;

        foreach ($this->murid as $urut => $murid) {
            $bulanKe = $urut < self::MURID_AKTIF ? 24 : 12;
            $mulai = $urut < self::MURID_AKTIF ? $this->hariIni->subMonths(23)->startOfMonth() : $this->hariIni->subMonths(48)->startOfMonth();

            for ($b = 0; $b < $bulanKe; $b++) {
                $bulan = $mulai->addMonths($b);
                $keadaan = mt_rand(1, 100);
                $lunas = $keadaan > 10;
                $tagihan = DB::table('tagihan')->insertGetId([
                    'slug' => Str::lower(Str::random(12)),
                    'murid_id' => $murid, 'jenis_tagihan_id' => $spp, 'nama' => 'SPP '.$bulan->format('m/Y'), 'bulan' => $bulan->toDateString(),
                    'nominal' => 160000, 'terbayar' => $lunas ? 160000 : 0, 'jatuh_tempo' => $bulan->addDays(9)->toDateString(),
                    'status' => $lunas ? 'lunas' : 'belum_dibayar', 'created_at' => $bulan,
                ]);

                if (! $lunas && $keadaan > 2) {
                    continue;
                }

                $tanggal = min($bulan->addDays(mt_rand(0, 8)), $this->hariIni);
                $pembayaran = DB::table('pembayaran')->insertGetId([
                    'slug' => Str::lower(Str::random(12)), 'nomor_kuitansi' => $lunas ? sprintf('UKR-%06d', ++$nomor) : null, 'cara' => $lunas ? 'dicatat_bendahara' : 'unggah_wali',
                    'metode' => $lunas ? 'tunai' : 'transfer', 'jumlah' => 160000, 'tanggal_bayar' => $tanggal->toDateString(), 'akun_kas_id' => $lunas ? $tunai : $bank,
                    'akun_id' => $this->wali[$urut], 'dicatat_oleh_id' => $lunas ? $bendahara : $this->wali[$urut],
                    'status' => $lunas ? 'sah' : 'menunggu_verifikasi', 'sah_pada' => $lunas ? $tanggal : null, 'created_at' => $tanggal,
                ]);
                DB::table('pembayaran_tagihan')->insert(['pembayaran_id' => $pembayaran, 'tagihan_id' => $tagihan, 'jumlah' => 160000, 'created_at' => $tanggal]);

                if ($lunas) {
                    DB::table('transaksi_kas')->insert(['tanggal' => $tanggal->toDateString(), 'akun_kas_id' => $tunai, 'jenis' => 'masuk', 'kategori_kas_id' => $kategori, 'nominal' => 160000, 'pembayaran_id' => $pembayaran, 'dicatat_oleh_id' => $bendahara, 'created_at' => $tanggal]);
                }
            }
        }

        for ($i = 0; $i < 1500; $i++) {
            $tanggal = $this->hariIni->subDays($i % 1400);
            DB::table('transaksi_kas')->insert(['tanggal' => $tanggal->toDateString(), 'akun_kas_id' => $tunai, 'jenis' => 'keluar', 'kategori_kas_id' => $keluar, 'nominal' => 50000, 'keterangan' => 'Belanja ukur', 'dicatat_oleh_id' => $bendahara, 'created_at' => $tanggal]);
        }
    }

    /**
     * Tabungan murid aktif dengan 60 setoran mingguan lewat wali kelas.
     */
    private function tabungan(): void
    {
        $bendahara = (int) Akun::query()->where('username', 'bendahara')->value('id');
        $tunai = DB::table('akun_kas')->where('jenis', 'tunai')->value('id');
        $tabungan = [];

        foreach (array_keys($this->muridAktif) as $murid) {
            $tabungan[$murid] = DB::table('tabungan')->where('murid_id', $murid)->value('id')
                ?? DB::table('tabungan')->insertGetId(['murid_id' => $murid, 'saldo' => 600000, 'created_at' => now()]);
        }

        for ($minggu = 0; $minggu < 60; $minggu++) {
            $tanggal = $this->hariIni->subWeeks($minggu)->toDateString();

            foreach ($this->kelas as $kelas) {
                $setoran = DB::table('setoran_tabungan')->insertGetId(['cara' => 'lewat_wali_kelas', 'kelas_id' => $kelas, 'tanggal' => $tanggal, 'status' => 'diposting', 'dicatat_oleh_id' => $this->staf[0], 'akun_kas_id' => $tunai, 'tanggal_diposting' => $tanggal, 'diposting_oleh_id' => $bendahara, 'created_at' => $tanggal]);

                foreach (array_keys($this->muridAktif, $kelas, true) as $murid) {
                    $rincian = DB::table('setoran_tabungan_rincian')->insertGetId(['setoran_tabungan_id' => $setoran, 'murid_id' => $murid, 'nominal_dicatat' => 10000, 'nominal_diterima' => 10000, 'created_at' => $tanggal]);
                    DB::table('mutasi_tabungan')->insert(['tabungan_id' => $tabungan[$murid], 'tanggal' => $tanggal, 'jenis' => 'setoran', 'nominal' => 10000, 'setoran_tabungan_rincian_id' => $rincian, 'dicatat_oleh_id' => $bendahara, 'created_at' => $tanggal]);
                }
            }
        }
    }

    /**
     * Absensi murid aktif dan pegawai selama dua tahun hari sekolah, serta pengajuan izin keduanya.
     */
    private function absensi(): void
    {
        $guru = $this->staf[0];
        $jenis = DB::table('jenis_ketidakhadiran')->value('id');
        $murid = [];
        $pegawai = [];

        for ($hari = $this->hariIni->subDays(730); $hari <= $this->hariIni; $hari = $hari->addDay()) {
            if ($hari->isSunday()) {
                continue;
            }

            $tanggal = $hari->toDateString();

            foreach ($this->kelas as $kelas) {
                DB::table('absensi_kelas')->insert(['kelas_id' => $kelas, 'tanggal' => $tanggal, 'disimpan_oleh_id' => $guru, 'created_at' => $tanggal]);
            }

            foreach ($this->muridAktif as $id => $kelas) {
                $acak = mt_rand(1, 100);
                $murid[] = ['murid_id' => $id, 'tanggal' => $tanggal, 'kelas_id' => $kelas, 'status' => $acak > 8 ? 'hadir' : ($acak > 4 ? 'sakit' : 'izin'), 'diubah_oleh_id' => $guru, 'created_at' => $tanggal];
            }

            foreach ($this->staf as $akun) {
                $pegawai[] = ['akun_id' => $akun, 'tanggal' => $tanggal, 'jam_masuk' => '07:00:00', 'jam_pulang' => '12:00:00', 'jam_masuk_resmi' => '07:15:00', 'jam_pulang_resmi' => '11:30:00', 'created_at' => $tanggal];
            }

            if (count($murid) >= 2000) {
                DB::table('absensi_murid')->insert($murid);
                DB::table('absensi_pegawai')->insert($pegawai);
                $murid = $pegawai = [];
            }
        }

        DB::table('absensi_murid')->insert($murid);
        DB::table('absensi_pegawai')->insert($pegawai);

        $ids = array_keys($this->muridAktif);

        for ($i = 0; $i < 600; $i++) {
            $urut = $i % count($ids);
            $tanggal = $this->hariIni->subDays($i % 300)->toDateString();
            DB::table('pengajuan_izin')->insert(['slug' => Str::lower(Str::random(12)), 'murid_id' => $ids[$urut], 'akun_id' => $this->wali[$urut], 'kelas_id' => $this->muridAktif[$ids[$urut]], 'jenis' => 'sakit', 'tanggal_mulai' => $tanggal, 'tanggal_selesai' => $tanggal, 'keterangan' => 'Demam', 'status' => $i < 15 ? 'diajukan' : 'diterima', 'created_at' => $tanggal]);
        }

        for ($i = 0; $i < 200; $i++) {
            $tanggal = $this->hariIni->subDays($i % 300)->toDateString();
            DB::table('pengajuan_ketidakhadiran')->insert(['akun_id' => $this->staf[$i % count($this->staf)], 'jenis_ketidakhadiran_id' => $jenis, 'tanggal_mulai' => $tanggal, 'tanggal_selesai' => $tanggal, 'keterangan' => 'Keperluan keluarga', 'status' => $i < 5 ? 'diajukan' : 'diterima', 'created_at' => $tanggal]);
        }
    }

    /**
     * Satu jenis surat beserta 300 surat yang sudah terbit.
     */
    private function surat(): void
    {
        $operator = (int) Akun::query()->where('username', 'operator')->value('id');
        $jenis = DB::table('jenis_surat')->insertGetId(['nama' => 'Keterangan Ukur', 'kode' => 'UKR', 'sumber_data' => 'murid', 'created_at' => now()]);

        foreach (range(1, 300) as $i) {
            DB::table('surat')->insert(['jenis_surat_id' => $jenis, 'murid_id' => $this->murid[$i], 'berkas' => 'surat/draf/ukur.docx', 'status' => $i % 5 ? 'terbit' : 'draf', 'nomor' => $i % 5 ? "UKR/{$i}" : null, 'tanggal_surat' => $this->hariIni->subDays($i)->toDateString(), 'dibuat_oleh_id' => $operator, 'created_at' => $this->hariIni->subDays($i)]);
        }
    }

    /**
     * Pengumuman, notifikasi, log aktivitas, rapor, pendaftaran PPDB, berita, dan pengukuran.
     */
    private function lainnya(): void
    {
        $operator = (int) Akun::query()->where('username', 'operator')->value('id');

        for ($i = 1; $i <= 150; $i++) {
            $waktu = $this->hariIni->subDays($i * 5);
            $id = DB::table('pengumuman')->insertGetId(['slug' => Str::lower(Str::random(12)), 'judul' => "Pengumuman Ukur {$i}", 'isi' => '<p>'.str_repeat('Isi pengumuman. ', 40).'</p>', 'sasaran' => 'semua', 'status' => 'terbit', 'dibuat_oleh_id' => $operator, 'terbit_pada' => $waktu, 'created_at' => $waktu]);
            DB::table('penerima_pengumuman')->insert(array_map(fn (int $akun): array => ['pengumuman_id' => $id, 'akun_id' => $akun], array_slice($this->wali, 0, self::MURID_AKTIF)));
            DB::table('berita')->insert(['judul' => "Berita Ukur {$i}", 'slug' => "berita-ukur-{$i}", 'isi' => '<p>'.str_repeat('Isi berita. ', 40).'</p>', 'status' => 'terbit', 'terbit_pada' => $waktu, 'dibuat_oleh_id' => $operator, 'created_at' => $waktu]);
        }

        $penerima = [...$this->staf, ...array_slice($this->wali, 0, self::MURID_AKTIF), end($this->wali)];
        $data = json_encode(['format' => 'filament', 'title' => 'Notifikasi ukur', 'body' => 'Isi notifikasi ukur.', 'url' => '/portal/tagihan', 'actions' => []]);

        foreach (array_chunk($penerima, 20) as $bagian) {
            $baris = [];

            foreach ($bagian as $akun) {
                for ($i = 0; $i < 120; $i++) {
                    $waktu = $this->hariIni->subDays($i);
                    $baris[] = ['id' => Str::uuid()->toString(), 'type' => 'App\Notifications\Keuangan\TagihanBaru', 'notifiable_type' => (new Akun)->getMorphClass(), 'notifiable_id' => $akun, 'data' => $data, 'read_at' => $i > 5 ? $waktu : null, 'created_at' => $waktu];
                }
            }

            DB::table('notifications')->insert($baris);
        }

        for ($i = 0; $i < 100; $i++) {
            DB::table('log_aktivitas')->insert(array_map(fn (int $j): array => [
                'akun_id' => $this->staf[$j % count($this->staf)], 'aksi' => 'masuk', 'subjek_tipe' => 'murid', 'subjek_id' => $this->murid[$j % count($this->murid)],
                'keterangan' => 'Baris log ukur', 'ip' => '127.0.0.1', 'created_at' => $this->hariIni->subMinutes($i * 1000 + $j),
            ], range(0, 999)));
        }

        $semester = DB::table('semester')->orderBy('id')->value('id');

        foreach ($this->muridAktif as $murid => $kelas) {
            foreach (['utama', 'hafalan'] as $jenis) {
                DB::table('rapor')->insert(['slug' => Str::lower(Str::random(12)), 'murid_id' => $murid, 'semester_id' => $semester, 'kelas_id' => $kelas, 'jenis' => $jenis, 'status' => $murid % 3 ? 'draf' : 'diajukan', 'diajukan_oleh_id' => $this->staf[0], 'diajukan_pada' => now(), 'created_at' => now()]);
            }

            for ($b = 0; $b < 6; $b++) {
                $bulan = $this->hariIni->subMonths($b)->startOfMonth()->toDateString();
                DB::table('pengukuran')->insert(['murid_id' => $murid, 'kelas_id' => $kelas, 'bulan' => $bulan, 'tanggal_ukur' => $bulan, 'umur_bulan' => 60 - $b, 'tinggi_badan' => 105, 'berat_badan' => 17, 'lingkar_kepala' => 50, 'keterangan_tb' => 'Normal', 'keterangan_bb' => 'Normal', 'keterangan_lk' => 'Normal', 'dicatat_oleh_id' => $this->staf[0], 'created_at' => $bulan]);
            }
        }

        $periode = DB::table('periode_ppdb')->value('id');
        $status = ['dikirim', 'diterima', 'ditolak', 'daftar_tunggu', 'draf'];

        for ($i = 1; $i <= 400; $i++) {
            DB::table('pendaftaran')->insert(['slug' => Str::lower(Str::random(12)), 'nomor' => sprintf('U%05d', $i), 'periode_ppdb_id' => $periode, 'akun_id' => $this->wali[$i], 'diisi_oleh_id' => $this->wali[$i], 'jenis' => 'ppdb', 'tingkat_id' => 1, 'status' => $status[$i % 5], 'nama_lengkap' => "Calon Ukur {$i}", 'jenis_kelamin' => 'L', 'tanggal_lahir' => '2022-01-01', 'dikirim_pada' => now()->subDays($i), 'created_at' => now()->subDays($i)]);
        }
    }
}
