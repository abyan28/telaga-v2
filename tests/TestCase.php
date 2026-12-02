<?php

namespace Tests;

use Database\Seeders\DataBawaanSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    /**
     * Setiap tes berdatabase (RefreshDatabase) mulai dengan peran dan tingkat bawaan terpasang.
     */
    protected bool $seed = true;

    /**
     * Seeder yang dijalankan setelah database tes dibuat ulang.
     */
    protected string $seeder = DataBawaanSeeder::class;

    /**
     * Tes tidak boleh menghubungi layanan luar. Layanan yang dipakai
     * (Have I Been Pwned, Cloudflare Turnstile) dipalsukan lewat palsukanLayananLuar().
     */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    /**
     * Memalsukan layanan luar. Bawaannya: tidak ada kata sandi yang bocor dan Turnstile lolos.
     * Isi $kataSandiBocor untuk membuat satu kata sandi dianggap pernah bocor.
     */
    protected function palsukanLayananLuar(?string $kataSandiBocor = null, bool $turnstileLolos = true): void
    {
        // Have I Been Pwned menjawab daftar akhiran hash SHA-1 dan jumlah kebocorannya.
        $jawabanPwned = $kataSandiBocor === null ? '' : substr(strtoupper(sha1($kataSandiBocor)), 5).':1000';

        // Pemalsu lama diganti, karena Http::fake mendahulukan pemalsu yang dipasang lebih dulu.
        Http::swap(new HttpFactory(app('events')));
        Http::preventStrayRequests();
        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response($jawabanPwned),
            'challenges.cloudflare.com/*' => Http::response(['success' => $turnstileLolos]),
        ]);
    }
}
