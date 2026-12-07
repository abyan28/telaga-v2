<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\SimpanBerkas;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Semester;
use App\Models\Rapor\FotoKegiatan;
use App\Models\Sistem\Akun;
use App\Support\Berkas\BerkasTersimpan;
use App\Support\Rapor\AturanRapor;
use Illuminate\Http\UploadedFile;

/**
 * Mengunggah foto ke galeri kegiatan satu kelas pada satu semester (alur 9, Foto lampiran). Foto dikecilkan dan dibersihkan
 * dari data tambahan oleh `SimpanBerkas`, dan disimpan privat. Satu foto boleh dipakai banyak anak.
 */
class UnggahFotoKegiatan
{
    public function __construct(private SimpanBerkas $simpan, private CatatLog $catat) {}

    /**
     * Menyimpan foto dan barisnya. Hanya yang mengampu kelas itu yang boleh mengunggah.
     */
    public function handle(Akun $pelaku, Kelas $kelas, Semester $semester, UploadedFile $berkas, ?string $keterangan = null): FotoKegiatan
    {
        AturanRapor::periksaMengisi($pelaku, $kelas, $semester);

        $keterangan = $keterangan === null || trim($keterangan) === '' ? null : mb_substr(trim($keterangan), 0, 150);

        return $this->simpan->handle($berkas, JenisBerkas::FotoKegiatan, function (BerkasTersimpan $tersimpan) use ($pelaku, $kelas, $semester, $keterangan): FotoKegiatan {
            $foto = FotoKegiatan::query()->create([
                'kelas_id' => $kelas->id,
                'semester_id' => $semester->id,
                'berkas' => $tersimpan->lokasi,
                'ukuran' => $tersimpan->ukuran,
                'keterangan' => $keterangan,
                'diunggah_oleh_id' => $pelaku->id,
            ]);

            $this->catat->handle(AksiLog::FotoKegiatanUnggah, "mengunggah foto kegiatan kelas {$kelas->nama} semester {$semester->jenis->label()}", $foto, nilaiBaru: ['ukuran' => $tersimpan->ukuran, 'keterangan' => $keterangan], pelaku: $pelaku);

            return $foto;
        });
    }
}
