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
    public function handle(Akun $pelaku, array $berkas, string $namaKegiatan): array
    {
        Gate::forUser($pelaku)->authorize('situs.kelola');

        $isian = Validator::make(['berkas' => $berkas, 'nama_kegiatan' => trim($namaKegiatan)], [
            'berkas' => ['required', 'array', 'min:1'],
            'nama_kegiatan' => ['required', 'string', 'max:150'],
        ], [
            'berkas.required' => 'Pilih foto yang akan diunggah.',
        ], ['nama_kegiatan' => 'Nama kegiatan'])->validate();

        return DB::transaction(function () use ($pelaku, $berkas, $isian): array {
            $hasil = [];
            // Satu waktu untuk satu kali unggahan, agar fotonya tetap berurutan seperti saat dipilih.
            $waktu = now();

            foreach ($berkas as $satu) {
                $hasil[] = $this->simpan->handle($satu, JenisBerkas::FotoSitus, function (BerkasTersimpan $tersimpan) use ($pelaku, $isian, $waktu): FotoGaleri {
                    $foto = new FotoGaleri([
                        'berkas' => $tersimpan->lokasi,
                        'ukuran' => $tersimpan->ukuran,
                        'nama_kegiatan' => $isian['nama_kegiatan'],
                        'diunggah_oleh_id' => $pelaku->id,
                    ]);
                    $foto->created_at = $waktu;
                    $foto->updated_at = $waktu;
                    $foto->save();

                    return $foto;
                });
            }

            $jumlah = count($hasil);
            $this->catat->handle(AksiLog::GaleriUnggah, "mengunggah {$jumlah} foto galeri {$isian['nama_kegiatan']}", $hasil[0], nilaiBaru: [
                'nama_kegiatan' => $isian['nama_kegiatan'],
                'jumlah' => $jumlah,
            ], pelaku: $pelaku);

            return $hasil;
        });
    }
}
