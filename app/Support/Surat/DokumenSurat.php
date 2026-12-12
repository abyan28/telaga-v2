<?php

namespace App\Support\Surat;

use App\Enums\Surat\StatusSurat;
use App\Enums\Surat\UkuranKertas;
use App\Models\Surat\Surat;

/**
 * Isi cetak satu surat menurut statusnya (alur 11). Surat yang pernah terbit dibaca dari salinannya, dan gambar tanda
 * tangan serta stempel hanya ikut pada surat Terbit.
 *
 * @phpstan-import-type IsiPdf from PdfSurat
 */
class DokumenSurat
{
    public function __construct(private KopSurat $kop, private PenandaTangan $penanda, private GambarSurat $gambar) {}

    /**
     * Isi dan ukuran kertas untuk PDF dan Word.
     *
     * @return array{IsiPdf, UkuranKertas}
     */
    public function susun(Surat $surat): array
    {
        $salinan = $surat->isi_terbit;

        if ($surat->status === StatusSurat::Draf || $salinan === null) {
            return [$this->draf($surat), $surat->ukuran_kertas];
        }

        $terbit = $surat->status === StatusSurat::Terbit;

        return [[
            'judul' => (string) $surat->nomor,
            'kop' => $this->kopSalinan($salinan['kop']),
            'isi' => $salinan['isi'],
            'tanggal' => (string) DataIsianSurat::tanggal($surat->tanggal_surat),
            'penanda' => $salinan['penanda'],
            'tanda_tangan' => $terbit ? $this->gambar->tandaTangan($surat->penanda_tangan_id) : null,
            'stempel' => $terbit ? $this->gambar->stempel() : null,
            'cap' => $terbit ? null : 'DIBATALKAN',
        ], UkuranKertas::from($salinan['ukuran_kertas'])];
    }

    /**
     * Pratinjau Draf: nomor masih berupa namanya, tanpa gambar tanda tangan dan stempel.
     *
     * @return IsiPdf
     */
    private function draf(Surat $surat): array
    {
        $penanda = $this->penanda->sekarang();
        $nilai = [
            IsianSurat::TANGGAL => DataIsianSurat::tanggal(today()),
            'nama_kepala' => $penanda['nama'] ?? null,
            'nuptk_kepala' => $penanda['nuptk'] ?? null,
        ] + IsianSurat::contoh($surat->jenis->sumber_data);

        return [
            'judul' => $surat->sebutan(),
            'kop' => $this->kop->data(),
            'isi' => HtmlSurat::isi($surat->isi, $nilai),
            'tanggal' => (string) DataIsianSurat::tanggal(today()),
            'penanda' => $penanda,
            'tanda_tangan' => null,
            'stempel' => null,
            'cap' => 'DRAF',
        ];
    }

    /**
     * Kop dari salinan. Isian yang tidak ada di salinan dianggap kosong.
     *
     * @param  array<string, string|null>  $kop
     * @return array{logo: string|null, yayasan: string, sekolah: string, identitas: string, alamat: string, kontak: string, kota: string}
     */
    private function kopSalinan(array $kop): array
    {
        $teks = fn (string $kunci): string => (string) ($kop[$kunci] ?? '');

        return [
            'logo' => $kop['logo'] ?? null,
            'yayasan' => $teks('yayasan'),
            'sekolah' => $teks('sekolah'),
            'identitas' => $teks('identitas'),
            'alamat' => $teks('alamat'),
            'kontak' => $teks('kontak'),
            'kota' => $teks('kota'),
        ];
    }
}
