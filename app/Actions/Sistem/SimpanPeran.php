<?php

namespace App\Actions\Sistem;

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

        return DB::transaction(function () use ($peran, $data) {
            $peran ??= new Peran(['dikunci' => false]);
            $peran->nama = $data['nama'];
            $peran->save();

            $peran->barisIzin()->delete();
            $peran->barisIzin()->insert(array_map(
                fn (string $izin) => ['peran_id' => $peran->id, 'izin' => $izin],
                $data['izin'],
            ));

            return $peran->unsetRelation('barisIzin');
        });
    }
}
