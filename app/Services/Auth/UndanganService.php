<?php

namespace App\Services\Auth;

use App\Exceptions\AturanDilanggar;
use App\Mail\UndanganAkunMail;
use App\Models\Orang;
use App\Models\Pengguna;
use App\Models\Role;
use App\Models\UndanganPengguna;
use App\Services\Audit\AuditLogger;
use App\Services\Email\PengirimEmail;
use App\Services\Pengaturan\PengaturanService;
use App\Support\Rbac\RoleBawaan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Undangan akun staf (BR-AUTH-016): tautan sekali pakai, TTL awal 48 jam, undangan baru membatalkan yang lama.
 * Token acak 64 karakter; hanya hash SHA-256 yang disimpan.
 */
class UndanganService
{
    public function __construct(
        private readonly PengaturanService $pengaturan,
        private readonly PengirimEmail $email,
        private readonly AuditLogger $audit,
        private readonly RoleService $role,
    ) {}

    /**
     * @throws AturanDilanggar
     */
    public function kirim(Pengguna $pelaku, string $namaLengkap, string $email, string $kodeRole, ?int $idOrang = null): UndanganPengguna
    {
        $email = mb_strtolower(trim($email));
        $role = Role::query()->where('kode', $kodeRole)->first();

        if ($role === null || $kodeRole === RoleBawaan::WALI_MURID) {
            throw new AturanDilanggar('Role undangan tidak valid. Akun wali mendaftar sendiri atau memakai kode aktivasi.');
        }

        $this->role->pastikanBolehMemberi($pelaku, $role);

        if (Pengguna::query()->where('email', $email)->exists()) {
            throw new AturanDilanggar('Email ini sudah dipakai akun lain.');
        }

        $token = Str::random(64);
        $ttl = (int) $this->pengaturan->ambil('undangan_ttl_jam', 48);

        $undangan = DB::transaction(function () use ($pelaku, $namaLengkap, $email, $role, $idOrang, $token, $ttl): UndanganPengguna {
            if ($idOrang !== null) {
                $orang = Orang::query()->findOrFail($idOrang);
                if ($orang->pengguna()->exists()) {
                    throw new AturanDilanggar('Orang ini sudah memiliki akun.');
                }
            } else {
                $orang = Orang::query()->create(['nama_lengkap' => mb_strtoupper(trim($namaLengkap))]);
            }

            // undangan baru membatalkan yang lama untuk orang yang sama atau email yang sama
            UndanganPengguna::query()
                ->whereNull('dipakai_pada')->whereNull('dibatalkan_pada')
                ->where(fn ($q) => $q->where('id_orang', $orang->getKey())->orWhere('email', $email))
                ->update(['dibatalkan_pada' => Carbon::now()]);

            return UndanganPengguna::query()->create([
                'id_orang' => $orang->getKey(),
                'email' => $email,
                'id_role' => $role->getKey(),
                'token_hash' => hash('sha256', $token),
                'berlaku_sampai' => Carbon::now()->addHours($ttl),
                'id_pengguna_pengundang' => $pelaku->getKey(),
            ]);
        });

        $this->email->kirim(
            $email,
            'undangan_akun',
            new UndanganAkunMail($undangan->orang->nama_lengkap, route('undangan.tampil', ['token' => $token]), $ttl),
            'undangan:'.$undangan->getKey(),
        );

        $this->audit->catat('undangan.kirim', 'undangan_pengguna', $undangan->getKey(), AuditLogger::BERHASIL, [
            'role' => $kodeRole,
            'id_orang' => $undangan->id_orang,
        ], $pelaku);

        return $undangan;
    }

    public function cari(string $token): ?UndanganPengguna
    {
        return UndanganPengguna::query()
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('dipakai_pada')
            ->whereNull('dibatalkan_pada')
            ->where('berlaku_sampai', '>', Carbon::now())
            ->first();
    }

    /**
     * @throws AturanDilanggar
     */
    public function terima(string $token, string $kataSandi): Pengguna
    {
        return DB::transaction(function () use ($token, $kataSandi): Pengguna {
            $undangan = $this->cari($token);
            if ($undangan === null) {
                throw new AturanDilanggar('Undangan tidak valid atau sudah kedaluwarsa.');
            }

            $klaim = UndanganPengguna::query()
                ->whereKey($undangan->getKey())
                ->whereNull('dipakai_pada')
                ->update(['dipakai_pada' => Carbon::now()]);
            if ($klaim !== 1) {
                throw new AturanDilanggar('Undangan tidak valid atau sudah kedaluwarsa.');
            }

            if (Pengguna::query()->where('email', $undangan->email)->exists()) {
                throw new AturanDilanggar('Email ini sudah dipakai akun lain.');
            }

            $pengguna = new Pengguna;
            $pengguna->forceFill([
                'id_orang' => $undangan->id_orang,
                'email' => $undangan->email,
                'status_akun' => Pengguna::STATUS_AKTIF,
                'email_verified_at' => Carbon::now(), // tautan undangan dikirim ke email ini
            ]);
            $pengguna->password = $kataSandi;
            $pengguna->save();

            if ($undangan->id_role !== null) {
                $pengguna->roles()->attach($undangan->id_role, [
                    'id_pengguna_pemberi' => $undangan->id_pengguna_pengundang,
                    'diberikan_pada' => Carbon::now(),
                ]);
            }

            $this->audit->catat('undangan.terima', 'pengguna', $pengguna->getKey(), AuditLogger::BERHASIL, [
                'id_undangan' => $undangan->getKey(),
            ], $pengguna);

            return $pengguna;
        });
    }
}
