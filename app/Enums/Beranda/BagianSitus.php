<?php

namespace App\Enums\Beranda;

/**
 * Bagian landing page yang judul dan pengantarnya boleh diubah Operator (alur 13, spec 9.5).
 * Bawaannya diambil dari contoh desain yang disetujui. Judul PPDB dibuat dari data periode, jadi tidak ada di sini.
 */
enum BagianSitus: string
{
    case Profil = 'profil';
    case Program = 'program';
    case Kegiatan = 'kegiatan';
    case Sehari = 'sehari';
    case Pembiasaan = 'pembiasaan';
    case Fasilitas = 'fasilitas';
    case Langkah = 'langkah';
    case Tanya = 'tanya';
    case Berita = 'berita';
    case Galeri = 'galeri';
    case Kontak = 'kontak';
    case Ajakan = 'ajakan';

    /**
     * Nama bagian di halaman Isi Halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Profil => 'Profil',
            self::Program => 'Program Kelas',
            self::Kegiatan => 'Kegiatan Belajar',
            self::Sehari => 'Sehari di Sekolah',
            self::Pembiasaan => 'Pembiasaan Islami',
            self::Fasilitas => 'Fasilitas',
            self::Langkah => 'Langkah Mendaftar',
            self::Tanya => 'Tanya Jawab PPDB',
            self::Berita => 'Berita',
            self::Galeri => 'Galeri',
            self::Kontak => 'Kontak',
            self::Ajakan => 'Ajakan di Kaki Halaman',
        };
    }

    /**
     * Judul bawaan, dipakai selama Operator belum mengisinya.
     */
    public function judulBawaan(): string
    {
        return match ($this) {
            self::Profil => 'Tumbuh beriman, berakhlak, dan mandiri',
            self::Program => 'Dua kelompok, satu langkah menuju SD',
            self::Kegiatan => 'Belajar lewat bermain, setiap hari',
            self::Sehari => 'Sehari di Al Kautsar',
            self::Pembiasaan => 'Adab kecil yang dibiasakan sejak pagi',
            self::Fasilitas => 'Ruang yang aman untuk bergerak',
            self::Langkah => 'Langkah mendaftar',
            self::Tanya => 'Yang sering ditanyakan',
            self::Berita => 'Kabar dari sekolah',
            self::Galeri => 'Galeri kegiatan',
            self::Kontak => 'Mampir dan berkenalan',
            self::Ajakan => 'Kenalkan si kecil pada Al Kautsar',
        };
    }

    /**
     * Kalimat pengantar bawaan di bawah judul. Kosong berarti tanpa pengantar sampai Operator mengisinya.
     */
    public function pengantarBawaan(): ?string
    {
        return match ($this) {
            self::Program => 'Kelompok ditentukan dari usia anak saat tahun ajaran dimulai.',
            self::Kegiatan => 'Kegiatan disusun mengikuti kurikulum RA dan delapan dimensi profil lulusan.',
            self::Sehari => 'Ketuk atau arahkan ke jam kegiatan, mataharinya ikut bergerak.',
            self::Galeri => 'Sentuh atau arahkan ke foto untuk berhenti sejenak.',
            default => null,
        };
    }

    /**
     * Bagian yang punya kalimat pengantar. Profil sudah punya teks profil, dan bagian lain cukup judul.
     */
    public function punyaPengantar(): bool
    {
        return ! in_array($this, [self::Profil, self::Langkah, self::Tanya, self::Ajakan], true);
    }
}
