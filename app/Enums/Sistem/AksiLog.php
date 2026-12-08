<?php

namespace App\Enums\Sistem;

/**
 * Kode aksi log aktivitas yang dikenal beserta labelnya (alur 2). Kolom `aksi` tetap teks bebas
 * karena task lain menambah kode baru, misalnya `pembayaran.verifikasi`. Kode yang belum
 * ada di sini ditampilkan apa adanya.
 */
enum AksiLog: string
{
    case Login = 'login';
    case Logout = 'logout';
    case LoginGagal = 'login_gagal';
    case Tambah = 'tambah';
    case Ubah = 'ubah';
    case Hapus = 'hapus';
    case Ekspor = 'ekspor';
    case PeranAtur = 'akun.peran_atur';
    case AdminDibuat = 'akun.admin_dibuat';
    case TautanAktivasiKirim = 'akun.tautan_aktivasi_kirim';
    case Aktivasi = 'akun.aktivasi';
    case KataSandiAturUlang = 'akun.kata_sandi_atur_ulang';
    case KataSandiGanti = 'akun.kata_sandi_ganti';
    case EmailMinta = 'akun.email_minta';
    case EmailGanti = 'akun.email_ganti';
    case UsernameGanti = 'akun.username_ganti';
    case KeluarSemuaPerangkat = 'akun.keluar_semua_perangkat';
    case EmailGagalKirimUlang = 'email_gagal.kirim_ulang';
    case TahunAjaranAktifkan = 'tahun_ajaran.aktifkan';
    case AkunNonaktifkan = 'akun.nonaktifkan';
    case AkunAktifkanKembali = 'akun.aktifkan_kembali';
    case TautanAktivasiSalin = 'akun.tautan_aktivasi_salin';
    case WilayahMuat = 'wilayah.muat';
    case MuridStatus = 'murid.status';
    case MuridBatalStatus = 'murid.batal_status';
    case MuridTempatkan = 'murid.tempatkan';
    case MuridFoto = 'murid.foto';
    case WaliTautkan = 'wali.tautkan';
    case WaliLepas = 'wali.lepas';
    case AkunNonaktifkanOtomatis = 'akun.nonaktifkan_otomatis';
    case AkunTautanAktivasiMassal = 'akun.tautan_aktivasi_massal';
    case MuridImpor = 'murid.impor';
    case KenaikanSimpan = 'kenaikan.simpan';
    case TagihanPenagihan = 'tagihan.penagihan';
    case TagihanBatal = 'tagihan.batal';
    case TagihanKeringanan = 'tagihan.keringanan';
    case TagihanSpp = 'tagihan.spp';
    case TagihanImporSaldoAwal = 'tagihan.impor_saldo_awal';
    case PembayaranUnggah = 'pembayaran.unggah';
    case PembayaranCatat = 'pembayaran.catat';
    case PembayaranSebelumMulai = 'pembayaran.sebelum_mulai';
    case PembayaranSahkan = 'pembayaran.sahkan';
    case PembayaranTolak = 'pembayaran.tolak';
    case PembayaranBatal = 'pembayaran.batal';
    case PengembalianCatat = 'pengembalian.catat';
    case PengembalianBatal = 'pengembalian.batal';
    case PengembalianKelebihanPengunduran = 'pengembalian.kelebihan_pengunduran';
    case KasCatat = 'kas.catat';
    case KasPindah = 'kas.pindah';
    case KasBatal = 'kas.batal';
    case KasTutupBuku = 'kas.tutup_buku';
    case KasBukaBulan = 'kas.buka_bulan';
    case AkunKasSimpan = 'akun_kas.simpan';
    case AkunKasAktif = 'akun_kas.aktif';
    case AkunKasHapus = 'akun_kas.hapus';
    case KategoriKasSimpan = 'kategori_kas.simpan';
    case KategoriKasAktif = 'kategori_kas.aktif';
    case KategoriKasHapus = 'kategori_kas.hapus';
    case TabunganSetorKelas = 'tabungan.setor_kelas';
    case TabunganUbahSetoran = 'tabungan.ubah_setoran';
    case TabunganPosting = 'tabungan.posting';
    case TabunganSetorLangsung = 'tabungan.setor_langsung';
    case TabunganBayarTagihan = 'tabungan.bayar_tagihan';
    case TabunganTarik = 'tabungan.tarik';
    case TabunganPembagian = 'tabungan.pembagian';
    case TabunganBatal = 'tabungan.batal';
    case TabunganImporSaldoAwal = 'tabungan.impor_saldo_awal';
    case PpdbPeriodeBuka = 'ppdb.periode_buka';
    case PpdbPeriodeTutup = 'ppdb.periode_tutup';
    case PpdbBuat = 'ppdb.buat';
    case PpdbKirim = 'ppdb.kirim';
    case PpdbBetulkanIsian = 'ppdb.betulkan_isian';
    case PpdbDokumenUnggah = 'ppdb.dokumen_unggah';
    case PpdbPeriksaDokumen = 'ppdb.periksa_dokumen';
    case PpdbMintaPerbaikan = 'ppdb.minta_perbaikan';
    case PpdbTerima = 'ppdb.terima';
    case PpdbTolak = 'ppdb.tolak';
    case PpdbBatal = 'ppdb.batal';
    case PpdbPilihDaftarTunggu = 'ppdb.pilih_daftar_tunggu';
    case PpdbBukaKembali = 'ppdb.buka_kembali';
    case PpdbUbahTingkat = 'ppdb.ubah_tingkat';
    case PpdbPengecualian = 'ppdb.pengecualian';
    case PpdbCabutPengecualian = 'ppdb.cabut_pengecualian';
    case PpdbPengunduranDiri = 'ppdb.pengunduran_diri';
    case PpdbNis = 'ppdb.nis';
    case PpdbJadikanAktif = 'ppdb.jadikan_aktif';
    case HariLiburSimpan = 'hari_libur.simpan';
    case HariLiburHapus = 'hari_libur.hapus';
    case AbsensiSimpan = 'absensi.simpan';
    case PengajuanIzinAjukan = 'pengajuan_izin.ajukan';
    case PengajuanIzinBatal = 'pengajuan_izin.batal';
    case PengajuanIzinTerima = 'pengajuan_izin.terima';
    case PengajuanIzinTolak = 'pengajuan_izin.tolak';
    case PengumumanSimpan = 'pengumuman.simpan';
    case PengumumanTerbit = 'pengumuman.terbit';
    case PengumumanTarik = 'pengumuman.tarik';
    case PengumumanHapus = 'pengumuman.hapus';
    case TemplateRaporSimpan = 'template_rapor.simpan';
    case DaftarRaporSimpan = 'daftar_rapor.simpan';
    case ButirCapaianHapus = 'butir_capaian.hapus';
    case ButirHafalanSimpan = 'butir_hafalan.simpan';
    case ButirHafalanHapus = 'butir_hafalan.hapus';
    case BagianCapaianTambah = 'bagian_capaian.tambah';
    case BagianCapaianHapus = 'bagian_capaian.hapus';
    case LatarRaporSimpan = 'latar_rapor.simpan';
    case RaporBuatDraf = 'rapor.buat_draf';
    case KokurikulerSimpan = 'kokurikuler.simpan';
    case FotoKegiatanUnggah = 'foto_kegiatan.unggah';
    case FotoKegiatanHapus = 'foto_kegiatan.hapus';
    case JadwalRaporSimpan = 'jadwal_rapor.simpan';
    case PengukuranSimpan = 'pengukuran.simpan';
    case RaporAjukan = 'rapor.ajukan';
    case RaporKembalikan = 'rapor.kembalikan';
    case RaporTerbitkan = 'rapor.terbitkan';
    case RaporBukaRevisi = 'rapor.buka_revisi';
    case WajibAbsenAtur = 'akun.wajib_absen';
    case AbsenPegawaiMasuk = 'absensi_pegawai.masuk';
    case AbsenPegawaiPulang = 'absensi_pegawai.pulang';
    case TitikAbsenSimpan = 'titik_absen.simpan';
    case TitikAbsenHapus = 'titik_absen.hapus';
    case AbsensiPegawaiKoreksi = 'absensi_pegawai.koreksi';
    case KetidakhadiranCatat = 'absensi_pegawai.ketidakhadiran';
    case JenisKetidakhadiranSimpan = 'jenis_ketidakhadiran.simpan';
    case JenisKetidakhadiranHapus = 'jenis_ketidakhadiran.hapus';
    case PengajuanKetidakhadiranAjukan = 'pengajuan_ketidakhadiran.ajukan';
    case PengajuanKetidakhadiranBukti = 'pengajuan_ketidakhadiran.bukti';
    case PengajuanKetidakhadiranBatal = 'pengajuan_ketidakhadiran.batal';
    case PengajuanKetidakhadiranTerima = 'pengajuan_ketidakhadiran.terima';
    case PengajuanKetidakhadiranTolak = 'pengajuan_ketidakhadiran.tolak';
    case JenisSuratSimpan = 'jenis_surat.simpan';
    case JenisSuratHapus = 'jenis_surat.hapus';
    case GambarSuratSimpan = 'surat.gambar';

