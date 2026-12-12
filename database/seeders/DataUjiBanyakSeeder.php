<?php

namespace Database\Seeders;

use App\Actions\Absensi\SimpanAbsensiKelas;
use App\Actions\Kesiswaan\SimpanKelas;
use App\Actions\Kesiswaan\SimpanMurid;
use App\Actions\Kesiswaan\SimpanPenugasanGuru;
use App\Actions\Kesiswaan\TempatkanMurid;
use App\Actions\Kesiswaan\UbahStatusMurid;
use App\Actions\Keuangan\BuatPenagihan;
use App\Actions\Keuangan\BuatSppBulanan;
use App\Actions\Keuangan\CatatKas;
use App\Actions\Keuangan\CatatPembayaran;
use App\Actions\Keuangan\PindahDana;
use App\Actions\Keuangan\PostingSetoran;
use App\Actions\Keuangan\SahkanPembayaran;
use App\Actions\Keuangan\SetoranLangsung;
use App\Actions\Keuangan\SimpanKategoriKas;
use App\Actions\Keuangan\SimpanSetoranKelas;
use App\Actions\Keuangan\TarikTabungan;
use App\Actions\Keuangan\TolakPembayaran;
use App\Actions\Keuangan\UnggahBuktiPembayaran;
use App\Actions\Ppdb\BatalkanPendaftaran;
use App\Actions\Ppdb\BuatTagihanPendaftaran;
use App\Actions\Ppdb\MintaPerbaikan;
use App\Actions\Ppdb\PeriksaDokumen;
use App\Actions\Ppdb\SyaratUsiaPpdb;
use App\Actions\Ppdb\TolakPendaftaran;
use App\Actions\Sistem\AmbilNomorUrut;
use App\Actions\Sistem\AturWajibAbsen;
use App\Actions\Sistem\SimpanPegawai;
use App\Actions\Wali\BuatAkunWali;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Keuangan\ArahKategori;
use App\Enums\Keuangan\JenisAkunKas;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\KodeJenisDokumen;
use App\Enums\Ppdb\StatusDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Sistem\JenisBerkas;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\KategoriKas;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\DokumenPendaftaran;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Ppdb\RiwayatPendaftaran;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Data uji dalam jumlah banyak dan bervariasi untuk pengujian manual: guru dan pegawai tambahan, kelas, murid beserta
 * walinya, SPP dan pembayaran dengan berbagai keadaan, kas, tabungan, absensi kelas, dan pendaftaran PPDB di semua status.
 * Dijalankan terpisah (`php artisan db:seed --class=DataUjiBanyakSeeder`) setelah seeder contoh biasa, dan hanya sekali.
 * Semua nama, NIK, dan nomor rekaan, bukan data sungguhan. Kata sandi akun baru "password".
 */
class DataUjiBanyakSeeder extends Seeder
{
    /** @var list<string> */
    private const NAMA_L = ['Ahmad Fauzan', 'Muhammad Rizky', 'Raka Aditya', 'Zidan Alfarizi', 'Naufal Hakim', 'Arkan Maulana', 'Kenzo Putra', 'Fathan Ramadhan', 'Haikal Prasetyo', 'Rafa Pratama', 'Daffa Nugroho', 'Alif Firmansyah', 'Gibran Wijaya', 'Ilham Syahputra', 'Yusuf Hidayat', 'Reyhan Kurniawan', 'Azzam Fadillah', 'Bagas Saputra', 'Davin Anggara', 'Elvano Putra'];

    /** @var list<string> */
    private const NAMA_P = ['Nadia Safitri', 'Khansa Azzahra', 'Alya Rahmania', 'Zahra Aulia', 'Salsabila Putri', 'Kayla Maharani', 'Naura Anindita', 'Syifa Nurhaliza', 'Aqila Zahira', 'Kinanti Harumi', 'Najwa Salma', 'Qonita Hasna', 'Raisa Ramadhani', 'Tiara Permata', 'Fitri Handayani', 'Nabila Rahmadani', 'Maryam Husna', 'Callista Dewi', 'Ghina Mutiara', 'Olivia Sekar'];

    /** @var list<string> */
    private const NAMA_KELUARGA = ['Santoso', 'Wijaya', 'Hidayat', 'Ramadhan', 'Pratama', 'Nugraha', 'Kurniawan', 'Setiawan', 'Saputra', 'Permana', 'Firmansyah', 'Hakim', 'Maulana', 'Syahputra', 'Anggraini', 'Lesmana', 'Gunawan', 'Suryadi', 'Hartono', 'Rahmat', 'Susanto', 'Wibowo', 'Purnomo', 'Kusuma', 'Mulyadi', 'Basuki', 'Effendi', 'Halim', 'Siregar', 'Nasution'];

    /** @var list<string> */
    private const NAMA_AYAH = ['Budi', 'Agus', 'Dedi', 'Eko', 'Hendra', 'Irfan', 'Joko', 'Rudi', 'Slamet', 'Taufik', 'Wahyu', 'Yanto', 'Andri', 'Bambang', 'Cahyo', 'Darmawan', 'Fikri', 'Gilang', 'Hasan', 'Imam'];

    /** @var list<string> */
    private const NAMA_IBU = ['Siti', 'Dewi', 'Rina', 'Wulan', 'Yuni', 'Lilis', 'Nurul', 'Ratna', 'Sri', 'Tuti', 'Uswatun', 'Vina', 'Winda', 'Ani', 'Bunga', 'Citra', 'Dian', 'Eni', 'Fatimah', 'Gita'];

    /** @var list<string> */
    private const PEKERJAAN = ['pegawai_swasta', 'wiraswasta', 'pns', 'guru_dosen', 'pedagang', 'buruh', 'petani_peternak', 'sopir', 'tni_polisi', 'kesehatan'];

    private Akun $admin;

    private Akun $operator;

    private Akun $bendahara;

    private TahunAjaran $tahun;

