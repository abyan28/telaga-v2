<?php

namespace App\Actions\Wali;

use App\Actions\Sistem\AturanIsianAkun;
use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\KirimTautanAktivasi;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisToken;
use App\Models\Sistem\Akun;
use App\Models\Sistem\TokenAkun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Operator mengubah akun wali: nama, nomor HP, dan email (alur 3). Hanya untuk akun yang berperan Wali
 * dan tidak berperan staf.
 */
class UbahAkunWali
{
    public function __construct(
        private CatatLog $catat,
        private PeriksaAkunWali $periksa,
        private KirimTautanAktivasi $kirimTautan,
    ) {}

    /**
     * Menyimpan nama dan nomor HP. Mengganti email akun Aktif membuatnya Belum aktif lagi dan sesinya keluar, lalu tautan
     * aktivasi dikirim ke email baru. Akun Belum aktif mendapat tautan baru. Akun Nonaktif tetap Nonaktif.
     *
     * @param  array{nama?: mixed, email?: mixed, no_hp?: mixed}  $data
     */
    public function handle(Akun $pelaku, Akun $wali, array $data): Akun
    {
        Gate::forUser($pelaku)->authorize('akun_wali.kelola');

        $isian = Validator::make(
            ['email' => mb_strtolower(trim((string) ($data['email'] ?? '')))] + $data,
            [
                'nama' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email', 'max:255', Rule::unique('akun', 'email')->ignore($wali->id)],
                'no_hp' => AturanIsianAkun::noHpWajib(),
            ],
            ['email.unique' => 'Email ini sudah dipakai akun lain.'] + AturanIsianAkun::pesanNoHp(),
            ['nama' => 'nama', 'email' => 'email', 'no_hp' => 'nomor HP'],
        )->validate();

        return DB::transaction(function () use ($pelaku, $wali, $isian): Akun {
            $wali = Akun::query()->with('peran')->lockForUpdate()->findOrFail($wali->id);
            $this->periksa->handle($wali);

            $lama = $wali->only(['nama', 'no_hp']);
            $wali->fill(['nama' => trim($isian['nama']), 'no_hp' => $isian['no_hp']])->save();
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, $wali->only(['nama', 'no_hp']));

            if ($nilaiLama !== [] || $nilaiBaru !== []) {
                $this->catat->handle(
                    AksiLog::Ubah,
                    "mengubah akun wali {$wali->nama} ({$wali->username})",
                    $wali,
                    $nilaiLama,
                    $nilaiBaru,
                    dataTambahan: ['username' => $wali->username],
                    pelaku: $pelaku,
                );
            }

            if ($isian['email'] !== $wali->email) {
                $this->gantiEmail($pelaku, $wali, $isian['email']);
            }

            return $wali->refresh();
        });
    }

    /**
     * Mengganti email oleh Operator: akun Aktif kembali Belum aktif dan tautan aktivasi dikirim ke email baru.
     */
    private function gantiEmail(Akun $pelaku, Akun $wali, string $emailBaru): void
    {
        $aktif = $wali->status === Akun::STATUS_AKTIF;
        $emailLama = $wali->email;
        $statusLama = $wali->status;

        $wali->email = $emailBaru;

        if ($aktif) {
            $wali->status = Akun::STATUS_BELUM_AKTIF;
        }

        $wali->save();

        // Permintaan ganti email lama dari pemilik akun tidak boleh menimpa email yang baru ditetapkan Operator.
        TokenAkun::query()->where('akun_id', $wali->id)->where('jenis', JenisToken::GantiEmail)->whereNull('dipakai_pada')->delete();

        if ($aktif) {
            $wali->keluarkanDariSesiLain();
        }

        $this->catat->handle(
            AksiLog::EmailGanti,
            "mengganti email akun {$wali->nama} ({$wali->username})",
            $wali,
            nilaiLama: ['email' => $emailLama, 'status' => $statusLama],
            nilaiBaru: ['email' => $emailBaru, 'status' => $wali->status],
            dataTambahan: ['oleh_admin' => false, 'username' => $wali->username],
            pelaku: $pelaku,
        );

        if ($wali->status === Akun::STATUS_BELUM_AKTIF) {
            $this->kirimTautan->handle($wali, $pelaku);
        }
    }
}
