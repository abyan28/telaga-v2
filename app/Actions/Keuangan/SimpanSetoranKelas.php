<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\CaraSetoran;
use App\Enums\Keuangan\StatusSetoran;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Keuangan\SetoranTabungan;
use App\Models\Sistem\Akun;
use App\Support\Rupiah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Wali kelas mencatat setoran tabungan kelasnya (alur 7, Setoran tabungan cara 1), atau mengubahnya selama masih
 * Dicatat. Saldo belum bertambah sampai Bendahara memposting.
 */
class SimpanSetoranKelas
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan setoran dari isian: `kelas_id` (hanya saat mencatat), `tanggal`, dan `rincian` (daftar `murid_id` dan
     * `nominal`; nominal kosong berarti anak itu tidak menyetor).
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data, ?SetoranTabungan $setoran = null): SetoranTabungan
    {
        Gate::forUser($pelaku)->authorize('tabungan.setor_kelas');

        if ($setoran !== null) {
            Gate::forUser($pelaku)->authorize('update', $setoran);
        }

        $isian = Validator::make($data, [
            'kelas_id' => [$setoran === null ? 'required' : 'nullable', 'integer'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'rincian' => ['required', 'array'],
            'rincian.*.murid_id' => ['required', 'integer'],
            'rincian.*.nominal' => ['nullable', 'integer', 'min:1', 'max:999999999'],
        ], [
            'tanggal.before_or_equal' => 'Tanggal tidak boleh setelah hari ini.',
            'rincian.required' => 'Isi nominal minimal untuk satu anak.',
            'rincian.*.nominal.min' => 'Nominal minimal Rp1. Kosongkan untuk anak yang tidak menyetor.',
            'rincian.*.nominal.integer' => 'Nominal harus angka bulat.',
        ], ['kelas_id' => 'Kelas', 'tanggal' => 'Tanggal', 'rincian' => 'Rincian'])->validate();

        $tanggal = Carbon::parse($isian['tanggal'])->startOfDay();
        $idKelas = $setoran->kelas_id ?? (int) $isian['kelas_id'];
        $kelas = Kelas::query()->diampuOleh($pelaku, $tanggal, hanyaWaliKelas: true)->find($idKelas);

        if ($kelas === null) {
            throw ValidationException::withMessages([$setoran === null ? 'kelas_id' : 'tanggal' => 'Hanya wali kelas yang penugasannya berlaku pada tanggal setoran yang dapat mencatat setoran kelas ini.']);
        }

        $nominal = [];

        foreach ((array) $isian['rincian'] as $baris) {
            if (filled($baris['nominal'] ?? null)) {
                $nominal[(int) $baris['murid_id']] = (int) $baris['nominal'];
            }
        }

        if ($nominal === []) {
            throw ValidationException::withMessages(['rincian' => 'Isi nominal minimal untuk satu anak.']);
        }

        $diKelas = PenempatanKelas::query()->where('kelas_id', $kelas->id)->berlakuPada($tanggal)->pluck('murid_id')->all();

        if (array_diff(array_keys($nominal), $diKelas) !== []) {
            throw ValidationException::withMessages(['rincian' => "Ada anak yang tidak ditempatkan di kelas {$kelas->nama} pada tanggal setoran."]);
        }

        return DB::transaction(function () use ($pelaku, $setoran, $kelas, $tanggal, $nominal) {
            $lama = null;

            if ($setoran === null) {
                $setoran = SetoranTabungan::query()->create([
                    'cara' => CaraSetoran::LewatWaliKelas,
                    'kelas_id' => $kelas->id,
                    'tanggal' => $tanggal->toDateString(),
                    'status' => StatusSetoran::Dicatat,
                    'dicatat_oleh_id' => $pelaku->id,
                ]);
            } else {
                $setoran = SetoranTabungan::query()->with('rincian')->lockForUpdate()->findOrFail($setoran->id);

                if ($setoran->status !== StatusSetoran::Dicatat) {
                    throw ValidationException::withMessages(['rincian' => "Setoran ini sudah {$setoran->status->label()}, jadi tidak dapat diubah."]);
                }

                $lama = ['tanggal' => $setoran->tanggal->toDateString(), 'rincian' => $setoran->rincian->pluck('nominal_dicatat', 'murid_id')->all()];
                $setoran->update(['tanggal' => $tanggal->toDateString()]);
                $setoran->rincian()->delete();
            }

            foreach ($nominal as $idMurid => $jumlah) {
                $setoran->rincian()->create(['murid_id' => $idMurid, 'nominal_dicatat' => $jumlah]);
            }

            $setoran->setRelation('kelas', $kelas);
            $this->catat->handle(
                $lama === null ? AksiLog::TabunganSetorKelas : AksiLog::TabunganUbahSetoran,
                ($lama === null ? 'mencatat ' : 'mengubah ').$setoran->label().': '.count($nominal).' anak, '.Rupiah::format(array_sum($nominal)),
                $setoran,
                nilaiLama: $lama,
                nilaiBaru: ['tanggal' => $tanggal->toDateString(), 'rincian' => $nominal],
                pelaku: $pelaku,
            );

            return $setoran;
        });
    }
}