    /** @var list<string> */
    private array $desa = [];

    /** @var array<string, Kelas> */
    private array $kelas = [];

    /** @var array<string, Akun> kelas => wali kelas */
    private array $waliKelas = [];

    /** @var list<Murid> */
    private array $murid = [];

    /**
     * Menjalankan seluruh pengisian. Berhenti jika data ini sudah pernah dibuat atau data dasar belum ada.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $admin = Akun::query()->where('username', 'admin')->first();
        $operator = Akun::query()->where('username', 'operator')->first();
        $bendahara = Akun::query()->where('username', 'bendahara')->first();
        $tahun = TahunAjaran::aktif();

        if ($admin === null || $operator === null || $bendahara === null || $tahun === null || Akun::query()->where('username', 'wali01')->exists()) {
            $this->command?->warn('Data uji banyak dilewati: data dasar belum ada atau data ini sudah pernah dibuat.');

            return;
        }

        [$this->admin, $this->operator, $this->bendahara, $this->tahun] = [$admin, $operator, $bendahara, $tahun];
        mt_srand(2026);
        $this->desa = DB::table('wilayah')->where('tingkat', 'desa')->where('kode', 'like', '32.15%')->pluck('kode')->all();

        $this->langkah('Guru, pegawai, dan kelas', fn () => $this->siapkanGuruDanKelas());
        $this->langkah('Murid dan wali', fn () => $this->buatMuridDanWali());
        $this->langkah('SPP dan pembayaran', fn () => $this->buatKeuangan());
        $this->langkah('Kas', fn () => $this->buatKas());
        $this->langkah('Tabungan', fn () => $this->buatTabungan());
        $this->langkah('Absensi kelas', fn () => $this->buatAbsensi());
        $this->langkah('Pendaftaran PPDB', fn () => $this->buatPpdb());
    }

    /**
     * Menjalankan satu bagian dan melaporkan hasilnya. Kegagalan satu bagian tidak menghentikan bagian lain.
     */
    private function langkah(string $nama, callable $kerja): void
    {
        try {
            $kerja();
            $this->command?->info("{$nama}: selesai");
        } catch (Throwable $e) {
            $this->command?->error("{$nama}: gagal, {$e->getMessage()} (".class_basename($e).' di '.basename($e->getFile()).':'.$e->getLine().')');
        }
    }

    /**
     * Menambah tiga guru wali kelas, lima pegawai tanpa akun, dan dua kelas baru pada tahun ajaran Aktif.
     */
    private function siapkanGuruDanKelas(): void
    {
        $guru = [
            ['gurua2', 'Rahma Fitriani', 'P', 'A2'],
            ['gurub1', 'Hendro Prabowo', 'L', 'B1'],
            ['gurub2', 'Lestari Ningsih', 'P', 'B2'],
        ];

        $a = Tingkat::query()->where('kode', 'A')->value('id');
        $b = Tingkat::query()->where('kode', 'B')->value('id');
        $this->kelas['A1'] = Kelas::query()->where('tahun_ajaran_id', $this->tahun->id)->where('nama', 'A1')->firstOrFail();
        $this->kelas['B1'] = Kelas::query()->where('tahun_ajaran_id', $this->tahun->id)->where('nama', 'B1')->firstOrFail();
        $this->kelas['A2'] = app(SimpanKelas::class)->handle($this->admin, ['tahun_ajaran_id' => $this->tahun->id, 'tingkat_id' => $a, 'nama' => 'A2']);
        $this->kelas['B2'] = app(SimpanKelas::class)->handle($this->admin, ['tahun_ajaran_id' => $this->tahun->id, 'tingkat_id' => $b, 'nama' => 'B2']);

        $this->waliKelas['A1'] = Akun::query()->where('username', 'guru')->firstOrFail();

        foreach ($guru as $urut => [$username, $nama, $kelamin, $namaKelas]) {
            $akun = Akun::query()->create([
                'username' => $username,
                'nama' => $nama,
                'email' => "{$username}@mail.test",
                'no_hp' => '08131000000'.$urut,
                'password' => 'password',
                'status' => Akun::STATUS_AKTIF,
            ]);
            $akun->peran()->syncWithoutDetaching([Peran::bawaan(PeranBawaan::Guru)->id]);
            $akun->lupakanIzin();
            app(AturWajibAbsen::class)->sinkron($akun);

            app(SimpanPegawai::class)->handle($this->admin, $akun, [
                'nama' => $nama,
                'jabatan' => 'Guru Kelompok '.($namaKelas[0]),
                'jenis_kelamin' => $kelamin,
                'status_kepegawaian' => ['gty', 'gtt', 'lainnya'][$urut],
                'pendidikan_terakhir' => 'd4_s1',
                'tempat_lahir' => 'Karawang',
                'tanggal_lahir' => (1988 + $urut * 3).'-0'.($urut + 2).'-1'.$urut,
                'mulai_mengajar' => (2014 + $urut * 2).'-07-15',
                'nik' => '32150100000000'.($urut + 11),
                'alamat' => 'Jalan Melati Nomor '.($urut + 1).', Karawang',
            ]);

            app(SimpanPenugasanGuru::class)->handle($this->admin, [
                'kelas_id' => $this->kelas[$namaKelas]->id,
                'akun_id' => $akun->id,
                'jenis' => JenisPenugasan::WaliKelas->value,
                'tanggal_mulai' => $this->tahun->tanggal_mulai->toDateString(),
            ]);

            $this->waliKelas[$namaKelas] = $akun;
        }

        // Kelas B1 belum punya wali kelas pada data awal, jadi guru3 sekaligus mengisinya (ditugaskan di atas).
        $tanpaAkun = [
            ['Suharto', 'Penjaga Sekolah', 'L', 'lainnya'],
            ['Ratmini', 'Petugas Kebersihan', 'P', 'lainnya'],
            ['Anwar Sanusi', 'Sopir Antar Jemput', 'L', 'lainnya'],
            ['Mulyani', 'Juru Masak', 'P', 'lainnya'],
            ['Dwi Astuti', 'Tenaga Administrasi', 'P', 'gtt'],
        ];

        foreach ($tanpaAkun as $urut => [$nama, $jabatan, $kelamin, $status]) {
            app(SimpanPegawai::class)->handle($this->admin, null, [
                'nama' => $nama, 'jabatan' => $jabatan, 'fungsi' => 'tendik', 'jenis_kelamin' => $kelamin, 'status_kepegawaian' => $status,
                'no_hp' => '08572000000'.$urut, 'nik' => '32150100000000'.($urut + 21), 'tempat_lahir' => 'Karawang',
                'tanggal_lahir' => (1980 + $urut * 2).'-0'.($urut + 1).'-1'.$urut, 'pendidikan_terakhir' => 'sma',
                'alamat' => 'Jalan Kenanga Nomor '.($urut + 1).', Karawang',
            ]);
        }
    }

