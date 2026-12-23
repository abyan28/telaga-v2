<?php

namespace App\Enums\Sistem;

use LogicException;

/**
 * Daftar semua izin TELAGA, dikelompokkan per modul (docs/alur-dan-aturan.md bagian 1).
 * Izin dinamai menurut tindakan nyata. Kode izin disimpan di tabel peran_izin,
 * jadi mengganti nama kode berarti juga memperbarui baris yang sudah tersimpan.
 */
enum Izin: string
{
    // Sistem
    case LogAktivitasLihat = 'log_aktivitas.lihat';
    case PengaturanUbah = 'pengaturan.ubah';
    case AkunStafKelola = 'akun_staf.kelola';
    case EmailGagalKelola = 'email_gagal.kelola';

    // Akun wali
    case AkunWaliLihat = 'akun_wali.lihat';
    case AkunWaliKelola = 'akun_wali.kelola';

    // Akademik
    case AkademikLihat = 'akademik.lihat';
    case AkademikKelola = 'akademik.kelola';

    // Murid
    case MuridLihat = 'murid.lihat';
    case MuridLihatKelas = 'murid.lihat_kelas';
    case MuridUbah = 'murid.ubah';
    case MuridUbahKelas = 'murid.ubah_kelas';
    case MuridImpor = 'murid.impor';
    case MuridEkspor = 'murid.ekspor';

    // PPDB
    case PpdbLihat = 'ppdb.lihat';
    case PpdbPeriode = 'ppdb.periode';
    case PpdbTerima = 'ppdb.terima';
    case PpdbDaftarkan = 'ppdb.daftarkan';
    case PpdbPengunduranDiri = 'ppdb.pengunduran_diri';
    case PpdbNis = 'ppdb.nis';
    case PpdbPengecualianTunggakan = 'ppdb.pengecualian_tunggakan';

    // Tagihan
    case TagihanLihat = 'tagihan.lihat';
    case TagihanKelola = 'tagihan.kelola';
    case TagihanKeringanan = 'tagihan.keringanan';
    case TagihanImporSaldoAwal = 'tagihan.impor_saldo_awal';
    case KeringananAjukan = 'keringanan.ajukan';
    case KeringananSetujui = 'keringanan.setujui';

    // Pembayaran
    case PembayaranLihat = 'pembayaran.lihat';
    case PembayaranCatat = 'pembayaran.catat';
    case PembayaranVerifikasi = 'pembayaran.verifikasi';
    case PembayaranBatal = 'pembayaran.batal';
    case PembayaranPengembalian = 'pembayaran.pengembalian';

    // Kas
    case KasLihat = 'kas.lihat';
    case KasAtur = 'kas.atur';
    case KasCatat = 'kas.catat';
    case KasBatal = 'kas.batal';

    // Tabungan
    case TabunganLihat = 'tabungan.lihat';
    case TabunganLihatKelas = 'tabungan.lihat_kelas';
    case TabunganSetorKelas = 'tabungan.setor_kelas';
    case TabunganPosting = 'tabungan.posting';
    case TabunganTransaksi = 'tabungan.transaksi';
    case TabunganPembagian = 'tabungan.pembagian';
    case TabunganBatal = 'tabungan.batal';
    case TabunganImporSaldoAwal = 'tabungan.impor_saldo_awal';

    // Laporan keuangan
    case LaporanKeuanganLihat = 'laporan_keuangan.lihat';

    // Absensi murid
    case AbsensiLihat = 'absensi.lihat';
    case AbsensiCatatKelas = 'absensi.catat_kelas';
    case AbsensiKoreksi = 'absensi.koreksi';
    case AbsensiProsesIzinKelas = 'absensi.proses_izin_kelas';
    case AbsensiProsesIzin = 'absensi.proses_izin';
    case AbsensiHariLibur = 'absensi.hari_libur';

    // Pengumuman
    case PengumumanKirim = 'pengumuman.kirim';
    case PengumumanKirimKelas = 'pengumuman.kirim_kelas';
    case PengumumanTarik = 'pengumuman.tarik';

