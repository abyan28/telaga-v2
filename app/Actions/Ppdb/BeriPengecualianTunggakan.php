<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Ppdb\PengecualianTunggakanPpdb;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Notifications\Ppdb\PengecualianTunggakanDiberikan;
use App\Support\Ppdb\TunggakanPendaftar;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Pengecualian pemblokiran PPDB (spec 11.14 bagian C): Operator, Kepala RA, atau Bendahara mengizinkan satu akun wali yang menunggak
 * mengirim formulir PPDB selama periode yang sedang Dibuka. Alasan wajib dan dicatat di log, dan walinya dikabari.
 */
class BeriPengecualianTunggakan
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Memberi pengecualian untuk akun itu pada periode yang sedang Dibuka.
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Akun $wali, ?string $alasan): PengecualianTunggakanPpdb
    {
        Gate::forUser($pelaku)->authorize('ppdb.pengecualian_tunggakan');

        $isian = Validator::make(['alasan' => $alasan], ['alasan' => ['required', 'string', 'max:500']], [
            'alasan.required' => 'Alasan dispensasi wajib diisi.',
        ], ['alasan' => 'Alasan'])->validate();

        return DB::transaction(function () use ($pelaku, $wali, $isian): PengecualianTunggakanPpdb {
            $periode = PeriodePpdb::dibuka()?->load('tahunAjaran');

            if ($periode === null) {
                throw ValidationException::withMessages(['akun_id' => 'Tidak ada periode PPDB yang sedang Dibuka.']);
            }

            $tunggakan = TunggakanPendaftar::jumlah($wali);

            if ($tunggakan <= 0) {
                throw ValidationException::withMessages(['akun_id' => "{$wali->nama} tidak punya tunggakan, jadi tidak perlu dispensasi."]);
            }

            if (PengecualianTunggakanPpdb::query()->where('akun_id', $wali->id)->where('periode_ppdb_id', $periode->id)->exists()) {
                throw ValidationException::withMessages(['akun_id' => "{$wali->nama} sudah diberi dispensasi untuk {$periode->nama()}."]);
            }

            $pengecualian = PengecualianTunggakanPpdb::query()->create([
                'akun_id' => $wali->id,
                'periode_ppdb_id' => $periode->id,
                'alasan' => trim((string) $isian['alasan']),
                'dibuat_oleh_id' => $pelaku->id,
            ]);

            $this->catat->handle(
                AksiLog::PpdbPengecualianTunggakan,
                "mengizinkan {$wali->nama} mengirim formulir {$periode->nama()} walaupun menunggak ".Rupiah::format($tunggakan),
                $pengecualian,
                nilaiBaru: ['akun_id' => $wali->id, 'periode_ppdb_id' => $periode->id, 'tunggakan' => $tunggakan],
                dataTambahan: ['alasan' => $pengecualian->alasan],
                pelaku: $pelaku,
            );

            if ($wali->status === Akun::STATUS_AKTIF) {
                $wali->notify(new PengecualianTunggakanDiberikan($periode->nama()));
            }

            return $pengecualian;
        });
    }
}
