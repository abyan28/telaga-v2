<?php

namespace App\Support\Rapor;

use App\Enums\Rapor\JenisDaftarRapor;
use App\Enums\Rapor\JenisRapor;
use App\Enums\Rapor\TingkatCapaian;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Rapor\BagianCapaian;
use App\Models\Rapor\BagianHafalan;
use App\Models\Rapor\DaftarRapor;
use App\Support\Pengaturan;

/**
 * Data contoh karangan untuk contoh PDF rapor (spec 7.1). Isinya bukan data anak asli. Butir capaian disalin dari
 * template sekolah karena butir adalah kurikulum, bukan data pribadi.
 */
class ContohRapor
{
    /**
     * Menyusun isi satu rapor contoh. Nama sekolah, kota, dan logo diambil dari pengaturan.
     *
     * @return array<string, mixed>
     */
    public static function isi(Pengaturan $pengaturan): array
    {
        $kota = $pengaturan->ambil(KunciPengaturan::Kota);

        return [
            'sekolah' => [
                'nama' => $pengaturan->namaSekolah() !== '' ? $pengaturan->namaSekolah() : 'RA Al-Kautsar Klari',
                'kota' => is_string($kota) && $kota !== '' ? $kota : 'Karawang',
                'logo' => SusunIsiRapor::logo($pengaturan),
            ],
            'tahun_pelajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'murid' => ['nama' => 'Aisyah Contoh Pratama', 'sapaan' => 'Aisyah'],
            'kelompok' => 'B',
            'fase' => 'FONDASI',
            'bagian' => self::bagian(),
            'kokurikuler' => [
                'uraian' => 'Kegiatan Kokurikuler pada semester Ganjil ini diisi dengan kegiatan Outbound yang dirancang sebagai pengalaman belajar di alam terbuka yang menyenangkan. Tujuannya adalah untuk menstimulasi perkembangan motorik kasar anak melalui berbagai macam permainan yang menantang seperti halang rintang, flying fox, memanjat, dan permainan ketangkasan lainnya. Selain itu kegiatan ini juga melatih kemandirian dengan mendorong anak mengambil keputusan dan mengatasi ketakutan secara mandiri, serta mengenalkan mereka pada lingkungan dan alam sekitar agar tumbuh rasa peduli dan syukur.',
                'capaian' => "Ananda Aisyah menunjukkan perkembangan yang sangat baik selama mengikuti kegiatan kokurikuler Outbound. Ananda mampu mengikuti seluruh rangkaian permainan dengan antusias, tertib, dan percaya diri.\nMelalui kegiatan ini, kemampuan motorik kasar Ananda Aisyah terstimulasi dengan baik saat melewati berbagai rintangan fisik. Selain itu, Ananda mulai menunjukkan kemandirian yang baik, mampu beradaptasi dengan lingkungan alam terbuka, serta dapat bekerja sama dengan teman-temannya selama permainan berlangsung.\nSetelah mengikuti rangkaian permainan, kegiatan ditutup dengan menangkap ikan bersama teman-teman dengan didampingi orang tua masing-masing.",
            ],
            'panca_cinta' => [
                ['aspek' => 'Cinta Allah Swt. dan Rasul-Nya', 'predikat' => 'Sangat Baik', 'deskripsi' => 'Ananda Aisyah sudah menunjukkan rasa cinta kepada Allah Swt. dan Rasulullah saw. dengan semangat menghafal doa-doa harian, surat pendek, dan mengikuti praktik salat berjamaah dengan tertib. Ananda juga terbiasa mengucapkan kalimat thayyibah, bersikap jujur, dan bersikap baik kepada guru serta teman.'],
                ['aspek' => 'Cinta Ilmu', 'predikat' => 'Sangat Baik', 'deskripsi' => 'Ananda Aisyah memiliki rasa ingin tahu yang besar dan sangat antusias saat mendengarkan cerita, mengamati benda sekitar, maupun mencoba permainan edukatif baru. Ananda berani bertanya, aktif bercerita di depan teman, dan tekun menyelesaikan kegiatan bermain sambil belajar hingga tuntas.'],
                ['aspek' => 'Cinta Lingkungan', 'predikat' => 'Cukup Baik', 'deskripsi' => 'Ananda mulai menunjukkan kepedulian terhadap alam ciptaan Allah dengan terbiasa membuang sampah di tempatnya, merapikan mainan setelah digunakan, dan menyayangi tanaman serta hewan di sekitar RA.'],
                ['aspek' => 'Cinta Diri dan Sesama Manusia', 'predikat' => 'Baik', 'deskripsi' => 'Ananda Aisyah mampu menjaga kebersihan diri, mencuci tangan sebelum makan, dan mengenali anggota tubuhnya sebagai karunia Allah Swt. Dalam bermain, Ananda menunjukkan sikap ramah, mau berbagi mainan, sabar menunggu giliran, serta peduli membantu teman yang membutuhkan.'],
                ['aspek' => 'Cinta Tanah Air', 'predikat' => 'Baik', 'deskripsi' => 'Ananda menunjukkan rasa bangga sebagai anak Indonesia melalui sikap tertib saat mengikuti kegiatan baris-berbaris dan menyanyikan lagu kebangsaan serta lagu daerah. Ananda juga antusias mengenal pakaian adat, permainan tradisional, dan bermain rukun dengan semua teman.'],
            ],
            'refleksi_guru' => "Alhamdulillah di semester ganjil ini Ananda Aisyah mampu mengikuti semua kegiatan pembelajaran dengan baik. Ananda menunjukkan antusiasme yang tinggi dan mampu memahami setiap instruksi yang diberikan dengan cepat. Namun dalam aspek perkembangan sosial emosional, Ananda masih memerlukan bimbingan untuk mengelola emosi serta belajar bersikap sabar dan mau mengalah saat berinteraksi dengan teman sebaya.\nKe depannya Bu Guru dan orang tua perlu bersinergi untuk melatih empati dan regulasi diri Ananda melalui berbagai kegiatan.",
            'kehadiran' => ['sakit' => 1, 'izin' => 2, 'tanpa_keterangan' => 0],
            'pengukuran' => ['tb' => '105 cm/Normal', 'bb' => '17 kg/Normal', 'lk' => '50 cm/Normal'],
            'pengesahan' => [
                'tempat' => is_string($kota) && $kota !== '' ? $kota : 'Karawang',
                'tanggal' => '2026-12-19',
                'wali_kelas' => 'Ibu Guru Contoh, S.Pd.',
                'kepala_ra' => 'Nama Kepala RA, S.Ag.',
            ],
            'lampiran' => self::lampiran(),
        ];
    }

