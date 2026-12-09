<?php

namespace Tests\Feature\Sistem;

use Illuminate\Database\Eloquent\Model;
use Tests\TestCase;

/**
 * Pengaman performa (Task 10.2): relasi yang dimuat satu per satu menjadi galat di lokal dan tes.
 */
class PerformaTest extends TestCase
{
    public function test_lazy_loading_dilarang_di_luar_produksi(): void
    {
        $this->assertTrue(Model::preventsLazyLoading());
    }
}
