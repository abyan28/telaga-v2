<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Seeder dapat dijalankan di lingkungan pengembangan.
     */
    public function test_seeder_berjalan_di_lokal(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('akun', 0);
    }

    /**
     * Seeder data contoh ditolak di produksi.
     */
    public function test_seeder_ditolak_di_produksi(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);

        (new DatabaseSeeder)->run();
    }
}
