<?php

namespace Database\Factories\Sistem;

use App\Models\Sistem\Akun;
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
}
