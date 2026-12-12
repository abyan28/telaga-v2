<?php

namespace App\Console\Commands;

use App\Actions\Sistem\AturanIsianAkun;
use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Membuat akun Admin pertama saat pemasangan (arsi 9, Pemasangan pertama).
 * Kata sandi ditanyakan, tidak diberikan lewat argumen, agar tidak tersimpan
 * di riwayat perintah server.
 */
#[Signature('telaga:buat-admin')]
#[Description('Membuat akun Admin yang langsung aktif')]
class BuatAdmin extends Command
{
    /**
     * Menanyakan nama, email, nomor HP, dan kata sandi, lalu membuat akun aktif berperan Admin.
     */
    public function handle(CatatLog $catat): int
    {
        if (! Peran::query()->where('kode', PeranBawaan::Admin->value)->exists()) {
            $this->error('Peran bawaan belum diisi. Jalankan dulu: php artisan db:seed --class=PeranBawaanSeeder --force');

            return self::FAILURE;
        }

        $data = [
            'nama' => trim(text('Nama', required: true)),
            'email' => mb_strtolower(trim(text('Email', required: true))),
            'no_hp' => trim(text('Nomor HP', required: true)),
        ];
        $data['password'] = password('Kata sandi (minimal 8 karakter)', required: true);

        $validator = Validator::make($data, [
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:akun,email'],
            'no_hp' => AturanIsianAkun::noHpWajib(),
            'password' => ['required', ...AturanIsianAkun::kataSandi($data['email'], null)],
        ], AturanIsianAkun::pesanNoHp(), ['nama' => 'nama', 'email' => 'email', 'no_hp' => 'nomor HP', 'password' => 'kata sandi']);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $pesan) {
                $this->error($pesan);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($data, $catat) {
            $akun = Akun::create([...$data, 'status' => Akun::STATUS_AKTIF]);
            $akun->peran()->attach(Peran::bawaan(PeranBawaan::Admin));

            // Perintah ini dijalankan di server tanpa akun yang masuk, jadi tanpa pelaku.
            $catat->handle(
                AksiLog::AdminDibuat,
                "membuat akun Admin {$akun->email} lewat perintah telaga:buat-admin",
                $akun,
                nilaiBaru: ['nama' => $akun->nama, 'email' => $akun->email, 'peran' => [Peran::bawaan(PeranBawaan::Admin)->nama]],
            );
        });

        $this->info("Akun Admin {$data['email']} dibuat dan sudah aktif.");

        return self::SUCCESS;
    }
}
