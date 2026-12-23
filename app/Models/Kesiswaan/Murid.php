<?php

namespace App\Models\Kesiswaan;

use App\Enums\Kesiswaan\Agama;
use App\Enums\Kesiswaan\AlasanKeluar;
use App\Enums\Kesiswaan\CitaCita;
use App\Enums\Kesiswaan\Disabilitas;
use App\Enums\Kesiswaan\DomisiliOrangTua;
use App\Enums\Kesiswaan\GolonganDarah;
use App\Enums\Kesiswaan\Hobi;
use App\Enums\Kesiswaan\JarakKeSekolah;
use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\KebutuhanKhusus;
use App\Enums\Kesiswaan\Kewarganegaraan;
use App\Enums\Kesiswaan\PekerjaanOrangTua;
use App\Enums\Kesiswaan\PendidikanOrangTua;
use App\Enums\Kesiswaan\PenghasilanOrangTua;
use App\Enums\Kesiswaan\RiwayatBelajar;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusOrangTua;
use App\Enums\Kesiswaan\StatusTempatTinggal;
use App\Enums\Kesiswaan\Transportasi;
use App\Enums\Kesiswaan\UkuranBaju;
use App\Enums\Kesiswaan\WaktuTempuh;
use App\Enums\Kesiswaan\YangMembiayai;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Sistem\Izin;
use App\Enums\Sistem\LingkupData;
use App\Models\Concerns\RapikanHurufKapital;
use App\Models\Keuangan\KeringananMurid;
use App\Models\Keuangan\PembayaranTagihan;
use App\Models\Keuangan\Tabungan;
use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Rapor\PemeriksaanKesehatan;
use App\Models\Sistem\Akun;
use App\Models\Surat\Surat;
use Carbon\CarbonInterface;
use Database\Factories\Kesiswaan\MuridFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Data murid (alur 4, docs/database.md). Satu anak hanya punya satu baris, dikenali dari NIK.
 * Murid tidak dihapus: statusnya yang berubah (Calon, Aktif, Lulus, Pindah, Keluar).
 *
 * @property int $id
 * @property string $slug Kode acak 12 karakter untuk alamat Profil Anak di portal wali; diisi otomatis saat dibuat.
 * @property string|null $nis
 * @property string|null $nisn
 * @property string|null $nik
 * @property string|null $no_kk
 * @property string $nama_lengkap
 * @property string|null $nama_panggilan
 * @property JenisKelamin $jenis_kelamin
 * @property Agama|null $agama
 * @property string|null $tempat_lahir
 * @property Carbon|null $tanggal_lahir
 * @property string|null $kode_wilayah
 * @property string|null $kode_pos
 * @property StatusMurid $status
 * @property Carbon|null $tanggal_aktif
 * @property Carbon|null $tanggal_keluar
 * @property string|null $sekolah_tujuan
 * @property AlasanKeluar|null $alasan_keluar
 * @property string|null $keterangan_keluar
 * @property int|null $anak_ke
 * @property int|null $jumlah_saudara
 * @property Kewarganegaraan|null $kewarganegaraan
 * @property string|null $bahasa_sehari_hari
 * @property string|null $riwayat_penyakit
 * @property string|null $foto
 * @property string|null $alamat_jalan
 * @property string|null $alamat_rt
 * @property string|null $alamat_rw
 * @property bool|null $sudah_mengaji
 * @property string|null $tempat_mengaji
 * @property string|null $metode_mengaji
 * @property string|null $jilid_mengaji
 * @property RiwayatBelajar|null $riwayat_belajar
 * @property string|null $tempat_belajar
 * @property UkuranBaju|null $ukuran_baju
 * @property KebutuhanKhusus|null $kebutuhan_khusus
 * @property Disabilitas|null $disabilitas
 * @property YangMembiayai|null $yang_membiayai
 * @property StatusTempatTinggal|null $status_tempat_tinggal
 * @property Transportasi|null $transportasi
 * @property JarakKeSekolah|null $jarak_ke_sekolah
 * @property WaktuTempuh|null $waktu_tempuh
 * @property string|null $lintang
 * @property string|null $bujur
 * @property string|null $nama_kepala_keluarga
 * @property string|null $nomor_kip
 * @property string|null $nomor_kks
 * @property string|null $nomor_pkh
 * @property CitaCita|null $cita_cita
 * @property Hobi|null $hobi
 * @property list<string>|null $imunisasi
 * @property Carbon|null $data_tambahan_lengkap_pada
 * @property Kewarganegaraan|null $ayah_kewarganegaraan
 * @property DomisiliOrangTua|null $ayah_domisili
 * @property Kewarganegaraan|null $ibu_kewarganegaraan
 * @property DomisiliOrangTua|null $ibu_domisili
 * @property string|null $wali_nama
 * @property string|null $wali_nik
 * @property string|null $wali_tempat_lahir
 * @property Carbon|null $wali_tanggal_lahir
 * @property PendidikanOrangTua|null $wali_pendidikan
 * @property PekerjaanOrangTua|null $wali_pekerjaan
 * @property PenghasilanOrangTua|null $wali_penghasilan
 * @property string|null $wali_no_hp
 * @property StatusOrangTua|null $ayah_status
 * @property string|null $ayah_nama
 * @property string|null $ayah_nik
 * @property string|null $ayah_tempat_lahir
 * @property Carbon|null $ayah_tanggal_lahir
 * @property Agama|null $ayah_agama
 * @property PendidikanOrangTua|null $ayah_pendidikan
 * @property PekerjaanOrangTua|null $ayah_pekerjaan
 * @property string|null $ayah_pekerjaan_lainnya
 * @property PenghasilanOrangTua|null $ayah_penghasilan
 * @property string|null $ayah_alamat
 * @property string|null $ayah_no_hp
 * @property StatusOrangTua|null $ibu_status
 * @property string|null $ibu_nama
 * @property string|null $ibu_nik
 * @property string|null $ibu_tempat_lahir
 * @property Carbon|null $ibu_tanggal_lahir
 * @property Agama|null $ibu_agama
 * @property PendidikanOrangTua|null $ibu_pendidikan
 * @property PekerjaanOrangTua|null $ibu_pekerjaan
 * @property string|null $ibu_pekerjaan_lainnya
 * @property PenghasilanOrangTua|null $ibu_penghasilan
 * @property string|null $ibu_alamat
 * @property string|null $ibu_no_hp
 * @property GolonganDarah|null $golongan_darah
 * @property int|null $saudara_tiri
 * @property int|null $saudara_angkat
 * @property string|null $ciri_khusus
 * @property string|null $asal_ra_tk
 * @property string|null $sekolah_lanjutan
 * @property string|null $no_ijazah
 * @property Carbon|null $tanggal_ijazah
 */