    /**
     * Membuat 34 murid Aktif dari 28 keluarga (enam keluarga punya dua anak), menempatkannya di keempat kelas,
     * dan membuat satu akun wali Aktif untuk tiap keluarga (wali01 dan seterusnya). Tiga murid kemudian keluar.
     */
    private function buatMuridDanWali(): void
    {
        $nama = [];

        foreach (self::NAMA_L as $n) {
            $nama[] = [$n, 'L'];
        }

        foreach (self::NAMA_P as $n) {
            $nama[] = [$n, 'P'];
        }

        // Selang-seling laki-laki dan perempuan agar rata di tiap kelas.
        $nama = collect($nama)->groupBy(fn (array $baris): string => $baris[1])->map->values()->pipe(function ($g): array {
            $hasil = [];

            for ($i = 0; $i < 20; $i++) {
                $hasil[] = $g['L'][$i];
                $hasil[] = $g['P'][$i];
            }

            return $hasil;
        });

        $namaKelas = ['A1', 'A2', 'B1', 'B2'];
        $urutNama = 0;

        for ($k = 0; $k < 28; $k++) {
            $keluarga = self::NAMA_KELUARGA[$k];
            $punyaAdik = $k < 6;
            $anak = [];

            // Anak pertama masuk Kelompok B jika punya adik di Kelompok A.
            $kelasPertama = $punyaAdik ? ['B1', 'B2'][$k % 2] : $namaKelas[$k % 4];
            $daftar = [[$kelasPertama, $punyaAdik ? 1 : null]];

            if ($punyaAdik) {
                $daftar[] = [['A1', 'A2'][$k % 2], 2];
            }

            foreach ($daftar as [$kelasAnak, $anakKe]) {
                [$given, $kelamin] = $nama[$urutNama++];
                $lahirTahun = $kelasAnak[0] === 'B' ? 2021 : 2022;
                $anak[] = app(SimpanMurid::class)->buat($this->admin, $this->biodata($k, $given.' '.$keluarga, $kelamin, $kelasAnak, $lahirTahun, $anakKe, count($daftar)) + ['tanggal_aktif' => $this->tahun->tanggal_mulai->toDateString()]);
                $baru = end($anak);
                app(TempatkanMurid::class)->handle($this->admin, $baru, $this->kelas[$kelasAnak], $this->tahun->tanggal_mulai);
            }

            $ibu = self::NAMA_IBU[$k % 20].' '.$keluarga;
            $wali = app(BuatAkunWali::class)->handle($this->admin, [
                'nama' => $ibu,
                'email' => sprintf('wali%02d@mail.test', $k + 1),
                'no_hp' => '08121'.sprintf('%07d', 3000000 + $k * 137),
            ], $anak, kirim: false);

            $wali->forceFill(['username' => sprintf('wali%02d', $k + 1), 'password' => 'password', 'status' => Akun::STATUS_AKTIF])->save();

            array_push($this->murid, ...$anak);
        }

        // Variasi status: dua pindah sekolah dan satu keluar, supaya daftar murid punya status selain Aktif.
        $keluar = [[3, 'pindah', 'SDIT Harapan Bangsa', 'ikut_pindah_orang_tua'], [11, 'pindah', 'RA Nurul Huda', 'ikut_pindah_orang_tua'], [17, 'keluar', null, 'kendala_ekonomi']];

        foreach ($keluar as [$urut, $status, $sekolah, $alasan]) {
            app(UbahStatusMurid::class)->handle($this->admin, $this->murid[$urut], StatusMurid::from($status), [
                'tanggal_keluar' => today()->subDays(12 + $urut)->toDateString(),
                'sekolah_tujuan' => $sekolah,
                'alasan_keluar' => $alasan,
            ]);
        }
    }

