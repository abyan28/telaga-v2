<?php

namespace App\Support\Impor;

use App\Models\Keuangan\JenisTagihan;
use App\Support\Ekspor\PengikatNilaiAman;
use App\Support\Keuangan\BukuKas;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Template impor tunggakan lama (alur 6, Saldo awal saat sistem mulai dipakai; spec 3.8): lembar "Tunggakan" berisi
 * judul dan satu baris contoh, lembar "Petunjuk", dan lembar tersembunyi "Pilihan" (murid dan jenis tagihan).
 * Satu baris untuk satu tagihan satu murid.
 */
class TemplateTunggakan
{
    public const LEMBAR_DATA = 'Tunggakan';

    public const AWALAN_CONTOH = '(Contoh)';

    /** Judul kolom => kunci nilai. */
    public const KOLOM = [
        'Murid' => 'murid',
        'Jenis Tagihan' => 'jenis',
        'Nama Tagihan' => 'nama',
        'Bulan SPP' => 'bulan',
        'Sisa Tagihan' => 'sisa',
        'Jatuh Tempo' => 'jatuh_tempo',
        'Keterangan' => 'keterangan',
    ];

    /**
     * Membuat template dan mengembalikan isi berkas .xlsx.
     */
    public function buat(): string
    {
        $buku = PengikatNilaiAman::bukuBaru();
        $buku->getProperties()->setTitle('Template Impor Tunggakan');
        $data = $buku->getActiveSheet()->setTitle(self::LEMBAR_DATA);
        $petunjuk = $buku->createSheet()->setTitle('Petunjuk');
        $pilihan = $buku->createSheet()->setTitle('Pilihan');

        TemplateExcel::judul($data, [
            ['judul' => 'Murid', 'lebar' => 42, 'wajib' => true],
            ['judul' => 'Jenis Tagihan', 'lebar' => 22, 'wajib' => true],
            ['judul' => 'Nama Tagihan', 'lebar' => 26, 'format' => NumberFormat::FORMAT_TEXT],
            ['judul' => 'Bulan SPP', 'lebar' => 12, 'format' => NumberFormat::FORMAT_TEXT],
            ['judul' => 'Sisa Tagihan', 'lebar' => 15, 'wajib' => true, 'format' => '#,##0'],
            ['judul' => 'Jatuh Tempo', 'lebar' => 14, 'format' => 'dd/mm/yyyy'],
            ['judul' => 'Keterangan', 'lebar' => 30, 'format' => NumberFormat::FORMAT_TEXT],
        ]);

        foreach ([self::AWALAN_CONTOH.' Budi Santoso · A1 · #0 - hapus baris ini', 'SPP', '', '10/2026', '160000', '', 'Contoh SPP lama'] as $i => $nilai) {
            $data->setCellValueExplicit([$i + 1, 2], $nilai, DataType::TYPE_STRING);
        }
        $data->getStyle('A2:G2')->getFont()->setItalic(true)->getColor()->setRGB('7F7F7F');

        TemplateExcel::dropdown($data, $pilihan, 1, 'A', PilihanMuridImpor::murid()->map(fn ($m): string => PilihanMuridImpor::label($m))->values()->all());
        TemplateExcel::dropdown($data, $pilihan, 2, 'B', JenisTagihan::query()->orderBy('nama')->pluck('nama')->all());
        $pilihan->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

        $mulai = app(BukuKas::class)->tanggalMulai();
        TemplateExcel::petunjuk($petunjuk, 'Petunjuk Pengisian Template Impor Tunggakan', [
            'Isi satu baris untuk setiap tagihan lama yang belum lunas, satu murid per baris, mulai baris 2. Hapus baris contoh. Paling banyak '.PembacaTunggakan::MAKS_BARIS.' baris per berkas.',
            'Kolom berjudul oranye wajib diisi: Murid, Jenis Tagihan, dan Sisa Tagihan. Murid dan Jenis Tagihan dipilih dari daftar.',
            'Sisa Tagihan adalah uang yang masih harus dibayar, bukan nominal awal. Contoh: Uang Pangkal Rp1.300.000 yang sudah dicicil Rp1.000.000 diisi 300000.',
            'SPP dan jenis bulanan lain: isi Bulan SPP dengan bulan/tahun, misalnya 10/2026. Bulan harus sebelum tanggal mulai pembukuan'.($mulai ? ' ('.$mulai->translatedFormat('F Y').')' : '').', karena SPP sejak tanggal mulai dibuat sistem. Jatuh tempo SPP otomatis hari terakhir bulan itu.',
            'Jenis sekali (uang pangkal, biaya kegiatan, dan lainnya): Jatuh Tempo wajib diisi dengan tanggal hari/bulan/tahun, misalnya 31/12/2026. Bulan SPP dikosongkan.',
            'Nama Tagihan boleh kosong. Bawaannya nama jenis, atau "SPP Oktober 2026" untuk SPP.',
            'Tagihan hasil impor ditandai saldo awal dan diperlakukan seperti tagihan biasa. Wali tidak dikabari lewat notifikasi portal atau email.',
            'Jika ada satu kesalahan, tidak ada tagihan yang disimpan. Tagihan yang sudah pernah diimpor (murid, jenis, dan bulan atau nama yang sama) ditolak.',
        ]);

        return TemplateExcel::simpan($buku);
    }
}