#[Table('murid')]
#[Fillable(['nis', 'nisn', 'nik', 'no_kk', 'nama_lengkap', 'nama_panggilan', 'jenis_kelamin', 'agama', 'tempat_lahir', 'tanggal_lahir', 'anak_ke', 'jumlah_saudara', 'kewarganegaraan', 'bahasa_sehari_hari', 'riwayat_penyakit', 'foto', 'alamat_jalan', 'alamat_rt', 'alamat_rw', 'kode_wilayah', 'kode_pos', 'ayah_status', 'ayah_nama', 'ayah_nik', 'ayah_tempat_lahir', 'ayah_tanggal_lahir', 'ayah_agama', 'ayah_pendidikan', 'ayah_pekerjaan', 'ayah_pekerjaan_lainnya', 'ayah_penghasilan', 'ayah_alamat', 'ayah_no_hp', 'ibu_status', 'ibu_nama', 'ibu_nik', 'ibu_tempat_lahir', 'ibu_tanggal_lahir', 'ibu_agama', 'ibu_pendidikan', 'ibu_pekerjaan', 'ibu_pekerjaan_lainnya', 'ibu_penghasilan', 'ibu_alamat', 'ibu_no_hp', 'sudah_mengaji', 'tempat_mengaji', 'metode_mengaji', 'jilid_mengaji', 'riwayat_belajar', 'tempat_belajar', 'ukuran_baju', 'kebutuhan_khusus', 'disabilitas', 'yang_membiayai', 'status_tempat_tinggal', 'transportasi', 'jarak_ke_sekolah', 'waktu_tempuh', 'lintang', 'bujur', 'nama_kepala_keluarga', 'nomor_kip', 'nomor_kks', 'nomor_pkh', 'cita_cita', 'hobi', 'imunisasi', 'data_tambahan_lengkap_pada', 'ayah_kewarganegaraan', 'ayah_domisili', 'ibu_kewarganegaraan', 'ibu_domisili', 'wali_nama', 'wali_nik', 'wali_tempat_lahir', 'wali_tanggal_lahir', 'wali_pendidikan', 'wali_pekerjaan', 'wali_penghasilan', 'wali_no_hp', 'status', 'tanggal_aktif', 'tanggal_keluar', 'sekolah_tujuan', 'alasan_keluar', 'keterangan_keluar', 'golongan_darah', 'saudara_tiri', 'saudara_angkat', 'ciri_khusus', 'asal_ra_tk', 'sekolah_lanjutan', 'no_ijazah', 'tanggal_ijazah'])]
class Murid extends Model
{
    /** @use HasFactory<MuridFactory> */
    use HasFactory;