    /**
     * Isian biodata satu murid dengan data orang tua, alamat, dan keterangan yang bervariasi.
     *
     * @return array<string, mixed>
     */
    private function biodata(int $k, string $nama, string $kelamin, string $kelasAnak, int $lahirTahun, ?int $anakKe, int $jumlahAnak): array
    {
        $keluarga = Str::afterLast($nama, ' ');
        $ayah = self::NAMA_AYAH[$k % 20].' '.$keluarga;
        $ibu = self::NAMA_IBU[$k % 20].' '.$keluarga;
        $kode = '3215'.sprintf('%012d', 20260000 + $k * 10 + ($anakKe ?? 1));
        $desa = $this->desa[($k * 7) % max(1, count($this->desa))] ?? null;
        $pekerjaan = self::PEKERJAAN;

        return [
            'nama_lengkap' => $nama,
            'nama_panggilan' => Str::before($nama, ' '),
            'jenis_kelamin' => $kelamin,
            'tempat_lahir' => ['Karawang', 'Bekasi', 'Purwakarta', 'Subang'][$k % 4],
            'tanggal_lahir' => sprintf('%d-%02d-%02d', $lahirTahun, ($k * 5) % 12 + 1, ($k * 3) % 27 + 1),
            'nik' => $k % 9 === 4 ? null : $kode,
            'no_kk' => '3215'.sprintf('%012d', 90000000 + $k),
            'agama' => 'islam',
            'kewarganegaraan' => 'wni',
            'anak_ke' => $anakKe ?? ($k % 3 + 1),
            'jumlah_saudara' => $jumlahAnak === 2 ? 1 : $k % 3,
            'golongan_darah' => ['A', 'B', 'O', 'AB'][$k % 4],
            'ukuran_baju' => ['S', 'M', 'L'][$k % 3],
            'alamat_jalan' => 'Jl. '.['Melati', 'Kenanga', 'Mawar', 'Cempaka', 'Dahlia', 'Anggrek'][$k % 6].' No. '.($k + 3),
            'alamat_rt' => (string) ($k % 9 + 1),
            'alamat_rw' => (string) ($k % 5 + 1),
            'kode_wilayah' => $desa,
            'sudah_mengaji' => $k % 3 !== 0,
            'riwayat_belajar' => ['paud', 'les', 'belum'][$k % 3],
            'ayah_status' => 'hidup',
            'ayah_nama' => $ayah,
            'ayah_pekerjaan' => $pekerjaan[$k % count($pekerjaan)],
            'ayah_pendidikan' => ['sma', 'd4_s1', 'smp', 'sma'][$k % 4],
            'ayah_penghasilan' => ['1_2jt_1_8jt', '1_8jt_2_5jt', '2_5jt_3_5jt', '3_5jt_4_8jt'][$k % 4],
            'ayah_no_hp' => '08561'.sprintf('%07d', 4100000 + $k * 211),
            'ibu_status' => $k === 9 ? 'meninggal' : 'hidup',
            'ibu_nama' => $ibu,
            'ibu_pekerjaan' => $k % 2 === 0 ? 'tidak_bekerja' : $pekerjaan[($k + 3) % count($pekerjaan)],
            'ibu_pendidikan' => ['sma', 'd4_s1', 'smp'][$k % 3],
            'ibu_no_hp' => '08121'.sprintf('%07d', 3000000 + $k * 137),
            'tanggal_aktif' => $this->tahun->tanggal_mulai->toDateString(),
        ];
    }

    /**
     * Tanggal paling awal yang boleh dicatat di buku kas: saldo awal akun kas yang paling akhir dimulai.
     */
    private function mulaiBuku(): Carbon
    {
        return Carbon::parse((string) AkunKas::query()->max('tanggal_saldo_awal'))->startOfDay();
    }

    /**
     * Membuat SPP Juli sampai bulan ini, dua penagihan kegiatan, lalu pembayaran dengan delapan pola berbeda:
     * lunas, hanya bulan ini belum, menunggak beberapa bulan, bayar sebagian, bukti transfer menunggu, disahkan, dan ditolak.
     */
    private function buatKeuangan(): void
    {
        $bulan = Carbon::parse($this->tahun->tanggal_mulai)->startOfMonth();

        while ($bulan->lessThanOrEqualTo(today()->startOfMonth())) {
            app(BuatSppBulanan::class)->handle($this->bendahara, $bulan->format('Y-m'));
            $bulan->addMonth();
        }

        $idMurid = Murid::query()->whereIn('id', collect($this->murid)->pluck('id'))->where('status', StatusMurid::Aktif)->pluck('id')->all();
        $kegiatan = JenisTagihan::berkode(KodeJenisTagihan::BiayaKegiatan);
        app(BuatPenagihan::class)->handle($this->bendahara, [
            'jenis_tagihan_id' => $kegiatan->id,
            'nama' => 'Rekreasi Akhir Semester',
            'nominal' => 125000,
            'jatuh_tempo' => today()->addDays(20)->toDateString(),
            'sasaran' => BuatPenagihan::SASARAN_MURID,
            'murid_id' => $idMurid,
        ]);
        app(BuatPenagihan::class)->handle($this->bendahara, [
            'jenis_tagihan_id' => $kegiatan->id,
            'nama' => 'Buku Kegiatan Kelompok B',
            'nominal' => 85000,
            'jatuh_tempo' => today()->addDays(10)->toDateString(),
            'sasaran' => BuatPenagihan::SASARAN_TINGKAT,
            'tingkat_id' => Tingkat::query()->where('kode', 'B')->value('id'),
        ]);

        $bank = AkunKas::query()->where('jenis', JenisAkunKas::Bank)->firstOrFail();

        foreach ($this->murid as $urut => $murid) {
            $spp = Tagihan::query()->where('murid_id', $murid->id)
                ->where('jenis_tagihan_id', JenisTagihan::berkode(KodeJenisTagihan::Spp)->id)
                ->where('status', StatusTagihan::BelumDibayar)->orderBy('bulan')->get();

            if ($spp->isEmpty()) {
                continue;
            }

            $this->bayarMurid($murid, $spp->all(), $urut % 8, $bank);
        }
    }

