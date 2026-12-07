<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Rapor\StatusRapor;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\Izin;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Notifications\Rapor\RaporDiajukan;
use App\Support\PenerimaNotifikasi;
use App\Support\Rapor\AturanRapor;
use App\Support\Rapor\KelengkapanRapor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Mengajukan rapor satu kelas ke Kepala RA (alur 9, Penyusunan dan Status rapor; spec 7.4). Hanya wali kelas yang
 * sedang mengampu yang boleh mengajukan. Semua rapor harus Draf atau Dikembalikan dan lengkap; jika ada satu yang belum
 * lengkap, tidak ada yang diajukan. Kepala RA menerima satu notifikasi untuk satu pengajuan. Rapor hafalan diajukan
 * Guru Qiraati dengan aturan yang sama.
 */
class AjukanRapor
{
    public function __construct(private CatatLog $catat, private PenerimaNotifikasi $penerima) {}

    /**
     * Mengajukan rapor-rapor itu dan mengembalikan jumlahnya.
     *
     * @param  iterable<Rapor>  $daftar  rapor sejenis dari satu kelas dan satu semester
     *
     * @throws AuthorizationException jika pelaku bukan wali kelas (rapor utama) atau Guru Qiraati (rapor hafalan)
     * @throws ValidationException jika ada rapor yang tidak dapat diajukan
     */
    public function handle(Akun $pelaku, iterable $daftar): int
    {
        $id = collect($daftar)->map(fn (Rapor $r): int => $r->id)->unique()->values()->all();

        if ($id === []) {
            throw ValidationException::withMessages(['rapor' => 'Tidak ada rapor yang dipilih untuk diajukan.']);
        }

        return DB::transaction(function () use ($pelaku, $id): int {
            $rapor = Rapor::query()->with(['kelas.tahunAjaran', 'semester', 'murid'])->whereKey($id)->lockForUpdate()->get();
            $pertama = $rapor->first();

            if ($pertama === null || $rapor->pluck('kelas_id')->unique()->count() > 1 || $rapor->pluck('semester_id')->unique()->count() > 1 || $rapor->pluck('jenis')->unique()->count() > 1) {
                throw ValidationException::withMessages(['rapor' => 'Rapor yang diajukan harus dari satu kelas dan satu semester.']);
            }

            $jenis = $pertama->jenis;
            AturanRapor::periksaMengisi($pelaku, $pertama->kelas, $pertama->semester, $jenis);

            if (! AturanRapor::mengajukan($pelaku, $pertama->kelas, $jenis)) {
                throw new AuthorizationException("Hanya {$jenis->pengaju()} yang dapat mengajukan {$jenis->sebutan()} ke Kepala RA.");
            }

            $salahStatus = $rapor->reject(fn (Rapor $r): bool => $r->dapatDiubah());

            if ($salahStatus->isNotEmpty()) {
                throw ValidationException::withMessages(['rapor' => 'Rapor yang sudah Diajukan atau Terbit tidak dapat diajukan lagi: '.$salahStatus->map(fn (Rapor $r): string => $r->murid->nama_lengkap)->implode(', ').'.']);
            }

            $belumLengkap = $rapor->filter(fn (Rapor $r): bool => KelengkapanRapor::kekurangan($r) !== []);

            if ($belumLengkap->isNotEmpty()) {
                throw ValidationException::withMessages(['rapor' => 'Rapor belum lengkap, sehingga belum ada yang diajukan: '.$belumLengkap->map(fn (Rapor $r): string => $r->murid->nama_lengkap)->implode(', ').'.']);
            }

            $kelompok = (string) Str::uuid();

            foreach ($rapor as $r) {
                $r->update(['status' => StatusRapor::Diajukan, 'diajukan_oleh_id' => $pelaku->id, 'diajukan_pada' => now()]);
                $this->catat->handle(AksiLog::RaporAjukan, "mengajukan {$jenis->sebutan()} {$r->murid->nama_lengkap} kelas {$r->kelas->nama} semester {$r->semester->jenis->label()}", $r, nilaiBaru: ['status' => StatusRapor::Diajukan->value, 'versi' => $r->versi], pelaku: $pelaku, kodeKelompok: $kelompok);
            }

            $penerima = $this->penerima->pemegangIzin(Izin::RaporSetujui);

            if ($penerima->isNotEmpty()) {
                Notification::send($penerima, new RaporDiajukan($pertama->kelas_id, $pertama->semester_id, $pertama->kelas->nama, $pertama->semester->jenis->label(), $rapor->count(), $pelaku->nama, $jenis));
            }

            return $rapor->count();
        });
    }
}
