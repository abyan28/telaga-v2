<?php

namespace App\Support\Rbac;

/**
 * Katalog permission `modul.objek.tindakan` (permission-matrix.md §2).
 */
final class KatalogIzin
{
    /**
     * @return array<string, string> kode => deskripsi
     */
    public static function semua(): array
    {
        return [
            'identitas.pengguna.lihat' => 'Melihat daftar akun',
            'identitas.pengguna.undang' => 'Mengirim undangan akun staf',
            'identitas.pengguna.ubah_status' => 'Menangguhkan/menonaktifkan/mengaktifkan akun',
            'identitas.role.lihat' => 'Melihat role dan permission',
            'identitas.role.kelola' => 'Memberi/mencabut role dan mengubah izin role (sensitif, diaudit)',
            'identitas.orang.tinjau_kecocokan' => 'Meninjau dan menautkan kecocokan data orang',
            'identitas.hubungan_wali.verifikasi' => 'Memverifikasi hubungan wali tambahan dengan anak',
            'identitas.kode_aktivasi.terbitkan' => 'Menerbitkan kode aktivasi akun wali lama',
            'audit.log.lihat' => 'Melihat audit log',
            'pengaturan.sistem.lihat' => 'Melihat pengaturan sistem',
            'pengaturan.sistem.ubah' => 'Mengubah pengaturan sistem (diaudit)',
            'akademik.master.lihat' => 'Melihat data master akademik',
            'akademik.master.kelola' => 'Mengelola tahun ajaran, periode, kelas, ruangan, referensi',
            'akademik.penugasan.kelola' => 'Mengelola penugasan akademik',
            'akademik.tahun_ajaran.wizard' => 'Membuat tahun ajaran berikutnya',
            'ppdb.periode.lihat' => 'Melihat periode PPDB',
            'ppdb.periode.kelola' => 'Mengelola periode PPDB',
            'ppdb.pengaturan.kelola' => 'Buka/tutup PPDB, kuota, tahun ajaran target',
            'ppdb.pendaftaran.ajukan' => 'Mengajukan pendaftaran (wali)',
            'ppdb.pendaftaran.lihat' => 'Melihat pendaftaran',
            'ppdb.pendaftaran.periksa' => 'Memeriksa dokumen pendaftaran',
            'ppdb.pendaftaran.putuskan' => 'Memutuskan penerimaan',
            'ppdb.izin_edit.kelola' => 'Memberi izin edit kepada wali',
            'ppdb.keputusan.ubah' => 'Mengubah keputusan PPDB',
            'siswa.siswa.lihat' => 'Melihat data siswa',
            'siswa.siswa.buat' => 'Membuat siswa',
            'siswa.siswa.ubah' => 'Mengubah data siswa',
            'siswa.nis.buat' => 'Aksi Buat NIS massal',
            'siswa.calon.lihat' => 'Melihat halaman Calon Murid',
            'siswa.calon.batalkan' => 'Membatalkan calon murid (memicu refund)',
            'siswa.impor.jalankan' => 'Impor murid CSV/Excel',
            'siswa.penempatan.lihat' => 'Melihat penempatan siswa',
            'siswa.penempatan.kelola' => 'Menetapkan penempatan siswa',
            'siswa.absensi.lihat' => 'Melihat absensi siswa',
            'siswa.absensi.catat' => 'Mencatat absensi siswa',
            'siswa.kesehatan.lihat' => 'Melihat profil kesehatan dan pertumbuhan',
            'siswa.kesehatan.ubah' => 'Mengubah profil kesehatan dan pertumbuhan',
            'siswa.portofolio.lihat' => 'Melihat portofolio',
            'siswa.portofolio.kelola' => 'Mengelola portofolio',
            'pegawai.pegawai.lihat' => 'Melihat pegawai',
            'pegawai.pegawai.kelola' => 'Mengelola pegawai dan jabatan',
            'pegawai.absensi.catat_sendiri' => 'Absen mandiri via ponsel',
            'pegawai.absensi.catat' => 'Mencatat absensi pegawai',
            'pegawai.absensi.koreksi' => 'Mengoreksi absensi pegawai (alasan wajib)',
            'pegawai.absensi.lihat' => 'Melihat absensi pegawai',
            'keuangan.tagihan.lihat' => 'Melihat tagihan',
            'keuangan.tagihan.kelola' => 'Membuat/membatalkan tagihan',
            'keuangan.pembayaran.catat_tunai' => 'Mencatat pembayaran tunai',
            'keuangan.pembayaran.ajukan' => 'Mengajukan bukti pembayaran (wali)',
            'keuangan.pembayaran.verifikasi' => 'Memverifikasi pembayaran non-tunai',
            'keuangan.pembayaran.posting' => 'Memposting pembayaran',
            'keuangan.pembayaran.alokasi' => 'Mengalokasikan pembayaran',
            'keuangan.pembayaran.balik' => 'Reversal pembayaran (alasan wajib)',
            'keuangan.refund.ajukan' => 'Mengajukan refund',
            'keuangan.refund.setujui' => 'Menyetujui refund',
            'keuangan.pengunduran_diri.catat' => 'Mencatat pengunduran diri',
            'keuangan.akun.kelola' => 'Mengelola akun kas/bank',
            'keuangan.mutasi.lihat' => 'Melihat mutasi keuangan',
            'keuangan.mutasi.catat' => 'Mencatat mutasi keuangan',
            'keuangan.transfer.catat' => 'Mencatat transfer antar-akun',
            'tabungan.setoran.catat' => 'Mencatat setoran tabungan (wali kelas)',
            'tabungan.setoran.terima' => 'Menerima setoran tabungan',
            'tabungan.setoran.posting' => 'Memposting setoran tabungan',
            'tabungan.penarikan.catat' => 'Mencatat penarikan tabungan',
            'tabungan.saldo.lihat' => 'Melihat saldo dan mutasi tabungan',
            'dokumen.dokumen.lihat' => 'Melihat/mengunduh dokumen',
            'dokumen.dokumen.unggah' => 'Mengunggah dokumen',
            'dokumen.versi.verifikasi' => 'Memverifikasi versi dokumen',
            'surat.surat.buat' => 'Membuat surat',
            'surat.surat.terbitkan' => 'Menerbitkan surat',
            'surat.surat.lihat' => 'Melihat surat',
            'rapor.rapor.lihat' => 'Melihat rapor',
            'rapor.rapor.susun' => 'Menyusun rapor (wali kelas)',
            'rapor.rapor.setujui' => 'Menyetujui rapor (Kepala RA)',
            'rapor.rapor.terbitkan' => 'Menerbitkan rapor yang sudah disetujui',
            'rapor.refleksi_orang_tua.isi' => 'Mengisi Refleksi Orang Tua (wali)',
            'komunikasi.pengumuman.kelola' => 'Menyusun pengumuman',
            'komunikasi.pengumuman.terbitkan' => 'Menerbitkan pengumuman',
            'komunikasi.notifikasi.lihat' => 'Melihat notifikasi sendiri',
            'kalender.agenda.lihat' => 'Melihat agenda',
            'kalender.agenda.kelola' => 'Mengelola agenda',
            'cms.konten.kelola' => 'Mengelola konten website',
            'laporan.laporan.lihat' => 'Melihat laporan',
            'laporan.ekspor.murid' => 'Ekspor data murid',
            'laporan.ekspor.spp' => 'Ekspor laporan SPP',
            'laporan.ekspor.transaksi' => 'Ekspor transaksi',
            'sistem.ekspor.jalankan' => 'Menjalankan ekspor sensitif',
        ];
    }

    /**
     * @return list<string>
     */
    public static function kode(): array
    {
        return array_keys(self::semua());
    }
}
