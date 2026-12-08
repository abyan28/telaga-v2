<?php

namespace App\Actions\Beranda;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\SimpanBerkas;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Beranda\FotoGaleri;
use App\Models\Sistem\Akun;
use App\Support\Berkas\BerkasTersimpan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/**
 * Mengunggah foto kegiatan ke galeri situs web (alur 13). Izin `situs.kelola`. Beberapa foto memakai nama kegiatan
 * dan tanggal yang sama. Jika satu foto ditolak, tidak ada yang tersimpan.
 */
class UnggahFotoGaleri
{
    public function __construct(private SimpanBerkas $simpan, private CatatLog $catat) {}

    /**
     * Menyimpan semua foto.
     *
     * @param  array<int|string, UploadedFile>  $berkas
     * @return list<FotoGaleri>
     */
    public function handle(Akun $pelaku, array $berkas, string $namaKegiatan, ?string $tanggal): array
    {
        Gate::forUser($pelaku)->authorize('situs.kelola');

        $isian = Validator::make(['berkas' => $berkas, 'nama_kegiatan' => trim($namaKegiatan), 'tanggal_kegiatan' => $tanggal], [
            'berkas' => ['required', 'array', 'min:1'],
            'nama_kegiatan' => ['required', 'string', 'max:150'],
            'tanggal_kegiatan' => ['required', 'date', 'before_or_equal:today'],
        ], [
            'berkas.required' => 'Pilih foto yang akan diunggah.',
            'tanggal_kegiatan.before_or_equal' => 'Tanggal kegiatan tidak boleh sesudah hari ini.',
        ], ['nama_kegiatan' => 'Nama kegiatan', 'tanggal_kegiatan' => 'Tanggal kegiatan'])->validate();

        return DB::transaction(function () use ($pelaku, $berkas, $isian): array {
            $hasil = [];

            foreach ($berkas as $satu) {
                $hasil[] = $this->simpan->handle($satu, JenisBerkas::FotoSitus, fn (BerkasTersimpan $tersimpan): FotoGaleri => FotoGaleri::query()->create([
                    'berkas' => $tersimpan->lokasi,
                    'ukuran' => $tersimpan->ukuran,
                    'nama_kegiatan' => $isian['nama_kegiatan'],
                    'tanggal_kegiatan' => $isian['tanggal_kegiatan'],
                    'diunggah_oleh_id' => $pelaku->id,
                ]));
            }

            $jumlah = count($hasil);
            $this->catat->handle(AksiLog::GaleriUnggah, "mengunggah {$jumlah} foto galeri {$isian['nama_kegiatan']}", $hasil[0], nilaiBaru: [
                'nama_kegiatan' => $isian['nama_kegiatan'],
                'tanggal_kegiatan' => $isian['tanggal_kegiatan'],
                'jumlah' => $jumlah,
            ], pelaku: $pelaku);

            return $hasil;
        });
    }
}