    // Rapor
    case RaporIsiKelas = 'rapor.isi_kelas';
    case RaporSetujui = 'rapor.setujui';
    case RaporJadwal = 'rapor.jadwal';
    case RaporLihat = 'rapor.lihat';
    case RaporAtur = 'rapor.atur';
    case RaporBukuInduk = 'rapor.buku_induk';

    // Pengukuran tumbuh kembang
    case PengukuranCatatKelas = 'pengukuran.catat_kelas';
    case PengukuranLihat = 'pengukuran.lihat';

    // Absensi pegawai
    case AbsensiPegawaiLihat = 'absensi_pegawai.lihat';
    case AbsensiPegawaiKoreksi = 'absensi_pegawai.koreksi';
    case AbsensiPegawaiProsesPengajuan = 'absensi_pegawai.proses_pengajuan';
    case AbsensiPegawaiAtur = 'absensi_pegawai.atur';
    case AbsensiPegawaiLayarKartu = 'absensi_pegawai.layar_kartu';

    // Surat
    case SuratLihat = 'surat.lihat';
    case SuratKelola = 'surat.kelola';
    case SuratAtur = 'surat.atur';

    // Pegawai
    case PegawaiKelola = 'pegawai.kelola';

    // Situs web
    case SitusKelola = 'situs.kelola';

    // Ekspor
    case EksporDataLengkap = 'ekspor.data_lengkap';

    /**
     * Nama modul tempat izin ini dikelompokkan di halaman pengaturan izin.
     */
    public function modul(): string
    {
        return match (explode('.', $this->value)[0]) {
            'log_aktivitas', 'pengaturan', 'akun_staf', 'email_gagal' => 'Sistem',
            'akun_wali' => 'Akun wali',
            'akademik' => 'Akademik',
            'murid' => 'Murid',
            'ppdb' => 'PPDB',
            'tagihan', 'keringanan' => 'Tagihan',
            'pembayaran' => 'Pembayaran',
            'kas' => 'Kas',
            'tabungan' => 'Tabungan',
            'laporan_keuangan' => 'Laporan keuangan',
            'absensi' => 'Absensi murid',
            'pengumuman' => 'Pengumuman',
            'rapor' => 'Rapor',
            'pengukuran' => 'Pengukuran tumbuh kembang',
            'absensi_pegawai' => 'Absensi pegawai',
            'surat' => 'Surat',
            'pegawai' => 'Pegawai',
            'ekspor' => 'Ekspor data',
            'situs' => 'Situs sekolah',
            default => throw new LogicException("Izin {$this->value} belum punya modul."),
        };
    }

