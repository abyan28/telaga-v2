<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menghubungkan pegawai ke satu akun guru atau staf, atau membuat akun baru dari pegawai tanpa akun (alur 10). Satu
 * pegawai hanya satu akun dan satu akun hanya satu pegawai. Nama akun menjadi nama pegawai, dan nomor HP pegawai
 * dipindah ke akun bila akunnya belum punya.
 */
class HubungkanAkunPegawai
{
    public function __construct(private CatatLog $catat, private BuatAkunStaf $buatAkun) {}

    /**
     * Menghubungkan pegawai tanpa akun ke akun yang sudah ada. Akun yang hanya berperan Wali, akun yang sudah punya
     * pegawai, dan pegawai yang sudah punya akun ditolak.
     */
    public function handle(Akun $pelaku, Pegawai $pegawai, Akun $akun): Pegawai
    {
        $gerbang = Gate::forUser($pelaku);
        $gerbang->authorize('update', $pegawai);
        $gerbang->authorize('hubungkan', [Pegawai::class, $akun]);

        try {
            return DB::transaction(fn (): Pegawai => $this->hubungkan($pelaku, $pegawai, $akun));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['akun_id' => 'Akun ini sudah terhubung ke pegawai lain.']);
        }
    }

    /**
     * Membuat akun staf dari pegawai tanpa akun, lalu menghubungkannya. Namanya diambil dari pegawai, dan izin membuat
     * akun (Admin) diperiksa oleh BuatAkunStaf.
     *
     * @param  array{email?: mixed, no_hp?: mixed, peran?: mixed}  $data
     */
    public function buatAkun(Akun $pelaku, Pegawai $pegawai, array $data): Akun
    {
        Gate::forUser($pelaku)->authorize('update', $pegawai);

        return DB::transaction(function () use ($pelaku, $pegawai, $data): Akun {
            $pegawai = Pegawai::query()->lockForUpdate()->findOrFail($pegawai->id);

            if ($pegawai->akun_id !== null) {
                throw ValidationException::withMessages(['akun_id' => 'Pegawai ini sudah terhubung ke akun.']);
            }

            $akun = $this->buatAkun->handle($pelaku, [
                'nama' => $pegawai->nama,
                'email' => $data['email'] ?? '',
                'no_hp' => filled($data['no_hp'] ?? null) ? $data['no_hp'] : $pegawai->no_hp,
                'peran' => $data['peran'] ?? [],
            ]);

            $this->hubungkan($pelaku, $pegawai, $akun);

            return $akun;
        });
    }

    /**
     * Menyimpan hubungan dan mencatatnya, dengan pemeriksaan yang dikunci agar dua permintaan tidak berlomba.
     */
    private function hubungkan(Akun $pelaku, Pegawai $pegawai, Akun $akun): Pegawai
    {
        $pegawai = Pegawai::query()->lockForUpdate()->findOrFail($pegawai->id);

        if ($pegawai->akun_id !== null) {
            throw ValidationException::withMessages(['akun_id' => 'Pegawai ini sudah terhubung ke akun.']);
        }

        if (Pegawai::query()->where('akun_id', $akun->id)->exists()) {
            throw ValidationException::withMessages(['akun_id' => 'Akun ini sudah terhubung ke pegawai lain.']);
        }

        $namaAkunLama = $akun->nama;
        $akun->forceFill([
            'nama' => $pegawai->nama,
            'no_hp' => filled($akun->no_hp) ? $akun->no_hp : $pegawai->no_hp,
        ])->save();

        $pegawai->forceFill(['akun_id' => $akun->id, 'no_hp' => null])->save();

        $this->catat->handle(
            AksiLog::PegawaiHubungkan,
            "menghubungkan pegawai {$pegawai->nama} ke akun {$akun->username}",
            $pegawai,
            nilaiLama: ['akun_id' => null, 'nama_akun' => $namaAkunLama],
            nilaiBaru: ['akun_id' => $akun->id, 'nama_akun' => $akun->nama],
            pelaku: $pelaku,
        );

        return $pegawai;
    }
}