    /**
     * Nama yang tampil di halaman log.
     */
    public function label(): string
    {
        return match ($this) {
            self::Login => 'Masuk',
            self::Logout => 'Keluar',
            self::LoginGagal => 'Gagal masuk',
            self::Tambah => 'Tambah data',
            self::Ubah => 'Ubah data',
            self::Hapus => 'Hapus data',
            self::Ekspor => 'Ekspor data',
            self::PeranAtur => 'Atur peran akun',
            self::AdminDibuat => 'Buat akun Admin',
            self::TautanAktivasiKirim => 'Kirim tautan aktivasi',
            self::Aktivasi => 'Aktivasi akun',
            self::KataSandiAturUlang => 'Atur ulang kata sandi',
            self::KataSandiGanti => 'Ganti kata sandi',
            self::EmailMinta => 'Minta ganti email',
            self::EmailGanti => 'Ganti email',
            self::UsernameGanti => 'Ganti username',
            self::KeluarSemuaPerangkat => 'Keluar dari semua perangkat',
            self::EmailGagalKirimUlang => 'Kirim ulang email gagal',
            self::TahunAjaranAktifkan => 'Aktifkan tahun ajaran',
            self::AkunNonaktifkan => 'Nonaktifkan akun',
            self::AkunAktifkanKembali => 'Aktifkan kembali akun',
            self::TautanAktivasiSalin => 'Salin tautan aktivasi',
            self::WilayahMuat => 'Muat data wilayah',
            self::MuridStatus => 'Ubah status murid',
            self::MuridBatalStatus => 'Batalkan status murid',
            self::MuridTempatkan => 'Tempatkan murid di kelas',
            self::MuridFoto => 'Ganti foto murid',
            self::WaliTautkan => 'Tautkan wali ke anak',
            self::WaliLepas => 'Lepas wali dari anak',
            self::AkunNonaktifkanOtomatis => 'Nonaktifkan akun otomatis',
            self::AkunTautanAktivasiMassal => 'Kirim tautan aktivasi massal',
            self::MuridImpor => 'Impor data murid',
            self::KenaikanSimpan => 'Simpan rencana kenaikan kelas',
            self::TagihanPenagihan => 'Buat penagihan',
            self::TagihanBatal => 'Batalkan tagihan',
            self::TagihanKeringanan => 'Keringanan tagihan',
            self::TagihanSpp => 'Buat SPP bulanan',
            self::TagihanImporSaldoAwal => 'Impor tunggakan lama',
            self::PembayaranUnggah => 'Unggah bukti pembayaran',
            self::PembayaranCatat => 'Catat pembayaran',
            self::PembayaranSebelumMulai => 'Catat pembayaran sebelum tanggal mulai',
            self::PembayaranSahkan => 'Sahkan pembayaran',
            self::PembayaranTolak => 'Tolak pembayaran',
            self::PembayaranBatal => 'Batalkan pembayaran',
            self::PengembalianCatat => 'Catat pengembalian uang',
            self::PengembalianBatal => 'Batalkan pengembalian uang',
            self::PengembalianKelebihanPengunduran => 'Kembalikan kelebihan bayar pengunduran diri',
            self::KasCatat => 'Catat kas',
            self::KasPindah => 'Pindah dana',
            self::KasBatal => 'Batalkan catatan kas',
            self::KasTutupBuku => 'Tutup buku bulanan',
            self::KasBukaBulan => 'Buka kembali bulan',
            self::AkunKasSimpan => 'Simpan akun kas',
            self::AkunKasAktif => 'Ubah aktif akun kas',
            self::AkunKasHapus => 'Hapus akun kas',
            self::KategoriKasSimpan => 'Simpan kategori kas',
            self::KategoriKasAktif => 'Ubah aktif kategori kas',
            self::KategoriKasHapus => 'Hapus kategori kas',
            self::TabunganSetorKelas => 'Catat setoran tabungan kelas',
            self::TabunganUbahSetoran => 'Ubah setoran tabungan',
            self::TabunganPosting => 'Posting setoran tabungan',
            self::TabunganSetorLangsung => 'Setoran tabungan langsung',
            self::TabunganBayarTagihan => 'Bayar tagihan dari tabungan',
            self::TabunganTarik => 'Penarikan tabungan',
            self::TabunganPembagian => 'Pembagian tabungan akhir tahun',
            self::TabunganBatal => 'Batalkan transaksi tabungan',
            self::TabunganImporSaldoAwal => 'Impor saldo awal tabungan',
            self::PpdbPeriodeBuka => 'Buka periode PPDB',
            self::PpdbPeriodeTutup => 'Tutup periode PPDB',
            self::PpdbBuat => 'Buat pendaftaran oleh sekolah',
            self::PpdbKirim => 'Kirim formulir PPDB',
            self::PpdbBetulkanIsian => 'Betulkan isian formulir PPDB',
            self::PpdbDokumenUnggah => 'Unggah dokumen PPDB',
            self::PpdbPeriksaDokumen => 'Periksa dokumen PPDB',
            self::PpdbMintaPerbaikan => 'Minta perbaikan formulir PPDB',
            self::PpdbTerima => 'Terima pendaftaran PPDB',
            self::PpdbTolak => 'Tolak pendaftaran PPDB',
            self::PpdbBatal => 'Batalkan pendaftaran PPDB',
            self::PpdbPilihDaftarTunggu => 'Pilih dari daftar tunggu PPDB',
            self::PpdbBukaKembali => 'Buka kembali keputusan PPDB',
            self::PpdbUbahTingkat => 'Ubah tingkat tujuan PPDB',
            self::PpdbPengecualian => 'Beri pengecualian syarat bayar',
            self::PpdbCabutPengecualian => 'Cabut pengecualian syarat bayar',
            self::PpdbPengunduranDiri => 'Catat pengunduran diri',
            self::PpdbNis => 'Buat NIS',
            self::PpdbJadikanAktif => 'Jadikan Calon Aktif',
            self::HariLiburSimpan => 'Simpan hari libur',
            self::HariLiburHapus => 'Hapus hari libur',
            self::AbsensiSimpan => 'Simpan absensi kelas',
            self::PengajuanIzinAjukan => 'Ajukan izin atau sakit',
            self::PengajuanIzinBatal => 'Batalkan pengajuan izin atau sakit',
            self::PengajuanIzinTerima => 'Terima pengajuan izin atau sakit',
            self::PengajuanIzinTolak => 'Tolak pengajuan izin atau sakit',
            self::PengumumanSimpan => 'Simpan pengumuman',
            self::PengumumanTerbit => 'Terbitkan pengumuman',
            self::PengumumanTarik => 'Tarik pengumuman',
            self::PengumumanHapus => 'Hapus draf pengumuman',
            self::TemplateRaporSimpan => 'Simpan butir capaian rapor',
            self::DaftarRaporSimpan => 'Simpan daftar isian rapor',
            self::ButirCapaianHapus => 'Hapus butir capaian rapor',
            self::ButirHafalanSimpan => 'Simpan butir hafalan',
            self::ButirHafalanHapus => 'Hapus butir hafalan',
            self::BagianCapaianTambah => 'Tambah bagian capaian rapor',
            self::BagianCapaianHapus => 'Hapus bagian capaian rapor',
            self::LatarRaporSimpan => 'Ganti latar rapor',
            self::RaporBuatDraf => 'Buat draf rapor',
            self::KokurikulerSimpan => 'Simpan uraian kokurikuler kelas',
            self::FotoKegiatanUnggah => 'Unggah foto kegiatan',
            self::FotoKegiatanHapus => 'Hapus foto kegiatan',
            self::JadwalRaporSimpan => 'Atur jadwal rapor',
            self::PengukuranSimpan => 'Simpan pengukuran tumbuh kembang',
            self::RaporAjukan => 'Ajukan rapor',
            self::RaporKembalikan => 'Kembalikan rapor',
            self::RaporTerbitkan => 'Setujui dan terbitkan rapor',
            self::RaporBukaRevisi => 'Buka revisi rapor',
            self::WajibAbsenAtur => 'Atur wajib absen',
            self::AbsenPegawaiMasuk => 'Absen masuk pegawai',
            self::AbsenPegawaiPulang => 'Absen pulang pegawai',
            self::TitikAbsenSimpan => 'Simpan titik lokasi absen',
            self::TitikAbsenHapus => 'Hapus titik lokasi absen',
            self::AbsensiPegawaiKoreksi => 'Koreksi absensi pegawai',
            self::KetidakhadiranCatat => 'Catat ketidakhadiran pegawai',
            self::JenisKetidakhadiranSimpan => 'Simpan jenis ketidakhadiran',
            self::JenisKetidakhadiranHapus => 'Hapus jenis ketidakhadiran',
            self::PengajuanKetidakhadiranAjukan => 'Ajukan ketidakhadiran',
            self::PengajuanKetidakhadiranBukti => 'Unggah bukti ketidakhadiran',
            self::PengajuanKetidakhadiranBatal => 'Batalkan pengajuan ketidakhadiran',
            self::PengajuanKetidakhadiranTerima => 'Terima pengajuan ketidakhadiran',
            self::PengajuanKetidakhadiranTolak => 'Tolak pengajuan ketidakhadiran',
            self::JenisSuratSimpan => 'Simpan jenis surat',
            self::JenisSuratHapus => 'Hapus jenis surat',
            self::GambarSuratSimpan => 'Ubah tanda tangan atau stempel',
        };
    }

    /**
     * Label untuk kode apa pun: dari enum jika dikenal, kalau tidak kodenya sendiri.
     */
    public static function labelDari(string $kode): string
    {
        return self::tryFrom($kode)?->label() ?? $kode;
    }
}