    /**
     * Penjelasan izin yang tampil di samping kotak centang.
     */
    public function label(): string
    {
        return match ($this) {
            self::LogAktivitasLihat => 'Melihat log aktivitas',
            self::PengaturanUbah => 'Mengubah pengaturan sistem',
            self::AkunStafKelola => 'Mengelola akun guru dan staf',
            self::EmailGagalKelola => 'Melihat dan mengirim ulang email gagal',
            self::AkunWaliLihat => 'Melihat akun wali murid di profil dan daftar murid',
            self::AkunWaliKelola => 'Mengelola akun wali dan tautan wali–anak',
            self::AkademikLihat => 'Melihat tahun ajaran, kelas, dan penugasan guru',
            self::AkademikKelola => 'Mengelola tahun ajaran, kelas, penugasan guru, dan kenaikan kelas',
            self::MuridLihat => 'Melihat semua murid',
            self::MuridLihatKelas => 'Melihat murid kelas sendiri',
            self::MuridUbah => 'Mengubah biodata dan status murid',
            self::MuridUbahKelas => 'Mengubah biodata murid kelas sendiri',
            self::MuridImpor => 'Impor data murid dari Excel',
            self::MuridEkspor => 'Ekspor data murid untuk EMIS',
            self::PpdbLihat => 'Melihat periode dan pendaftaran PPDB',
            self::PpdbPeriode => 'Mengatur periode, dokumen wajib, dan kuota',
            self::PpdbTerima => 'Memeriksa berkas, memutuskan pendaftaran, daftar tunggu, dan mengubah keputusan',
            self::PpdbDaftarkan => 'Mengisi formulir atas nama wali, pendaftaran pindahan dan formulir kertas',
            self::PpdbPengunduranDiri => 'Mencatat pengunduran diri',
            self::PpdbNis => 'Membuat NIS, memberi dispensasi syarat bayar, dan menjadikan Calon Aktif',
            self::PpdbPengecualianTunggakan => 'Mengizinkan wali yang menunggak mengirim formulir PPDB',
            self::TagihanLihat => 'Melihat tagihan',
            self::TagihanKelola => 'Mengelola jenis tagihan, membuat dan membatalkan tagihan',
            self::TagihanKeringanan => 'Mengubah nominal tagihan dan meringankan tunggakan (keringanan)',
            self::TagihanImporSaldoAwal => 'Impor saldo awal tunggakan',
            self::KeringananAjukan => 'Mengajukan keringanan per murid dan pencabutannya',
            self::KeringananSetujui => 'Menyetujui atau menolak keringanan per murid dan pencabutannya',
            self::PembayaranLihat => 'Melihat pembayaran dan kuitansi',
            self::PembayaranCatat => 'Mencatat pembayaran, termasuk pembayaran lama',
            self::PembayaranVerifikasi => 'Memverifikasi bukti transfer',
            self::PembayaranBatal => 'Membatalkan pembayaran',
            self::PembayaranPengembalian => 'Mencatat pengembalian uang',
            self::KasLihat => 'Melihat akun kas dan catatan kas',
            self::KasAtur => 'Mengelola akun kas dan kategori',
            self::KasCatat => 'Mencatat kas dan pindah dana',
            self::KasBatal => 'Membatalkan catatan kas',
            self::TabunganLihat => 'Melihat saldo dan mutasi tabungan semua murid',
            self::TabunganLihatKelas => 'Melihat saldo tabungan murid kelas sendiri',
            self::TabunganSetorKelas => 'Mencatat setoran tabungan kelas sendiri',
            self::TabunganPosting => 'Menerima setoran tabungan kelas',
            self::TabunganTransaksi => 'Setoran langsung, bayar tagihan dari tabungan, dan penarikan tunai',
            self::TabunganPembagian => 'Pembagian tabungan akhir tahun',
            self::TabunganBatal => 'Membatalkan transaksi tabungan',
            self::TabunganImporSaldoAwal => 'Impor saldo awal tabungan',
            self::LaporanKeuanganLihat => 'Rekap tunggakan, rekap keringanan, laporan kas, dan laporan tabungan',
            self::AbsensiLihat => 'Melihat absensi semua kelas dan daftar Belum diisi',
            self::AbsensiCatatKelas => 'Mencatat absensi kelas sendiri',
            self::AbsensiKoreksi => 'Mengoreksi absensi semua kelas',
            self::AbsensiProsesIzinKelas => 'Memproses pengajuan izin dan sakit kelas sendiri',
            self::AbsensiProsesIzin => 'Memproses pengajuan izin dan sakit semua kelas',
            self::AbsensiHariLibur => 'Mengelola hari libur',
            self::PengumumanKirim => 'Mengirim pengumuman ke semua penerima',
            self::PengumumanKirimKelas => 'Mengirim pengumuman ke kelas sendiri',
            self::PengumumanTarik => 'Menarik pengumuman orang lain',
            self::RaporIsiKelas => 'Mengisi draf rapor kelas sendiri dan mengajukannya',
            self::RaporSetujui => 'Menyetujui, mengembalikan, dan membuka kembali rapor',
            self::RaporJadwal => 'Mengatur batas tanggal kehadiran dan tanggal pembagian rapor',
            self::RaporLihat => 'Melihat dan mengunduh rapor semua kelas',
            self::RaporAtur => 'Mengatur butir capaian dan daftar isian rapor',
            self::RaporBukuInduk => 'Membuat dan mengunduh buku induk',
            self::PengukuranCatatKelas => 'Mencatat pengukuran tumbuh kembang kelas sendiri',
            self::PengukuranLihat => 'Melihat pengukuran tumbuh kembang semua kelas',
            self::AbsensiPegawaiLihat => 'Melihat absensi semua pegawai dan rekapnya',
            self::AbsensiPegawaiKoreksi => 'Mengoreksi absensi pegawai dan mencatat ketidakhadiran',
            self::AbsensiPegawaiProsesPengajuan => 'Memproses pengajuan ketidakhadiran pegawai',
            self::AbsensiPegawaiAtur => 'Mengatur titik lokasi, jam kerja, jenis ketidakhadiran, dan perangkat absensi',
            self::AbsensiPegawaiLayarKartu => 'Memakai layar absen kartu (hanya untuk akun perangkat absensi)',
            self::SuratLihat => 'Melihat surat',
            self::SuratKelola => 'Membuat, menerbitkan, dan membatalkan surat, serta mengunggah scan surat',
            self::SuratAtur => 'Mengatur jenis surat dan template',
            self::PegawaiKelola => 'Mengelola profil pegawai (jabatan dan data kepegawaian)',
            self::SitusKelola => 'Mengubah isi situs sekolah, berita, galeri, dan karya anak',
            self::EksporDataLengkap => 'Mengunduh data lengkap (seluruh isi halaman rincian, termasuk NIK) dari tabel yang boleh dilihat',
        };
    }

