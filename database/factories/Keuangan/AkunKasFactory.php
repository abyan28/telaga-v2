<?php

namespace Database\Factories\Keuangan;

use App\Enums\Keuangan\JenisAkunKas;
use App\Models\Keuangan\AkunKas;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AkunKas>
 */
class AkunKasFactory extends Factory
{
    protected $model = AkunKas::class;

    /**
     * Keadaan bawaan: akun tunai aktif bersaldo awal 0 per tanggal mulai 1 Januari 2027.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => 'Kas '.fake()->unique()->word(),
            'jenis' => JenisAkunKas::Tunai,
            'saldo_awal' => 0,
            'tanggal_saldo_awal' => '2027-01-01',
        ];
    }

    /**
     * Rekening bank yang tampil ke wali sebagai rekening tujuan transfer.
     */
    public function bank(bool $tampilKeWali = true): static
    {
        return $this->state(fn () => [
            'nama' => 'Rekening '.fake()->unique()->word(),
            'jenis' => JenisAkunKas::Bank,
            'nama_bank' => 'BSI',
            'nomor_rekening' => (string) fake()->numerify('##########'),
            'atas_nama' => 'RA Al Kautsar',
            'tampil_ke_wali' => $tampilKeWali,
        ]);
    }
}
