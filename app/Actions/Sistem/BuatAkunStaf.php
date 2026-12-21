<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use App\Support\Sistem\EmailAkun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Admin membuat akun guru atau staf (alur 3): akun Belum aktif, lalu tautan aktivasi dikirim ke emailnya. Jika email
 * sudah dipakai, misalnya wali murid yang menjadi guru, peran yang dipilih ditambahkan ke akun itu (satu orang satu
 * akun), asalkan form sudah menampilkan akun itu dan mengirim `akun_lama_id` (Task 14.13).
 */
class BuatAkunStaf
{
    public function __construct(
        private CatatLog $catat,
        private AturPeranAkun $aturPeran,
        private KirimTautanAktivasi $kirimTautan,
    ) {}

    /**
     * Membuat akun dari isian: nama, email, dan peran (satu atau lebih, tanpa Wali). Username dibuat otomatis dari email.
     * Pemberian peran tetap khusus Admin (alur 1). Dengan `akun_lama_id` yang cocok, peran ditambahkan ke akun lama;
     * nama hanya wajib untuk akun baru. Hasilnya `wasRecentlyCreated` bernilai false untuk akun lama.
     *
     * @param  array{nama?: mixed, email?: mixed, peran?: mixed, akun_lama_id?: mixed}  $data
     */
    public function handle(Akun $pelaku, array $data): Akun
    {
        Gate::forUser($pelaku)->authorize('create', Akun::class);

        $isian = Validator::make(
            ['email' => mb_strtolower(trim((string) ($data['email'] ?? '')))] + $data,
            [
                'nama' => ['nullable', 'string', 'max:100'],
                'email' => ['required', 'email', 'max:255'],
                'peran' => ['required', 'array', 'min:1'],
                'peran.*' => ['integer', 'distinct'],
            ],
            ['peran.required' => 'Pilih minimal satu peran.', 'peran.min' => 'Pilih minimal satu peran.'],
            ['nama' => 'nama', 'email' => 'email', 'peran' => 'peran'],
        )->validate();

        $akunLamaId = filled($data['akun_lama_id'] ?? null) ? (int) $data['akun_lama_id'] : null;

        return DB::transaction(function () use ($pelaku, $isian, $akunLamaId) {
            $lama = Akun::query()->with('peran')->where('email', $isian['email'])->lockForUpdate()->first();
            EmailAkun::pastikanSesuai($lama, $akunLamaId);

            if ($lama !== null) {
                return $this->tambahPeran($pelaku, $lama, array_map('intval', $isian['peran']));
            }

            if (blank($isian['nama'] ?? null)) {
                throw ValidationException::withMessages(['nama' => 'Nama wajib diisi.']);
            }

            $akun = Akun::query()->create([
                'nama' => trim($isian['nama']),
                'email' => $isian['email'],
                'status' => Akun::STATUS_BELUM_AKTIF,
            ]);

            $this->aturPeran->handle($pelaku, $akun, array_map('intval', $isian['peran']));

            $this->catat->handle(
                AksiLog::Tambah,
                "menambah akun staf {$akun->nama}",
                $akun,
                nilaiBaru: ['nama' => $akun->nama, 'email' => $akun->email, 'username' => $akun->username],
                pelaku: $pelaku,
            );

            $this->kirimTautan->handle($akun, $pelaku);

            return $akun;
        });
    }

    /**
     * Menambahkan peran terpilih ke akun lama (peran yang sudah dipegang tetap). Akun yang dinonaktifkan sekolah ditolak.
     *
     * @param  list<int>  $peranBaru
     */
    private function tambahPeran(Akun $pelaku, Akun $akun, array $peranBaru): Akun
    {
        if (! EmailAkun::dapatDipakai($akun)) {
            throw ValidationException::withMessages(['email' => 'Akun dengan email ini dinonaktifkan oleh sekolah. Hubungi pihak yang menonaktifkannya agar diaktifkan kembali.']);
        }

        $peranLama = $akun->peran->reject(fn (Peran $peran): bool => $peran->adalahWali())->modelKeys();
        $this->aturPeran->handle($pelaku, $akun, array_values(array_unique([...$peranLama, ...$peranBaru])));

        return $akun->refresh();
    }
}
