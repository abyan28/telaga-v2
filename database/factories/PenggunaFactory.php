<?php

namespace Database\Factories;

use App\Models\Orang;
use App\Models\Pengguna;
use App\Models\Role;
use Database\Seeders\RbacSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Pengguna>
 */
class PenggunaFactory extends Factory
{
    protected $model = Pengguna::class;

    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_orang' => Orang::factory(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'kata_sandi' => static::$password ??= Hash::make('password'),
            'status_akun' => 'aktif',
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function status(string $status): static
    {
        return $this->state(fn (array $attributes) => ['status_akun' => $status]);
    }

    /**
     * Beri role bawaan (seed RBAC dijalankan bila belum ada).
     */
    public function denganRole(string ...$kodeRole): static
    {
        return $this->afterCreating(function (Pengguna $pengguna) use ($kodeRole): void {
            if (! Role::query()->where('kode', $kodeRole[0] ?? '')->exists()) {
                (new RbacSeeder)->run();
            }

            foreach ($kodeRole as $kode) {
                $pengguna->roles()->attach(
                    Role::query()->where('kode', $kode)->value('id_role'),
                    ['diberikan_pada' => now()],
                );
            }
            $pengguna->muatUlangIzin();
        });
    }
}