    /**
     * Contoh rapor menurut template tahun ajaran tertentu: bagian dan butir, aspek Panca Cinta, serta dimensi profil
     * yang berlaku di tahun itu. Ditandai CONTOH.
     *
     * @return array<string, mixed>
     */
    public static function untukTahun(Pengaturan $pengaturan, TahunAjaran $tahun): array
    {
        $isi = self::isi($pengaturan);
        $aktif = fn (JenisDaftarRapor $jenis) => DaftarRapor::query()->where('tahun_ajaran_id', $tahun->id)->aktif()->jenis($jenis)->orderBy('urutan')->pluck('nama')->values();
        $predikat = $aktif(JenisDaftarRapor::PredikatPancaCinta);
        $contohAspek = $isi['panca_cinta'];
        $contohLampiran = $isi['lampiran'];

        $isi['tahun_pelajaran'] = $tahun->nama;
        $isi['tanda'] = 'CONTOH RAPOR - bukan data anak asli';
        $isi['bagian'] = BagianCapaian::query()->where('tahun_ajaran_id', $tahun->id)->orderBy('urutan')->get()
            ->map(fn (BagianCapaian $bagian): array => [
                'kode' => $bagian->kode,
                'judul' => mb_strtoupper($bagian->nama),
                'judul_tabel' => 'CAPAIAN PEMBELAJARAN '.mb_strtoupper($bagian->nama),
                'kalimat_umum' => $bagian->kalimat_capaian_umum,
                'butir' => $bagian->butir()->where('aktif', true)->get()
                    ->map(fn ($butir, int $i): array => ['teks' => $butir->teks, 'tingkat' => self::tingkatContoh($i, $bagian->kode)])
                    ->values()->all(),
            ])->values()->all();
        $isi['panca_cinta'] = $aktif(JenisDaftarRapor::AspekPancaCinta)->map(fn (string $nama, int $i): array => [
            'aspek' => $nama,
            'predikat' => (string) ($predikat->get($i % max(1, $predikat->count())) ?? ''),
            'deskripsi' => $contohAspek[$i % count($contohAspek)]['deskripsi'],
        ])->all();
        $isi['lampiran'] = $aktif(JenisDaftarRapor::DimensiProfil)->map(fn (string $nama, int $i): array => [
            'dimensi' => $nama,
            'foto' => $contohLampiran[$i % count($contohLampiran)]['foto'],
            'capaian' => $contohLampiran[$i % count($contohLampiran)]['capaian'],
        ])->all();

        return $isi;
    }

