<?php

namespace App\Filament\Pages\Keuangan;

use App\Actions\Keuangan\ImporSaldoTabungan as SimpanImporSaldoTabungan;
use App\Actions\Keuangan\PeriksaImporSaldoTabungan;
use App\Filament\Clusters\MenuTabungan;
use App\Models\Sistem\Akun;
use App\Support\Impor\PembacaSaldoTabungan;
use App\Support\Impor\TemplateSaldoTabungan;
use App\Support\Rupiah;
use BackedEnum;

/**
 * Halaman Impor Saldo Awal di menu Tabungan (alur 7, Tabungan murid; spec 3.8), hanya bagi pemegang
 * `tabungan.impor_saldo_awal`.
 */
class ImporSaldoTabungan extends HalamanImporSaldoAwal
{
    protected static ?string $cluster = MenuTabungan::class;

    protected static ?string $title = 'Impor Saldo Awal';

    protected static ?string $navigationLabel = 'Impor Saldo Awal';

    protected static ?string $slug = 'impor-saldo-awal';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-file-up';

    protected static ?int $navigationSort = 5;

    /** Izin halaman. */
    protected static function izin(): string
    {
        return 'tabungan.impor_saldo_awal';
    }

    /** Penjelasan di kartu Berkas Impor. */
    public function penjelasan(): string
    {
        return 'Unduh template (sudah berisi semua murid yang belum punya saldo awal), isi saldo tabungan setiap anak per tanggal mulai pembukuan, lalu unggah di sini. Saldo awal tidak menambah baris kas.';
    }

    /** Nama berkas template. */
    protected function namaTemplate(): string
    {
        return 'template-impor-saldo-tabungan.xlsx';
    }

    /** Isi berkas template. */
    protected function isiTemplate(): string
    {
        return app(TemplateSaldoTabungan::class)->buat();
    }

    /** Membaca berkas unggahan. */
    protected function baca(string $jalur): array
    {
        return app(PembacaSaldoTabungan::class)->baca($jalur);
    }

    /** Memeriksa baris tanpa menyimpan. */
    protected function periksa(Akun $pelaku, array $baris): array
    {
        return app(PeriksaImporSaldoTabungan::class)->handle($pelaku, $baris);
    }

    /** Menyimpan baris dan menyusun ringkasan. */
    protected function simpan(Akun $pelaku, array $baris): string
    {
        $hasil = app(SimpanImporSaldoTabungan::class)->handle($pelaku, $baris);

        return "Saldo awal tabungan {$hasil['murid']} murid disimpan, total ".Rupiah::format($hasil['total']).'.';
    }
}
