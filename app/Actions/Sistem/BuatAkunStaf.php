<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Admin membuat akun guru atau staf (alur 3): akun Belum aktif, lalu tautan aktivasi dikirim ke emailnya.
 */
class BuatAkunStaf
{
    public function __construct(
        private CatatLog $catat,
        private AturPeranAkun $aturPeran,
        private KirimTautanAktivasi $kirimTautan,
    ) {}

    /**
     * Membuat akun dari isian: nama, email, nomor HP (boleh kosong), dan peran (satu atau lebih, tanpa Wali).
     * Username dibuat otomatis dari email. Pemberian peran tetap khusus Admin (alur 1).
     *
     * @param  array{nama?: mixed, email?: mixed, no_hp?: mixed, peran?: mixed}  $data
     */
    public function handle(Akun $pelaku, array $data): Akun
    {
        Gate::forUser($pelaku)->authorize('create', Akun::class);

        $isian = Validator::make(
            ['email' => mb_strtolower(trim((string) ($data['email'] ?? '')))] + $data,
            [
                'nama' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email', 'max:255', Rule::unique('akun', 'email')],
                'no_hp' => AturanIsianAkun::noHp(),
                'peran' => ['required', 'array', 'min:1'],
                'peran.*' => ['integer', 'distinct'],
            ],
            ['email.unique' => 'Email ini sudah dipakai akun lain.', 'peran.required' => 'Pilih minimal satu peran.', 'peran.min' => 'Pilih minimal satu peran.']
                + AturanIsianAkun::pesanNoHp(),
            ['nama' => 'nama', 'email' => 'email', 'no_hp' => 'nomor HP', 'peran' => 'peran'],
        )->validate();

        return DB::transaction(function () use ($pelaku, $isian) {
            $akun = Akun::query()->create([
                'nama' => trim($isian['nama']),
                'email' => $isian['email'],
                'no_hp' => filled($isian['no_hp'] ?? null) ? $isian['no_hp'] : null,
                'status' => Akun::STATUS_BELUM_AKTIF,
            ]);

            $this->aturPeran->handle($pelaku, $akun, array_map('intval', $isian['peran']));

            $this->catat->handle(
                AksiLog::Tambah,
                "menambah akun staf {$akun->nama}",
                $akun,
                nilaiBaru: ['nama' => $akun->nama, 'email' => $akun->email, 'username' => $akun->username, 'no_hp' => $akun->no_hp],
                pelaku: $pelaku,
            );

            $this->kirimTautan->handle($akun, $pelaku);

            return $akun;
        });
    }
}
