<?php

namespace App\Support\Rbac;

/**
 * Role bawaan dan izin default (permission-matrix.md §1, disetujui pemilik DEC-075).
 * Nilai lingkup: semua, kelas, anak, sendiri, pendaftaran_sendiri. Penyempitan lebih lanjut
 * (mis. wali kelas vs guru pendamping, bagian pembayaran untuk Bendahara) dilakukan Policy.
 */
final class RoleBawaan
{
    public const ADMIN_UTAMA = 'admin_utama';

    public const ADMIN_SEKOLAH = 'admin_sekolah';

    public const KEPALA_RA = 'kepala_ra';

    public const BENDAHARA = 'bendahara';

    public const GURU = 'guru';

    public const WALI_MURID = 'wali_murid';

    /** Izin yang hanya bermakna bagi wali; tidak diberikan ke Admin Utama. */
    private const KHUSUS_WALI = [
        'ppdb.pendaftaran.ajukan',
        'keuangan.pembayaran.ajukan',
        'rapor.refleksi_orang_tua.isi',
        'pegawai.absensi.catat_sendiri',
    ];

    /**
     * @return array<string, array{nama: string, deskripsi: string, izin: array<string, string>}>
     */
    public static function semua(): array
    {
        return [
            self::ADMIN_UTAMA => [
                'nama' => 'Admin Utama',
                'deskripsi' => 'Akses penuh sistem; tidak mengabaikan audit dan integritas transaksi',
                'izin' => self::adminUtama(),
            ],
            self::ADMIN_SEKOLAH => [
                'nama' => 'Admin Sekolah',
                'deskripsi' => 'Administrasi sekolah; tanpa pengaturan sistem dan pengelolaan role',
                'izin' => self::semuaLingkup([
                    'identitas.pengguna.lihat', 'identitas.pengguna.undang', 'identitas.pengguna.ubah_status',
                    'identitas.orang.tinjau_kecocokan', 'identitas.hubungan_wali.verifikasi', 'identitas.kode_aktivasi.terbitkan',
                    'audit.log.lihat',
                    'akademik.master.lihat', 'akademik.master.kelola', 'akademik.penugasan.kelola', 'akademik.tahun_ajaran.wizard',
                    'ppdb.periode.lihat', 'ppdb.periode.kelola', 'ppdb.pengaturan.kelola', 'ppdb.pendaftaran.lihat',
                    'ppdb.pendaftaran.periksa', 'ppdb.pendaftaran.putuskan', 'ppdb.izin_edit.kelola', 'ppdb.keputusan.ubah',
                    'siswa.siswa.lihat', 'siswa.siswa.buat', 'siswa.siswa.ubah', 'siswa.nis.buat', 'siswa.calon.lihat',
                    'siswa.calon.batalkan', 'siswa.impor.jalankan', 'siswa.penempatan.lihat', 'siswa.penempatan.kelola',
                    'siswa.absensi.lihat', 'siswa.absensi.catat', 'siswa.kesehatan.lihat', 'siswa.kesehatan.ubah',
                    'siswa.portofolio.lihat', 'siswa.portofolio.kelola',
                    'pegawai.pegawai.lihat', 'pegawai.pegawai.kelola', 'pegawai.absensi.catat', 'pegawai.absensi.koreksi', 'pegawai.absensi.lihat',
                    'keuangan.tagihan.lihat', 'keuangan.pembayaran.catat_tunai', 'keuangan.refund.ajukan', 'keuangan.refund.setujui',
                    'keuangan.pengunduran_diri.catat',
                    'tabungan.saldo.lihat',
                    'dokumen.dokumen.lihat', 'dokumen.dokumen.unggah', 'dokumen.versi.verifikasi',
                    'surat.surat.buat', 'surat.surat.terbitkan', 'surat.surat.lihat',
                    'rapor.rapor.lihat',
                    'komunikasi.pengumuman.kelola', 'komunikasi.pengumuman.terbitkan', 'komunikasi.notifikasi.lihat',
                    'kalender.agenda.lihat', 'kalender.agenda.kelola', 'cms.konten.kelola',
                    'laporan.laporan.lihat', 'laporan.ekspor.murid',
                ]),
            ],
            self::KEPALA_RA => [
                'nama' => 'Kepala RA',
                'deskripsi' => 'Pemantauan, persetujuan dan penerbitan rapor, keputusan penerimaan',
                'izin' => self::semuaLingkup([
                    'akademik.master.lihat', 'ppdb.periode.lihat', 'ppdb.pendaftaran.lihat', 'ppdb.pendaftaran.putuskan', 'ppdb.keputusan.ubah',
                    'siswa.siswa.lihat', 'siswa.calon.lihat', 'siswa.penempatan.lihat', 'siswa.penempatan.kelola',
                    'siswa.absensi.lihat', 'siswa.kesehatan.lihat', 'siswa.portofolio.lihat',
                    'pegawai.pegawai.lihat', 'pegawai.absensi.lihat',
                    'keuangan.tagihan.lihat', 'keuangan.mutasi.lihat', 'tabungan.saldo.lihat',
                    'dokumen.dokumen.lihat', 'surat.surat.lihat',
                    'rapor.rapor.lihat', 'rapor.rapor.setujui', 'rapor.rapor.terbitkan',
                    'komunikasi.pengumuman.kelola', 'komunikasi.pengumuman.terbitkan', 'komunikasi.notifikasi.lihat',
                    'kalender.agenda.lihat', 'laporan.laporan.lihat',
                ]),
            ],
            self::BENDAHARA => [
                'nama' => 'Bendahara',
                'deskripsi' => 'Tagihan, pembayaran, kas/bank, tabungan, rekonsiliasi',
                'izin' => self::semuaLingkup([
                    'audit.log.lihat',
                    'ppdb.periode.lihat', 'ppdb.pendaftaran.lihat', 'ppdb.pendaftaran.periksa',
                    'siswa.siswa.lihat', 'siswa.calon.lihat', 'siswa.calon.batalkan',
                    'keuangan.tagihan.lihat', 'keuangan.tagihan.kelola', 'keuangan.pembayaran.catat_tunai',
                    'keuangan.pembayaran.verifikasi', 'keuangan.pembayaran.posting', 'keuangan.pembayaran.alokasi',
                    'keuangan.pembayaran.balik', 'keuangan.refund.ajukan', 'keuangan.refund.setujui',
                    'keuangan.pengunduran_diri.catat', 'keuangan.akun.kelola', 'keuangan.mutasi.lihat',
                    'keuangan.mutasi.catat', 'keuangan.transfer.catat',
                    'tabungan.setoran.catat', 'tabungan.setoran.terima', 'tabungan.setoran.posting',
                    'tabungan.penarikan.catat', 'tabungan.saldo.lihat',
                    'dokumen.dokumen.lihat', 'dokumen.versi.verifikasi',
                    'komunikasi.notifikasi.lihat', 'kalender.agenda.lihat',
                    'laporan.laporan.lihat', 'laporan.ekspor.spp', 'laporan.ekspor.transaksi',
                ]),
            ],
            self::GURU => [
                'nama' => 'Guru',
                'deskripsi' => 'Akses kelas yang ditugaskan; wali kelas menyusun rapor dan mencatat setoran (dipersempit Policy)',
                'izin' => [
                    ...self::denganLingkup('kelas', [
                        'siswa.siswa.lihat', 'siswa.penempatan.lihat', 'siswa.absensi.lihat', 'siswa.absensi.catat',
                        'siswa.kesehatan.lihat', 'siswa.kesehatan.ubah', 'siswa.portofolio.lihat',
                        'tabungan.setoran.catat', 'tabungan.saldo.lihat',
                        'dokumen.dokumen.lihat', 'dokumen.dokumen.unggah',
                        'rapor.rapor.lihat', 'rapor.rapor.susun',
                        'komunikasi.pengumuman.kelola', 'komunikasi.pengumuman.terbitkan',
                        'laporan.laporan.lihat',
                    ]),
                    ...self::denganLingkup('sendiri', [
                        'pegawai.pegawai.lihat', 'pegawai.absensi.catat_sendiri', 'pegawai.absensi.lihat',
                        'komunikasi.notifikasi.lihat',
                    ]),
                    ...self::denganLingkup('semua', ['akademik.master.lihat', 'kalender.agenda.lihat']),
                ],
            ],
            self::WALI_MURID => [
                'nama' => 'Wali Murid',
                'deskripsi' => 'Anak yang hubungannya terverifikasi dan pendaftaran milik sendiri',
                'izin' => [
                    ...self::denganLingkup('pendaftaran_sendiri', ['ppdb.pendaftaran.ajukan', 'ppdb.pendaftaran.lihat']),
                    ...self::denganLingkup('anak', [
                        'siswa.siswa.lihat', 'siswa.absensi.lihat', 'siswa.kesehatan.lihat', 'siswa.portofolio.lihat',
                        'keuangan.tagihan.lihat', 'keuangan.pembayaran.ajukan', 'tabungan.saldo.lihat',
                        'dokumen.dokumen.lihat', 'dokumen.dokumen.unggah', 'rapor.rapor.lihat', 'rapor.refleksi_orang_tua.isi',
                    ]),
                    ...self::denganLingkup('sendiri', ['komunikasi.notifikasi.lihat']),
                    ...self::denganLingkup('semua', ['kalender.agenda.lihat']),
                ],
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function adminUtama(): array
    {
        $kode = array_values(array_diff(KatalogIzin::kode(), self::KHUSUS_WALI));

        return self::semuaLingkup($kode);
    }

    /**
     * @param  list<string>  $kode
     * @return array<string, string>
     */
    private static function semuaLingkup(array $kode): array
    {
        return self::denganLingkup('semua', $kode);
    }

    /**
     * @param  list<string>  $kode
     * @return array<string, string>
     */
    private static function denganLingkup(string $lingkup, array $kode): array
    {
        return array_fill_keys($kode, $lingkup);
    }
}
