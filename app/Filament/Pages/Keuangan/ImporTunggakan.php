<?php

namespace App\Filament\Pages\Keuangan;

use App\Actions\Keuangan\ImporTunggakan as SimpanImporTunggakan;
use App\Actions\Keuangan\PeriksaImporTunggakan;
use App\Filament\Clusters\MenuTagihan;
use App\Models\Sistem\Akun;
use App\Support\Impor\PembacaTunggakan;
use App\Support\Impor\TemplateTunggakan;
use App\Support\Rupiah;
use BackedEnum;

/**
 * Halaman Impor Tunggakan di menu Tagihan (alur 6, Saldo awal saat sistem mulai dipakai; spec 3.8), hanya bagi
 * pemegang `tagihan.impor_saldo_awal`.
 */
class ImporTunggakan extends HalamanImporSaldoAwal
{
    protected static ?string $cluster = MenuTagihan::class;

    protected static ?string $title = 'Impor Tunggakan';

    protected static ?string $navigationLabel = 'Impor Tunggakan';

    protected static ?string $slug = 'impor-tunggakan';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-file-up';

    protected static ?int $navigationSort = 4;

    /** Izin halaman. */
    protected static function izin(): string
    {
        return 'tagihan.impor_saldo_awal';
    }

    /** Penjelasan di kartu Berkas Impor. */
    public function penjelasan(): string
    {
        return 'Unduh template, isi tagihan lama yang belum lunas per murid (sisa yang masih harus dibayar), lalu unggah di sini. Tagihan ditandai saldo awal, tanpa kabar ke wali dan tanpa baris kas.';
    }

    /** Nama berkas template. */
    protected function namaTemplate(): string
    {
        return 'template-impor-tunggakan.xlsx';
    }

    /** Isi berkas template. */
    protected function isiTemplate(): string
    {
        return app(TemplateTunggakan::class)->buat();
    }

    /** Membaca berkas unggahan. */
    protected function baca(string $jalur): array
    {
        return app(PembacaTunggakan::class)->baca($jalur);
    }

    /** Memeriksa baris tanpa menyimpan. */
    protected function periksa(Akun $pelaku, array $baris): array
    {
        return app(PeriksaImporTunggakan::class)->handle($pelaku, $baris);
    }

    /** Menyimpan baris dan menyusun ringkasan. */
    protected function simpan(Akun $pelaku, array $baris): string
    {
        $hasil = app(SimpanImporTunggakan::class)->handle($pelaku, $baris);

        return "{$hasil['tagihan']} tunggakan lama disimpan, total ".Rupiah::format($hasil['total']).'. Tagihannya tampil di Daftar Tagihan.';
    }
}
