<?php

namespace Database\Factories;

use App\Models\Orang;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Orang>
 */
class OrangFactory extends Factory
{
    protected $model = Orang::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_lengkap' => strtoupper(fake()->name()),
            'status' => 'aktif',
        ];
    }
}
