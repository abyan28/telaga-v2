<?php

namespace App\Filament\Resources\Sistem\Pegawai\Pages;

use App\Filament\Resources\Sistem\Pegawai\PegawaiInfolist;
use App\Filament\Resources\Sistem\Pegawai\PegawaiResource;
use App\Filament\Support\DenganBerandaDiRute;
use App\Filament\Support\KerangkaProfil;
use App\Models\Sistem\Pegawai;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Halaman rincian pegawai: kepala profil dan tab Ringkasan, Identitas, serta Akun dan Absensi (kerangka profil, Task 11.12).
 * Tombol Ubah, Hubungkan Akun, Buat Akun, dan Buat Akun Wali sama dengan di baris tabel dan hanya tampil bagi yang berhak.
 */
class LihatPegawai extends ViewRecord
{
    use DenganBerandaDiRute;

    protected static string $resource = PegawaiResource::class;

    /**
     * Pegawai pada halaman ini.
     */
    private function pegawai(): Pegawai
    {
        /** @var Pegawai */
        return $this->getRecord();
    }

    /**
     * Judul halaman (judul peramban): nama pegawai.
     */
    public function getTitle(): string
    {
        return $this->pegawai()->nama;
    }

    /**
     * Nama pegawai tampil di kepala profil, jadi judul halaman dikosongkan agar tidak ganda.
     */
    public function getHeading(): string|Htmlable
    {
        return '';
    }

    /**
     * Isi halaman: kepala profil yang selalu terlihat, lalu tab rincian (tab diingat di alamat halaman lewat `?tab=`).
     */
    public function content(Schema $schema): Schema
    {
        return $schema
            ->record($this->pegawai())
            ->columns(1)
            ->components([
                PegawaiInfolist::kepala(),
                KerangkaProfil::tabs(PegawaiInfolist::tab()),
            ]);
    }

    /**
     * Tombol di kepala halaman. Aksinya sama dengan di baris tabel, dengan pegawai halaman ini sebagai catatannya.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            PegawaiResource::aksiUbah()->record($this->pegawai())->label('Ubah Pegawai')->extraAttributes(['data-telaga-utama' => 'true']),
            PegawaiResource::aksiGantiFoto(fn (): Pegawai => $this->pegawai()),
            PegawaiResource::aksiHapusFoto(fn (): Pegawai => $this->pegawai()),
            PegawaiResource::aksiKartu()->record($this->pegawai())->after(fn () => $this->muatUlang()),
            PegawaiResource::aksiHubungkan()->record($this->pegawai())->after(fn () => $this->muatUlang()),
            PegawaiResource::aksiBuatAkun()->record($this->pegawai())->after(fn () => $this->muatUlang()),
            PegawaiResource::aksiBuatAkunWali()->record($this->pegawai())->after(fn () => $this->muatUlang()),
        ];
    }

    /**
     * Memuat ulang pegawai beserta akunnya setelah dihubungkan ke akun, agar kepala dan tab menampilkan keadaan terbaru.
     */
    private function muatUlang(): void
    {
        $this->pegawai()->refresh()->load('akun.peran');
    }
}