    /**
     * Izin lingkup kelas hanya berlaku untuk murid di kelas yang ditugaskan ke pengguna.
     */
    public function lingkupKelas(): bool
    {
        return in_array($this, [
            self::MuridLihatKelas,
            self::MuridUbahKelas,
            self::TabunganLihatKelas,
            self::TabunganSetorKelas,
            self::AbsensiCatatKelas,
            self::AbsensiProsesIzinKelas,
            self::PengumumanKirimKelas,
            self::RaporIsiKelas,
            self::PengukuranCatatKelas,
        ], true);
    }

    /**
     * Izin lingkup kelas yang hanya berlaku untuk wali kelas, tidak untuk guru pendamping.
     * Mengajukan rapor juga khusus wali kelas, tetapi mengisi drafnya tidak,
     * sehingga pemeriksaannya ada di action pengajuan rapor (Task 7.4).
     */
    public function khususWaliKelas(): bool
    {
        return in_array($this, [
            self::MuridUbahKelas,
            self::TabunganLihatKelas,
            self::TabunganSetorKelas,
            self::AbsensiProsesIzinKelas,
            self::PengumumanKirimKelas,
        ], true);
    }

    /**
     * Pasangan izin semua kelas untuk tindakan yang sama. Jika akun memegang
     * keduanya, izin semua kelas yang berlaku (alur 1, Batas data).
     */
    public function izinSemuaKelas(): ?self
    {
        return match ($this) {
            self::MuridLihatKelas => self::MuridLihat,
            self::MuridUbahKelas => self::MuridUbah,
            self::TabunganLihatKelas => self::TabunganLihat,
            self::AbsensiCatatKelas => self::AbsensiKoreksi,
            self::AbsensiProsesIzinKelas => self::AbsensiProsesIzin,
            self::PengumumanKirimKelas => self::PengumumanKirim,
            default => null,
        };
    }

    /**
     * Semua izin, dikelompokkan per modul sesuai urutan di atas.
     *
     * @return array<string, list<self>>
     */
    public static function perModul(): array
    {
        $hasil = [];

        foreach (self::cases() as $izin) {
            $hasil[$izin->modul()][] = $izin;
        }

        return $hasil;
    }
}