    /**
     * Membayar tagihan SPP satu murid menurut pola. Pola 0-2: lunas (0 tunai, 1 transfer langsung, 2 campur),
     * 3: lunas sampai bulan lalu dengan satu bukti ditolak, 4: menunggak tiga bulan terakhir, 5: menunggak
     * semua kecuali bulan pertama, 6: bulan terakhir lewat bukti transfer yang disahkan, 7: dua bukti transfer menunggu verifikasi.
     *
     * @param  list<Tagihan>  $spp
     */
    private function bayarMurid(Murid $murid, array $spp, int $pola, AkunKas $bank): void
    {
        $jumlah = count($spp);
        $bayar = fn (array $daftar, string $metode, ?int $jumlahBayar = null) => $this->catatBayar($daftar, $metode, $bank, $jumlahBayar);
        $wali = $murid->wali()->first();

        match ($pola) {
            0 => $bayar($spp, 'tunai'),
            1 => $bayar($spp, 'transfer'),
            2 => [$bayar(array_slice($spp, 0, intdiv($jumlah, 2)), 'tunai'), $bayar(array_slice($spp, intdiv($jumlah, 2)), 'transfer')],
            3 => [$bayar(array_slice($spp, 0, $jumlah - 1), 'tunai'), $this->unggahBukti($wali, array_slice($spp, -1), $bank, 'tolak')],
            4 => $bayar(array_slice($spp, 0, max(0, $jumlah - 3)), 'tunai'),
            5 => $bayar(array_slice($spp, 0, 1), 'tunai'),
            6 => [$bayar(array_slice($spp, 0, $jumlah - 1), 'tunai'), $this->unggahBukti($wali, array_slice($spp, -1), $bank, 'sah')],
            7 => [$bayar(array_slice($spp, 0, max(0, $jumlah - 2)), 'tunai'), $this->unggahBukti($wali, array_slice($spp, -2), $bank, 'tunggu')],
            default => null,
        };

        // Sebagian murid pola lunas juga membayar lewat bukti transfer yang langsung disahkan.
        if ($pola === 1 && $wali !== null) {
            $kegiatan = Tagihan::query()->where('murid_id', $murid->id)->where('nama', 'Rekreasi Akhir Semester')->first();

            if ($kegiatan !== null) {
                $this->unggahBukti($wali, [$kegiatan], $bank, 'sah');
            }
        }
    }

    /**
     * Mencatat satu pembayaran tunai atau transfer oleh Bendahara untuk beberapa tagihan, tanggalnya di bulan tagihan.
     *
     * @param  list<Tagihan>  $tagihan
     */
    private function catatBayar(array $tagihan, string $metode, AkunKas $bank, ?int $jumlah = null): ?Pembayaran
    {
        if ($tagihan === []) {
            return null;
        }

        $terakhir = end($tagihan);
        $tanggal = Carbon::parse($terakhir->bulan)->day(min(12, today()->day))->max($this->mulaiBuku())->min(today());

        return app(CatatPembayaran::class)->handle($this->bendahara, [
            'tagihan' => array_map(fn (Tagihan $t): int => $t->id, $tagihan),
            'jumlah' => $jumlah ?? array_sum(array_map(fn (Tagihan $t): int => (int) $t->sisa(), $tagihan)),
            'metode' => $metode,
            'tanggal_bayar' => $tanggal->toDateString(),
            'akun_kas_id' => $metode === 'transfer' ? $bank->id : null,
            'bank_asal' => $metode === 'transfer' ? ['BCA', 'BRI', 'Mandiri', 'BNI', 'BSI'][$terakhir->id % 5] : null,
        ]);
    }

    /**
     * Wali mengunggah bukti transfer. `$akhir`: tunggu (dibiarkan), sah (disahkan Bendahara), atau tolak (ditolak dengan alasan).
     *
     * @param  list<Tagihan>  $tagihan
     */
    private function unggahBukti(?Akun $wali, array $tagihan, AkunKas $bank, string $akhir): bool
    {
        if ($wali === null || $tagihan === []) {
            return false;
        }

        $pembayaran = app(UnggahBuktiPembayaran::class)->handle($wali, [
            'tagihan' => array_map(fn (Tagihan $t): int => $t->id, $tagihan),
            'jumlah' => array_sum(array_map(fn (Tagihan $t): int => (int) $t->sisa(), $tagihan)),
            'tanggal_bayar' => today()->subDays(2)->toDateString(),
            'bank_asal' => ['BCA', 'BRI', 'Mandiri', 'BSI'][$tagihan[0]->id % 4],
            'akun_kas_id' => $bank->id,
        ], $this->gambarBukti());

        if ($akhir === 'sah') {
            app(SahkanPembayaran::class)->handle($this->bendahara, $pembayaran);
        } elseif ($akhir === 'tolak') {
            app(TolakPembayaran::class)->handle($this->bendahara, $pembayaran, 'Nominal pada bukti tidak sesuai dengan mutasi rekening.');
        }

        return true;
    }

    /**
     * Gambar JPG polos sebagai bukti transfer, dibuat dengan GD.
     */
    private function gambarBukti(): UploadedFile
    {
        $gd = imagecreatetruecolor(600, 800);
        imagefill($gd, 0, 0, (int) imagecolorallocate($gd, 245, 245, 245));
        imagefilledrectangle($gd, 40, 40, 560, 140, (int) imagecolorallocate($gd, 22, 101, 52));
        imagestring($gd, 5, 60, 80, 'TRANSFER BERHASIL', (int) imagecolorallocate($gd, 255, 255, 255));
        $jalur = (string) tempnam(sys_get_temp_dir(), 'bukti');
        imagejpeg($gd, $jalur, 85);

        return new UploadedFile($jalur, 'bukti-transfer.jpg', 'image/jpeg', null, true);
    }