    /**
     * Contoh rapor hafalan menurut butir satu tahun ajaran dan kelompok.
     *
     * @return array<string, mixed>
     */
    public static function hafalan(Pengaturan $pengaturan, TahunAjaran $tahun, Tingkat $tingkat): array
    {
        $dasar = self::isi($pengaturan);
        $pilihan = TingkatCapaian::cases();
        $bagian = BagianHafalan::query()->where('tahun_ajaran_id', $tahun->id)->where('tingkat_id', $tingkat->id)
            ->with(['butir' => fn ($b) => $b->where('aktif', true)])->orderBy('urutan')->get();

        return [
            'jenis' => JenisRapor::Hafalan->value,
            'tanda' => 'CONTOH RAPOR - bukan data anak asli',
            'sekolah' => [...$dasar['sekolah'], 'logo_qiroati' => app(LatarRapor::class)->logoQiroati()],
            'tahun_pelajaran' => $tahun->nama,
            'semester' => 'Ganjil',
            'murid' => ['nama' => $dasar['murid']['nama'], 'nis' => '000000', 'nisn' => '0000000000'],
            'kelompok' => $tingkat->kode,
            'kelas' => $tingkat->nama,
            'bagian' => $bagian->map(fn (BagianHafalan $satu): array => [
                'kode' => $satu->kode,
                'nama' => $satu->nama,
                'butir' => $satu->butir->values()->map(fn ($butir, int $i): array => ['teks' => $butir->teks, 'tingkat' => $pilihan[$i % count($pilihan)]->value])->all(),
            ])->values()->all(),
            'qiraati' => 'Jilid 2, halaman 10',
            'catatan' => 'Ananda rajin mengulang hafalan di rumah.',
            'pengesahan' => [
                'tempat' => $dasar['pengesahan']['tempat'],
                'tanggal' => $dasar['pengesahan']['tanggal'],
                'guru_qiraati' => 'Ibu Guru Contoh, S.Pd.',
                'kepala_ra' => $dasar['pengesahan']['kepala_ra'],
            ],
        ];
    }

    /**
     * Tingkat capaian contoh yang bervariasi menurut urutan butir.
     */
    private static function tingkatContoh(int $urutan, string $kode): string
    {
        $pilihan = [TingkatCapaian::BerkembangSangatBaik, TingkatCapaian::BerkembangSesuaiHarapan, TingkatCapaian::BerkembangSangatBaik, TingkatCapaian::MulaiBerkembang];

        return $pilihan[($urutan + ord($kode)) % count($pilihan)]->label();
    }

