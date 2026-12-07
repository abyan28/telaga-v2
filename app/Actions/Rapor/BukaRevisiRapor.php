<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Rapor\StatusRapor;
use App\Enums\Sistem\AksiLog;
use App\Models\Rapor\Rapor;
use App\Models\Rapor\RaporCapaian;
use App\Models\Rapor\RaporHafalanNilai;
use App\Models\Rapor\RaporLampiran;
use App\Models\Rapor\RaporPancaCinta;
use App\Models\Sistem\Akun;
use App\Support\Rapor\AturanRapor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Kepala RA membuka kembali rapor yang sudah Terbit dengan alasan wajib (alur 9, Revisi; spec 7.4). Hasilnya versi baru
 * berstatus Draf berisi salinan isian versi itu, yang melewati alur yang sama. Versi lama tetap Terbit dan tetap
 * dilihat wali sampai versi baru terbit. Rapor di tahun ajaran Selesai tidak dapat direvisi.
 */
class BukaRevisiRapor
{
    /** Panjang alasan terbanyak (kolom `alasan_revisi`). */
    public const MAKS_ALASAN = 255;

    public function __construct(private CatatLog $catat) {}

    /**
     * Membuka revisi dan mengembalikan versi baru.
     *
     * @throws ValidationException jika alasan kosong atau rapor bukan versi Terbit terbaru
     */
    public function handle(Akun $pelaku, Rapor $rapor, ?string $alasan): Rapor
    {
        $alasan = trim((string) $alasan);

        if ($alasan === '') {
            throw ValidationException::withMessages(['alasan' => 'Alasan membuka kembali rapor wajib diisi.']);
        }

        if (mb_strlen($alasan) > self::MAKS_ALASAN) {
            throw ValidationException::withMessages(['alasan' => 'Alasan tidak boleh lebih dari 255 karakter.']);
        }

        return DB::transaction(function () use ($pelaku, $rapor, $alasan): Rapor {
            $rapor = Rapor::query()->with(['kelas.tahunAjaran', 'semester', 'murid', 'capaian', 'pancaCinta', 'lampiran', 'nilaiHafalan'])->lockForUpdate()->findOrFail($rapor->id);

            AturanRapor::periksaMenyetujui($pelaku, $rapor->kelas);

            if ($rapor->status !== StatusRapor::Terbit) {
                throw ValidationException::withMessages(['rapor' => 'Hanya rapor yang sudah Terbit yang dapat dibuka kembali.']);
            }

            $lebihBaru = Rapor::query()->jenis($rapor->jenis)->where('murid_id', $rapor->murid_id)->where('semester_id', $rapor->semester_id)->where('versi', '>', $rapor->versi)->lockForUpdate()->exists();

            if ($lebihBaru) {
                throw ValidationException::withMessages(['rapor' => 'Rapor ini sudah punya versi yang lebih baru, sehingga tidak dapat dibuka kembali.']);
            }

            $baru = Rapor::query()->create([
                'murid_id' => $rapor->murid_id,
                'semester_id' => $rapor->semester_id,
                'kelas_id' => $rapor->kelas_id,
                'jenis' => $rapor->jenis,
                'qiraati' => $rapor->qiraati,
                'catatan_hafalan' => $rapor->catatan_hafalan,
                'versi' => $rapor->versi + 1,
                'status' => StatusRapor::Draf,
                'capaian_kokurikuler' => $rapor->capaian_kokurikuler,
                'refleksi_guru' => $rapor->refleksi_guru,
                'alasan_revisi' => $alasan,
                'dibuka_oleh_id' => $pelaku->id,
            ]);

            foreach ($rapor->capaian as $c) {
                RaporCapaian::query()->create(['rapor_id' => $baru->id, 'butir_capaian_id' => $c->butir_capaian_id, 'tingkat' => $c->tingkat]);
            }

            foreach ($rapor->pancaCinta as $p) {
                RaporPancaCinta::query()->create(['rapor_id' => $baru->id, 'aspek_id' => $p->aspek_id, 'predikat_id' => $p->predikat_id, 'deskripsi' => $p->deskripsi]);
            }

            foreach ($rapor->lampiran as $l) {
                RaporLampiran::query()->create(['rapor_id' => $baru->id, 'dimensi_id' => $l->dimensi_id, 'capaian' => $l->capaian, 'foto_kegiatan_id' => $l->foto_kegiatan_id]);
            }

            foreach ($rapor->nilaiHafalan as $n) {
                RaporHafalanNilai::query()->create(['rapor_id' => $baru->id, 'butir_hafalan_id' => $n->butir_hafalan_id, 'tingkat' => $n->tingkat]);
            }

            $this->catat->handle(AksiLog::RaporBukaRevisi, "membuka kembali {$rapor->jenis->sebutan()} {$rapor->murid->nama_lengkap} kelas {$rapor->kelas->nama} menjadi versi {$baru->versi}", $baru, nilaiBaru: ['versi' => $baru->versi, 'alasan_revisi' => $alasan], pelaku: $pelaku);

            return $baru;
        });
    }
}
