<?php

namespace Database\Factories\Sistem;

use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Akun>
 */
class AkunFactory extends Factory
{
    /**
     * Kata sandi yang sudah di-hash, dipakai ulang agar pembuatan banyak akun tetap cepat.
     */
    protected static ?string $password;

    /**
     * Keadaan bawaan: akun aktif dengan kata sandi "password".
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'status' => Akun::STATUS_AKTIF,
        ];
    }

    /**
     * Akun yang belum diaktifkan: belum punya kata sandi.
     */
    public function belumAktif(): static
    {
        return $this->state(fn () => [
            'password' => null,
            'status' => Akun::STATUS_BELUM_AKTIF,
        ]);
    }

    /**
     * Akun yang dinonaktifkan.
     */
    public function nonaktif(): static
    {
        return $this->state(fn () => [
            'status' => Akun::STATUS_NONAKTIF,
        ]);
    }

    /**
     * Akun wali yang dinonaktifkan sistem karena semua anaknya sudah tidak bersekolah.
     */
    public function nonaktifOtomatis(): static
    {
        return $this->state(fn () => [
            'status' => Akun::STATUS_NONAKTIF,
            'nonaktif_karena' => Akun::NONAKTIF_OTOMATIS,
            'dinonaktifkan_pada' => now()->subMonth(),
        ]);
    }

    /**
     * Akun yang dinonaktifkan Admin atau Operator.
     */
    public function nonaktifManual(): static
    {
        return $this->state(fn () => [
            'status' => Akun::STATUS_NONAKTIF,
            'nonaktif_karena' => Akun::NONAKTIF_MANUAL,
            'dinonaktifkan_pada' => now()->subMonth(),
        ]);
    }

    /**
     * Akun yang memegang peran bawaan tertentu. Peran bawaan harus sudah terpasang
     * (PeranBawaanSeeder), seperti di setiap tes berdatabase.
     */
    public function berperan(PeranBawaan ...$daftarKode): static
    {
        return $this->afterCreating(function (Akun $akun) use ($daftarKode) {
            $akun->peran()->syncWithoutDetaching(
                array_map(fn (PeranBawaan $kode) => Peran::bawaan($kode)->id, $daftarKode),
            );
            $akun->lupakanIzin();
        });
    }
}
