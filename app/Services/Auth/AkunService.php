<?php

namespace App\Services\Auth;

use App\Exceptions\AturanDilanggar;
use App\Models\KecocokanOrang;
use App\Models\Orang;
use App\Models\Pengguna;
use App\Models\ProfilWali;
use App\Models\Role;
use App\Services\Audit\AuditLogger;
use App\Support\Rbac\RoleBawaan;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Operasi akun: pendaftaran mandiri wali, perubahan status (mencabut sesi), pencabutan sesi.
 */
class AkunService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly RoleService $role,
    ) {}

    /**
     * Pendaftaran mandiri hanya untuk wali murid (BR-ID-007): membuat `orang` baru, `profil_wali`, dan akun
     * dengan role Wali Murid. Mengembalikan null bila email sudah dipakai; pemanggil harus memberi respons
     * yang sama agar keberadaan email tidak bocor (BR-ID-015, BR-AUTH-011).
     */
    public function daftarWali(string $namaLengkap, string $email, string $kataSandi): ?Pengguna
    {
        $email = mb_strtolower(trim($email));

        if (Pengguna::query()->where('email', $email)->exists()) {
            Hash::make($kataSandi); // samakan biaya waktu dengan jalur sukses

            return null;
        }

        $nama = mb_strtoupper(trim($namaLengkap));

        try {
            $pengguna = DB::transaction(function () use ($nama, $email, $kataSandi): Pengguna {
                $orang = Orang::query()->create(['nama_lengkap' => $nama, 'agama' => null]);
                ProfilWali::query()->create(['id_orang' => $orang->getKey()]);

                $pengguna = new Pengguna;
                $pengguna->forceFill([
                    'id_orang' => $orang->getKey(),
                    'email' => $email,
                    'status_akun' => Pengguna::STATUS_AKTIF,
                ]);
                $pengguna->password = $kataSandi;
                $pengguna->save();

                $idRole = Role::query()->where('kode', RoleBawaan::WALI_MURID)->value('id_role');
                if ($idRole !== null) {
                    $pengguna->roles()->attach($idRole, ['diberikan_pada' => Carbon::now()]);
                }

                $this->tandaiKecocokan($orang, $email);

                return $pengguna;
            });
        } catch (QueryException) {
            // balapan: email yang sama baru saja didaftarkan permintaan lain
            return null;
        }

        $this->audit->catat('akun.daftar', 'pengguna', $pengguna->getKey(), AuditLogger::BERHASIL, [], $pengguna);

        return $pengguna;
    }

    /**
     * Menandai kemungkinan kecocokan dengan `orang` yang sudah ada (nama sama atau email kontak sama).
     * Tidak pernah menggabungkan otomatis; staf meninjau dan menautkan manual (BR-ID-015).
     */
    private function tandaiKecocokan(Orang $baru, string $email): void
    {
        $kandidat = Orang::query()
            ->where('id_orang', '!=', $baru->getKey())
            ->where(function ($q) use ($baru, $email): void {
                $q->where('nama_lengkap', $baru->nama_lengkap)->orWhere('email_kontak', $email);
            })
            ->get(['id_orang', 'nama_lengkap', 'email_kontak']);

        foreach ($kandidat as $k) {
            KecocokanOrang::query()->create([
                'id_orang_baru' => $baru->getKey(),
                'id_orang_kandidat' => $k->getKey(),
                'alasan' => $k->email_kontak === $email ? 'email_kontak_sama' : 'nama_sama',
                'status' => 'menunggu',
            ]);
        }
    }

    /**
     * Mengubah status akun. Penangguhan/penonaktifan langsung memutus semua sesi akun tersebut (BR-AUTH-014).
     */
    public function ubahStatus(Pengguna $target, string $statusBaru, Pengguna $pelaku, ?string $alasan = null): void
    {
        $lama = $target->status_akun;
        if ($lama === $statusBaru) {
            return;
        }

        if ($pelaku->is($target)) {
            throw new AturanDilanggar('Anda tidak dapat mengubah status akun Anda sendiri.');
        }

        if ($target->punyaRole(RoleBawaan::ADMIN_UTAMA)) {
            if (! $pelaku->punyaRole(RoleBawaan::ADMIN_UTAMA)) {
                throw new AturanDilanggar('Hanya Admin Utama yang dapat mengubah status akun Admin Utama.');
            }
            if ($statusBaru !== Pengguna::STATUS_AKTIF) {
                $this->role->pastikanAdminUtamaCukup($target);
            }
        }

        DB::transaction(function () use ($target, $statusBaru, $pelaku, $lama, $alasan): void {
            $target->forceFill(['status_akun' => $statusBaru])->save();
            $target->forceFill(['remember_token' => null])->save();

            if ($statusBaru !== Pengguna::STATUS_AKTIF) {
                $this->cabutSemuaSesi($target);
            }

            $this->audit->catat('akun.ubah_status', 'pengguna', $target->getKey(), AuditLogger::BERHASIL, [
                'status_lama' => $lama,
                'status_baru' => $statusBaru,
                'alasan' => $alasan,
            ], $pelaku);
        });
    }

    /**
     * Hapus semua sesi tersimpan milik akun (driver sesi database). Untuk driver lain, middleware
     * PastikanAkunAktif tetap memutus akses pada permintaan berikutnya.
     */
    public function cabutSemuaSesi(Pengguna $pengguna): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $pengguna->getKey())->delete();
        }
    }

    /**
     * Cabut semua sesi kecuali sesi yang sedang dipakai (mis. setelah reset kata sandi).
     */
    public function cabutSesiLain(Pengguna $pengguna, ?string $idSesiSaatIni = null): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $query = DB::table(config('session.table', 'sessions'))->where('user_id', $pengguna->getKey());
        if ($idSesiSaatIni !== null) {
            $query->where('id', '!=', $idSesiSaatIni);
        }
        $query->delete();
    }
}
