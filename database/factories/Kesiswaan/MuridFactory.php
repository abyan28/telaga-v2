<?php

namespace Database\Factories\Kesiswaan;

use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\StatusMurid;
use App\Models\Kesiswaan\Murid;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Murid>
 */
class MuridFactory extends Factory
{
    protected $model = Murid::class;

    /**
     * Keadaan bawaan: murid Aktif yang baru dibuat, tanpa NIK dan tanpa kelas.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_lengkap' => fake()->name(),
            'jenis_kelamin' => fake()->randomElement(JenisKelamin::cases()),
            'tanggal_lahir' => fake()->dateTimeBetween('-6 years', '-4 years')->format('Y-m-d'),
            'status' => StatusMurid::Aktif,
            'tanggal_aktif' => '2026-07-12',
        ];
    }

    /**
     * Murid Calon: belum Aktif dan belum punya tanggal aktif.
     */
    public function calon(): static
    {
        return $this->state(fn () => ['status' => StatusMurid::Calon, 'tanggal_aktif' => null]);
    }

    /**
     * Murid yang sudah Lulus, Pindah, atau Keluar pada tanggal tertentu.
     */
    public function sudahKeluar(StatusMurid $status = StatusMurid::Keluar, string $tanggal = '2026-12-01'): static
    {
        return $this->state(fn () => [
            'status' => $status,
            'tanggal_keluar' => $tanggal,
            'keterangan_keluar' => $status === StatusMurid::Lulus ? null : 'Keterangan uji',
            'sekolah_tujuan' => $status === StatusMurid::Pindah ? 'SD Uji' : null,
        ]);
    }

    /**
     * Murid dengan NIK tertentu.
     */
    public function bernik(string $nik): static
    {
        return $this->state(fn () => ['nik' => $nik]);
    }
}
