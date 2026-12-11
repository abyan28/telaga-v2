<?php

namespace Tests;

use Closure;
use Database\Seeders\DataBawaanSeeder;
use DOMDocument;
use Filament\Notifications\Livewire\Notifications;
use Filament\Notifications\Notification;
use Filament\Notifications\NotificationMailbox;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\DB;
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
     * Pengaman data: RefreshDatabase menjalankan migrate:fresh, yang menghapus seluruh isi database.
     * Tes dihentikan sebelum itu bila database yang terpasang bukan database tes. Ini bisa terjadi
     * bila terminal membawa DB_DATABASE dari .env, karena variabel lingkungan mengalahkan phpunit.xml.
     * Dipasang di setUpTraits, yang berjalan tepat sebelum trait seperti RefreshDatabase.
     *
     * @return array<string, int>
     */
    protected function setUpTraits(): array
    {
        $nama = (string) config('database.connections.'.config('database.default').'.database');

        if (! str_ends_with($nama, '_test')) {
            throw new \RuntimeException("Tes dihentikan: database \"{$nama}\" bukan database tes dan akan dikosongkan. "
                .'Kosongkan DB_DATABASE di terminal (variabel lingkungan mengalahkan phpunit.xml), lalu ulangi.');
        }

        return parent::setUpTraits();
    }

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

    /**
     * Memastikan tombol Salin Tautan di notifikasi "Tautan aktivasi siap disalin" utuh setelah HTML-nya diurai
     * peramban: atribut klik masih memuat seluruh tautan aktivasi, tidak terputus oleh tanda kutip.
     */
    protected function assertTombolSalinAman(): void
    {
        app(NotificationMailbox::class)->flush();
        $komponen = new Notifications;
        $komponen->mount();
        $komponen->pullNotifications();
        $notifikasi = $komponen->notifications->first(fn (Notification $n): bool => $n->getTitle() === 'Tautan aktivasi siap disalin');
        $this->assertInstanceOf(Notification::class, $notifikasi);

        $dokumen = new DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8"?>'.$notifikasi->toEmbeddedHtml());
        $klik = null;
        foreach ($dokumen->getElementsByTagName('button') as $tombol) {
            if (str_contains($tombol->textContent, 'Salin Tautan')) {
                $klik = $tombol->getAttribute('x-on:click');
            }
        }

        $this->assertNotNull($klik, 'Tombol Salin Tautan tidak ditemukan.');
        $this->assertMatchesRegularExpression('#clipboard\.writeText\(\'http[^\']+/aktivasi/[^\']+\'\)#', str_replace('\/', '/', $klik));
    }

    /**
     * Jumlah kueri database yang dijalankan sebuah pekerjaan. Dipakai memastikan halaman daftar tidak bertanya ke
     * database sekali per baris (Task 10.2).
     */
    protected function jumlahKueri(Closure $pekerjaan): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $pekerjaan();
        $jumlah = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $jumlah;
    }
}
