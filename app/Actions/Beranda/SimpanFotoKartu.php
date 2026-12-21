<?php

namespace App\Actions\Beranda;

use App\Actions\Sistem\SimpanBerkas;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Sistem\Akun;
use App\Support\Berkas\BerkasTersimpan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

/**
 * Menyimpan foto sendiri untuk satu kartu Pembiasaan Islami atau Fasilitas (Task 14.30, keputusan 114). Izin `situs.kelola`.
 * Fotonya diperiksa isinya, dikecilkan, dikompres, dan disimpan di disk publik karena tampil untuk siapa saja (arsi 5).
 * Lokasinya baru dicatat di daftar kartu saat Isi Halaman disimpan.
 */
class SimpanFotoKartu
{
    /** Pola lokasi foto kartu yang sah, dipakai juga oleh aturan isian kartu. */
    public const POLA_LOKASI = '#^foto_kartu/\d{4}/\d{2}/[A-Za-z0-9]{40}\.(jpg|png|webp)$#';

    public function __construct(private SimpanBerkas $simpan) {}

    /**
     * Menyimpan satu foto dan mengembalikan lokasinya di disk publik.
     */
    public function handle(Akun $pelaku, UploadedFile $berkas): string
    {
        Gate::forUser($pelaku)->authorize('situs.kelola');

        return $this->simpan->handle($berkas, JenisBerkas::FotoKartu, fn (BerkasTersimpan $tersimpan): string => $tersimpan->lokasi);
    }
}