    /**
     * Menambah kategori kas, lalu sekitar 50 catatan uang masuk dan keluar sejak Juli, ditambah beberapa pemindahan dana.
     */
    private function buatKas(): void
    {
        $tunai = AkunKas::query()->where('jenis', JenisAkunKas::Tunai)->firstOrFail();
        $bank = AkunKas::query()->where('jenis', JenisAkunKas::Bank)->firstOrFail();

        foreach (['Donasi' => ArahKategori::Masuk, 'Zakat dan Sedekah' => ArahKategori::Masuk, 'Konsumsi Kegiatan' => ArahKategori::Keluar, 'Kebersihan' => ArahKategori::Keluar, 'Perawatan Gedung' => ArahKategori::Keluar, 'Transportasi' => ArahKategori::Keluar] as $nama => $arah) {
            if (! KategoriKas::query()->manual()->where('nama', $nama)->exists()) {
                app(SimpanKategoriKas::class)->handle($this->bendahara, ['nama' => $nama, 'arah' => $arah->value]);
            }
        }

        $kat = fn (string $nama): int => (int) KategoriKas::query()->manual()->where('nama', $nama)->value('id');
        $catat = app(CatatKas::class);
        $bulan = $this->mulaiBuku()->startOfMonth();
        $n = 0;

        while ($bulan->lessThanOrEqualTo(today()->startOfMonth())) {
            $hari = fn (int $tgl): string => $bulan->copy()->day($tgl)->max($this->mulaiBuku())->min(today())->toDateString();
            $baris = [
                ['masuk', $hari(5), $bank, 'BOP', 3_000_000 + ($n % 3) * 500_000, 'BOP tahap bulan '.$bulan->translatedFormat('F')],
                ['masuk', $hari(9), $tunai, 'Infak', 150_000 + ($n * 35_000), 'Infak Jumat pekan kedua'],
                ['masuk', $hari(20), $tunai, 'Infak', 120_000 + ($n * 20_000), 'Infak Jumat pekan ketiga'],
                ['keluar', $hari(25), $bank, 'Honor Guru', 4_800_000 + ($n % 2) * 300_000, 'Honor guru bulan '.$bulan->translatedFormat('F')],
                ['keluar', $hari(12), $bank, 'Listrik', 420_000 + ($n * 17_000), 'Listrik bulan '.$bulan->translatedFormat('F')],
                ['keluar', $hari(14), $tunai, 'ATK', 60_000 + ($n * 9_000), 'Alat tulis dan fotokopi'],
                ['keluar', $hari(18), $tunai, 'Kebersihan', 75_000, 'Peralatan kebersihan'],
                ['keluar', $hari(21), $tunai, 'Konsumsi Kegiatan', 180_000 + ($n % 3) * 40_000, 'Konsumsi kegiatan sekolah'],
            ];

            if ($n % 2 === 0) {
                $baris[] = ['masuk', $hari(15), $bank, 'Donasi', 500_000 + $n * 100_000, 'Donasi alumni dan wali'];
            }

            if ($n % 3 === 1) {
                $baris[] = ['keluar', $hari(23), $bank, 'Perawatan Gedung', 650_000, 'Perbaikan atap dan cat dinding'];
            }

            foreach ($baris as [$jenis, $tanggal, $akun, $kategori, $nominal, $ket]) {
                $catat->handle($this->bendahara, [
                    'jenis' => $jenis, 'tanggal' => $tanggal, 'akun_kas_id' => $akun->id,
                    'kategori_kas_id' => $kat($kategori), 'nominal' => $nominal, 'keterangan' => $ket,
                ]);
            }

            app(PindahDana::class)->handle($this->bendahara, [
                'tanggal' => $bulan->copy()->day(28)->min(today())->toDateString(), 'akun_kas_id' => $tunai->id,
                'akun_kas_tujuan_id' => $bank->id, 'nominal' => 100_000 + $n * 25_000, 'keterangan' => 'Setor tunai ke rekening sekolah',
            ]);

            $bulan->addMonth();
            $n++;
        }
    }

    /**
     * Setoran langsung untuk 24 murid, tiga penarikan, dan dua setoran kelas (satu diposting, satu dicatat) di tiap kelas.
     */
    private function buatTabungan(): void
    {
        $tunai = AkunKas::query()->where('jenis', JenisAkunKas::Tunai)->firstOrFail();
        $aktif = collect($this->murid)->filter(fn (Murid $m): bool => $m->refresh()->status === StatusMurid::Aktif)->values();

        foreach ($aktif->take(24) as $urut => $murid) {
            app(SetoranLangsung::class)->handle($this->bendahara, [
                'murid_id' => $murid->id,
                'tanggal' => today()->subDays(3 + $urut)->toDateString(),
                'nominal' => [20_000, 50_000, 75_000, 100_000, 150_000, 250_000][$urut % 6],
                'keterangan' => 'Setoran tabungan',
            ]);
        }

        foreach ($aktif->take(3) as $urut => $murid) {
            app(TarikTabungan::class)->handle($this->bendahara, [
                'murid_id' => $murid->id, 'tanggal' => today()->subDays($urut)->toDateString(), 'akun_kas_id' => $tunai->id,
                'nominal' => 10_000, 'penerima' => (string) ($murid->ibu_nama ?? $murid->ayah_nama), 'keterangan' => 'Penarikan sebagian',
            ]);
        }

        foreach ($this->waliKelas as $namaKelas => $guru) {
            $kelas = $this->kelas[$namaKelas];
            $isi = PenempatanKelas::query()->berlakuPada(today())->where('kelas_id', $kelas->id)->with('murid')->orderBy('murid_id')->get()->pluck('murid');
            $rincian = fn (int $nominal): array => $isi->map(fn ($m): array => ['murid_id' => $m->id, 'nominal' => $nominal + ($m->id % 3) * 1_000])->all();

            $lama = app(SimpanSetoranKelas::class)->handle($guru, ['kelas_id' => $kelas->id, 'tanggal' => today()->subDays(6)->toDateString(), 'rincian' => $rincian(5_000)]);
            app(PostingSetoran::class)->handle($this->bendahara, $lama, [
                'tanggal_diposting' => today()->subDays(5)->toDateString(),
                'rincian' => $lama->rincian->map(fn ($satu): array => ['id' => $satu->id, 'nominal_diterima' => $satu->nominal_dicatat, 'keterangan' => null])->all(),
            ]);
            app(SimpanSetoranKelas::class)->handle($guru, ['kelas_id' => $kelas->id, 'tanggal' => today()->subDays(2)->toDateString(), 'rincian' => $rincian(7_000)]);
        }
    }

