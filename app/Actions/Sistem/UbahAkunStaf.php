<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisToken;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use App\Models\Sistem\Peran;
use App\Models\Sistem\TokenAkun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Admin mengubah akun guru atau staf: nama, nomor HP, email, dan peran (alur 3).
 * Username diubah pemiliknya sendiri. Jabatan ada di data pegawai (SimpanPegawai). Nama pegawai yang terhubung ikut berubah.
 */
class UbahAkunStaf
{
    public function __construct(
        private CatatLog $catat,
        private AturPeranAkun $aturPeran,
        private KirimTautanAktivasi $kirimTautan,
    ) {}

    /**
     * Menyimpan perubahan dari isian: nama, email, nomor HP, dan peran. Peran hanya diatur jika berubah,
     * sehingga pemegang izin akun_staf.kelola yang bukan Admin tetap dapat mengubah isian lainnya.
     * Mengganti email akun Aktif membuatnya Belum aktif lagi dan mengirim tautan aktivasi ke email baru.
     *
     * @param  array{nama?: mixed, email?: mixed, no_hp?: mixed, peran?: mixed}  $data
     */
    public function handle(Akun $pelaku, Akun $akun, array $data): Akun
    {
        Gate::forUser($pelaku)->authorize('update', $akun);

        $isian = Validator::make(
            ['email' => mb_strtolower(trim((string) ($data['email'] ?? '')))] + $data,
            [
                'nama' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email', 'max:255', Rule::unique('akun', 'email')->ignore($akun->id)],
                'no_hp' => AturanIsianAkun::noHpWajib(),
                'peran' => ['required', 'array', 'min:1'],
                'peran.*' => ['integer', 'distinct'],
            ],
            ['email.unique' => 'Email ini sudah dipakai akun lain.', 'peran.required' => 'Pilih minimal satu peran.', 'peran.min' => 'Pilih minimal satu peran.']
                + AturanIsianAkun::pesanNoHp(),
            ['nama' => 'nama', 'email' => 'email', 'no_hp' => 'nomor HP', 'peran' => 'peran'],
        )->validate();

        return DB::transaction(function () use ($pelaku, $akun, $isian) {
            // Baris peran Admin dikunci lebih dulu agar pemeriksaan "Admin aktif terakhir" tidak berlomba.
            Peran::query()->whereKey(Peran::bawaan(PeranBawaan::Admin)->id)->lockForUpdate()->first();
            $akun = Akun::query()->with('peran')->lockForUpdate()->findOrFail($akun->id);

            $this->ubahIsian($pelaku, $akun, $isian);

            if ($isian['email'] !== $akun->email) {
                $this->gantiEmail($pelaku, $akun, $isian['email']);
            }

            $this->aturPeranJikaBerubah($pelaku, $akun, array_map('intval', $isian['peran']));

            return $akun->refresh();
        });
    }

    /**
     * Menyimpan nama dan nomor HP, dan mencatat hanya jika ada yang berubah. Nama juga menjadi nama pegawai yang terhubung.
     *
     * @param  array<string, mixed>  $isian
     */
    private function ubahIsian(Akun $pelaku, Akun $akun, array $isian): void
    {
        $lama = $akun->only(['nama', 'no_hp']);
        $akun->fill(['nama' => trim($isian['nama']), 'no_hp' => $isian['no_hp']])->save();
        Pegawai::query()->where('akun_id', $akun->id)->update(['nama' => $akun->nama]);
        [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, $akun->only(['nama', 'no_hp']));

        if ($nilaiLama !== [] || $nilaiBaru !== []) {
            $this->catat->handle(
                AksiLog::Ubah,
                "mengubah akun staf {$akun->nama} ({$akun->username})",
                $akun,
                $nilaiLama,
                $nilaiBaru,
                dataTambahan: ['username' => $akun->username],
                pelaku: $pelaku,
            );
        }
    }

    /**
     * Mengganti email (Keputusan 2 spec 1.8): akun Aktif kembali Belum aktif, sesinya keluar, dan tautan
     * aktivasi dikirim ke email baru. Akun Belum aktif mendapat tautan baru. Akun Nonaktif tetap Nonaktif.
     */
    private function gantiEmail(Akun $pelaku, Akun $akun, string $emailBaru): void
    {
        if ($pelaku->is($akun)) {
            throw ValidationException::withMessages(['email' => 'Email akun Anda sendiri diganti lewat halaman Profil.']);
        }

        $aktif = $akun->status === Akun::STATUS_AKTIF;
        $admin = Peran::bawaan(PeranBawaan::Admin);

        if ($aktif && $akun->adalahAdmin() && ! $admin->adaAkunAktifSelain($akun)) {
            throw ValidationException::withMessages(['email' => 'Akun ini satu-satunya Admin aktif, jadi emailnya tidak dapat diganti dari sini. Berikan peran Admin ke akun lain dulu.']);
        }

        $emailLama = $akun->email;
        $statusLama = $akun->status;

        $akun->email = $emailBaru;

        if ($aktif) {
            $akun->status = Akun::STATUS_BELUM_AKTIF;
        }

        $akun->save();

        // Permintaan ganti email lama dari pemilik akun tidak boleh menimpa email yang baru ditetapkan Admin.
        TokenAkun::query()->where('akun_id', $akun->id)->where('jenis', JenisToken::GantiEmail)->whereNull('dipakai_pada')->delete();

        if ($aktif) {
            $akun->keluarkanDariSesiLain();
        }

        $this->catat->handle(
            AksiLog::EmailGanti,
            "mengganti email akun {$akun->nama} ({$akun->username})",
            $akun,
            nilaiLama: ['email' => $emailLama, 'status' => $statusLama],
            nilaiBaru: ['email' => $emailBaru, 'status' => $akun->status],
            dataTambahan: ['oleh_admin' => true, 'username' => $akun->username],
            pelaku: $pelaku,
        );

        if ($akun->status === Akun::STATUS_BELUM_AKTIF) {
            $this->kirimTautan->handle($akun, $pelaku);
        }
    }

    /**
     * Mengatur peran hanya jika daftar peran stafnya berbeda dari yang sekarang. Peran Wali tidak ikut dihitung.
     *
     * @param  list<int>  $idBaru
     */
    private function aturPeranJikaBerubah(Akun $pelaku, Akun $akun, array $idBaru): void
    {
        $idLama = $akun->peran->reject(fn (Peran $peran) => $peran->adalahWali())->modelKeys();

        sort($idLama);
        sort($idBaru);

        if ($idLama !== $idBaru) {
            $this->aturPeran->handle($pelaku, $akun, $idBaru);
        }
    }
}
