<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\Izin;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Membuat peran baru, atau mengubah nama dan izin peran yang sudah ada.
 */
class SimpanPeran
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan peran. Hanya Admin, dan peran yang dikunci ditolak (PeranPolicy).
     * Daftar izin menggantikan seluruh izin peran sebelumnya.
     *
     * @param  list<string>  $daftarIzin  kode izin, misalnya 'pembayaran.verifikasi'
     */
    public function handle(Akun $pelaku, ?Peran $peran, string $nama, array $daftarIzin): Peran
    {
        $peran === null
            ? Gate::forUser($pelaku)->authorize('create', Peran::class)
            : Gate::forUser($pelaku)->authorize('update', $peran);

        $data = Validator::make(
            ['nama' => trim($nama), 'izin' => $daftarIzin],
            [
                'nama' => ['required', 'string', 'max:50', Rule::unique('peran', 'nama')->ignore($peran?->id)],
                'izin' => ['array'],
                'izin.*' => ['distinct', Rule::enum(Izin::class)],
            ],
            [
                'nama.unique' => 'Nama peran sudah dipakai.',
                'izin.*' => 'Izin tidak dikenal.',
            ],
            ['nama' => 'nama peran'],
        )->validate();

        return DB::transaction(function () use ($pelaku, $peran, $data) {
            $baru = $peran === null;
            $namaLama = $peran?->nama;
            $izinLama = $baru ? [] : $this->izinPeran($peran);

            $peran ??= new Peran(['dikunci' => false]);
            $peran->nama = $data['nama'];
            $peran->save();

            $peran->barisIzin()->delete();
            $peran->barisIzin()->insert(array_map(
                fn (string $izin) => ['peran_id' => $peran->id, 'izin' => $izin],
                $data['izin'],
            ));

            $this->catatLog($pelaku, $peran, $baru, $namaLama, $izinLama, $this->izinPeran($peran));

            return $peran->unsetRelation('barisIzin');
        });
    }

    /**
     * Kode izin peran yang tersimpan di database saat ini, terurut.
     *
     * @return list<string>
     */
    private function izinPeran(Peran $peran): array
    {
        return $peran->barisIzin()->pluck('izin')->sort()->values()->all();
    }

    /**
     * Mencatat penambahan atau perubahan peran. Perubahan yang tidak mengubah apa pun tidak dicatat.
     *
     * @param  list<string>  $izinLama
     * @param  list<string>  $izinBaru
     */
    private function catatLog(Akun $pelaku, Peran $peran, bool $baru, ?string $namaLama, array $izinLama, array $izinBaru): void
    {
        if ($baru) {
            $this->catat->handle(
                AksiLog::Tambah,
                "menambah peran {$peran->nama} dengan ".count($izinBaru).' izin',
                $peran,
                nilaiBaru: ['nama' => $peran->nama, 'izin' => $izinBaru],
                pelaku: $pelaku,
            );

            return;
        }

        [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan(
            ['nama' => $namaLama, 'izin' => $izinLama],
            ['nama' => $peran->nama, 'izin' => $izinBaru],
        );

        if ($nilaiBaru === []) {
            return;
        }

        $ditambah = count(array_diff($izinBaru, $izinLama));
        $dicabut = count(array_diff($izinLama, $izinBaru));

        $this->catat->handle(
            AksiLog::Ubah,
            "mengubah peran {$namaLama}".($ditambah || $dicabut ? ": menambah {$ditambah} izin, mencabut {$dicabut} izin" : ''),
            $peran,
            nilaiLama: $nilaiLama,
            nilaiBaru: $nilaiBaru,
            pelaku: $pelaku,
        );
    }
}