    use RapikanHurufKapital;

    /**
     * Murid baru otomatis diberi slug acak yang belum dipakai. Dipasang di penyisipan (bukan event `creating`), agar tetap
     * terisi saat seeder berjalan tanpa event model.
     */
    protected function performInsert(Builder $query): bool
    {
        if (empty($this->slug)) {
            do {
                $slug = Str::lower(Str::random(12));
            } while (static::query()->where('slug', $slug)->exists());

            $this->slug = $slug;
        }

        return parent::performInsert($query);
    }

    /**
     * Kolom isian biodata: semua kolom kecuali yang diatur status (status, tanggal aktif, tanggal keluar,
     * sekolah tujuan, keterangan keluar) dan NIS, yang diisi action masing-masing.
     */
    public const KOLOM_BIODATA = ['nis', 'nisn', 'nik', 'no_kk', 'nama_lengkap', 'nama_panggilan', 'jenis_kelamin', 'agama', 'tempat_lahir', 'tanggal_lahir', 'anak_ke', 'jumlah_saudara', 'kewarganegaraan', 'bahasa_sehari_hari', 'riwayat_penyakit', 'foto', 'alamat_jalan', 'alamat_rt', 'alamat_rw', 'kode_wilayah', 'kode_pos', 'ayah_status', 'ayah_nama', 'ayah_nik', 'ayah_tempat_lahir', 'ayah_tanggal_lahir', 'ayah_agama', 'ayah_pendidikan', 'ayah_pekerjaan', 'ayah_pekerjaan_lainnya', 'ayah_penghasilan', 'ayah_alamat', 'ayah_no_hp', 'ibu_status', 'ibu_nama', 'ibu_nik', 'ibu_tempat_lahir', 'ibu_tanggal_lahir', 'ibu_agama', 'ibu_pendidikan', 'ibu_pekerjaan', 'ibu_pekerjaan_lainnya', 'ibu_penghasilan', 'ibu_alamat', 'ibu_no_hp', 'sudah_mengaji', 'tempat_mengaji', 'metode_mengaji', 'jilid_mengaji', 'riwayat_belajar', 'tempat_belajar', 'ukuran_baju', 'kebutuhan_khusus', 'disabilitas'];

