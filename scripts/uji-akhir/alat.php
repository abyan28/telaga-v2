<?php

/*
 * Alat bantu uji akhir (docs/prompt/uji-akhir.md), hanya untuk komputer pengembang.
 *
 *   php scripts/uji-akhir/alat.php siapkan   mengisi ulang database lokal dengan data contoh dan mengalihkan email ke log
 *   php scripts/uji-akhir/alat.php daftar    menyusun daftar wajib uji dari kode dan dokumen
 *   php scripts/uji-akhir/alat.php bukti     menampilkan jejak di database sebagai JSON (dibaca uji.mjs)
 *   php scripts/uji-akhir/alat.php contoh    menampilkan satu id contoh untuk setiap alamat berparameter (dibaca sapu.mjs)
 *   php scripts/uji-akhir/alat.php tutup     memulihkan database dan pengirim email seperti sebelum uji
 */

use App\Enums\Sistem\AksiLog;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

define('AKAR', str_replace('\\', '/', base_path()));
define('KERJA', AKAR.'/pengujian/uji-akhir');

if (! app()->environment('local') || ! in_array(config('database.connections.'.config('database.default').'.host'), ['127.0.0.1', 'localhost'], true)) {
    berhenti('Alat ini hanya untuk komputer pengembang (APP_ENV=local dan database lokal).');
}

match ($argv[1] ?? '') {
    'siapkan' => siapkan(),
    'daftar' => daftar(),
    'bukti' => print json_encode(bukti(), JSON_UNESCAPED_UNICODE),
    'contoh' => print json_encode(contoh(), JSON_UNESCAPED_UNICODE),
    'tutup' => tutup(),
    default => berhenti('Perintah: siapkan | daftar | bukti | contoh | tutup'),
};

/** Menghentikan alat dengan pesan galat. */
function berhenti(string $pesan): never
{
    fwrite(STDERR, $pesan.PHP_EOL);
    exit(1);
}

/** Menjalankan satu perintah terminal dan berhenti bila gagal. */
function jalankan(string $perintah): void
{
    echo "> $perintah".PHP_EOL;
    passthru($perintah, $kode);

    if ($kode !== 0) {
        berhenti("Gagal (kode $kode): $perintah");
    }
}

/** Keadaan uji yang disimpan antarperintah. */
function keadaan(): array
{
    $berkas = KERJA.'/keadaan.json';

    return is_file($berkas) ? json_decode((string) file_get_contents($berkas), true) : [];
}

