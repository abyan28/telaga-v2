<?php

namespace App\Actions\Ppdb;

use App\Enums\Sistem\KunciPengaturan;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Support\Pengaturan;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Batas murid pindahan ke Kelompok B (alur 5, Murid pindahan; spec 4.4 Keputusan 3): pindahan ke tingkat selain tingkat
 * pertama hanya sampai tanggal batas di pengaturan, pada tahun mulai tahun ajarannya.
 */
class AturanPindahan
{
    /**
     * Tanggal batas pindahan Kelompok B untuk tahun ajaran itu, misalnya 7 September 2027 untuk 2027/2028.
     */
    public static function tanggalBatas(TahunAjaran $tahun): Carbon
    {
        $batas = (array) app(Pengaturan::class)->ambil(KunciPengaturan::BatasPindahanKelompokB);

        return Carbon::create($tahun->tanggal_mulai->year, (int) ($batas['bulan'] ?? 9), (int) ($batas['hari'] ?? 7))->startOfDay();
    }

    /**
     * Apakah tingkat ini tingkat pertama (Kelompok A), yang boleh dituju pindahan kapan saja.
     */
    public static function tingkatPertama(Tingkat $tingkat): bool
    {
        return Tingkat::query()->orderBy('urutan')->value('id') === $tingkat->id;
    }

    /**
     * Menolak pindahan ke tingkat selain tingkat pertama setelah tanggal batas lewat.
     *
     * @throws ValidationException
     */
    public static function periksaTingkat(Tingkat $tingkat, TahunAjaran $tahun, string $kunci = 'tingkat_id'): void
    {
        if (self::tingkatPertama($tingkat)) {
            return;
        }

        $batas = self::tanggalBatas($tahun);

        if (today()->gt($batas)) {
            throw ValidationException::withMessages([$kunci => "Pindahan ke {$tingkat->nama} hanya dapat dibuat sampai {$batas->format('d/m/Y')}. Pilih tingkat pertama."]);
        }
    }
}
