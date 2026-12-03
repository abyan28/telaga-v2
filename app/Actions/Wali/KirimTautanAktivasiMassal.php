<?php

namespace App\Actions\Wali;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisToken;
use App\Models\Sistem\Akun;
use App\Models\Sistem\TokenAkun;
use App\Notifications\Sistem\TautanAktivasiMassal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Operator mengirim tautan aktivasi ke beberapa akun wali sekaligus (alur 3, Pembuatan akun), misalnya setelah
 * impor Excel murid. Email masuk antrean `massal` dan terkirim bertahap sesuai jatah harian.
 */
class KirimTautanAktivasiMassal
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Mengirim ke setiap akun Belum aktif (tautan aktivasi) dan nonaktif otomatis (tautan aktivasi ulang). Akun lain dilewati
     * dan dilaporkan beserta alasannya. Satu log per akun, semuanya berkode kelompok sama.
     *
     * @param  iterable<Akun>  $akun
     * @return array{terkirim: int, dilewati: list<array{nama: string, alasan: string}>}
     */
    public function handle(Akun $pelaku, iterable $akun): array
    {
        Gate::forUser($pelaku)->authorize('akun_wali.kelola');

        $kode = (string) Str::uuid();
        $terkirim = 0;
        $dilewati = [];

        foreach ($akun as $satu) {
            $alasan = DB::transaction(fn (): ?string => $this->kirimSatu($pelaku, $satu, $kode));

            if ($alasan === null) {
                $terkirim++;
            } else {
                $dilewati[] = ['nama' => $satu->nama, 'alasan' => $alasan];
            }
        }

        return ['terkirim' => $terkirim, 'dilewati' => $dilewati];
    }

    /**
     * Mengirim ke satu akun. Mengembalikan alasan jika akun dilewati, atau null jika email diantrekan.
     */
    private function kirimSatu(Akun $pelaku, Akun $akun, string $kode): ?string
    {
        $akun = Akun::query()->with('peran')->lockForUpdate()->findOrFail($akun->id);

        if (! $akun->adalahWali() || $akun->punyaPeranStaf()) {
            return 'bukan akun wali murni';
        }

        $jenis = match (true) {
            $akun->status === Akun::STATUS_BELUM_AKTIF => JenisToken::Aktivasi,
            $akun->nonaktifOtomatis() => JenisToken::AktivasiUlang,
            default => null,
        };

        if ($jenis === null) {
            return match ($akun->status) {
                Akun::STATUS_AKTIF => 'sudah aktif',
                default => 'dinonaktifkan manual',
            };
        }

        $akun->notify(new TautanAktivasiMassal(route('aktivasi', ['token' => TokenAkun::buat($akun, $jenis)]), $jenis));

        $this->catat->handle(
            AksiLog::AkunTautanAktivasiMassal,
            "mengirim tautan aktivasi massal ke akun {$akun->nama}",
            $akun,
            dataTambahan: ['jenis' => $jenis->value],
            pelaku: $pelaku,
            kodeKelompok: $kode,
        );

        return null;
    }
}
