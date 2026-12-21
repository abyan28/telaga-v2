<?php

namespace App\Enums\Sistem;

use App\Actions\Beranda\SimpanFotoKartu;
use App\Enums\Beranda\BagianSitus;
use App\Enums\Beranda\GambarFasilitas;
use App\Enums\Beranda\GambarPembiasaan;
use App\Enums\Beranda\IkonKegiatan;
use Illuminate\Validation\Rule;

/**
 * Semua kunci pengaturan sistem beserta nama, nilai bawaan, dan aturan isiannya
 * (docs/database.md, tabel pengaturan). Daftar ini ditulis di kode, sehingga menambah
 * pengaturan baru tidak mengubah struktur tabel. Nilai yang kosong berarti memakai bawaan.
 */
enum KunciPengaturan: string
{
    case NamaAplikasi = 'nama_aplikasi';
    case KepanjanganAplikasi = 'kepanjangan_aplikasi';
    case NamaSekolah = 'nama_sekolah';
    case Nsm = 'nsm';
    case Npsn = 'npsn';
    case NamaYayasan = 'nama_yayasan';
    case AktaNotaris = 'akta_notaris';
    case Akreditasi = 'akreditasi';
    case SkIzinOperasional = 'sk_izin_operasional';
    case TahunBerdiri = 'tahun_berdiri';
    case Logo = 'logo';
    case Alamat = 'alamat';
    case Kota = 'kota';
    case KodeWilayahSekolah = 'kode_wilayah_sekolah';
    case HariSekolah = 'hari_sekolah';
    case BatasBayarBiayaPendaftaran = 'batas_bayar_biaya_pendaftaran';
    case BatasEmailMassalHarian = 'batas_email_massal_harian';
    case PersenPotonganPengunduranDiri = 'persen_potongan_pengunduran_diri';
    case PersenSyaratAktif = 'persen_syarat_aktif';
    case BatasPindahanKelompokB = 'batas_pindahan_kelompok_b';
    case TanggalBuatSpp = 'tanggal_buat_spp';
    case AkunKasTunaiBawaanId = 'akun_kas_tunai_bawaan_id';
    case AkunKasTabunganBawaanId = 'akun_kas_tabungan_bawaan_id';
    case BulanPembagianTabungan = 'bulan_pembagian_tabungan';
    case RefleksiGuruBawaan = 'refleksi_guru_bawaan';
    case FaseRapor = 'fase_rapor';
    case LatarRapor = 'latar_rapor';
    case LatarDokumentasi = 'latar_dokumentasi';
    case LogoQiroati = 'logo_qiroati';
    case JamKerja = 'jam_kerja';
    case ToleransiTelat = 'toleransi_telat';
    case AbsenPonselAktif = 'absen_ponsel_aktif';
    case JedaTapKartu = 'jeda_tap_kartu';
    case LamaProfilTap = 'lama_profil_tap';
    case AkunPenandaTanganId = 'akun_penanda_tangan_id';
    case FormatNomorSurat = 'format_nomor_surat';
    case JabatanPenandaSurat = 'jabatan_penanda_surat';
    case GambarTandaTangan = 'gambar_tanda_tangan';
    case GambarStempel = 'gambar_stempel';
    case SitusJudul = 'situs_judul';
    case SitusKataBerganti = 'situs_kata_berganti';
    case SitusPengantar = 'situs_pengantar';
    case SitusFotoPembuka = 'situs_foto_pembuka';
    case SitusKaryaAnak = 'situs_karya_anak';
    case SitusFakta = 'situs_fakta';
    case SitusVisi = 'situs_visi';
    case SitusMisi = 'situs_misi';
    case SitusProfil = 'situs_profil';
    case SitusTanyaJawabPpdb = 'situs_tanya_jawab_ppdb';
    case SitusPpdbBerikutnya = 'situs_ppdb_berikutnya';
    case SitusJudulBagian = 'situs_judul_bagian';
    case SitusProgramKelas = 'situs_program_kelas';
    case SitusKegiatan = 'situs_kegiatan';
    case SitusJadwalHarian = 'situs_jadwal_harian';
    case SitusPembiasaan = 'situs_pembiasaan';
    case SitusFasilitas = 'situs_fasilitas';
    case KontakWhatsapp = 'kontak_whatsapp';
    case KontakEmail = 'kontak_email';
    case KontakJamLayanan = 'kontak_jam_layanan';
    case MedsosInstagram = 'medsos_instagram';
    case MedsosFacebook = 'medsos_facebook';
    case MedsosYoutube = 'medsos_youtube';
    case TitikPeta = 'titik_peta';

