<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Semester;
use App\Models\Rapor\KokurikulerKelas;
use App\Models\Sistem\Akun;
use App\Support\Rapor\AturanRapor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan uraian kegiatan kokurikuler satu kelas pada satu semester (alur 9, Penyusunan). Diisi sekali per kelas per
 * semester dan tampil di rapor semua murid kelas itu. Hanya yang mengampu kelas itu yang boleh mengisinya.
 */
class SimpanKokurikulerKelas
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan (atau memperbarui) uraian. Uraian tidak boleh kosong.
     */
    public function handle(Akun $pelaku, Kelas $kelas, Semester $semester, string $uraian): KokurikulerKelas
    {
        AturanRapor::periksaMengisi($pelaku, $kelas, $semester);

        $uraian = trim($uraian);

        if ($uraian === '') {
            throw ValidationException::withMessages(['uraian' => 'Uraian kegiatan kokurikuler wajib diisi.']);
        }

        if (mb_strlen($uraian) > 10000) {
            throw ValidationException::withMessages(['uraian' => 'Uraian tidak boleh lebih dari 10.000 karakter.']);
        }

        return DB::transaction(function () use ($pelaku, $kelas, $semester, $uraian): KokurikulerKelas {
            $ada = KokurikulerKelas::query()->where('kelas_id', $kelas->id)->where('semester_id', $semester->id)->lockForUpdate()->first();

            if ($ada === null) {
                $baru = KokurikulerKelas::query()->create(['kelas_id' => $kelas->id, 'semester_id' => $semester->id, 'uraian' => $uraian, 'diubah_oleh_id' => $pelaku->id]);
                $this->catat->handle(AksiLog::KokurikulerSimpan, "mengisi uraian kokurikuler kelas {$kelas->nama} semester {$semester->jenis->label()}", $baru, nilaiBaru: ['uraian' => $uraian], pelaku: $pelaku);

                return $baru;
            }

            $lama = ['uraian' => $ada->uraian];
            $ada->update(['uraian' => $uraian, 'diubah_oleh_id' => $pelaku->id]);
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, ['uraian' => $ada->uraian]);

            if ($nilaiLama !== [] || $nilaiBaru !== []) {
                $this->catat->handle(AksiLog::KokurikulerSimpan, "mengubah uraian kokurikuler kelas {$kelas->nama} semester {$semester->jenis->label()}", $ada, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
            }

            return $ada;
        });
    }
}
