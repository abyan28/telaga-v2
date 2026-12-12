<?php

namespace App\Actions\Beranda;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\HapusBerkas;
use App\Actions\Sistem\SimpanBerkas;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pengaturan as BarisPengaturan;
use App\Support\Berkas\BerkasTersimpan;
use App\Support\Pengaturan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menambah atau menghapus gambar karya anak di bagian pembuka landing page (alur 13). Izin `situs.kelola`.
 * Paling banyak empat, tanpa nama anak.
 */
class SimpanKaryaAnak
{
    public const MAKSIMAL = 4;

    public function __construct(private SimpanBerkas $simpan, private HapusBerkas $hapus, private CatatLog $catat, private Pengaturan $pengaturan) {}

    /**
     * Menambah satu gambar.
     */
    public function tambah(Akun $pelaku, UploadedFile $berkas): void
    {
        Gate::forUser($pelaku)->authorize('situs.kelola');

        $this->simpan->handle($berkas, JenisBerkas::KaryaAnak, function (BerkasTersimpan $tersimpan) use ($pelaku): void {
            $daftar = $this->daftar();

            if (count($daftar) >= self::MAKSIMAL) {
                throw ValidationException::withMessages(['berkas' => 'Karya anak paling banyak '.self::MAKSIMAL.' gambar. Hapus salah satu lebih dulu.']);
            }

            $this->tulis([...$daftar, $tersimpan->lokasi]);
            $this->catat->handle(AksiLog::KaryaAnakSimpan, 'menambah gambar karya anak di situs sekolah', pelaku: $pelaku);
        });

        $this->pengaturan->lupakan();
    }

    /**
     * Menghapus satu gambar menurut lokasinya.
     */
    public function hapus(Akun $pelaku, string $lokasi): void
    {
        Gate::forUser($pelaku)->authorize('situs.kelola');

        DB::transaction(function () use ($pelaku, $lokasi): void {
            $daftar = $this->daftar();

            if (! in_array($lokasi, $daftar, true)) {
                throw ValidationException::withMessages(['berkas' => 'Gambar itu sudah tidak ada.']);
            }

            $this->tulis(array_values(array_diff($daftar, [$lokasi])));
            $this->hapus->handle(JenisBerkas::KaryaAnak->disk(), $lokasi);
            $this->catat->handle(AksiLog::KaryaAnakSimpan, 'menghapus gambar karya anak di situs sekolah', pelaku: $pelaku);
        });

        $this->pengaturan->lupakan();
    }

    /**
     * Daftar lokasi yang tersimpan, barisnya dikunci agar dua unggahan bersamaan tidak saling menimpa.
     *
     * @return list<string>
     */
    private function daftar(): array
    {
        $baris = BarisPengaturan::query()->where('kunci', KunciPengaturan::SitusKaryaAnak->value)->lockForUpdate()->first();

        return array_values((array) ($baris->nilai ?? []));
    }

    /**
     * Menyimpan daftar baru.
     *
     * @param  list<string>  $daftar
     */
    private function tulis(array $daftar): void
    {
        BarisPengaturan::query()->updateOrCreate(['kunci' => KunciPengaturan::SitusKaryaAnak->value], ['nilai' => $daftar === [] ? null : $daftar]);
    }
}
