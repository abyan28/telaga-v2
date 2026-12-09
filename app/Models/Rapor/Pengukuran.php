<?php

namespace App\Models\Rapor;

use App\Enums\Rapor\IndeksAntropometri;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\Semester;
use App\Models\Sistem\Akun;
use App\Support\Rapor\AturanRapor;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu catatan pengukuran tumbuh kembang satu anak pada satu bulan (alur 9, Pengukuran tumbuh kembang; db pengukuran).
 * Kolom `keterangan_*_sistem` menyimpan hasil hitung, dan `keterangan_*` adalah keterangan yang dipakai rapor.
 *
 * @property int $id
 * @property int $murid_id
 * @property int $kelas_id
 * @property Carbon $bulan
 * @property Carbon $tanggal_ukur
 * @property int $umur_bulan
 * @property string $tinggi_badan
 * @property string $berat_badan
 * @property string $lingkar_kepala
 * @property string|null $keterangan_tb_sistem
 * @property string $keterangan_tb
 * @property string|null $keterangan_bb_sistem
 * @property string $keterangan_bb
 * @property string|null $keterangan_lk_sistem
 * @property string $keterangan_lk
 * @property int $dicatat_oleh_id
 */
#[Table('pengukuran')]
#[Fillable(['murid_id', 'kelas_id', 'bulan', 'tanggal_ukur', 'umur_bulan', 'tinggi_badan', 'berat_badan', 'lingkar_kepala', 'keterangan_tb_sistem', 'keterangan_tb', 'keterangan_bb_sistem', 'keterangan_bb', 'keterangan_lk_sistem', 'keterangan_lk', 'dicatat_oleh_id'])]
class Pengukuran extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bulan' => 'date',
            'tanggal_ukur' => 'date',
            'umur_bulan' => 'integer',
            'tinggi_badan' => 'decimal:1',
            'berat_badan' => 'decimal:1',
            'lingkar_kepala' => 'decimal:1',
        ];
    }

    /**
     * Anak yang diukur.
     *
     * @return BelongsTo<Murid, $this>
     */
    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    /**
     * Kelas tempat anak berada saat diukur.
     *
     * @return BelongsTo<Kelas, $this>
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    /**
     * Akun yang terakhir menyimpan catatan ini.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'dicatat_oleh_id');
    }

    /**
     * Riwayat pengukuran satu anak, dari yang terbaru.
     *
     * @param  Builder<Pengukuran>  $query
     * @return Builder<Pengukuran>
     */
    public function scopeRiwayat(Builder $query, Murid $murid): Builder
    {
        return $query->where('murid_id', $murid->id)->orderByDesc('tanggal_ukur');
    }

    /**
     * Pengukuran yang tanggalnya masuk semester: dari awal semester sampai tanggal akhir hitung.
     *
     * @param  Builder<Pengukuran>  $query
     * @return Builder<Pengukuran>
     */
    public function scopeUntukSemester(Builder $query, Semester $semester): Builder
    {
        return $query->whereDate('tanggal_ukur', '>=', $semester->tanggal_mulai->toDateString())
            ->whereDate('tanggal_ukur', '<=', AturanRapor::akhirHitung($semester)->toDateString());
    }

    /**
     * Pengukuran yang dipakai rapor: catatan terakhir dari tanggal mulai semester sampai tanggal akhir hitung (alur 9).
     */
    public static function untukRapor(Murid $murid, Semester $semester): ?self
    {
        return self::query()
            ->where('murid_id', $murid->id)
            ->untukSemester($semester)
            ->orderByDesc('tanggal_ukur')
            ->first();
    }

    /**
     * Ukuran satu indeks sebagai angka.
     */
    public function ukuran(IndeksAntropometri $indeks): float
    {
        return (float) $this->getAttribute($indeks->kolomUkuran());
    }

    /**
     * Keterangan yang dipakai rapor untuk satu indeks.
     */
    public function keteranganUntuk(IndeksAntropometri $indeks): string
    {
        return (string) $this->getAttribute('keterangan_'.$indeks->kunci());
    }

    /**
     * Hasil hitung sistem untuk satu indeks, atau null jika umur di luar tabel.
     */
    public function keteranganSistem(IndeksAntropometri $indeks): ?string
    {
        $nilai = $this->getAttribute('keterangan_'.$indeks->kunci().'_sistem');

        return is_string($nilai) ? $nilai : null;
    }

    /**
     * Apakah keterangan satu indeks diubah guru sehingga berbeda dari hasil hitung sistem.
     */
    public function berbedaDariSistem(IndeksAntropometri $indeks): bool
    {
        $sistem = $this->keteranganSistem($indeks);

        return $sistem !== null && $sistem !== $this->keteranganUntuk($indeks);
    }

    /**
     * Ukuran ditulis dengan koma desimal dan tanpa ",0", misalnya "105" atau "17,5".
     */
    public static function angka(float $nilai): string
    {
        $teks = number_format($nilai, 1, ',', '.');

        return str_ends_with($teks, ',0') ? substr($teks, 0, -2) : $teks;
    }

    /**
     * Teks pengukuran untuk rapor, misalnya `['tb' => '105 cm/Normal', 'bb' => '17,5 kg/Normal', 'lk' => '50 cm/Normal']`.
     *
     * @return array{tb: string, bb: string, lk: string}
     */
    public function teksRapor(): array
    {
        return [
            'tb' => $this->teksSatu(IndeksAntropometri::TinggiBadan),
            'bb' => $this->teksSatu(IndeksAntropometri::BeratBadan),
            'lk' => $this->teksSatu(IndeksAntropometri::LingkarKepala),
        ];
    }

    /**
     * Teks satu ukuran untuk rapor, misalnya "105 cm/Normal".
     */
    private function teksSatu(IndeksAntropometri $indeks): string
    {
        return self::angka($this->ukuran($indeks)).' '.$indeks->satuan().'/'.$this->keteranganUntuk($indeks);
    }
}