    /** Hari dalam seminggu, dipakai hari sekolah dan jam kerja. */
    public const HARI = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];

    /**
     * Nama pengaturan yang tampil di halaman Pengaturan.
     */
    public function label(): string
    {
        return match ($this) {
            self::NamaAplikasi => 'Nama Aplikasi',
            self::KepanjanganAplikasi => 'Kepanjangan Nama Aplikasi',
            self::NamaSekolah => 'Nama Sekolah',
            self::Nsm => 'NSM',
            self::Npsn => 'NPSN',
            self::NamaYayasan => 'Nama Yayasan',
            self::AktaNotaris => 'Akta Notaris',
            self::Akreditasi => 'Akreditasi',
            self::SkIzinOperasional => 'SK Izin Operasional',
            self::TahunBerdiri => 'Tahun Berdiri',
            self::Logo => 'Logo Sekolah',
            self::Alamat => 'Alamat Sekolah',
            self::Kota => 'Kota',
            self::KodeWilayahSekolah => 'Wilayah Sekolah',
            self::HariSekolah => 'Hari Sekolah',
            self::BatasBayarBiayaPendaftaran => 'Batas Bayar Biaya Pendaftaran (Hari)',
            self::BatasEmailMassalHarian => 'Batas Email Massal per Hari',
            self::PersenPotonganPengunduranDiri => 'Potongan Pengunduran Diri (%)',
            self::PersenSyaratAktif => 'Syarat Biaya Penerimaan untuk Menjadi Murid Aktif (%)',
            self::BatasPindahanKelompokB => 'Batas Pindahan ke Kelompok B',
            self::TanggalBuatSpp => 'Tanggal Pembuatan SPP Bulanan',
            self::AkunKasTunaiBawaanId => 'Akun Kas Tunai Bawaan',
            self::AkunKasTabunganBawaanId => 'Akun Kas Tabungan Bawaan',
            self::BulanPembagianTabungan => 'Bulan Pembagian Tabungan',
            self::RefleksiGuruBawaan => 'Refleksi Guru Bawaan',
            self::FaseRapor => 'Fase di Kepala Rapor',
            self::LatarRapor => 'Latar Halaman Rapor',
            self::LatarDokumentasi => 'Latar Halaman Dokumentasi Kegiatan',
            self::LogoQiroati => 'Logo Qiroati',
            self::JamKerja => 'Jam Kerja',
            self::ToleransiTelat => 'Toleransi Telat dan Pulang Cepat (Menit)',
            self::AbsenPonselAktif => 'Absen dari Ponsel Pribadi',
            self::JedaTapKartu => 'Jeda Tap Kartu (Menit)',
            self::LamaProfilTap => 'Lama Profil Tampil di Layar Absen Kartu (Detik)',
            self::AkunPenandaTanganId => 'Penanda Tangan',
            self::FormatNomorSurat => 'Format Nomor Surat',
            self::JabatanPenandaSurat => 'Jabatan Penanda Tangan Surat',
            self::GambarTandaTangan => 'Gambar Tanda Tangan Kepala RA',
            self::GambarStempel => 'Gambar Stempel Sekolah',
            self::SitusJudul => 'Judul Situs Sekolah',
            self::SitusKataBerganti => 'Kata yang Berganti di Judul',
            self::SitusPengantar => 'Pengantar Situs Sekolah',
            self::SitusFotoPembuka => 'Foto Pembuka',
            self::SitusKaryaAnak => 'Karya Anak',
            self::SitusFakta => 'Fakta Sekolah',
            self::SitusVisi => 'Visi',
            self::SitusMisi => 'Misi',
            self::SitusProfil => 'Profil Sekolah',
            self::SitusTanyaJawabPpdb => 'Tanya Jawab PPDB',
            self::SitusPpdbBerikutnya => 'Perkiraan PPDB Berikutnya',
            self::SitusJudulBagian => 'Judul Bagian',
            self::SitusProgramKelas => 'Program Kelas',
            self::SitusKegiatan => 'Kegiatan Belajar',
            self::SitusJadwalHarian => 'Jadwal Sehari',
            self::SitusPembiasaan => 'Pembiasaan Islami',
            self::SitusFasilitas => 'Fasilitas',
            self::KontakWhatsapp => 'WhatsApp',
            self::KontakEmail => 'Email Sekolah',
            self::KontakJamLayanan => 'Jam Layanan',
            self::MedsosInstagram => 'Instagram',
            self::MedsosFacebook => 'Facebook',
            self::MedsosYoutube => 'YouTube',
            self::TitikPeta => 'Titik Peta',
        };
    }

    /**
     * Nilai yang dipakai jika pengaturan belum diisi atau dikosongkan.
     */
    public function bawaan(): mixed
    {
        return match ($this) {
            self::NamaAplikasi => 'TELAGA',
            self::KepanjanganAplikasi => 'Teknologi Layanan Akademik & Guru Al Kautsar',
            self::HariSekolah => ['senin', 'selasa', 'rabu', 'kamis', 'jumat'],
            self::BatasBayarBiayaPendaftaran => 7,
            self::BatasEmailMassalHarian => 170,
            self::PersenPotonganPengunduranDiri, self::PersenSyaratAktif => 30,
            self::BatasPindahanKelompokB => ['hari' => 7, 'bulan' => 9],
            self::TanggalBuatSpp => 1,
            self::BulanPembagianTabungan => 5,
            self::FaseRapor => 'Fondasi',
            self::JamKerja => array_fill_keys(['senin', 'selasa', 'rabu', 'kamis', 'jumat'], ['masuk' => '07:00', 'pulang' => '12:00']),
            self::AbsenPonselAktif => false,
            self::JedaTapKartu => 30,
            self::ToleransiTelat => 15,
            self::LamaProfilTap => 5,
            self::FormatNomorSurat => '{urut}/RA.10.15.027/{kode}/{bulan}/{tahun}',
            self::JabatanPenandaSurat => 'Kepala RA',
            self::TitikPeta => ['lintang' => -6.3629569, 'bujur' => 107.3782270],
            self::SitusJudul => 'Tempat anak {kata} dengan gembira',
            self::SitusKataBerganti => ['belajar', 'bermain', 'mengaji', 'bertumbuh'],
            self::KontakWhatsapp => '085119500027',
            self::MedsosInstagram => 'https://www.instagram.com/alkautsarceria_',
            self::MedsosFacebook => 'https://www.facebook.com/share/19sN6WQiit/',
            self::MedsosYoutube => 'https://youtube.com/@al-kautsarceria',
            default => null,
        };
    }

    /**
     * Identitas sekolah yang tidak boleh dikosongkan (Task 12.6).
     */
    public function wajib(): bool
    {
        return in_array($this, [self::NamaSekolah, self::Alamat, self::Kota], true);
    }

    /**
     * Aturan isian nilai yang disimpan. Kunci '' berlaku untuk nilainya sendiri,
     * kunci lain untuk bagian di dalamnya (misalnya 'hari', atau '*.masuk' untuk daftar).
     *
     * @return array<string, list<mixed>>
     */
    public function aturan(): array
    {
        return match ($this) {
            self::NamaAplikasi => ['' => ['nullable', 'string', 'max:50']],
            self::KepanjanganAplikasi, self::NamaSekolah, self::KontakEmail, self::SitusJudul => ['' => ['nullable', 'string', 'max:150', ...($this === self::KontakEmail ? ['email'] : [])]],
            self::Nsm => ['' => ['nullable', 'string', 'regex:/^[0-9]{12}$/']],
            self::Npsn => ['' => ['nullable', 'string', 'regex:/^[0-9]{8}$/']],
            self::NamaYayasan => ['' => ['nullable', 'string', 'max:150']],
            self::AktaNotaris, self::Akreditasi, self::SkIzinOperasional => ['' => ['nullable', 'string', 'max:255']],
            self::TahunBerdiri => ['' => ['nullable', 'integer', 'between:1900,'.now()->year]],
            self::Logo, self::SitusFotoPembuka, self::LatarRapor, self::LatarDokumentasi, self::LogoQiroati, self::GambarStempel => ['' => ['nullable', 'string', 'max:255']],
            self::GambarTandaTangan => ['' => ['array'], 'lokasi' => ['required', 'string', 'max:255'], 'akun_id' => ['required', 'integer']],
            self::Alamat => ['' => ['nullable', 'string', 'max:500']],
            self::Kota, self::KontakJamLayanan, self::SitusPpdbBerikutnya => ['' => ['nullable', 'string', 'max:100']],
            self::KodeWilayahSekolah => ['' => ['nullable', 'string', 'max:13', Rule::exists('wilayah', 'kode')->where('tingkat', 'kabupaten')]],
            self::HariSekolah => ['' => ['array', 'min:1'], '*' => ['distinct', 'in:'.implode(',', self::HARI)]],
            self::BatasBayarBiayaPendaftaran => ['' => ['integer', 'between:1,90']],
            self::BatasEmailMassalHarian => ['' => ['integer', 'between:1,200']],
            self::PersenPotonganPengunduranDiri, self::PersenSyaratAktif => ['' => ['integer', 'between:0,100']],
            self::BatasPindahanKelompokB => ['' => ['array'], 'hari' => ['required', 'integer', 'between:1,31'], 'bulan' => ['required', 'integer', 'between:1,12']],
            self::TanggalBuatSpp => ['' => ['integer', 'between:1,28']],
            self::AkunKasTunaiBawaanId => ['' => ['nullable', 'integer', Rule::exists('akun_kas', 'id')->where('jenis', 'tunai')->where('aktif', true)]],
            self::AkunKasTabunganBawaanId => ['' => ['nullable', 'integer', Rule::exists('akun_kas', 'id')->where('aktif', true)]],
            self::AkunPenandaTanganId => ['' => ['nullable', 'integer', 'min:1']],
            self::BulanPembagianTabungan => ['' => ['integer', 'between:1,12']],
            self::RefleksiGuruBawaan, self::SitusPengantar => ['' => ['nullable', 'string', 'max:2000']],
            self::FaseRapor => ['' => ['nullable', 'string', 'max:50']],
            self::JabatanPenandaSurat => ['' => ['nullable', 'string', 'max:100']],
            self::JamKerja => ['' => ['array'], '*.masuk' => ['required', 'date_format:H:i'], '*.pulang' => ['required', 'date_format:H:i']],
            self::AbsenPonselAktif => ['' => ['boolean']],
            self::JedaTapKartu => ['' => ['integer', 'between:1,240']],
            self::ToleransiTelat => ['' => ['integer', 'between:0,120']],
            self::LamaProfilTap => ['' => ['integer', 'between:2,30']],
            self::FormatNomorSurat => ['' => ['nullable', 'string', 'max:60', 'regex:/^(?=.*\{urut\})(?=.*\{bulan\})(?=.*\{tahun\}).+$/']],
            self::SitusKataBerganti => ['' => ['array', 'min:1'], '*' => ['string', 'max:30']],
            self::SitusKaryaAnak => ['' => ['array', 'max:4'], '*' => ['string', 'max:255']],
            self::SitusFakta => ['' => ['array', 'max:3'], '*.nilai' => ['required', 'string', 'max:20'], '*.keterangan' => ['required', 'string', 'max:100']],
            self::SitusVisi => ['' => ['nullable', 'string', 'max:2000']],
            self::SitusMisi => ['' => ['array'], '*' => ['string', 'max:500']],
            self::SitusProfil => ['' => ['nullable', 'string', 'max:5000']],
            self::SitusTanyaJawabPpdb => ['' => ['array'], '*.pertanyaan' => ['required', 'string', 'max:300'], '*.jawaban' => ['required', 'string', 'max:2000']],
            self::KontakWhatsapp => ['' => ['nullable', 'string', 'regex:/^[0-9]{9,14}$/']],
            self::SitusJudulBagian => array_merge(
                ['' => ['array:'.implode(',', array_column(BagianSitus::cases(), 'value'))]],
                ...array_map(fn (BagianSitus $bagian): array => [
                    "{$bagian->value}" => ['array:judul,pengantar'],
                    "{$bagian->value}.judul" => ['nullable', 'string', 'max:120'],
                    "{$bagian->value}.pengantar" => $bagian->punyaPengantar() ? ['nullable', 'string', 'max:300'] : ['prohibited'],
                ], BagianSitus::cases()),
            ),
            self::SitusProgramKelas => [
                '' => ['array', 'max:4'], '*' => ['array:usia,nama,keterangan,poin'],
                '*.usia' => ['nullable', 'string', 'max:50'], '*.nama' => ['required', 'string', 'max:50'],
                '*.keterangan' => ['nullable', 'string', 'max:300'], '*.poin' => ['nullable', 'array', 'max:6'], '*.poin.*' => ['string', 'max:100'],
            ],
            self::SitusKegiatan => [
                '' => ['array', 'max:9'], '*' => ['array:ikon,judul,keterangan'], '*.ikon' => ['required', Rule::enum(IkonKegiatan::class)],
                '*.judul' => ['required', 'string', 'max:60'], '*.keterangan' => ['nullable', 'string', 'max:200'],
            ],
            self::SitusJadwalHarian => [
                '' => ['array', 'max:10'], '*' => ['array:jam,kegiatan,keterangan'], '*.jam' => ['required', 'date_format:H:i'],
                '*.kegiatan' => ['required', 'string', 'max:60'], '*.keterangan' => ['nullable', 'string', 'max:200'],
            ],
            self::SitusPembiasaan => [
                '' => ['array', 'max:8'], '*' => ['array:gambar,judul,keterangan,foto'], '*.gambar' => ['required', Rule::enum(GambarPembiasaan::class)],
                '*.judul' => ['required', 'string', 'max:60'], '*.keterangan' => ['nullable', 'string', 'max:200'],
                '*.foto' => ['nullable', 'string', 'regex:'.SimpanFotoKartu::POLA_LOKASI],
            ],
            self::SitusFasilitas => [
                '' => ['array', 'max:8'], '*' => ['array:gambar,nama,keterangan,foto'], '*.gambar' => ['required', Rule::enum(GambarFasilitas::class)],
                '*.nama' => ['required', 'string', 'max:60'], '*.keterangan' => ['nullable', 'string', 'max:200'],
                '*.foto' => ['nullable', 'string', 'regex:'.SimpanFotoKartu::POLA_LOKASI],
            ],
            self::MedsosInstagram, self::MedsosFacebook, self::MedsosYoutube => ['' => ['nullable', 'string', 'max:255', 'url:https']],
            self::TitikPeta => ['' => ['array'], 'lintang' => ['required', 'numeric', 'between:-90,90'], 'bujur' => ['required', 'numeric', 'between:-180,180']],
        };
    }
}
