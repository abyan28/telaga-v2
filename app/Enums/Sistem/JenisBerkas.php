<?php

namespace App\Enums\Sistem;

/**
 * Jenis berkas yang diunggah dan profil pengolahannya (arsi 5): folder, disk, format yang diterima,
 * batas ukuran, sisi terpanjang gambar, dan mutu JPG. Berkas privat di disk `local` hanya dibuka lewat rute /berkas.
 */
enum JenisBerkas: string
{
    case FotoKegiatan = 'foto_kegiatan';
    case FotoAnak = 'foto_anak';
    case FotoPegawai = 'foto_pegawai';
    case DokumenPpdb = 'dokumen_ppdb';
    case BuktiTransfer = 'bukti_transfer';
    case LampiranPengajuan = 'lampiran_pengajuan';
    case NotaKas = 'nota_kas';
    case PindaianSurat = 'pindaian_surat';
    case LampiranPengumuman = 'lampiran_pengumuman';
    case FotoSitus = 'foto_situs';
    case FotoKartu = 'foto_kartu';
    case KaryaAnak = 'karya_anak';
    case LatarRapor = 'latar_rapor';
    case LogoRapor = 'logo_rapor';
    case TandaTangan = 'tanda_tangan';
    case Stempel = 'stempel';

    /**
     * Folder di disk, sama dengan kodenya.
     */
    public function folder(): string
    {
        return $this->value;
    }

    /**
     * Disk penyimpanan: `public` untuk berkas situs web yang memang terbuka, selain itu privat.
     */
    public function disk(): string
    {
        return match ($this) {
            self::FotoSitus, self::FotoKartu, self::KaryaAnak => 'public',
            default => 'local',
        };
    }

    /**
     * Apakah berkas ini privat (hanya dibuka lewat rute yang memeriksa izin).
     */
    public function privat(): bool
    {
        return $this->disk() === 'local';
    }

    /**
     * Jenis isi gambar yang diterima.
     *
     * @return list<string>
     */
    public function gambarDiterima(): array
    {
        return match ($this) {
            self::KaryaAnak => ['image/png', 'image/jpeg'],
            self::TandaTangan, self::Stempel => ['image/png'],
            default => ['image/jpeg', 'image/png', 'image/webp'],
        };
    }

    /**
     * Apakah PDF diterima.
     */
    public function menerimaPdf(): bool
    {
        return in_array($this, [self::DokumenPpdb, self::BuktiTransfer, self::LampiranPengajuan, self::NotaKas, self::PindaianSurat, self::LampiranPengumuman], true);
    }

    /**
     * Batas ukuran berkas yang diunggah, dalam kilobita.
     */
    public function batasKb(): int
    {
        return match ($this) {
            self::FotoKegiatan, self::FotoSitus, self::FotoKartu => 10240,
            default => 5120,
        };
    }

    /**
     * Sisi terpanjang gambar setelah dikecilkan (piksel).
     */
    public function sisiTerpanjang(): int
    {
        return match ($this) {
            self::FotoKegiatan => 1280,
            self::FotoAnak, self::FotoPegawai, self::KaryaAnak => 800,
            self::LatarRapor => 1800,
            self::LogoRapor => 600,
            self::TandaTangan, self::Stempel => 900,
            self::FotoSitus => 1600,
            self::FotoKartu => 1000,
            default => 2000,
        };
    }

    /**
     * Mutu JPG (persen).
     */
    public function mutu(): int
    {
        return match ($this) {
            self::FotoKegiatan, self::FotoSitus, self::FotoKartu => 80,
            default => 85,
        };
    }

    /**
     * Apakah PNG tetap PNG setelah diolah (karya anak, logo, tanda tangan, dan stempel, agar latar tembus pandang terjaga), bukan diubah menjadi JPG.
     */
    public function pertahankanPng(): bool
    {
        return in_array($this, [self::KaryaAnak, self::LogoRapor, self::TandaTangan, self::Stempel], true);
    }

    /**
     * Nama jenis untuk pesan kesalahan.
     */
    public function label(): string
    {
        return match ($this) {
            self::FotoKegiatan => 'Foto kegiatan',
            self::TandaTangan => 'Gambar tanda tangan',
            self::Stempel => 'Gambar stempel',
            self::FotoAnak => 'Foto anak',
            self::FotoPegawai => 'Foto pegawai',
            self::DokumenPpdb => 'Dokumen PPDB',
            self::BuktiTransfer => 'Bukti transfer',
            self::LampiranPengajuan => 'Lampiran pengajuan',
            self::NotaKas => 'Nota kas',
            self::PindaianSurat => 'Scan surat',
            self::LampiranPengumuman => 'Lampiran pengumuman',
            self::FotoSitus => 'Foto situs sekolah',
            self::FotoKartu => 'Foto kartu',
            self::KaryaAnak => 'Karya anak',
            self::LatarRapor => 'Latar rapor',
            self::LogoRapor => 'Logo rapor',
        };
    }

    /**
     * Daftar format yang diterima, untuk pesan kesalahan.
     */
    public function formatDiterima(): string
    {
        return match (true) {
            $this->menerimaPdf() => 'JPG, PNG, WebP, atau PDF',
            $this === self::KaryaAnak => 'JPG atau PNG',
            $this === self::TandaTangan, $this === self::Stempel => 'PNG',
            default => 'JPG, PNG, atau WebP',
        };
    }
}
