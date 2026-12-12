<?php

namespace App\Support\Surat;

use App\Enums\Surat\SumberDataSurat;
use App\Enums\Surat\UkuranKertas;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Pegawai;
use App\Models\Surat\JenisSurat;
use App\Models\Surat\Surat;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Support\Facades\Gate;

/**
 * Lembar surat untuk panel Pratinjau di samping isian (alur 11, ui 2). Digambar dari tampilan yang sama dengan PDF,
 * selalu bercap, tanpa gambar tanda tangan dan stempel, dan tidak menyimpan apa pun.
 *
 * @phpstan-type Lembar array{html: string, lebar: int, tinggi: int, belumDisimpan: bool}
 */
class PratinjauSurat
{
    public function __construct(private DokumenSurat $dokumen, private DataIsianSurat $isian) {}

    /**
     * Draf yang sedang diubah, menurut isi dan kertas yang ada di layar.
     *
     * @return Lembar
     */
    public function draf(Surat $surat, mixed $isi, mixed $ukuran): array
    {
        Gate::authorize('update', $surat);

        $html = self::html($isi);
        $kertas = self::kertas($ukuran, $surat->ukuran_kertas);

        return $this->lembar(
            $this->dokumen->pratinjau($surat->jenis->sumber_data, $html, $surat->sebutan(), 'DRAF'),
            $kertas,
            $kertas !== $surat->ukuran_kertas || HtmlSurat::bersihkan($html) !== HtmlSurat::bersihkan($surat->isi),
        );
    }

    /**
     * Surat yang akan dibuat, sebelum Drafnya ada. Null selama jenis atau orangnya belum dipilih.
     *
     * @return Lembar|null
     */
    public function baru(mixed $jenisId, mixed $muridId, mixed $pegawaiId): ?array
    {
        Gate::authorize('surat.kelola');

        $jenis = JenisSurat::query()->where('aktif', true)->find((int) $jenisId);

        if ($jenis === null) {
            return null;
        }

        $murid = $jenis->sumber_data === SumberDataSurat::Murid ? Murid::query()->find((int) $muridId) : null;
        $pegawai = $jenis->sumber_data === SumberDataSurat::Pegawai ? Pegawai::query()->find((int) $pegawaiId) : null;

        if (($jenis->sumber_data === SumberDataSurat::Murid && $murid === null) || ($jenis->sumber_data === SumberDataSurat::Pegawai && $pegawai === null)) {
            return null;
        }

        $isi = HtmlSurat::isi($jenis->template, $this->isian->saatDraf($murid, $pegawai));

        return $this->lembar($this->dokumen->pratinjau($jenis->sumber_data, $isi, $jenis->nama, 'DRAF'), $jenis->ukuran_kertas, true);
    }

    /**
     * Template jenis surat yang sedang diketik. Isian ditampilkan sebagai namanya.
     *
     * @return Lembar
     */
    public function template(?JenisSurat $jenis, mixed $sumber, mixed $template, mixed $ukuran): array
    {
        Gate::authorize('surat.atur');

        $sumberData = $sumber instanceof SumberDataSurat ? $sumber : (SumberDataSurat::tryFrom((string) $sumber) ?? SumberDataSurat::Tanpa);
        $html = self::html($template);
        $kertas = self::kertas($ukuran, $jenis->ukuran_kertas ?? UkuranKertas::A4);
        $berubah = $jenis === null
            || $kertas !== $jenis->ukuran_kertas
            || $sumberData !== $jenis->sumber_data
            || HtmlSurat::bersihkan($html) !== HtmlSurat::bersihkan($jenis->template);

        return $this->lembar(
            $this->dokumen->pratinjau($sumberData, HtmlSurat::isi($html, IsianSurat::contoh($sumberData)), 'Pratinjau template', 'PRATINJAU'),
            $kertas,
            $berubah,
        );
    }

    /**
     * Isi editor sebagai HTML. Selama diketik, editor menyimpannya sebagai dokumen berbentuk larik.
     */
    private static function html(mixed $isi): string
    {
        return is_array($isi) ? RichContentRenderer::make($isi)->toUnsafeHtml() : (string) $isi;
    }

    /**
     * Ukuran kertas dari isian, atau bawaan bila belum dipilih.
     */
    private static function kertas(mixed $ukuran, UkuranKertas $bawaan): UkuranKertas
    {
        return $ukuran instanceof UkuranKertas ? $ukuran : (UkuranKertas::tryFrom((string) $ukuran) ?? $bawaan);
    }

    /**
     * Halaman HTML lembar surat beserta ukurannya dalam milimeter.
     *
     * @param  array<string, mixed>  $surat
     * @return Lembar
     */
    private function lembar(array $surat, UkuranKertas $ukuran, bool $belumDisimpan): array
    {
        [$lebar, $tinggi] = $ukuran->milimeter();
        $surat['isi'] = HtmlSurat::untukCetak(HtmlSurat::bersihkan($surat['isi']));

        return [
            'html' => view('cetak.surat', ['surat' => $surat, 'web' => ['lebar' => $lebar, 'tinggi' => $tinggi]])->render(),
            'lebar' => $lebar,
            'tinggi' => $tinggi,
            'belumDisimpan' => $belumDisimpan,
        ];
    }
}
