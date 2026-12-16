<?php

namespace App\Models\Absensi;

use App\Enums\Absensi\MetodeAbsen;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu pegawai pada satu tanggal (alur 10, db absensi_pegawai). Jam disimpan sebagai teks "HH:MM:SS".
 * Koordinat pegawai tidak disimpan.
 *
 * @property int $id
 * @property int $akun_id
 * @property Carbon $tanggal
 * @property string|null $jam_masuk
 * @property int|null $titik_masuk_id
 * @property int|null $jarak_masuk
 * @property int|null $akurasi_masuk
 * @property MetodeAbsen|null $metode_masuk
 * @property string|null $jam_pulang
 * @property int|null $titik_pulang_id
 * @property int|null $jarak_pulang
 * @property int|null $akurasi_pulang
 * @property MetodeAbsen|null $metode_pulang
 * @property string|null $jam_masuk_resmi
 * @property string|null $jam_pulang_resmi
 * @property int|null $jenis_ketidakhadiran_id
 * @property int|null $pengajuan_ketidakhadiran_id
 * @property string|null $keterangan
 * @property int|null $dikoreksi_oleh_id
 */
#[Table('absensi_pegawai')]
#[Fillable(['akun_id', 'tanggal', 'jam_masuk', 'titik_masuk_id', 'jarak_masuk', 'akurasi_masuk', 'metode_masuk', 'jam_pulang', 'titik_pulang_id', 'jarak_pulang', 'akurasi_pulang', 'metode_pulang', 'jam_masuk_resmi', 'jam_pulang_resmi', 'jenis_ketidakhadiran_id', 'pengajuan_ketidakhadiran_id', 'keterangan', 'dikoreksi_oleh_id'])]
class AbsensiPegawai extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['tanggal' => 'date:Y-m-d', 'metode_masuk' => MetodeAbsen::class, 'metode_pulang' => MetodeAbsen::class];
    }

    /**
     * Pegawai pemilik catatan.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function akun(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'akun_id');
    }

    /**
     * Jenis ketidakhadiran, jika pegawai tidak hadir dengan keterangan.
     *
     * @return BelongsTo<JenisKetidakhadiran, $this>
     */
    public function jenisKetidakhadiran(): BelongsTo
    {
        return $this->belongsTo(JenisKetidakhadiran::class, 'jenis_ketidakhadiran_id');
    }

    /**
     * Isi catatan untuk nilai lama dan baru di log.
     *
     * @return array<string, mixed>
     */
    public function ringkasan(): array
    {
        return [
            'jam_masuk' => $this->jam_masuk,
            'jam_pulang' => $this->jam_pulang,
            'jenis_ketidakhadiran' => $this->jenisKetidakhadiran()->value('nama'),
            'keterangan' => $this->keterangan,
        ];
    }

    /**
     * Titik lokasi saat Masuk.
     *
     * @return BelongsTo<TitikAbsen, $this>
     */
    public function titikMasuk(): BelongsTo
    {
        return $this->belongsTo(TitikAbsen::class, 'titik_masuk_id');
    }

    /**
     * Jam tersimpan sebagai "HH.MM" untuk ditampilkan, atau "-" jika kosong.
     */
    public static function jam(?string $nilai): string
    {
        return $nilai === null ? '-' : str_replace(':', '.', substr($nilai, 0, 5));
    }
}
