<?php

namespace Database\Seeders;

use App\Models\JenisPenugasan;
use Illuminate\Database\Seeder;

class JenisPenugasanSeeder extends Seeder
{
    public function run(): void
    {
        JenisPenugasan::query()->firstOrCreate(['kode' => 'wali_kelas'], ['nama' => 'Wali Kelas']);
        JenisPenugasan::query()->firstOrCreate(['kode' => 'guru_pendamping'], ['nama' => 'Guru Pendamping']);
    }
}
