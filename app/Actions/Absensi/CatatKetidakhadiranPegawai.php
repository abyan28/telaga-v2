<?php

namespace App\Actions\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Absensi\JenisKetidakhadiran;
use App\Models\Sistem\Akun;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Operator atau Admin mencatat ketidakhadiran pegawai lain (alur 10), misalnya yang lebih lama dari batas pengajuan
 * atau milik pegawai yang tidak dapat mengajukan sendiri. Tidak boleh untuk diri sendiri.
 */
class CatatKetidakhadiranPegawai
{
    /** Pengaman salah ketik tahun: sekali catat paling panjang setahun. */
    public const BATAS_HARI = 366;

    public function __construct(private CatatLog $catat, private TulisKetidakhadiran $tulis) {}

    /**
     * Mencatat dari isian `akun_id`, `jenis_ketidakhadiran_id`, `tanggal_mulai`, `tanggal_selesai`, dan `alasan`.
     * Mengembalikan jumlah hari kerja yang dicatat.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data): int
    {
        Gate::forUser($pelaku)->authorize('absensi_pegawai.koreksi');

        $isian = Validator::make($data, [
            'akun_id' => ['required', 'integer'],
            'jenis_ketidakhadiran_id' => ['required', Rule::exists('jenis_ketidakhadiran', 'id')->where('aktif', true)],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', 'string', 'max:255'],
        ], [
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'alasan.required' => 'Alasan wajib diisi.',
        ], ['akun_id' => 'Pegawai', 'jenis_ketidakhadiran_id' => 'Jenis', 'tanggal_mulai' => 'Tanggal mulai', 'tanggal_selesai' => 'Tanggal selesai', 'alasan' => 'Alasan'])->validate();

        $pegawai = Akun::query()->where('wajib_absen', true)->findOrFail((int) $isian['akun_id']);

        if ($pegawai->id === $pelaku->id) {
            throw new AuthorizationException('Absensi sendiri dicatat oleh pemegang izin lain.');
        }

        $mulai = Carbon::parse($isian['tanggal_mulai']);
        $selesai = Carbon::parse($isian['tanggal_selesai']);

        if ($mulai->diffInDays($selesai) >= self::BATAS_HARI) {
            throw ValidationException::withMessages(['tanggal_selesai' => 'Sekali catat paling panjang satu tahun.']);
        }

        $jenis = JenisKetidakhadiran::query()->findOrFail((int) $isian['jenis_ketidakhadiran_id']);
        $alasan = trim((string) $isian['alasan']);

        return DB::transaction(function () use ($pelaku, $pegawai, $jenis, $mulai, $selesai, $alasan): int {
            $hasil = $this->tulis->handle($pegawai, $jenis, $mulai, $selesai, $alasan, ['dikoreksi_oleh_id' => $pelaku->id]);

            if ($hasil['hari'] === 0) {
                throw ValidationException::withMessages(['tanggal_mulai' => 'Tidak ada hari kerja dalam rentang itu.']);
            }

            $this->catat->handle(
                AksiLog::KetidakhadiranCatat,
                "mencatat {$jenis->nama} {$pegawai->nama} ".$mulai->format('d/m/Y').' sampai '.$selesai->format('d/m/Y'),
                $pegawai,
                nilaiLama: $hasil['ditimpa'] === [] ? null : $hasil['ditimpa'],
                nilaiBaru: ['jenis' => $jenis->nama, 'hari_kerja' => $hasil['hari']],
                dataTambahan: ['alasan' => $alasan],
                pelaku: $pelaku,
            );

            return $hasil['hari'];
        });
    }
}