    /**
     * Mengisi absensi setiap kelas pada hari efektif sejak awal November, dengan sebagian besar Hadir.
     */
    private function buatAbsensi(): void
    {
        $tanggal = Carbon::create(today()->year, 11, 2);

        for (; $tanggal->lessThan(today()); $tanggal->addDay()) {
            if ($tanggal->isWeekend()) {
                continue;
            }

            foreach ($this->waliKelas as $namaKelas => $guru) {
                $isi = PenempatanKelas::query()->berlakuPada($tanggal)->where('kelas_id', $this->kelas[$namaKelas]->id)->pluck('murid_id');

                if ($isi->isEmpty()) {
                    continue;
                }

                $baris = $isi->map(function (int $id): array {
                    $acak = mt_rand(1, 100);
                    $status = match (true) {
                        $acak <= 86 => 'hadir',
                        $acak <= 92 => 'sakit',
                        $acak <= 97 => 'izin',
                        default => 'alpa',
                    };

                    return ['murid_id' => $id, 'status' => $status, 'keterangan' => $status === 'sakit' ? 'Demam' : null];
                })->all();

                try {
                    app(SimpanAbsensiKelas::class)->handle($guru, $this->kelas[$namaKelas]->id, $tanggal->toDateString(), $baris);
                } catch (Throwable) {
                    // Hari libur atau tanggal yang sudah punya absensi dilewati.
                }
            }
        }
    }

    /**
     * Membuat 30 pendaftaran PPDB pada periode yang Dibuka: Draf, Dikirim (belum bayar, sudah lunas, sebagian dokumen
     * diterima), Perlu perbaikan, Daftar tunggu, Diterima, Ditolak, dan Dibatalkan.
     */
    private function buatPpdb(): void
    {
        $periode = PeriodePpdb::dibuka() ?? PeriodePpdb::query()->latest('id')->firstOrFail();
        $periode->loadMissing(['tahunAjaran', 'dokumenWajib']);

        $keadaan = array_merge(
            array_fill(0, 2, 'draf'),
            array_fill(0, 6, 'belum_bayar'),
            array_fill(0, 6, 'siap'),
            array_fill(0, 3, 'sebagian'),
            array_fill(0, 3, 'perbaikan'),
            array_fill(0, 2, 'tunggu'),
            array_fill(0, 5, 'diterima'),
            array_fill(0, 2, 'ditolak'),
            array_fill(0, 1, 'dibatalkan'),
        );

        $nama = collect(array_merge(array_slice(self::NAMA_L, 0, 15), array_slice(self::NAMA_P, 0, 15)))->shuffle()->values();
        $mulai = 6;

        foreach ($keadaan as $urut => $kondisi) {
            $given = $nama[$urut];
            $kelamin = in_array($given, self::NAMA_L, true) ? 'L' : 'P';
            $keluarga = self::NAMA_KELUARGA[($urut + 12) % count(self::NAMA_KELUARGA)];
            $pendaftaran = $this->buatSatuPendaftaran($periode, $mulai + $urut, $given.' '.$keluarga, $kelamin, $keluarga, $kondisi, $urut);

            if (in_array($kondisi, ['draf', 'belum_bayar', 'tunggu'], true)) {
                continue;
            }

            $tagihan = $pendaftaran->tagihanBiayaPendaftaran();

            if ($tagihan !== null) {
                app(CatatPembayaran::class)->handle($this->bendahara, [
                    'tagihan' => [$tagihan->id], 'jumlah' => $tagihan->nominal, 'metode' => 'tunai',
                    'tanggal_bayar' => today()->subDays(1 + $urut % 5)->toDateString(), 'keterangan' => 'Biaya pendaftaran PPDB',
                ]);
            }

            $dokumen = $pendaftaran->dokumen()->get();

            match ($kondisi) {
                'sebagian' => $this->terimaDokumen($dokumen->take(max(1, $dokumen->count() - 1))->all()),
                'perbaikan' => $this->mintaPerbaikan($pendaftaran, $dokumen->first()),
                'diterima' => $this->terimaDokumen($dokumen->all()),
                'ditolak' => app(TolakPendaftaran::class)->handle($this->operator, $pendaftaran->refresh(), 'Data pada formulir tidak sesuai dengan dokumen dan tidak diperbaiki.'),
                'dibatalkan' => app(BatalkanPendaftaran::class)->handle($this->operator, $pendaftaran->refresh(), 'Orang tua memutuskan mendaftar di sekolah lain.'),
                default => null,
            };
        }
    }

    /**
     * Operator menerima semua dokumen yang diberikan, satu per satu. Memakai foreach, bukan each(), karena
     * each() berhenti saat pemanggilan mengembalikan false.
     *
     * @param  list<DokumenPendaftaran>  $dokumen
     */
    private function terimaDokumen(array $dokumen): void
    {
        foreach ($dokumen as $satu) {
            app(PeriksaDokumen::class)->handle($this->operator, $satu->refresh(), StatusDokumen::Diterima->value);
        }
    }

    /**
     * Menolak satu dokumen lalu meminta perbaikan dengan catatan.
     */
    private function mintaPerbaikan(Pendaftaran $pendaftaran, ?DokumenPendaftaran $dokumen): void
    {
        if ($dokumen !== null) {
            app(PeriksaDokumen::class)->handle($this->operator, $dokumen, StatusDokumen::Ditolak->value, 'Gambar buram dan sulit dibaca.');
        }

        app(MintaPerbaikan::class)->handle($this->operator, $pendaftaran->refresh(), 'Mohon unggah ulang dokumen yang buram dan periksa kembali nomor KK.');
    }