    /**
     * Bagian A, B, dan C beserta butir capaian dari template bawaan. Tingkat contoh bervariasi.
     *
     * @return list<array<string, mixed>>
     */
    private static function bagian(): array
    {
        $tingkat = [TingkatCapaian::BerkembangSangatBaik, TingkatCapaian::BerkembangSesuaiHarapan, TingkatCapaian::BerkembangSangatBaik, TingkatCapaian::BerkembangSesuaiHarapan, TingkatCapaian::MulaiBerkembang, TingkatCapaian::BerkembangSesuaiHarapan, TingkatCapaian::BerkembangSangatBaik];

        return collect(TemplateRaporBawaan::bagian())->map(fn (array $bagian): array => [
            'kode' => $bagian['kode'],
            'judul' => mb_strtoupper($bagian['nama']),
            'judul_tabel' => 'CAPAIAN PEMBELAJARAN '.mb_strtoupper($bagian['nama']),
            'kalimat_umum' => $bagian['kalimat_umum'],
            'butir' => collect($bagian['butir'])
                ->map(fn (string $teks, int $i): array => ['teks' => $teks, 'tingkat' => $tingkat[($i + ord($bagian['kode'])) % count($tingkat)]->label()])
                ->all(),
        ])->all();
    }

    /**
     * Delapan dimensi profil lulusan dengan foto contoh buatan GD. Dimensi ke-7 sengaja tanpa foto.
     *
     * @return list<array<string, mixed>>
     */
    private static function lampiran(): array
    {
        $dimensi = TemplateRaporBawaan::dimensiProfil();
        $capaian = [
            'Alhamdulillah, ananda Aisyah sudah mengikuti kegiatan memperingati Maulid Nabi Muhammad SAW dengan penuh semangat dan antusias, ananda ikut menampilkan sholawat nabi bersama teman-temannya dengan diiringi alat musik dari botol bekas yang berisi batu.',
            'Alhamdulillah, ananda Aisyah sudah menunjukkan pemahaman yang baik ketika mencuci tangan. Ananda dapat menggosok telapak tangan, punggung tangan, sela-sela jari, dan membilas dengan benar.',
        ];
        $ukuranFoto = [[1280, 960], [960, 1280], [1280, 960], [1280, 853], [960, 1280], [1280, 960], null, [1280, 960]];
        $warna = [[231, 111, 81], [42, 157, 143], [233, 196, 106], [38, 70, 83], [244, 162, 97], [106, 76, 147], [0, 0, 0], [80, 140, 200]];

        return collect($dimensi)->map(fn (string $nama, int $i): array => [
            'dimensi' => $nama,
            'foto' => $ukuranFoto[$i] === null ? null : self::foto($ukuranFoto[$i][0], $ukuranFoto[$i][1], $warna[$i]),
            'capaian' => $capaian[$i % 2],
        ])->all();
    }

    /**
     * Foto contoh: latar berwarna dengan bentuk sederhana, dikembalikan sebagai data URI JPEG beserta ukuran pikselnya.
     *
     * @param  array{0: int, 1: int, 2: int}  $warna
     * @return array{uri: string, lebar: int, tinggi: int}
     */
    private static function foto(int $lebar, int $tinggi, array $warna): array
    {
        $gambar = imagecreatetruecolor($lebar, $tinggi);
        imagefill($gambar, 0, 0, (int) imagecolorallocate($gambar, ...$warna));
        imagefilledellipse($gambar, intdiv($lebar, 2), intdiv($tinggi, 2), intdiv(min($lebar, $tinggi), 2), intdiv(min($lebar, $tinggi), 2), (int) imagecolorallocate($gambar, 255, 255, 255));
        imagefilledrectangle($gambar, 0, $tinggi - 60, $lebar, $tinggi, (int) imagecolorallocate($gambar, 40, 40, 40));

        ob_start();
        imagejpeg($gambar, null, 70);
        $isi = (string) ob_get_clean();

        return ['uri' => 'data:image/jpeg;base64,'.base64_encode($isi), 'lebar' => $lebar, 'tinggi' => $tinggi];
    }
}
