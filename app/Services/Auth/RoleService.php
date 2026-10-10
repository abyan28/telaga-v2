<?php

namespace App\Services\Auth;

use App\Exceptions\AturanDilanggar;
use App\Models\Pengguna;
use App\Models\Role;
use App\Services\Audit\AuditLogger;
use App\Support\Rbac\RoleBawaan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Pemberian/pencabutan role dengan perlindungan (BR-ID-012, BR-ID-013): tidak ada kenaikan role diri sendiri,
 * hanya Admin Utama yang boleh memberi/mencabut role Admin Utama, dan jumlah Admin Utama aktif tidak boleh
 * turun di bawah dua. Setiap perubahan dan setiap penolakan diaudit.
 */
class RoleService
{
    public const MINIMAL_ADMIN_UTAMA = 2;

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @throws AturanDilanggar
     */
    public function beri(Pengguna $target, Role $role, Pengguna $pelaku): void
    {
        try {
            $this->pastikanBolehMengubah($pelaku, $target);
            $this->pastikanBolehMemberi($pelaku, $role);

            if ($target->roles()->whereKey($role->getKey())->exists()) {
                return;
            }

            DB::transaction(function () use ($target, $role, $pelaku): void {
                $target->roles()->attach($role->getKey(), [
                    'id_pengguna_pemberi' => $pelaku->getKey(),
                    'diberikan_pada' => Carbon::now(),
                ]);
                $this->audit->catat('role.beri', 'pengguna', $target->getKey(), AuditLogger::BERHASIL, ['role' => $role->kode], $pelaku);
            });
        } catch (AturanDilanggar $e) {
            $this->audit->catat('role.beri', 'pengguna', $target->getKey(), AuditLogger::DITOLAK, ['role' => $role->kode, 'sebab' => $e->getMessage()], $pelaku);
            throw $e;
        }
    }

    /**
     * @throws AturanDilanggar
     */
    public function cabut(Pengguna $target, Role $role, Pengguna $pelaku): void
    {
        try {
            $this->pastikanBolehMengubah($pelaku, $target);
            $this->pastikanBolehMemberi($pelaku, $role);

            if ($role->kode === RoleBawaan::ADMIN_UTAMA && $target->punyaRole(RoleBawaan::ADMIN_UTAMA)) {
                $this->pastikanAdminUtamaCukup($target);
            }

            DB::transaction(function () use ($target, $role, $pelaku): void {
                $target->roles()->detach($role->getKey());
                $this->audit->catat('role.cabut', 'pengguna', $target->getKey(), AuditLogger::BERHASIL, ['role' => $role->kode], $pelaku);
            });
        } catch (AturanDilanggar $e) {
            $this->audit->catat('role.cabut', 'pengguna', $target->getKey(), AuditLogger::DITOLAK, ['role' => $role->kode, 'sebab' => $e->getMessage()], $pelaku);
            throw $e;
        }
    }

    /**
     * Pelaku tidak boleh mengubah role dirinya sendiri (BR-ID-012).
     *
     * @throws AturanDilanggar
     */
    public function pastikanBolehMengubah(Pengguna $pelaku, Pengguna $target): void
    {
        if ($pelaku->is($target)) {
            throw new AturanDilanggar('Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        if (! $pelaku->punyaIzin('identitas.role.kelola')) {
            throw new AturanDilanggar('Anda tidak berwenang mengelola role.');
        }
    }

    /**
     * Role Admin Utama hanya boleh diberikan/dicabut oleh Admin Utama (Admin Sekolah tidak, DEC-070).
     *
     * @throws AturanDilanggar
     */
    public function pastikanBolehMemberi(Pengguna $pelaku, Role $role): void
    {
        if ($role->kode === RoleBawaan::ADMIN_UTAMA && ! $pelaku->punyaRole(RoleBawaan::ADMIN_UTAMA)) {
            throw new AturanDilanggar('Hanya Admin Utama yang dapat mengelola role Admin Utama.');
        }
    }

    /**
     * Tolak bila target adalah Admin Utama aktif dan pengurangannya membuat jumlah Admin Utama aktif di bawah minimum.
     *
     * @throws AturanDilanggar
     */
    public function pastikanAdminUtamaCukup(Pengguna $target): void
    {
        if (! $target->punyaRole(RoleBawaan::ADMIN_UTAMA) || ! $target->aktif()) {
            return;
        }

        if ($this->jumlahAdminUtamaAktif() - 1 < self::MINIMAL_ADMIN_UTAMA) {
            throw new AturanDilanggar('Sistem harus selalu memiliki minimal '.self::MINIMAL_ADMIN_UTAMA.' akun Admin Utama aktif.');
        }
    }

    public function jumlahAdminUtamaAktif(): int
    {
        return Pengguna::query()
            ->where('status_akun', Pengguna::STATUS_AKTIF)
            ->whereHas('roles', fn ($q) => $q->where('kode', RoleBawaan::ADMIN_UTAMA))
            ->count();
    }
}
