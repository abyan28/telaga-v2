<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use App\Support\Absensi\NomorKartu;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mendaftarkan, mengganti, atau menghapus kartu NFC pegawai untuk absen (alur 10). Izin pegawai.kelola. Nomor kartu
 * tidak pernah ditulis utuh di log, hanya empat karakter terakhirnya.
 */
class DaftarkanKartuPegawai
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Memasang nomor kartu pada pegawai. Nomor kosong menghapus kartu. Mengganti kartu menimpa nomor lama.
     */
    public function handle(Akun $pelaku, Pegawai $pegawai, ?string $nomor): Pegawai
    {
        Gate::forUser($pelaku)->authorize('update', $pegawai);

        $baru = NomorKartu::normalkan($nomor);

        if ($baru !== '' && ! NomorKartu::sah($baru)) {
            throw ValidationException::withMessages(['kartu_nfc' => 'Nomor kartu berisi '.NomorKartu::PANJANG_MIN.' sampai '.NomorKartu::PANJANG_MAKS.' karakter angka 0-9 atau huruf A-F.']);
        }

        return DB::transaction(function () use ($pelaku, $pegawai, $baru): Pegawai {
            $pegawai = Pegawai::query()->lockForUpdate()->findOrFail($pegawai->id);

            if ($baru !== '') {
                if ($pegawai->akun_id === null) {
                    throw ValidationException::withMessages(['kartu_nfc' => 'Pegawai ini belum punya akun, jadi belum dapat diabsen dengan kartu. Hubungkan ke akun lebih dulu.']);
                }

                $pemilik = Pegawai::query()->where('kartu_nfc', $baru)->where('id', '!=', $pegawai->id)->first();

                if ($pemilik !== null) {
                    throw ValidationException::withMessages(['kartu_nfc' => "Kartu ini sudah terdaftar atas nama {$pemilik->nama}. Hapus kartu itu lebih dulu atau pakai kartu lain."]);
                }
            }

            $lama = $pegawai->kartu_nfc;
            $nilai = $baru === '' ? null : $baru;

            if ($lama === $nilai) {
                return $pegawai;
            }

            $pegawai->forceFill(['kartu_nfc' => $nilai])->save();

            $this->catat->handle(
                AksiLog::KartuPegawaiAtur,
                $nilai === null ? "menghapus kartu absen {$pegawai->nama}" : ($lama === null ? "mendaftarkan kartu absen {$pegawai->nama}" : "mengganti kartu absen {$pegawai->nama}"),
                $pegawai,
                nilaiLama: ['kartu' => $lama === null ? null : NomorKartu::akhiran($lama)],
                nilaiBaru: ['kartu' => $nilai === null ? null : NomorKartu::akhiran($nilai)],
                pelaku: $pelaku,
            );

            return $pegawai;
        });
    }
}