    /**
     * Membuat satu pendaftaran beserta akun calon wali, isian formulir lengkap, dokumen, dan (kecuali Draf dan Daftar tunggu)
     * tagihan biaya pendaftaran. Dibuat langsung agar tidak bergantung pada kuota saat penyemaian.
     */
    private function buatSatuPendaftaran(PeriodePpdb $periode, int $nomorAkun, string $nama, string $kelamin, string $keluarga, string $kondisi, int $urut): Pendaftaran
    {
        $wali = Akun::query()->firstOrCreate(['username' => "calonwali{$nomorAkun}"], [
            'nama' => self::NAMA_AYAH[$urut % 20].' '.$keluarga,
            'email' => "calonwali{$nomorAkun}@mail.test",
            'no_hp' => '08139'.sprintf('%07d', $nomorAkun),
            'password' => 'password',
            'status' => Akun::STATUS_AKTIF,
        ]);

        $lahir = Carbon::create(2021 + $urut % 3, $urut % 12 + 1, $urut % 27 + 1);
        $status = match ($kondisi) {
            'draf' => StatusPendaftaran::Draf,
            'tunggu' => StatusPendaftaran::DaftarTunggu,
            default => StatusPendaftaran::Dikirim,
        };
        $tahunMulai = $periode->tahunAjaran->tanggal_mulai->year;
        $pekerjaan = self::PEKERJAAN;

        $pendaftaran = Pendaftaran::query()->create([
            'nomor' => sprintf('%d-%04d', $tahunMulai, app(AmbilNomorUrut::class)->handle("pendaftaran:{$tahunMulai}")),
            'periode_ppdb_id' => $periode->id,
            'akun_id' => $wali->id,
            'diisi_oleh_id' => $wali->id,
            'jenis' => JenisPendaftaran::Ppdb,
            'tingkat_id' => SyaratUsiaPpdb::usulanTingkat($lahir, $periode->tahunAjaran)->id,
            'status' => $status,
            'nama_lengkap' => $nama,
            'nik' => '3215'.sprintf('%012d', 50000000 + $nomorAkun),
            'jenis_kelamin' => $kelamin,
            'tanggal_lahir' => $lahir->toDateString(),
            'data_formulir' => [
                'nama_panggilan' => Str::before($nama, ' '),
                'agama' => 'islam',
                'tempat_lahir' => ['Karawang', 'Bekasi', 'Cikampek', 'Rengasdengklok'][$urut % 4],
                'kewarganegaraan' => 'wni',
                'anak_ke' => $urut % 3 + 1,
                'golongan_darah' => ['A', 'B', 'O', 'AB'][$urut % 4],
                'ukuran_baju' => ['S', 'M', 'L'][$urut % 3],
                'alamat_jalan' => 'Jl. '.['Flamboyan', 'Teratai', 'Kamboja', 'Sakura'][$urut % 4].' No. '.($urut + 5),
                'alamat_rt' => (string) ($urut % 9 + 1),
                'alamat_rw' => (string) ($urut % 5 + 1),
                'kode_wilayah' => $this->desa[($urut * 11) % max(1, count($this->desa))] ?? null,
                'ayah_status' => 'hidup',
                'ayah_nama' => $wali->nama,
                'ayah_pekerjaan' => $pekerjaan[$urut % count($pekerjaan)],
                'ayah_pendidikan' => ['sma', 'd4_s1', 'smp'][$urut % 3],
                'ayah_penghasilan' => ['1_8jt_2_5jt', '2_5jt_3_5jt', '3_5jt_4_8jt'][$urut % 3],
                'ayah_no_hp' => '08561'.sprintf('%07d', 5200000 + $urut * 173),
                'ibu_status' => 'hidup',
                'ibu_nama' => self::NAMA_IBU[($urut + 5) % 20].' '.$keluarga,
                'ibu_pekerjaan' => $urut % 2 === 0 ? 'tidak_bekerja' : $pekerjaan[($urut + 2) % count($pekerjaan)],
                'ibu_pendidikan' => ['sma', 'd4_s1'][$urut % 2],
                'ibu_no_hp' => '08121'.sprintf('%07d', 6300000 + $urut * 151),
            ],
            'dikirim_pada' => $status === StatusPendaftaran::Draf ? null : now()->subDays(40 - $urut),
        ]);

        if ($status !== StatusPendaftaran::Draf) {
            RiwayatPendaftaran::query()->create(['pendaftaran_id' => $pendaftaran->id, 'status_lama' => StatusPendaftaran::Draf, 'status_baru' => $status, 'oleh_id' => $wali->id]);
        }

        // Draf pertama belum mengunggah apa pun, draf kedua baru mengunggah sebagian.
        $jumlahDokumen = $kondisi === 'draf' ? ($urut === 0 ? 0 : 2) : $periode->dokumenWajib->count();

        foreach ($periode->dokumenWajib->take($jumlahDokumen) as $jenis) {
            $berkas = $jenis->kodeBawaan() === KodeJenisDokumen::FotoAnak ? JenisBerkas::FotoAnak : JenisBerkas::DokumenPpdb;
            $lokasi = $berkas->folder().'/'.now()->format('Y/m').'/'.Str::random(40).'.jpg';
            Storage::disk($berkas->disk())->put($lokasi, $this->gambarDokumen($jenis->nama, $nama));

            DokumenPendaftaran::query()->create([
                'pendaftaran_id' => $pendaftaran->id,
                'jenis_dokumen_id' => $jenis->id,
                'berkas' => $lokasi,
                'nama_berkas_asli' => Str::slug($jenis->nama).'.jpg',
                'ukuran' => Storage::disk($berkas->disk())->size($lokasi),
                'status' => StatusDokumen::Menunggu,
            ]);
        }

        if ($status === StatusPendaftaran::Dikirim) {
            app(BuatTagihanPendaftaran::class)->handle($pendaftaran, $wali, kabari: false);
        }

        return $pendaftaran->refresh();
    }

    /**
     * Gambar JPG polos bertuliskan nama dokumen dan nama anak, dibuat dengan GD.
     */
    private function gambarDokumen(string $judul, string $nama): string
    {
        $gd = imagecreatetruecolor(400, 300);
        imagefill($gd, 0, 0, (int) imagecolorallocate($gd, 240, 240, 240));
        imagestring($gd, 5, 20, 120, strtoupper($judul), (int) imagecolorallocate($gd, 30, 64, 175));
        imagestring($gd, 4, 20, 160, $nama, (int) imagecolorallocate($gd, 80, 80, 80));
        ob_start();
        imagejpeg($gd, null, 85);

        return (string) ob_get_clean();
    }
}
