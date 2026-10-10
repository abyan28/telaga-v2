<?php

namespace App\Console\Commands;

use App\Models\Orang;
use App\Models\Pengguna;
use App\Models\Role;
use App\Services\Audit\AuditLogger;
use App\Support\Rbac\RoleBawaan;
use Database\Seeders\PengaturanSeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Membuat akun Admin Utama lewat server (bukan antarmuka web). Dipakai saat bootstrap pertama dan sebagai
 * bagian prosedur pemulihan (auth-rbac.md). Kata sandi dibaca dari prompt tersembunyi, tidak dari argumen.
 */
class BuatAdminUtama extends Command
{
    protected $signature = 'telaga:buat-admin-utama {email : Email login} {nama : Nama lengkap}';

    protected $description = 'Membuat akun Admin Utama (email terverifikasi) dan menyiapkan role/pengaturan awal';

    public function handle(AuditLogger $audit): int
    {
        $email = mb_strtolower(trim($this->argument('email')));

        $cek = Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:190']]);
        if ($cek->fails() || Pengguna::query()->where('email', $email)->exists()) {
            $this->error('Email tidak valid atau sudah dipakai.');

            return self::FAILURE;
        }

        $sandi = $this->secret('Kata sandi (minimal 12 karakter)');
        $ulang = $this->secret('Ulangi kata sandi');
        $validasi = Validator::make(['password' => $sandi], ['password' => ['required', Password::min(12)]]);

        if ($sandi !== $ulang || $validasi->fails()) {
            $this->error('Kata sandi tidak cocok atau kurang dari 12 karakter.');

            return self::FAILURE;
        }

        (new RbacSeeder)->run();
        (new PengaturanSeeder)->run();

        $pengguna = DB::transaction(function () use ($email, $sandi): Pengguna {
            $orang = Orang::query()->create(['nama_lengkap' => mb_strtoupper(trim($this->argument('nama')))]);

            $pengguna = new Pengguna;
            $pengguna->forceFill([
                'id_orang' => $orang->getKey(),
                'email' => $email,
                'status_akun' => Pengguna::STATUS_AKTIF,
                'email_verified_at' => Carbon::now(),
            ]);
            $pengguna->password = $sandi;
            $pengguna->save();

            $pengguna->roles()->attach(
                Role::query()->where('kode', RoleBawaan::ADMIN_UTAMA)->value('id_role'),
                ['diberikan_pada' => Carbon::now()],
            );

            return $pengguna;
        });

        $audit->catat('admin_utama.buat_via_server', 'pengguna', $pengguna->getKey(), AuditLogger::BERHASIL, [], $pengguna);
        $this->info("Admin Utama dibuat: {$email}");

        return self::SUCCESS;
    }
}
