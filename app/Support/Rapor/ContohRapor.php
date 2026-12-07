<?php

namespace App\Support\Rapor;

use App\Enums\Sistem\KunciPengaturan;
use App\Support\Pengaturan;
use Illuminate\Support\Facades\Storage;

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
                'logo' => self::logo($pengaturan),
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
            'pengukuran' => ['tb' => '105 Cm/Normal', 'bb' => '17 Kg/Normal', 'lk' => '50 Cm/Normal'],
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
     * Bagian A, B, dan C beserta butir capaian dari template 2026/2027.
     *
     * @return list<array<string, mixed>>
     */
    private static function bagian(): array
    {
        $tingkat = ['Berkembang Sangat Baik', 'Berkembang Sesuai Harapan', 'Berkembang Sangat Baik', 'Berkembang Sesuai Harapan', 'Mulai Berkembang', 'Berkembang Sesuai Harapan', 'Berkembang Sangat Baik'];

        $butir = [
            'A' => [
                'judul' => 'NILAI AGAMA DAN BUDI PEKERTI',
                'judul_tabel' => 'CAPAIAN PEMBELAJARAN NILAI AGAMA DAN BUDI PEKERTI',
                'kalimat_umum' => 'Anak mengenal konsep Tuhan Yang Maha Esa, mengenal kebiasaan praktik ibadah agama atau kepercayaannya, menghargai diri, sesama manusia, dan alam sebagai bentuk syukur terhadap Tuhan Yang Maha Esa.',
                'butir' => [
                    'Anak mengenal dan percaya kepada Allah SWT melalui Asmaul Husna dan ciptaan-Nya, serta mampu mempraktikkan ajaran pokok sesuai agamanya',
                    'Anak mengenal Al-Qur\'an dan hadits sebagai pedoman hidupnya',
                    'Anak meneladani kisah Nabi Muhammad SAW., para sahabat, serta cerita islami',
                    'Anak menghargai alam dengan cara merawatnya dan menunjukkan rasa sayang terhadap makhluk hidup yang merupakan ciptaan Allah SWT.',
                    'Anak berpartisipasi aktif dalam menjaga kebersihan, kesehatan dan keselamatan diri sebagai bentuk rasa sayang terhadap dirinya dan rasa syukur pada Allah SWT.',
                    'Anak menghargai sesama manusia dengan berbagai perbedaannya dan mempraktikkan perilaku baik dan berakhlak mulia',
                ],
            ],
            'B' => [
                'judul' => 'JATI DIRI',
                'judul_tabel' => 'CAPAIAN PEMBELAJARAN JATI DIRI',
                'kalimat_umum' => 'Anak mengenali identitas diri, mampu menggunakan fungsi gerak, memiliki kematangan emosi dan sosial untuk berkegiatan di lingkungan belajar.',
                'butir' => [
                    'Anak mengenali, mengekspresikan, dan mengelola emosi diri serta membangun hubungan sosial secara sehat.',
                    'Anak memahami identitas dirinya yang terbentuk oleh ragam minat, kebutuhan, karakteristik gender, agama, dan sosial budaya',
                    'Anak mengenal dan memiliki perilaku positif terhadap identitas dan perannya sebagai bagian dari keluarga, sekolah, masyarakat, serta bangga sebagai anak Indonesia yang berlandaskan Pancasila.',
                    'Anak menggunakan fungsi gerak motorik kasar untuk mengeksplorasi dan memanipulasi berbagai objek.',
                    'Anak dapat menyesuaikan diri dengan lingkungan, aturan, dan norma yang berlaku',
                    'Anak dapat mempraktikkan gerak motorik halus untuk mengeksplorasi dan memanipulasi berbagai objek dan lingkungan sekitar sebagai bentuk pengembangan diri',
                    'Anak mampu membedakan berbagai macam tekstur benda untuk mengeksplorasi dan memanipulasi berbagai objek di lingkungan sekitarnya sebagai bentuk pengembangan diri.',
                ],
            ],
            'C' => [
                'judul' => 'DASAR-DASAR LITERASI, MATEMATIKA, SAINS, TEKNOLOGI, REKAYASA, DAN SENI',
                'judul_tabel' => 'CAPAIAN DASAR-DASAR LITERASI, MATEMATIKA, SAINS, TEKNOLOGI, REKAYASA, DAN SENI',
                'kalimat_umum' => 'Anak memiliki kemampuan literasi dasar, matematika dasar, dan sains, mampu memanfaatkan teknologi dan rekayasa sederhana, serta menciptakan dan mengapresiasi karya seni.',
                'butir' => [
                    'Anak mengenali dan memahami berbagai informasi, mengomunikasikan perasaan dan pikiran secara lisan, tulisan, atau menggunakan berbagai media serta membangun percakapan.',
                    'Anak menunjukkan minat, kegemaran, dan berpartisipasi dalam kegiatan pramembaca dan pramenulis',
                    'Anak memiliki kemampuan menyatakan hubungan antar bilangan dengan berbagai cara (kesadaran bilangan), mengidentifikasi pola, mengenali bentuk dan karakteristik benda di sekitar yang dapat dibandingkan dan diukur, mengklasifikasi objek, dan kesadaran mengenai waktu melalui proses eksplorasi dan pengalaman langsung dengan benda-benda konkret di lingkungan',
                    'Anak mampu menyebutkan alasan, pilihan atau keputusannya, mampu memecahkan masalah sederhana, serta mengetahui hubungan sebab akibat dari suatu kondisi atau situasi yang dipengaruhi oleh hukum alam',
                    'Anak menunjukkan rasa ingin tahu melalui observasi, eksplorasi, dan eksperimen dengan menggunakan lingkungan sekitar dan media sebagai sumber belajar untuk mendapatkan gagasan mengenai fenomena alam dan sosial.',
                    'Anak menunjukkan kemampuan awal menggunakan dan merekayasa teknologi serta untuk mencari informasi, gagasan, dan keterampilan secara aman dan bertanggung jawab',
                    'Anak mengeksplorasi berbagai proses seni, mengekspresikannya, serta mengapresiasi karya seni',
                ],
            ],
        ];

        $hasil = [];
        foreach ($butir as $kode => $bagian) {
            $hasil[] = [
                'kode' => $kode,
                'judul' => $bagian['judul'],
                'judul_tabel' => $bagian['judul_tabel'],
                'kalimat_umum' => $bagian['kalimat_umum'],
                'butir' => collect($bagian['butir'])
                    ->map(fn (string $teks, int $i): array => ['teks' => $teks, 'tingkat' => $tingkat[($i + ord($kode)) % count($tingkat)]])
                    ->all(),
            ];
        }

        return $hasil;
    }

    /**
     * Delapan dimensi profil lulusan dengan foto contoh buatan GD. Dimensi ke-7 sengaja tanpa foto.
     *
     * @return list<array<string, mixed>>
     */
    private static function lampiran(): array
    {
        $dimensi = ['Keimanan dan Ketaqwaan', 'Kewargaan', 'Penalaran Kritis', 'Kreativitas', 'Kolaborasi', 'Kemandirian', 'Kesehatan', 'Komunikasi'];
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

    /**
     * Logo sekolah dari pengaturan, atau logo bawaan, sebagai data URI.
     */
    private static function logo(Pengaturan $pengaturan): ?string
    {
        $lokasi = $pengaturan->ambil(KunciPengaturan::Logo);
        $berkas = is_string($lokasi) && $lokasi !== '' && Storage::disk('public')->exists($lokasi)
            ? Storage::disk('public')->path($lokasi)
            : public_path('images/logo-ra.png');

        return is_file($berkas)
            ? 'data:'.(mime_content_type($berkas) ?: 'image/png').';base64,'.base64_encode((string) file_get_contents($berkas))
            : null;
    }
}
