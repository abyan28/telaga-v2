<?php

namespace App\Support\Rapor;

/**
 * Isi bawaan template rapor 2026/2027 (alur 9, Template, Butir capaian dan daftar isian), disalin dari
 * `referensi/Raport RA Alkautsar 26-27 (1).docx` dan lampirannya. Dipakai `SiapkanTemplateRapor` untuk tahun ajaran
 * pertama dan oleh contoh PDF (spec 7.1). Butir adalah kurikulum, bukan data pribadi.
 */
class TemplateRaporBawaan
{
    /**
     * Bagian A, B, dan C beserta butirnya, berurutan.
     *
     * @return list<array{kode: string, nama: string, kalimat_umum: string, butir: list<string>}>
     */
    public static function bagian(): array
    {
        $bagian = [
            'A' => [
                'nama' => 'Nilai Agama dan Budi Pekerti',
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
                'nama' => 'Jati Diri',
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
                'nama' => 'Dasar-dasar Literasi, Matematika, Sains, Teknologi, Rekayasa, dan Seni',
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
        foreach ($bagian as $kode => $isi) {
            $hasil[] = ['kode' => $kode, 'nama' => $isi['nama'], 'kalimat_umum' => $isi['kalimat_umum'], 'butir' => $isi['butir']];
        }

        return $hasil;
    }

    /**
     * Aspek penilaian Panca Cinta.
     *
     * @return list<string>
     */
    public static function aspekPancaCinta(): array
    {
        return ['Cinta Allah Swt. dan Rasul-Nya', 'Cinta Ilmu', 'Cinta Lingkungan', 'Cinta Diri dan Sesama Manusia', 'Cinta Tanah Air'];
    }

    /**
     * Predikat Panca Cinta.
     *
     * @return list<string>
     */
    public static function predikatPancaCinta(): array
    {
        return ['Sangat Baik', 'Baik', 'Cukup Baik'];
    }

    /**
     * Dimensi profil lulusan untuk lampiran.
     *
     * @return list<string>
     */
    public static function dimensiProfil(): array
    {
        return ['Keimanan dan Ketaqwaan', 'Kewargaan', 'Penalaran Kritis', 'Kreativitas', 'Kolaborasi', 'Kemandirian', 'Kesehatan', 'Komunikasi'];
    }
}
