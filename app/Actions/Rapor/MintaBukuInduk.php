<?php

namespace App\Actions\Rapor;

use App\Enums\Sistem\Izin;
use App\Jobs\Rapor\BuatBukuInduk;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use App\Support\Rapor\BerkasBukuInduk;
use App\Support\Rapor\SusunBukuInduk;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Meminta buku induk satu tahun ajaran dibuat di antrean (alur 9, Buku induk; spec 7.9).
 */
class MintaBukuInduk
{
    public function __construct(private BerkasBukuInduk $berkas) {}

    /**
     * @throws AuthorizationException jika akun tidak berizin mencetak buku induk
     * @throws ValidationException jika belum ada murid atau buku itu sedang dibuat
     */
    public function handle(Akun $pelaku, TahunAjaran $tahun, bool $bolakBalik): void
    {
        if (! $pelaku->punyaIzin(Izin::RaporBukuInduk)) {
            throw new AuthorizationException('Anda tidak berizin membuat buku induk.');
        }

        $murid = SusunBukuInduk::daftarMurid($tahun);

        if ($murid === []) {
            throw ValidationException::withMessages(['tahun_ajaran_id' => "Belum ada murid yang ditempatkan di kelas pada tahun ajaran {$tahun->nama}."]);
        }

        if ($this->berkas->berjalan((string) $tahun->id)) {
            throw ValidationException::withMessages(['tahun_ajaran_id' => 'Buku induk tahun ajaran ini sedang dibuat.']);
        }

        $token = Str::random(32);
        $this->berkas->mulai((string) $tahun->id, $token, count($murid), ['murid' => $murid, 'bolak_balik' => $bolakBalik]);

        BuatBukuInduk::dispatch($tahun->id, $token);
    }
}
