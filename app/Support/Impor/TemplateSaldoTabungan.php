<?php

namespace App\Support\Impor;

use App\Enums\Keuangan\JenisMutasiTabungan;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\MutasiTabungan;
use App\Support\Ekspor\PengikatNilaiAman;
use App\Support\Keuangan\BukuKas;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Template impor saldo awal tabungan (alur 7, Tabungan murid; spec 3.8): lembar "Saldo Tabungan" sudah berisi satu
 * baris per murid yang belum punya saldo awal, sehingga Bendahara cukup mengisi kolom Saldo Awal. Baris yang saldonya
 * kosong atau 0 dilewati saat impor.
 */
class TemplateSaldoTabungan
{
    public const LEMBAR_DATA = 'Saldo Tabungan';

    /** Judul kolom => kunci nilai. */
    public const KOLOM = [
        'Murid' => 'murid',
        'Saldo Awal' => 'saldo',
    ];

    /**
     * Membuat template dan mengembalikan isi berkas .xlsx.
     */
    public function buat(): string
    {
        $buku = PengikatNilaiAman::bukuBaru();
        $buku->getProperties()->setTitle('Template Impor Saldo Awal Tabungan');
        $data = $buku->getActiveSheet()->setTitle(self::LEMBAR_DATA);
        $petunjuk = $buku->createSheet()->setTitle('Petunjuk');
        $pilihan = $buku->createSheet()->setTitle('Pilihan');

        TemplateExcel::judul($data, [
            ['judul' => 'Murid', 'lebar' => 42, 'wajib' => true],
            ['judul' => 'Saldo Awal', 'lebar' => 16, 'wajib' => true, 'format' => '#,##0'],
        ]);

        $semua = PilihanMuridImpor::murid();
        $sudah = MutasiTabungan::query()
            ->where('jenis', JenisMutasiTabungan::SaldoAwal)
            ->whereNull('membatalkan_id')
            ->whereDoesntHave('pembalik')
            ->join('tabungan', 'tabungan.id', '=', 'mutasi_tabungan.tabungan_id')
            ->pluck('tabungan.murid_id')
            ->all();

        $semua->reject(fn (Murid $m): bool => in_array($m->id, $sudah, true))
            ->values()
            ->each(fn (Murid $m, int $i) => $data->setCellValue([1, $i + 2], PilihanMuridImpor::label($m)));

        TemplateExcel::dropdown($data, $pilihan, 1, 'A', $semua->map(fn (Murid $m): string => PilihanMuridImpor::label($m))->values()->all());
        $pilihan->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

        $mulai = app(BukuKas::class)->tanggalMulai();
        TemplateExcel::petunjuk($petunjuk, 'Petunjuk Pengisian Template Impor Saldo Awal Tabungan', [
            'Lembar "Saldo Tabungan" sudah berisi semua murid yang belum punya saldo awal. Isi kolom Saldo Awal dengan saldo tabungan setiap anak per tanggal mulai pembukuan'.($mulai ? ' ('.$mulai->format('d/m/Y').')' : '').', tanpa titik atau "Rp", misalnya 125000.',
            'Baris yang Saldo Awal-nya kosong atau 0 dilewati. Murid yang tidak ada di daftar dapat ditambahkan di baris bawah dengan memilih dari daftar.',
            'Saldo awal tidak menambah baris kas, karena uang tabungan sudah termasuk di saldo awal akun kas.',
            'Satu murid hanya punya satu saldo awal. Jika salah ketik setelah disimpan, batalkan lewat aksi Batalkan Saldo Awal di halaman Saldo Tabungan, lalu impor ulang anak itu.',
            'Jika ada satu kesalahan, tidak ada saldo yang disimpan. Paling banyak '.PembacaSaldoTabungan::MAKS_BARIS.' baris berisi saldo per berkas.',
        ]);

        return TemplateExcel::simpan($buku);
    }
}