/** Menyimpan keadaan uji. */
function simpanKeadaan(array $isi): void
{
    file_put_contents(KERJA.'/keadaan.json', json_encode($isi, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

/** Mencadangkan (`simpan`) atau memulihkan (`muat`) database lokal ke atau dari satu berkas SQL. */
function database(string $arah, string $berkas): void
{
    $db = config('database.connections.'.config('database.default'));
    $muat = $arah === 'muat';
    $alat = glob('C:/laragon/bin/mysql/*/bin/'.($muat ? 'mysql.exe' : 'mysqldump.exe'))[0] ?? berhenti('mysql atau mysqldump Laragon tidak ditemukan.');
    putenv('MYSQL_PWD='.$db['password']);
    $perintah = sprintf('"%s" --host=%s --port=%s --user=%s %s %s %s "%s"', $alat, $db['host'], $db['port'], $db['username'],
        $muat ? '--default-character-set=utf8mb4' : '--single-transaction --default-character-set=utf8mb4 --add-drop-table',
        $db['database'], $muat ? '<' : '>', $berkas);
    passthru($perintah, $kode);

    if ($kode !== 0) {
        berhenti("Gagal $arah database (kode $kode): $berkas");
    }

    echo "Database {$db['database']}: $arah $berkas".PHP_EOL;
}

/** Mengganti nilai MAIL_MAILER di .env, lalu memastikan aplikasi benar-benar memakainya. */
function aturPengirimEmail(string $nilai): void
{
    $env = (string) file_get_contents(AKAR.'/.env');
    $baru = preg_replace('/^MAIL_MAILER=[^\r\n]*/m', "MAIL_MAILER=$nilai", $env, 1, $jumlah);

    if ($jumlah !== 1) {
        berhenti('Baris MAIL_MAILER tidak ditemukan di .env.');
    }

    file_put_contents(AKAR.'/.env', $baru);
    jalankan('php artisan config:clear');
    // Proses ini masih memegang nilai lama, jadi nilai barunya dibaca dari proses baru yang bersih.
    putenv('MAIL_MAILER');
    unset($_ENV['MAIL_MAILER'], $_SERVER['MAIL_MAILER']);
    $terpakai = trim((string) shell_exec('php artisan config:show mail.default --no-ansi'));

    if (! preg_match('/'.preg_quote($nilai, '/').'$/', $terpakai)) {
        berhenti("MAIL_MAILER di .env sudah $nilai, tetapi aplikasi masih melaporkan '$terpakai'. Periksa variabel lingkungan terminal.");
    }

    echo "Pengirim email sekarang: $nilai".PHP_EOL;
}

/** Mencadangkan database, mengalihkan email ke log, lalu mengisi database dengan data contoh. Hanya sekali. */
function siapkan(): void
{
    $keadaan = keadaan();

    if (in_array($keadaan['tahap'] ?? '', ['berjalan', 'ditutup'], true)) {
        berhenti('Persiapan sudah pernah selesai. Jangan diulang, karena akan menghapus hasil uji. Lanjutkan dengan: node scripts/uji-akhir/uji.mjs lanjut');
    }

    foreach (['layar', 'unduhan', 'lembar', 'skrip', 'bahan'] as $map) {
        is_dir(KERJA."/$map") || mkdir(KERJA."/$map", 0777, true);
    }

    chdir(AKAR);
    $cadangan = KERJA.'/sebelum-uji.sql';
    $lama = AKAR.'/pengujian/uji-total/telaga-sebelum-uji.sql';

    // Uji pertama sudah mengubah database, jadi cadangan yang dipakai ialah yang dibuat sebelum uji pertama itu.
    if (! is_file($cadangan)) {
        is_file($lama) ? copy($lama, $cadangan) : database('simpan', $cadangan);
    }

    if (filesize($cadangan) < 1_000_000) {
        berhenti("Cadangan database terlalu kecil, persiapan dihentikan: $cadangan");
    }

    if (! isset($keadaan['mail_asal'])) {
        preg_match('/^MAIL_MAILER=([^\r\n]*)/m', (string) file_get_contents(AKAR.'/.env'), $cocok);
        simpanKeadaan($keadaan = ['tahap' => 'disiapkan', 'mail_asal' => trim($cocok[1] ?? 'smtp')]);
    }

    aturPengirimEmail('log');

    if (is_file(AKAR.'/public/hot')) {
        unlink(AKAR.'/public/hot');
    }

    if (is_file(AKAR.'/storage/logs/laravel.log')) {
        rename(AKAR.'/storage/logs/laravel.log', KERJA.'/laravel-sebelum-uji-'.now()->format('Ymd-His').'.log');
    }

    jalankan('php artisan migrate:fresh --seed --force');
    jalankan('php artisan telaga:muat-wilayah');

    foreach (['DataUjiBanyakSeeder', 'UjiRaporContohSeeder', 'UjiSitusContohSeeder'] as $seeder) {
        jalankan("php artisan db:seed --class=$seeder --force");
    }

    is_dir(AKAR.'/public/storage') || jalankan('php artisan storage:link');
    jalankan('php artisan cache:clear');
    jalankan('npm run build');

    // Sisa percobaan sebelum uji ini tidak boleh ikut dihitung sebagai bukti.
    foreach (['jejak.jsonl', 'buku.json', 'sapu.json', 'akun.json'] as $sisa) {
        is_file(KERJA."/$sisa") && unlink(KERJA."/$sisa");
    }

    DB::table('notifications')->update(['created_at' => now()->subMinutes(5)]);
    simpanKeadaan([...$keadaan, 'tahap' => 'berjalan', 'mulai' => now()->toDateTimeString(), 'log_awal' => (int) DB::table('log_aktivitas')->max('id')]);
    daftar();
    echo 'Persiapan selesai.'.PHP_EOL;
}

/** Menyimpan database hasil uji, memulihkan database semula, lalu mengembalikan pengirim email. */
function tutup(): void
{
    $keadaan = keadaan();

    if (! isset($keadaan['mail_asal'])) {
        berhenti('Uji belum pernah disiapkan, tidak ada yang dikembalikan.');
    }

    // Menutup sebelum waktunya menghapus kemajuan uji. --paksa hanya dipakai atas permintaan pemilik projek.
    if (($keadaan['tahap'] ?? '') === 'berjalan' && empty($keadaan['lolos']) && ! in_array('--paksa', $GLOBALS['argv'], true)) {
        berhenti('Uji belum lolos pemeriksaan akhir. Jalankan dulu: node scripts/uji-akhir/uji.mjs selesai');
    }

    chdir(AKAR);
    jalankan('php artisan queue:restart');

    if (($keadaan['tahap'] ?? '') === 'berjalan') {
        database('simpan', KERJA.'/sesudah-uji.sql');
    }

    database('muat', KERJA.'/sebelum-uji.sql');
    DB::purge();

    // Email uji yang masih antre tidak boleh ikut terkirim setelah pengirim aslinya dipasang lagi.
    if (($sisa = DB::table('jobs')->count()) > 0) {
        berhenti("Masih ada $sisa pekerjaan di antrean. Pengirim email TIDAK dikembalikan. Laporkan ini ke pemilik projek.");
    }

    jalankan('php artisan cache:clear');
    aturPengirimEmail($keadaan['mail_asal']);
    simpanKeadaan([...$keadaan, 'tahap' => 'ditutup', 'ditutup' => now()->toDateTimeString()]);
    echo 'Database semula dipulihkan dan pengirim email dikembalikan ke '.$keadaan['mail_asal'].'.'.PHP_EOL;
}

/** Jejak nyata di database sejak uji dimulai: kode log, jenis notifikasi, dan subjek email. */
function bukti(): array
{
    $keadaan = keadaan();
    $log = DB::table('log_aktivitas')->where('id', '>', (int) ($keadaan['log_awal'] ?? 0));
    $catatan = AKAR.'/storage/logs/laravel.log';
    $subjek = [];

    if (is_file($catatan)) {
        preg_match_all('/^Subject: (.+(?:\R[ \t].+)*)/m', (string) file_get_contents($catatan), $cocok);

        foreach ($cocok[1] as $satu) {
            $teks = (string) iconv_mime_decode($satu, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
            $subjek[$teks] = ($subjek[$teks] ?? 0) + 1;
        }
    }

    return [
        'mulai' => $keadaan['mulai'] ?? null,
        'tahap' => $keadaan['tahap'] ?? null,
        'log' => (clone $log)->selectRaw('aksi, count(*) n')->groupBy('aksi')->pluck('n', 'aksi')->all(),
        'notifikasi' => DB::table('notifications')->where('created_at', '>=', $keadaan['mulai'] ?? now())->selectRaw('type, count(*) n')->groupBy('type')->pluck('n', 'type')->all(),
        'subjek' => $subjek,
        'gagal_antre' => DB::table('failed_jobs')->count(),
    ];
}

/** Id contoh untuk alamat berparameter, dipilih yang isinya paling banyak. */
function contoh(): array
{
    $id = fn (string $tabel, ?Closure $saring = null): ?int => DB::table($tabel)->when($saring, $saring)->orderBy('id')->value('id');
    $akun = fn (string $username): int => (int) DB::table('akun')->where('username', $username)->value('id');

    return [
        'staf/murid/{record}' => [$id('murid', fn ($k) => $k->where('status', 'aktif'))],
        'staf/murid/{record}/ubah' => [$id('murid', fn ($k) => $k->where('status', 'aktif'))],
        'staf/pegawai/{record}' => [$id('pegawai', fn ($k) => $k->whereNotNull('akun_id'))],
        'staf/berita/{record}/ubah' => [$id('berita')],
        'berita/{slug}' => [DB::table('berita')->where('status', 'terbit')->orderBy('id')->value('slug')],
        'staf/isi-rapor/{rapor}' => [$id('rapor', fn ($k) => $k->where('jenis', 'utama'))],
        'staf/pembayaran/daftar-pembayaran/{record}/verifikasi' => [$id('pembayaran', fn ($k) => $k->where('status', 'menunggu_verifikasi'))],
        // Satu contoh untuk setiap status, karena tombol dan isinya berbeda.
        'staf/ppdb/pendaftaran/{record}' => DB::table('pendaftaran')->where('status', '!=', 'draf')->groupBy('status')->selectRaw('min(id) id')->pluck('id')->all(),
        'staf/surat/jenis/{record}/ubah' => [$id('jenis_surat')],
        'staf/surat/keluar/{record}' => DB::table('surat')->groupBy('status')->selectRaw('min(id) id')->pluck('id')->all(),
        'staf/surat/keluar/{record}/ubah' => [$id('surat', fn ($k) => $k->where('status', 'draf'))],
        'unduhan' => contohUnduhan($id),
        'portal/data-tambahan/{murid}' => [(int) DB::table('wali_murid')->where('akun_id', $akun('wali'))->value('murid_id')],
        'portal/pendaftaran/{pendaftaran}' => [$id('pendaftaran', fn ($k) => $k->where('akun_id', $akun('calonwali5')))],
        'portal/pengumuman/{pengumuman}' => [DB::table('penerima_pengumuman')->where('akun_id', $akun('wali'))->value('pengumuman_id')],
        'ppdb/formulir/{pendaftaran}' => [$id('pendaftaran', fn ($k) => $k->where('akun_id', $akun('calonwali6')))],
        'ppdb/formulir/{pendaftaran}/betulkan' => [$id('pendaftaran', fn ($k) => $k->where('status', 'dikirim'))],
    ];
}

/**
 * Alamat unduhan dan berkas privat dengan id yang benar-benar ada, untuk menguji penolakannya di setiap peran.
 *
 * @return list<string>
 */
function contohUnduhan(Closure $id): array
{
    $tahun = $id('tahun_ajaran', fn ($k) => $k->where('status', 'aktif'));
    $semester = $id('semester', fn ($k) => $k->where('tahun_ajaran_id', $tahun));
    $kelas = $id('kelas', fn ($k) => $k->where('tahun_ajaran_id', $tahun));
    $bulan = now()->format('Y-m');
    $alamat = ["/unduh/contoh-rapor/$tahun", "/unduh/contoh-rapor/$tahun/hafalan/1", "/unduh/rapor-kelas/$kelas/$semester", "/unduh/buku-induk/$tahun", "/unduh/rekap-absensi/pdf?kelas=$kelas&periode=$bulan", "/unduh/rekap-absensi-pegawai/pdf?bulan=$bulan", '/cetak/pembagian-tabungan'];

    foreach (['kas', 'tabungan', 'tunggakan'] as $laporan) {
        $alamat[] = "/unduh/laporan-keuangan/$laporan/pdf?bulan=$bulan";
    }

    $milik = [
        '/kuitansi/%d' => $id('pembayaran', fn ($k) => $k->where('status', 'sah')),
        '/unduh/rapor/%d' => $id('rapor', fn ($k) => $k->where('status', 'terbit')) ?? $id('rapor'),
        '/portal/rapor/%d/pdf' => $id('rapor', fn ($k) => $k->where('status', 'terbit')) ?? $id('rapor'),
        '/unduh/surat/%d/pdf' => $id('surat'), '/unduh/surat/%d/word' => $id('surat', fn ($k) => $k->where('status', 'terbit')), '/unduh/jenis-surat/%d/pratinjau' => $id('jenis_surat'),
        '/berkas/bukti_transfer/%d' => $id('pembayaran', fn ($k) => $k->whereNotNull('bukti')),
        '/berkas/dokumen_ppdb/%d' => $id('dokumen_pendaftaran'), '/berkas/foto_kegiatan/%d' => $id('foto_kegiatan'),
        '/berkas/foto_anak/%d' => $id('murid', fn ($k) => $k->whereNotNull('foto')), '/berkas/foto_pegawai/%d' => $id('pegawai', fn ($k) => $k->whereNotNull('foto')),
        '/berkas/lampiran_pengajuan/%d' => $id('pengajuan_izin', fn ($k) => $k->whereNotNull('lampiran')), '/berkas/lampiran_pengumuman/%d' => $id('lampiran_pengumuman'),
        '/berkas/pindaian_surat/%d' => $id('surat', fn ($k) => $k->whereNotNull('pindaian')), '/berkas/nota_kas/%d' => $id('transaksi_kas', fn ($k) => $k->whereNotNull('nota')),
        '/berkas/tanda_tangan/%d' => 1, '/berkas/stempel/%d' => 1,
    ];

    foreach ($milik as $pola => $satu) {
        if ($satu !== null) {
            $alamat[] = sprintf($pola, $satu);
        }
    }

    return $alamat;
}

/** Menyusun pengujian/uji-akhir/daftar.json: halaman, tombol, kode log, notifikasi, skenario, aturan, dan kalimat. */
function daftar(): void
{
    $butir = [...butirSkenario(), ...butirTombol(), ...butirLog(), ...butirNotifikasi(), ...butirUnduhan(), ...butirAturan(), ...butirKalimat()];
    $kode = array_column($butir, 'kode');
    $kembar = array_diff_assoc($kode, array_unique($kode));

    if ($kembar !== []) {
        berhenti('Kode kembar: '.implode(', ', $kembar));
    }

    is_dir(KERJA) || mkdir(KERJA, 0777, true);
    file_put_contents(KERJA.'/daftar.json', json_encode(['halaman' => daftarHalaman(), 'butir' => $butir], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    echo 'Daftar wajib: '.json_encode(array_count_values(array_column($butir, 'jenis'))).', halaman: '.count(daftarHalaman()).PHP_EOL;
}

/** Paket kerja untuk satu bagian kode, misalnya `Keuangan/Tagihan`. */
function paket(string $kunci): string
{
    [$modul, $nama] = explode('/', $kunci);
    $portal = $modul === 'portal';

    return match (true) {
        $portal && str_contains($nama, 'notifikasi') => 'L',
        $portal && str_starts_with($nama, 'sistem'), in_array($nama, ['Profil', 'AkunStaf', 'Peran', 'EmailGagal', 'LogAktivitas'], true) => 'A',
        $modul === 'Beranda', in_array($nama, ['Pengaturan', 'TandaTanganStempel'], true) => 'B',
        $modul === 'Kesiswaan', $portal && str_starts_with($nama, 'wali') => 'C',
        $modul === 'Ppdb', $portal && str_starts_with($nama, 'ppdb') => 'D',
        in_array($nama, ['JenisTagihan', 'Tagihan', 'Penagihan', 'KeringananMurid', 'Pembayaran', 'Pengembalian', 'RekapTunggakan', 'ImporTunggakan', 'keuangan.unggah-bukti-wali', 'keuangan.tagihan-wali'], true) => 'E',
        $modul === 'Keuangan', $portal && str_starts_with($nama, 'keuangan') => 'F',
        $modul === 'Pengumuman', $portal && (str_starts_with($nama, 'absensi') || str_starts_with($nama, 'pengumuman')),
        in_array($nama, ['AbsensiKelasHarian', 'RekapAbsensiKelas', 'HariLibur', 'PengajuanIzin', 'AbsensiBelumDiisi'], true) => 'G',
        $modul === 'Rapor', $portal && str_starts_with($nama, 'rapor') => 'H',
        $nama === 'Pegawai', $modul === 'Absensi' => 'I',
        $modul === 'Surat' => 'J',
        default => 'L',
    };
}

/** Setiap tombol dan formulir yang dibuat di kode, beserta bukti yang wajib terekam. */
function butirTombol(): array
{
    $hasil = [];
    $tambah = function (string $kunci, string $nama, string $label, string $sifat, array $perlu) use (&$hasil): void {
        $kode = "T:$kunci#$nama";
        $hasil[$kode] ??= ['kode' => $kode, 'paket' => paket($kunci), 'jenis' => 'tombol', 'teks' => "$label ($nama) di $kunci", 'label' => $label, 'sifat' => $sifat, 'perlu' => $perlu];
    };
    $berhalaman = ['Kesiswaan/Murid', 'Beranda/Berita', 'Surat/JenisSurat', 'Surat/Surat'];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(AKAR.'/app/Filament', FilesystemIterator::SKIP_DOTS)) as $berkas) {
        $letak = str_replace('\\', '/', substr((string) $berkas, strlen(AKAR.'/app/Filament/')));

        if (! preg_match('#^(?:Resources|Pages)/([A-Za-z]+)/([A-Za-z]+)#', $letak, $bagian) || $bagian[2] === 'HalamanImporSaldoAwal') {
            continue;
        }

        $kunci = "$bagian[1]/$bagian[2]";
        $isi = (string) file_get_contents((string) $berkas);
        preg_match_all('/\b((?:Bulk|Create|Edit|Delete|View)?Action)::make\(([^)]*)\)/', $isi, $cocok, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);

        foreach ($cocok as $i => $satu) {
            $awal = $satu[0][1];
            $blok = substr($isi, $awal, ($cocok[$i + 1][0][1] ?? strlen($isi)) - $awal);
            $blok = (string) preg_split('/\n    (?:\/\*\*|public|private|protected)/', $blok)[0];
            $bawaan = ['CreateAction' => 'create', 'EditAction' => 'edit', 'DeleteAction' => 'delete', 'ViewAction' => 'view'][$satu[1][0]] ?? null;
            $nama = preg_match("/^'(\w+)'$/", trim($satu[2][0]), $n) ? $n[1] : $bawaan;

            if ($nama === null) {
                continue;
            }

            $label = preg_match("/->label\('([^']+)'\)/", $blok, $l) ? $l[1] : ['create' => 'Tambah', 'edit' => 'Ubah', 'delete' => 'Hapus', 'view' => 'Lihat'][$nama] ?? $nama;
            $tautan = str_contains($blok, '->url(') && ! str_contains($blok, '->action(') || $nama === 'view' && $kunci !== 'Sistem/LogAktivitas'
                || in_array($nama, ['create', 'edit'], true) && in_array($kunci, $berhalaman, true);

            if (preg_match("/->submit\('(\w+)'\)/", $blok, $s)) {
                $tambah($kunci, $s[1], $label, 'formulir', ['tolak', 'berhasil']);
            } elseif ($tautan) {
                $tambah($kunci, $nama, $label, 'tautan', ['klik']);
            } elseif (in_array($nama, ['create', 'edit'], true) || preg_match('/->(?:schema|form)\(/', $blok) && preg_match('/required\(|min(?:Value|Length)\(/', $blok)) {
                $tambah($kunci, $nama, $label, 'isian', ['tolak', 'berhasil']);
            } elseif ($nama === 'view' || str_contains($blok, '->modalContent(') && ! str_contains($blok, '->action(') || preg_match('/->modalSubmitAction\(false\)/', $blok)) {
                $tambah($kunci, $nama, $label, 'lihat', ['buka']);
            } elseif ($nama === 'delete' || preg_match('/requiresConfirmation\(|->(?:schema|form)\(|modalHeading\(/', $blok)) {
                $tambah($kunci, $nama, $label, 'konfirmasi', ['buka', 'berhasil']);
            } else {
                $tambah($kunci, $nama, $label, 'langsung', ['berhasil']);
            }
        }

        preg_match_all("/(?:self::|this->)(aksi(?:Alasan|Status|Unggah|Hapus))\('(\w+)', '([^']+)'/", $isi, $tidakLangsung, PREG_SET_ORDER);

        foreach ($tidakLangsung as [, $pembuat, $nama, $label]) {
            $berisian = in_array($pembuat, ['aksiAlasan', 'aksiUnggah'], true);
            $tambah($kunci, $nama, $label, $berisian ? 'isian' : 'konfirmasi', $berisian ? ['tolak', 'berhasil'] : ['buka', 'berhasil']);
        }
    }

    // Formulir dan tombol di luar pola aksi Filament. Tanda `!` berarti cukup berhasil, tanpa penolakan.
    $lain = [
        'Kesiswaan/Murid' => ['create', 'save', 'ajukanKeringanan', 'ringankanTunggakan', 'unggah_kartu_keluarga', 'unggah_akta_kelahiran'],
        'Beranda/Berita' => ['save'],
        'Surat/JenisSurat' => ['save'],
        'Surat/Surat' => ['save'],
        'Absensi/AbsenSaya' => ['absen'],
        'Keuangan/TransaksiKas' => ['catatMasuk', 'catatKeluar'],
        'Kesiswaan/ImporMurid' => ['!batalkan'],
        'Keuangan/ImporTunggakan' => ['!unduhTemplate', '!simpan', '!batalkan'],
        'Keuangan/ImporSaldoTabungan' => ['!unduhTemplate', '!simpan', '!batalkan'],
        'portal/absensi.absensi-wali' => ['!pilihAnak', '!bulanSebelumnya', '!bulanBerikutnya', '!batalkan'],
        'portal/absensi.ajukan-izin-wali' => ['kirim'],
        'portal/beranda.beranda-wali' => ['!pilihAnak'],
        'portal/keuangan.tabungan-wali' => ['!pilihAnak'],
        'portal/keuangan.tagihan-wali' => ['!pilihAnak'],
        'portal/keuangan.unggah-bukti-wali' => ['kirim'],
        'portal/rapor.rapor-wali' => ['!pilihAnak'],
        'portal/ppdb.daftar-akun-ppdb' => ['kirim'],
        'portal/ppdb.formulir-pendaftaran' => ['kirim', '!simpanDraf', '!hapus', 'simpanPembetulan'],
        'portal/sistem.login' => ['masuk'],
        'portal/sistem.aktivasi' => ['aktifkan'],
        'portal/sistem.lupa-kata-sandi' => ['kirim'],
        'portal/sistem.atur-ulang-kata-sandi' => ['simpan'],
        'portal/sistem.konfirmasi-email' => ['!konfirmasi'],
        'portal/sistem.akun-portal' => ['gantiUsername', 'gantiKataSandi', 'gantiEmail', 'keluarDariPerangkatLain'],
        'portal/sistem.daftar-notifikasi' => ['!buka', '!tandaiSemua'],
        'portal/sistem.lonceng-notifikasi' => ['!buka', '!tandaiSemua'],
        'portal/wali.data-tambahan-murid' => ['simpan', '!hitungJarak'],
    ];

    foreach ($lain as $kunci => $daftarNama) {
        foreach ($daftarNama as $nama) {
            $bersih = ltrim($nama, '!');
            // Halaman tambah dan ubah memakai nama yang sama dengan tautannya, jadi formulirnya diberi nama sendiri.
            $hasilKode = isset($hasil["T:$kunci#$bersih"]) && $hasil["T:$kunci#$bersih"]['sifat'] === 'tautan' ? "$bersih:kirim" : $bersih;
            $tambah($kunci, $hasilKode, $bersih, $nama === $bersih ? 'formulir' : 'langsung', $nama === $bersih ? ['tolak', 'berhasil'] : ['berhasil']);
        }
    }

    foreach (['Beranda/Berita', 'Surat/JenisSurat', 'Surat/Surat'] as $kunci) {
        $tambah($kunci, 'create:kirim', 'Simpan data baru', 'formulir', ['tolak', 'berhasil']);
    }

    // Keringanan memakai pembuat aksi bersama (app/Filament/Resources/Keuangan/KeringananMurid/AksiKeringanan.php),
    // sudah terdaftar dari berkasnya. Di bawah ini tombol yang isiannya selalu lolos, sehingga tidak dapat ditolak dari layar.
    foreach (['T:Rapor/PengisianRapor#ajukanSemua', 'T:Keuangan/KeringananMurid#setujui', 'T:Keuangan/KeringananMurid#setujuiCabut'] as $kode) {
        if (isset($hasil[$kode])) {
            $hasil[$kode]['perlu'] = ['berhasil'];
        }
    }

    return array_values($hasil);
}

/** Setiap kode log aktivitas. Semuanya harus muncul di database selama uji. */
function butirLog(): array
{
    $diLuarUji = ['wilayah.muat', 'akun.admin_dibuat'];

    return array_values(array_map(
        fn (AksiLog $aksi): array => ['kode' => 'L:'.$aksi->value, 'paket' => 'S', 'jenis' => 'log', 'teks' => 'Kejadian "'.$aksi->label().'" tercatat di Log Aktivitas'],
        array_filter(AksiLog::cases(), fn (AksiLog $aksi): bool => ! in_array($aksi->value, $diLuarUji, true)),
    ));
}

/** Setiap notifikasi dan email yang dapat dikirim sistem. */
function butirNotifikasi(): array
{
    $subjek = ['AkunSudahAda' => 'sudah punya akun', 'AkunDinonaktifkan' => 'sedang nonaktif', 'TautanAktivasi' => 'Aktifkan akun', 'TautanAturUlangKataSandi' => 'Atur ulang kata sandi', 'TautanGantiEmail' => 'Konfirmasi email baru'];
    $hasil = [];

    foreach (glob(AKAR.'/app/Notifications/*/*.php') ?: [] as $berkas) {
        $nama = basename($berkas, '.php');
        $kelas = 'App\\Notifications\\'.basename(dirname($berkas)).'\\'.$nama;

        // Dua yang dilewati memakai subjek buatan pengguna atau sama dengan TautanAktivasi; keduanya diuji lewat skenario.
        if (! class_exists($kelas) || (new ReflectionClass($kelas))->isAbstract() || in_array($nama, ['TautanAktivasiMassal', 'PengumumanBaru'], true)) {
            continue;
        }

        $hasil[] = ['kode' => "N:$nama", 'paket' => 'S', 'jenis' => 'notifikasi', 'teks' => "Notifikasi atau email $nama benar-benar terkirim", 'kelas' => $kelas, 'subjek' => $subjek[$nama] ?? null];
    }

    return $hasil;
}

/** Skenario dari scripts/uji-akhir/skenario.md dan docs/skenario-uji.md. */
function butirSkenario(): array
{
    $hasil = [];
    preg_match_all('/^\| ([A-S]\d+) \| (.+?) \| (.+?) \|\s*$/m', (string) file_get_contents(__DIR__.'/skenario.md'), $cocok, PREG_SET_ORDER);

    foreach ($cocok as [, $kode, $langkah, $harapan]) {
        $hasil[] = ['kode' => "S:$kode", 'paket' => $kode[0], 'jenis' => 'skenario', 'teks' => $langkah, 'harapan' => $harapan];
    }

    // Skenario untuk pemilik projek ikut diuji, kecuali bagian K yang baru berlaku setelah pemasangan.
    $pindah = ['A' => 'A', 'B' => 'A', 'C' => 'C', 'D' => 'E', 'E' => 'H', 'F' => 'G', 'G' => 'L', 'H' => 'D', 'I' => 'B', 'J' => 'Q'];
    preg_match_all('/^### ([A-J]\d+[a-c]?)\. (.+)$/m', (string) file_get_contents(AKAR.'/docs/skenario-uji.md'), $lama, PREG_SET_ORDER);

    foreach ($lama as [, $kode, $judul]) {
        $judul = trim((string) preg_replace('/\[done\]|💻|📱/u', '', $judul));
        $hasil[] = ['kode' => "U:$kode", 'paket' => $pindah[$kode[0]], 'jenis' => 'skenario', 'teks' => "Jalankan skenario $kode di docs/skenario-uji.md ($judul), termasuk Versi gagal bila ada", 'harapan' => 'Sesuai bagian Seharusnya di skenario itu'];
    }

    return $hasil;
}

/** Setiap butir dan baris tabel aturan di docs/alur-dan-aturan.md. */
function butirAturan(): array
{
    $paket = [1 => 'M', 2 => 'L', 3 => 'A', 4 => 'C', 5 => 'D', 6 => 'E', 7 => 'F', 8 => 'G', 9 => 'H', 10 => 'I', 11 => 'J', 12 => 'L', 13 => 'B'];
    $hasil = [];
    $bagian = $nomor = 0;
    $judul = '';
    $kepala = false;

    foreach (file(AKAR.'/docs/alur-dan-aturan.md', FILE_IGNORE_NEW_LINES) ?: [] as $i => $baris) {
        if (preg_match('/^## (\d+)\./', $baris, $c)) {
            $bagian = (int) $c[1];
            $nomor = 0;
        } elseif (preg_match('/^### (.+)/', $baris, $c)) {
            $judul = $c[1];
        }

        $tabel = str_starts_with($baris, '|');

        if ($bagian === 0 || ! $tabel && ! preg_match('/^\s*(?:-|\d+\.) /', $baris)) {
            $kepala = false;

            continue;
        }

        // Baris judul tabel dan garis pemisahnya bukan aturan.
        if ($tabel && (! $kepala || str_contains($baris, '|---'))) {
            $kepala = true;

            continue;
        }

        $teks = trim($baris);
        $teks = mb_strlen($teks) > 700 ? mb_substr($teks, 0, 700).'…' : $teks;
        $hasil[] = ['kode' => sprintf('R:%d.%02d', $bagian, ++$nomor), 'paket' => $paket[$bagian], 'jenis' => 'aturan', 'teks' => "[$judul, baris ".($i + 1)."] $teks"];
    }

    return $hasil;
}

/** Setiap berkas yang dapat diunduh. Isi dan tata letaknya wajib dilihat lewat lembar periksa. */
function butirUnduhan(): array
{
    $berkas = [
        'rapor-terbit-staf' => 'PDF rapor Terbit satu murid dari panel staf', 'rapor-terbit-wali' => 'PDF rapor yang sama dari portal wali (isinya harus sama)',
        'rapor-draf' => 'PDF rapor yang belum terbit (bertanda pratinjau)', 'hafalan-terbit-staf' => 'PDF rapor hafalan Terbit dari panel staf', 'hafalan-terbit-wali' => 'PDF rapor hafalan dari portal wali',
        'rapor-kelas' => 'PDF rapor satu kelas (dibuat lewat antrean)', 'buku-induk-satu-sisi' => 'PDF Buku Induk cetak satu sisi', 'buku-induk-bolak-balik' => 'PDF Buku Induk cetak bolak-balik',
        'contoh-rapor' => 'PDF Lihat Contoh Rapor', 'contoh-hafalan-a' => 'PDF contoh rapor hafalan Kelompok A', 'contoh-hafalan-b' => 'PDF contoh rapor hafalan Kelompok B',
        'surat-draf' => 'PDF surat Draf (bercap DRAF, tanpa tanda tangan dan stempel)', 'surat-terbit' => 'PDF surat Terbit (bernomor, bertanda tangan dan stempel)', 'surat-batal' => 'PDF surat Dibatalkan (bercap DIBATALKAN)',
        'surat-word' => 'Word surat Terbit', 'surat-f4' => 'PDF surat berkertas F4', 'pratinjau-jenis-surat' => 'PDF pratinjau jenis surat',
        'kuitansi-staf' => 'PDF kuitansi dari panel staf', 'kuitansi-wali' => 'PDF kuitansi dari portal wali', 'kuitansi-banyak' => 'PDF kuitansi pembayaran untuk beberapa tagihan dan dua anak', 'tanda-terima' => 'PDF tanda terima pembagian tabungan',
        'laporan-kas-pdf' => 'PDF Laporan Kas', 'laporan-kas-excel' => 'Excel Laporan Kas', 'laporan-tabungan-pdf' => 'PDF Laporan Tabungan', 'laporan-tabungan-excel' => 'Excel Laporan Tabungan',
        'rekap-tunggakan-pdf' => 'PDF Rekap Tunggakan', 'rekap-tunggakan-excel' => 'Excel Rekap Tunggakan', 'rekap-absensi-pdf' => 'PDF Rekap Absensi murid', 'rekap-absensi-excel' => 'Excel Rekap Absensi murid',
        'rekap-pegawai-pdf' => 'PDF Rekap Absensi Pegawai', 'rekap-pegawai-excel' => 'Excel Rekap Absensi Pegawai',
        'emis' => 'Excel Ekspor untuk EMIS', 'daftar-gtk' => 'Excel Daftar GTK', 'papan-data' => 'Excel Papan Data',
        'template-murid' => 'Template impor murid', 'template-tunggakan' => 'Template impor tunggakan', 'template-saldo' => 'Template impor saldo awal tabungan',
        'lampiran-pengumuman' => 'Lampiran pengumuman dari portal wali', 'nota-kas' => 'Foto nota catatan kas',
    ];

    // Tombol "Unduh tabel ini" dan "Unduh data lengkap" dibaca dari pemasangan bilah alat setiap tabel.
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(AKAR.'/app/Filament', FilesystemIterator::SKIP_DOTS)) as $satu) {
        if (preg_match("/Datatable::MODE_\\w+, '([\\w-]+)'(.*)/", (string) file_get_contents((string) $satu), $c)) {
            $berkas["tabel-$c[1]"] = "Excel \"Unduh tabel ini\" dari tabel $c[1], dengan satu filter, tab, pencarian, atau urutan yang aktif";

            if (str_contains($c[2], 'new DataLengkap')) {
                $berkas["lengkap-$c[1]"] = "Excel \"Unduh data lengkap\" dari tabel $c[1], semua lembarnya";
            }
        }
    }

    return array_map(fn (string $kode, string $teks): array => ['kode' => "D:$kode", 'paket' => 'N', 'jenis' => 'unduhan', 'teks' => $teks], array_keys($berkas), $berkas);
}

/** Setiap baris tabel istilah dan kalimat yang sudah disepakati di docs/diskusi-temuan.md. */
function butirKalimat(): array
{
    $hasil = [];
    $awalan = null;
    $nomor = 0;

    foreach (file(AKAR.'/docs/diskusi-temuan.md', FILE_IGNORE_NEW_LINES) ?: [] as $baris) {
        if (preg_match('/^\*\*(Istilah|Kalimat) yang diganti/', $baris, $c)) {
            $awalan = $c[1];
            $nomor = 0;
        } elseif ($awalan !== null && $baris !== '' && ! str_starts_with($baris, '|')) {
            $awalan = null;
        } elseif ($awalan !== null && preg_match('/^\| (?!-)(.+?) \| (.+?) \|$/', $baris, $c) && ! in_array($c[1], ['Sekarang', 'Tempat'], true)) {
            $hasil[] = $awalan === 'Kalimat'
                ? ['kode' => sprintf('K:kalimat-%02d', ++$nomor), 'paket' => 'O', 'jenis' => 'kalimat', 'teks' => "Di \"$c[1]\" tertulis persis: $c[2]"]
                : ['kode' => sprintf('K:istilah-%02d', ++$nomor), 'paket' => 'O', 'jenis' => 'kalimat', 'teks' => "Istilah lama \"$c[1]\" tidak tersisa di layar, email, PDF, Excel, dan Word. Gantinya: $c[2]"];
        }
    }

    return $hasil;
}

/** Setiap alamat halaman (bukan unduhan) beserta akun yang dipakai untuk memeriksa tampilannya. */
function daftarHalaman(): array
{
    $hasil = [];
    $milikGuru = ['staf/absen-saya', 'staf/absensi-kelas', 'staf/tabungan/setoran-kelas', 'staf/isi-rapor/{rapor}', 'staf/pengisian-rapor', 'staf/pengukuran', 'staf/foto-kegiatan', 'staf/kokurikuler-kelas', 'staf/pemeriksaan-kesehatan', 'staf/pengajuan-ketidakhadiran'];

    foreach (Route::getRoutes() as $rute) {
        $uri = $rute->uri();

        if (! in_array('GET', $rute->methods(), true) || in_array('POST', $rute->methods(), true)
            || preg_match('#^(_|livewire|filament|storage|up$|unduh|berkas|kuitansi|cetak|portal/rapor/|komponen)#', $uri)) {
            continue;
        }

        $hasil[] = ['uri' => $uri, 'akun' => match (true) {
            in_array($uri, $milikGuru, true) => 'guru',
            $uri === 'staf/rapor-hafalan' => 'guru2',
            str_starts_with($uri, 'staf/persetujuan-rapor') => 'kepala',
            str_starts_with($uri, 'staf') => 'admin',
            $uri === 'ppdb/formulir/{pendaftaran}' => 'calonwali6',
            str_ends_with($uri, 'betulkan') => 'operator',
            str_starts_with($uri, 'portal/pendaftaran'), $uri === 'ppdb/formulir/baru' => 'calonwali5',
            str_starts_with($uri, 'portal') => 'wali',
            default => null,
        }];
    }

    return $hasil;
}
