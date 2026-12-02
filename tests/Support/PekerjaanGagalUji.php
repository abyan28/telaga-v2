<?php

namespace Tests\Support;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use RuntimeException;

/**
 * Pekerjaan antrean biasa (bukan email) yang selalu gagal, untuk memastikan kegagalannya tidak dianggap email gagal.
 */
class PekerjaanGagalUji implements ShouldQueue
{
    use Dispatchable;
    use Queueable;

    /** Hanya satu percobaan, agar langsung masuk daftar gagal. */
    public int $tries = 1;

    /**
     * Selalu gagal.
     */
    public function handle(): void
    {
        throw new RuntimeException('Pekerjaan lain gagal');
    }
}
