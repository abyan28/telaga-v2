<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\AlasanKeluar;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Mengubah murid Aktif menjadi Lulus, Pindah, atau Keluar (alur 4). Pembatalan status ada di BatalkanStatusMurid.
 * Tanggal keluar (tagihan baru berhenti) tidak harus sama dengan hari terakhir di kelas: yang kosong mengikuti yang lain.
 */
class UbahStatusMurid
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Mengubah status dari Aktif ke `$tujuan` (Lulus, Pindah, atau Keluar). Isian: `tanggal_keluar`,
     * `tanggal_terakhir_kelas` (salah satunya wajib, yang kosong mengikuti yang lain), `sekolah_tujuan` (wajib untuk Pindah),
     * `alasan_keluar` (pilihan, wajib untuk Pindah dan Keluar), dan `keterangan_keluar` (bebas, wajib hanya jika alasannya Lainnya).
     * Penempatan kelas yang masih berjalan ditutup pada hari terakhir di kelas.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, Murid $murid, StatusMurid $tujuan, array $data): Murid
    {
        Gate::forUser($pelaku)->authorize('murid.ubah');

        if (! in_array($tujuan, [StatusMurid::Lulus, StatusMurid::Pindah, StatusMurid::Keluar], true)) {
            throw ValidationException::withMessages(['status' => 'Status tujuan hanya Lulus, Pindah, atau Keluar.']);
        }

        $isian = Validator::make($data, [
            'tanggal_keluar' => ['nullable', 'date', 'before_or_equal:today'],
            'tanggal_terakhir_kelas' => ['nullable', 'date', 'before_or_equal:today'],
            'sekolah_tujuan' => [$tujuan === StatusMurid::Pindah ? 'required' : 'nullable', 'string', 'max:150'],
            'alasan_keluar' => $tujuan === StatusMurid::Lulus ? ['nullable'] : ['required', Rule::enum(AlasanKeluar::class)],
            'keterangan_keluar' => [Rule::requiredIf(($data['alasan_keluar'] ?? null) === AlasanKeluar::Lainnya->value && $tujuan !== StatusMurid::Lulus), 'nullable', 'string', 'max:2000'],
        ], [
            'tanggal_keluar.before_or_equal' => 'Tanggal keluar tidak boleh di masa depan.',
            'tanggal_terakhir_kelas.before_or_equal' => 'Hari terakhir di kelas tidak boleh di masa depan.',
            'sekolah_tujuan.required' => 'Sekolah tujuan wajib diisi untuk murid pindah.',
            'alasan_keluar.required' => $tujuan === StatusMurid::Pindah ? 'Pilih alasan pindah.' : 'Pilih alasan keluar.',
            'keterangan_keluar.required' => 'Keterangan wajib diisi jika alasannya Lainnya.',
        ], [
            'tanggal_keluar' => 'tanggal keluar',
            'tanggal_terakhir_kelas' => 'hari terakhir di kelas',
        ])->validate();

        $keluar = filled($isian['tanggal_keluar'] ?? null) ? Carbon::parse($isian['tanggal_keluar']) : null;
        $terakhir = filled($isian['tanggal_terakhir_kelas'] ?? null) ? Carbon::parse($isian['tanggal_terakhir_kelas']) : null;

        if ($keluar === null && $terakhir === null) {
            throw ValidationException::withMessages(['tanggal_keluar' => 'Isi tanggal keluar atau hari terakhir di kelas. Salah satunya cukup, yang lain mengikuti.']);
        }

        $keluar ??= $terakhir;
        $terakhir ??= $keluar;

        return DB::transaction(function () use ($pelaku, $murid, $tujuan, $isian, $keluar, $terakhir) {
            $murid = Murid::query()->lockForUpdate()->findOrFail($murid->id);

            if ($murid->status !== StatusMurid::Aktif) {
                throw ValidationException::withMessages(['status' => "Murid {$murid->nama_lengkap} berstatus {$murid->status->label()}. Hanya murid Aktif yang dapat diubah menjadi {$tujuan->label()}."]);
            }

            $berjalan = $murid->penempatan()->whereNull('tanggal_selesai')->with('kelas.tahunAjaran')->latest('tanggal_mulai')->first();
            $ditutup = null;

            if ($berjalan !== null && ! $berjalan->kelas->tahunAjaran->terkunci()) {
                if ($terakhir->toDateString() < $berjalan->tanggal_mulai->toDateString()) {
                    throw ValidationException::withMessages(['tanggal_terakhir_kelas' => "Hari terakhir di kelas tidak boleh sebelum tanggal mulai penempatan di kelas {$berjalan->kelas->nama} ({$berjalan->tanggal_mulai->format('d/m/Y')})."]);
                }

                $berjalan->update(['tanggal_selesai' => $terakhir->toDateString()]);
                $ditutup = ['kelas' => $berjalan->kelas->nama, 'tanggal_selesai' => $terakhir->toDateString()];
            }

            $lama = $murid->status->value;

            $murid->forceFill([
                'status' => $tujuan,
                'tanggal_keluar' => $keluar->toDateString(),
                'sekolah_tujuan' => $tujuan === StatusMurid::Pindah ? trim((string) $isian['sekolah_tujuan']) : null,
                'alasan_keluar' => $tujuan === StatusMurid::Lulus ? null : $isian['alasan_keluar'],
                'keterangan_keluar' => filled($isian['keterangan_keluar'] ?? null) ? trim((string) $isian['keterangan_keluar']) : null,
            ])->save();

            $this->catat->handle(
                AksiLog::MuridStatus,
                "mengubah status murid {$murid->nama_lengkap} menjadi {$tujuan->label()} (tanggal keluar {$keluar->format('d/m/Y')})",
                $murid,
                nilaiLama: ['status' => $lama],
                nilaiBaru: [
                    'status' => $tujuan->value,
                    'tanggal_keluar' => $keluar->toDateString(),
                    'sekolah_tujuan' => $murid->sekolah_tujuan,
                    'alasan_keluar' => $murid->alasan_keluar?->value,
                    'keterangan_keluar' => $murid->keterangan_keluar,
                ],
                dataTambahan: $ditutup === null ? null : ['penempatan_ditutup' => $ditutup],
                pelaku: $pelaku,
            );

            return $murid;
        });
    }
}
