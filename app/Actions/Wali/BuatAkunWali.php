<?php

namespace App\Actions\Wali;

use App\Actions\Sistem\AturanIsianAkun;
use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\KirimTautanAktivasi;
use App\Actions\Sistem\KirimTautanAktivasiUlang;
use App\Actions\Sistem\UsernameAkun;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Operator membuat akun wali untuk murid yang sudah bersekolah, satu per satu atau dari impor Excel (alur 3).
 * Satu email satu akun: email yang sudah dipakai menautkan akun itu ke anak, tanpa membuat akun kedua.
 */
class BuatAkunWali
{
    public function __construct(
        private CatatLog $catat,
        private TautkanWali $tautkan,
        private KirimTautanAktivasi $kirimTautan,
        private KirimTautanAktivasiUlang $aktivasiUlang,
    ) {}

    /**
     * Membuat akun Belum aktif berperan Wali dengan username otomatis dari email, menautkannya ke anak, lalu mengirim
     * tautan aktivasi (kecuali `$kirim` dimatikan, dipakai impor yang pengirimannya ditunda ke aksi massal).
     * Jika email sudah dipakai akun lain, akun itu yang ditautkan dan namanya tidak diubah. Akun nonaktif otomatis
     * mendapat tautan aktivasi ulang. Akun nonaktif manual ditolak. `$kodeKelompok` menyatukan log satu tindakan massal (impor). Hasilnya `wasRecentlyCreated` bernilai true untuk akun baru.
     * `$anakWajib` dimatikan untuk calon wali (misalnya pegawai yang baru akan mendaftarkan anaknya): akun dibuat tanpa
     * peran dan tanpa tautan anak, dan peran Wali baru terpasang saat anak pertama ditautkan.
     *
     * @param  array{nama?: mixed, email?: mixed, no_hp?: mixed}  $data
     * @param  list<Murid>  $anak
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, array $data, array $anak, bool $kirim = true, ?string $kodeKelompok = null, bool $anakWajib = true): Akun
    {
        Gate::forUser($pelaku)->authorize('akun_wali.kelola');

        $isian = Validator::make(
            ['email' => mb_strtolower(trim((string) ($data['email'] ?? ''))), 'anak' => array_map(fn (Murid $murid): int => $murid->id, $anak)] + $data,
            [
                'nama' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email', 'max:255'],
                'no_hp' => AturanIsianAkun::noHpWajib(),
                'anak' => $anakWajib ? ['required', 'array', 'min:1'] : ['array'],
            ],
            ['anak.required' => 'Pilih minimal satu anak.', 'anak.min' => 'Pilih minimal satu anak.'] + AturanIsianAkun::pesanNoHp(),
            ['nama' => 'nama', 'email' => 'email', 'no_hp' => 'nomor HP', 'anak' => 'anak'],
        )->validate();

        return DB::transaction(function () use ($pelaku, $isian, $anak, $kirim, $kodeKelompok): Akun {
            $akun = Akun::query()->with('peran')->where('email', $isian['email'])->lockForUpdate()->first();

            if ($akun === null) {
                $akun = $this->buatAkunBaru($pelaku, $isian, $kodeKelompok);
            } elseif ($akun->status === Akun::STATUS_NONAKTIF && $akun->nonaktif_karena === Akun::NONAKTIF_MANUAL) {
                throw ValidationException::withMessages(['email' => 'Akun dengan email ini dinonaktifkan oleh sekolah. Hubungi pihak yang menonaktifkannya agar diaktifkan kembali.']);
            } elseif (blank($akun->no_hp)) {
                // Akun lama tanpa nomor HP dilengkapi; nomor yang sudah ada tidak diganti dari sini.
                $akun->fill(['no_hp' => $isian['no_hp']])->save();
                $this->catat->handle(AksiLog::Ubah, "melengkapi nomor HP akun {$akun->nama}", $akun, nilaiLama: ['no_hp' => null], nilaiBaru: ['no_hp' => $akun->no_hp], pelaku: $pelaku, kodeKelompok: $kodeKelompok);
            }

            foreach ($anak as $murid) {
                $this->tautkan->handle($pelaku, $akun, $murid, kirimAktivasiUlang: false, kodeKelompok: $kodeKelompok);
            }

            if ($kirim) {
                if ($akun->wasRecentlyCreated) {
                    $this->kirimTautan->handle($akun, $pelaku);
                } elseif ($akun->nonaktifOtomatis()) {
                    $this->aktivasiUlang->handle($akun);
                }
            }

            return $akun->refresh();
        });
    }

    /**
     * Membuat akun Belum aktif dan mencatatnya di log.
     *
     * @param  array<string, mixed>  $isian
     */
    private function buatAkunBaru(Akun $pelaku, array $isian, ?string $kodeKelompok): Akun
    {
        $akun = Akun::query()->create([
            'nama' => trim($isian['nama']),
            'email' => $isian['email'],
            // Username diisi di sini (bukan hanya lewat peristiwa model), agar tetap terisi saat seeder mematikan peristiwa model.
            'username' => app(UsernameAkun::class)->saran($isian['email']),
            'no_hp' => $isian['no_hp'],
            'status' => Akun::STATUS_BELUM_AKTIF,
        ]);

        $this->catat->handle(
            AksiLog::Tambah,
            "menambah akun wali {$akun->nama}",
            $akun,
            nilaiBaru: ['nama' => $akun->nama, 'email' => $akun->email, 'username' => $akun->username, 'no_hp' => $akun->no_hp],
            pelaku: $pelaku,
            kodeKelompok: $kodeKelompok,
        );

        return $akun->load('peran');
    }
}