    /** Kewarganegaraan dan domisili ayah dan ibu. Diisi sebagai data tambahan EMIS, tidak ada di formulir PPDB. */
    public const KOLOM_ORANG_TUA_TAMBAHAN = ['ayah_kewarganegaraan', 'ayah_domisili', 'ibu_kewarganegaraan', 'ibu_domisili'];

    /** Data tambahan untuk EMIS yang diisi wali setelah anak diterima (alur 5). `data_tambahan_lengkap_pada` dihitung sistem. */
    public const KOLOM_DATA_TAMBAHAN = ['yang_membiayai', 'status_tempat_tinggal', 'transportasi', 'jarak_ke_sekolah', 'waktu_tempuh', 'lintang', 'bujur', 'nama_kepala_keluarga', 'nomor_kip', 'nomor_kks', 'nomor_pkh', 'cita_cita', 'hobi', 'imunisasi'];

    /** Wali, terisi hanya jika ayah dan ibu sama-sama meninggal atau tidak diketahui (alur 5). */
    public const KOLOM_WALI = ['wali_nama', 'wali_nik', 'wali_tempat_lahir', 'wali_tanggal_lahir', 'wali_pendidikan', 'wali_pekerjaan', 'wali_penghasilan', 'wali_no_hp'];

    /** Isian lembar buku induk yang boleh diisi wali dari halaman Data Tambahan (alur 9, Buku induk). */
    public const KOLOM_BUKU_INDUK_WALI = ['golongan_darah', 'saudara_tiri', 'saudara_angkat', 'ciri_khusus'];

    /** Isian lembar buku induk yang hanya diisi staf. Tidak ada di formulir PPDB. */
    public const KOLOM_BUKU_INDUK_STAF = ['asal_ra_tk', 'sekolah_lanjutan', 'no_ijazah', 'tanggal_ijazah'];

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        $hasil = [
            'jenis_kelamin' => JenisKelamin::class,
            'agama' => Agama::class,
            'tanggal_lahir' => 'date',
            'kewarganegaraan' => Kewarganegaraan::class,
            'sudah_mengaji' => 'boolean',
            'riwayat_belajar' => RiwayatBelajar::class,
            'ukuran_baju' => UkuranBaju::class,
            'kebutuhan_khusus' => KebutuhanKhusus::class,
            'disabilitas' => Disabilitas::class,
            'yang_membiayai' => YangMembiayai::class,
            'status_tempat_tinggal' => StatusTempatTinggal::class,
            'transportasi' => Transportasi::class,
            'jarak_ke_sekolah' => JarakKeSekolah::class,
            'waktu_tempuh' => WaktuTempuh::class,
            'lintang' => 'decimal:7',
            'bujur' => 'decimal:7',
            'cita_cita' => CitaCita::class,
            'hobi' => Hobi::class,
            'imunisasi' => 'array',
            'golongan_darah' => GolonganDarah::class,
            'saudara_tiri' => 'integer',
            'saudara_angkat' => 'integer',
            'tanggal_ijazah' => 'date',
            'data_tambahan_lengkap_pada' => 'datetime',
            'wali_tanggal_lahir' => 'date',
            'wali_pendidikan' => PendidikanOrangTua::class,
            'wali_pekerjaan' => PekerjaanOrangTua::class,
            'wali_penghasilan' => PenghasilanOrangTua::class,
            'alasan_keluar' => AlasanKeluar::class,
            'status' => StatusMurid::class,
            'tanggal_aktif' => 'date',
            'tanggal_keluar' => 'date',
        ];

        foreach (['ayah', 'ibu'] as $orangTua) {
            $hasil["{$orangTua}_status"] = StatusOrangTua::class;
            $hasil["{$orangTua}_tanggal_lahir"] = 'date';
            $hasil["{$orangTua}_agama"] = Agama::class;
            $hasil["{$orangTua}_pendidikan"] = PendidikanOrangTua::class;
            $hasil["{$orangTua}_pekerjaan"] = PekerjaanOrangTua::class;
            $hasil["{$orangTua}_penghasilan"] = PenghasilanOrangTua::class;
            $hasil["{$orangTua}_kewarganegaraan"] = Kewarganegaraan::class;
            $hasil["{$orangTua}_domisili"] = DomisiliOrangTua::class;
        }

