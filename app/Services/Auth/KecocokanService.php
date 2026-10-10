<?php

namespace App\Services\Auth;

use App\Exceptions\AturanDilanggar;
use App\Models\KecocokanOrang;
use App\Models\Pengguna;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Tinjauan kecocokan `orang` (BR-ID-015). Tidak ada penggabungan otomatis: staf berwenang memutuskan
 * menautkan akun pendaftar ke `orang` yang sudah ada, atau membiarkannya sebagai orang berbeda.
 * Tidak ada data yang dihapus (DEC-071): `orang` duplikat hanya dinonaktifkan.
 */
class KecocokanService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Arahkan akun milik `orang_baru` ke `orang_kandidat`.
     *
     * @throws AturanDilanggar
     */
    public function tautkan(KecocokanOrang $kecocokan, Pengguna $peninjau, ?string $catatan = null): void
    {
        DB::transaction(function () use ($kecocokan, $peninjau, $catatan): void {
            $kecocokan = KecocokanOrang::query()->whereKey($kecocokan->getKey())->lockForUpdate()->firstOrFail();

            if ($kecocokan->status !== 'menunggu') {
                throw new AturanDilanggar('Kecocokan ini sudah ditinjau.');
            }

            $baru = $kecocokan->orangBaru;
            $kandidat = $kecocokan->orangKandidat;
            $akun = $baru->pengguna;

            if ($akun === null) {
                throw new AturanDilanggar('Orang baru tidak lagi memiliki akun untuk ditautkan.');
            }

            if ($kandidat->pengguna()->exists()) {
                throw new AturanDilanggar('Orang tujuan sudah memiliki akun; satu orang maksimal satu akun.');
            }

            if ($baru->siswa()->exists() || $baru->pegawai()->exists()) {
                throw new AturanDilanggar('Orang baru sudah memiliki data siswa/pegawai; tautkan secara manual lewat pengelola data.');
            }

            $akun->forceFill(['id_orang' => $kandidat->getKey()])->save();

            $profilBaru = $baru->profilWali;
            if ($profilBaru !== null && $kandidat->profilWali()->doesntExist()) {
                $profilBaru->forceFill(['id_orang' => $kandidat->getKey()])->save();
            }

            $baru->forceFill(['status' => 'nonaktif'])->save();

            $kecocokan->forceFill([
                'status' => 'ditautkan',
                'id_pengguna_peninjau' => $peninjau->getKey(),
                'ditinjau_pada' => Carbon::now(),
                'catatan' => $catatan,
            ])->save();

            // kecocokan menunggu lain milik orang baru yang sama tidak relevan lagi
            KecocokanOrang::query()
                ->where('id_orang_baru', $baru->getKey())
                ->where('status', 'menunggu')
                ->where('id_kecocokan_orang', '!=', $kecocokan->getKey())
                ->update(['status' => 'dibiarkan', 'id_pengguna_peninjau' => $peninjau->getKey(), 'ditinjau_pada' => Carbon::now(), 'catatan' => 'Otomatis: orang sudah ditautkan']);

            $this->audit->catat('orang.tautkan', 'kecocokan_orang', $kecocokan->getKey(), AuditLogger::BERHASIL, [
                'id_orang_baru' => $baru->getKey(),
                'id_orang_tujuan' => $kandidat->getKey(),
                'id_pengguna' => $akun->getKey(),
            ], $peninjau);
        });
    }

    /**
     * @throws AturanDilanggar
     */
    public function biarkan(KecocokanOrang $kecocokan, Pengguna $peninjau, ?string $catatan = null): void
    {
        DB::transaction(function () use ($kecocokan, $peninjau, $catatan): void {
            $kecocokan = KecocokanOrang::query()->whereKey($kecocokan->getKey())->lockForUpdate()->firstOrFail();

            if ($kecocokan->status !== 'menunggu') {
                throw new AturanDilanggar('Kecocokan ini sudah ditinjau.');
            }

            $kecocokan->forceFill([
                'status' => 'dibiarkan',
                'id_pengguna_peninjau' => $peninjau->getKey(),
                'ditinjau_pada' => Carbon::now(),
                'catatan' => $catatan,
            ])->save();

            $this->audit->catat('orang.biarkan', 'kecocokan_orang', $kecocokan->getKey(), AuditLogger::BERHASIL, [], $peninjau);
        });
    }
}