        return $hasil;
    }

    /**
     * Semua kolom isian murid yang dapat diubah lewat formulir: biodata (termasuk NIS), kewarganegaraan dan domisili orang tua,
     * data tambahan EMIS, dan wali. Status dan kolom keluar diatur action masing-masing.
     *
     * @return list<string>
     */
    public static function kolomIsian(): array
    {
        return [...self::KOLOM_BIODATA, ...self::KOLOM_ORANG_TUA_TAMBAHAN, ...self::KOLOM_DATA_TAMBAHAN, ...self::KOLOM_WALI, ...self::KOLOM_BUKU_INDUK_WALI, ...self::KOLOM_BUKU_INDUK_STAF];
    }

    /**
     * Isian murid sebagai nilai biasa (enum menjadi kodenya, tanggal menjadi Y-m-d), untuk
     * dibandingkan sebelum dan sesudah diubah dan dicatat di log.
     *
     * @return array<string, scalar|list<string>|null>
     */
    public function ringkasan(): array
    {
        $hasil = [];

        foreach (self::kolomIsian() as $kolom) {
            $nilai = $this->{$kolom};

            $hasil[$kolom] = match (true) {
                $nilai instanceof \BackedEnum => $nilai->value,
                $nilai instanceof CarbonInterface => $nilai->toDateString(),
                default => $nilai,
            };
        }

        return $hasil;
    }

    /**
     * Akun wali yang tertaut ke anak ini (tabel wali_murid).
     *
     * @return BelongsToMany<Akun, $this>
     */
    public function wali(): BelongsToMany
    {
        return $this->belongsToMany(Akun::class, 'wali_murid', 'murid_id', 'akun_id');
    }

    /**
     * Pendaftaran PPDB yang menghasilkan murid ini (`pendaftaran.murid_id`).
     *
     * @return HasMany<Pendaftaran, $this>
     */
    public function pendaftaran(): HasMany
    {
        return $this->hasMany(Pendaftaran::class, 'murid_id');
    }

    /**
     * Semua penempatan kelas murid ini, termasuk yang sudah selesai.
     *
     * @return HasMany<PenempatanKelas, $this>
     */
    public function penempatan(): HasMany
    {
        return $this->hasMany(PenempatanKelas::class, 'murid_id');
    }

    /**
     * Rencana kenaikan kelas murid ini, satu per tahun ajaran tujuan.
     *
     * @return HasMany<RencanaKenaikan, $this>
     */
    public function rencanaKenaikan(): HasMany
    {
        return $this->hasMany(RencanaKenaikan::class, 'murid_id');
    }

    /**
     * Semua tagihan murid ini, termasuk yang Dibatalkan.
     *
     * @return HasMany<Tagihan, $this>
     */
    public function tagihan(): HasMany
    {
        return $this->hasMany(Tagihan::class, 'murid_id');
    }

    /**
     * Bagian pembayaran yang masuk ke tagihan murid ini, satu baris per tagihan yang dibayar (Task 14.20). Pembayaran
     * yang juga membayar tagihan saudara hanya menampilkan jumlah untuk anak ini.
     *
     * @return HasManyThrough<PembayaranTagihan, Tagihan, $this>
     */
    public function bagianPembayaran(): HasManyThrough
    {
        return $this->hasManyThrough(PembayaranTagihan::class, Tagihan::class, 'murid_id', 'tagihan_id');
    }

    /**
     * Keringanan per murid untuk anak ini, semua status (spec 11.14).
     *
     * @return HasMany<KeringananMurid, $this>
     */
    public function keringanan(): HasMany
    {
        return $this->hasMany(KeringananMurid::class, 'murid_id');
    }

    /**
     * Catatan pemeriksaan kesehatan, satu per semester.
     *
     * @return HasMany<PemeriksaanKesehatan, $this>
     */
    public function pemeriksaanKesehatan(): HasMany
    {
        return $this->hasMany(PemeriksaanKesehatan::class, 'murid_id');
    }

    /**
     * Tagihan yang dapat dipotong dari tabungan: belum lunas, termasuk yang belum jatuh tempo, tanpa bukti transfer yang
     * Menunggu verifikasi (alur 7). Dimuat sekaligus untuk daftar banyak anak, misalnya Pembagian Akhir Tahun.
     *
     * @return HasMany<Tagihan, $this>
     */
    public function tagihanDipotong(): HasMany
    {
        return $this->tagihan()
            ->belumLunas()
            ->whereDoesntHave('pembagian.pembayaran', fn (Builder $q) => $q->where('status', StatusPembayaran::MenungguVerifikasi));
    }

    /**
     * Rekening tabungan anak. Kosong sampai pertama dibutuhkan; murid tanpa rekening bersaldo 0 (db tabungan).
     *
     * @return HasOne<Tabungan, $this>
     */
    public function tabungan(): HasOne
    {
        return $this->hasOne(Tabungan::class, 'murid_id');
    }

    /**
     * Saldo tabungan anak, 0 jika belum punya rekening.
     */
    public function saldoTabungan(): int
    {
        return (int) ($this->tabungan->saldo ?? 0);
    }

    /**
     * Nama yang boleh menerima uang tabungan (alur 7, Penarikan tunai): nama ayah, nama ibu, dan nama akun wali yang
     * tertaut, tanpa duplikat.
     *
     * @return list<string>
     */
    public function pilihanPenerimaTabungan(): array
    {
        $nama = [$this->ayah_nama, $this->ibu_nama, ...$this->wali()->orderBy('akun.nama')->pluck('akun.nama')->all()];

        return array_values(array_unique(array_filter(array_map(fn (?string $n): string => trim((string) $n), $nama), fn (string $n): bool => $n !== '')));
    }

    /**
     * Penempatan yang berlaku hari ini (kelas murid saat ini), untuk daftar yang memuat banyak murid sekaligus.
     *
     * @return HasOne<PenempatanKelas, $this>
     */
    public function penempatanHariIni(): HasOne
    {
        return $this->hasOne(PenempatanKelas::class, 'murid_id')->berlakuPada(now())->latest('tanggal_mulai');
    }

    /** @return HasMany<Surat, $this> */
    public function surat(): HasMany
    {
        return $this->hasMany(Surat::class, 'murid_id');
    }

    /**
     * Wilayah (desa/kelurahan) alamat anak.
     *
     * @return BelongsTo<Wilayah, $this>
     */
    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'kode_wilayah', 'kode');
    }

    /**
     * Penempatan yang berlaku pada satu tanggal (bawaan hari ini), atau null jika murid belum ditempatkan.
     */
    public function penempatanBerjalan(?CarbonInterface $pada = null): ?PenempatanKelas
    {
        return $this->penempatan()->berlakuPada($pada ?? now())->latest('tanggal_mulai')->first();
    }

    /**
     * Kelas murid pada satu tanggal (bawaan hari ini), atau null jika belum ditempatkan.
     */
    public function kelasSaatIni(?CarbonInterface $pada = null): ?Kelas
    {
        return $this->penempatanBerjalan($pada)?->kelas;
    }

    /**
     * Alamat anak sebagai satu kalimat: jalan, RT/RW, lalu nama lengkap desa. Null jika semuanya kosong.
     */
    public function alamatLengkap(): ?string
    {
        $rtRw = $this->alamat_rt || $this->alamat_rw
            ? 'RT '.($this->alamat_rt ?: '-').' RW '.($this->alamat_rw ?: '-')
            : null;

        $bagian = array_filter([
            $this->alamat_jalan,
            $rtRw,
            Wilayah::namaLengkapDari($this->kode_wilayah),
            $this->kode_pos,
        ], fn (?string $isi): bool => $isi !== null && $isi !== '');

        return $bagian === [] ? null : implode(', ', $bagian);
    }

    /**
     * Usia dalam tahun penuh pada satu tanggal (bawaan hari ini), atau null jika tanggal lahir belum diisi.
     */
    public function usiaPada(?CarbonInterface $pada = null): ?int
    {
        if ($this->tanggal_lahir === null) {
            return null;
        }

        return (int) floor($this->tanggal_lahir->diffInYears($pada ?? now(), true));
    }

    /**
     * Murid yang saldo tabungannya boleh dilihat akun (alur 1): semua murid untuk `tabungan.lihat`, murid yang hari ini
     * ditempatkan di kelas yang diampu sebagai wali kelas untuk `tabungan.lihat_kelas` (bukan guru pendamping).
     *
     * @param  Builder<Murid>  $query
     * @return Builder<Murid>
     */
    public function scopeTabunganDapatDilihatOleh(Builder $query, Akun $akun): Builder
    {
        return match ($akun->lingkupIzin(Izin::TabunganLihatKelas)) {
            LingkupData::Semua => $query,
            LingkupData::Kelas => $query->whereHas('penempatan', fn (Builder $penempatan) => $penempatan
                ->berlakuPada(now())
                ->whereIn('kelas_id', Kelas::query()->diampuOleh($akun, hanyaWaliKelas: true)->select('kelas.id'))),
            null => $query->whereRaw('1 = 0'),
        };
    }

    /**
     * Murid yang boleh dilihat akun (alur 1, Batas data): semua murid untuk pemegang izin semua kelas,
     * murid kelas yang pernah atau sedang diampu untuk pemegang izin lingkup kelas, dan anak yang tertaut
     * untuk akun Wali. Gabungan semuanya jika akun memegang lebih dari satu.
     *
     * @param  Builder<Murid>  $query
     * @return Builder<Murid>
     */
    public function scopeDapatDilihatOleh(Builder $query, Akun $akun): Builder
    {
        $lingkup = $akun->lingkupIzin(Izin::MuridLihatKelas);

        if ($lingkup === LingkupData::Semua) {
            return $query;
        }

        return $query->where(function (Builder $batas) use ($akun, $lingkup): void {
            $batas->whereRaw('1 = 0');

            // Wali hanya melihat anak yang tertaut ke akunnya, tanpa izin apa pun. Anak yang sudah lulus atau keluar tetap terlihat.
            if ($akun->adalahWali()) {
                $batas->orWhereHas('wali', fn (Builder $wali) => $wali->whereKey($akun->id));
            }

            if ($lingkup === LingkupData::Kelas) {
                $batas->orWhereHas('penempatan', fn (Builder $penempatan) => $penempatan
                    ->whereIn('kelas_id', Kelas::query()->pernahDiampuOleh($akun)->select('kelas.id')));
            }
        });
    }

    /**
     * Nama orang, tempat lahir, alamat, bahasa, pekerjaan lainnya, tempat mengaji, dan nama sekolah.
     *
     * @return list<string>
     */
    public function kolomHurufKapital(): array
    {
        return ['nama_lengkap', 'nama_panggilan', 'tempat_lahir', 'alamat_jalan', 'bahasa_sehari_hari', 'nama_kepala_keluarga', 'ayah_nama', 'ayah_tempat_lahir', 'ayah_pekerjaan_lainnya', 'ayah_alamat', 'ibu_nama', 'ibu_tempat_lahir', 'ibu_pekerjaan_lainnya', 'ibu_alamat', 'wali_nama', 'wali_tempat_lahir', 'tempat_mengaji', 'tempat_belajar', 'asal_ra_tk', 'sekolah_tujuan', 'sekolah_lanjutan'];
    }
}
