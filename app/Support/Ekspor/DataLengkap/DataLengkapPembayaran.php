<?php

namespace App\Support\Ekspor\DataLengkap;

use App\Enums\Keuangan\KanalPembayaran;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Support\Ekspor\BukuDataLengkap;
use App\Support\Ekspor\DataLengkap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Data lengkap pembayaran: seluruh isi rincian pembayaran pada lembar pertama, dan pembagian ke tagihan pada lembar
 * kedua (Task 11.6).
 *
 * @phpstan-import-type Lembar from DataLengkap
 */
class DataLengkapPembayaran implements DataLengkap
{
    /**
     * {@inheritDoc}
     */
    public function berkas(): string
    {
        return 'pembayaran-lengkap';
    }

    /**
     * {@inheritDoc}
     */
    public function nama(): string
    {
        return 'pembayaran';
    }

    /**
     * {@inheritDoc}
     */
    public function siapkan(Builder $kueri): Builder
    {
        return $kueri->with(['akunKas', 'wali', 'dicatatOleh.peran', 'diverifikasiOleh', 'dibatalkanOleh', 'tagihan.murid', 'tagihan.pendaftaran']);
    }

    /**
     * {@inheritDoc}
     */
    public function lembar(Collection $catatan): array
    {
        $utama = [];
        $rincian = [];

        foreach ($catatan as $pembayaran) {
            /** @var Pembayaran $pembayaran */
            $utama[] = array_map(fn (mixed $nilai): mixed => BukuDataLengkap::nilai($nilai), [
                $pembayaran->nomor_kuitansi, $pembayaran->tanggal_bayar, $pembayaran->namaMurid(), $pembayaran->wali?->nama,
                $pembayaran->jumlah, KanalPembayaran::dari($pembayaran), $pembayaran->metode, $pembayaran->bank_asal, $pembayaran->akunKas?->nama,
                $pembayaran->status, $pembayaran->dicatatOleh?->nama, $pembayaran->diverifikasiOleh?->nama, $pembayaran->sah_pada,
                $pembayaran->alasan_tolak, $pembayaran->keterangan, $pembayaran->alasan_batal, $pembayaran->dibatalkanOleh?->nama,
                $pembayaran->dibatalkan_pada, $pembayaran->created_at,
            ]);

            foreach ($pembayaran->tagihan as $tagihan) {
                /** @var Tagihan $tagihan */
                $rincian[] = array_map(fn (mixed $nilai): mixed => BukuDataLengkap::nilai($nilai), [
                    $pembayaran->nomor_kuitansi, $pembayaran->tanggal_bayar, $tagihan->namaAnak(), $tagihan->nama, $tagihan->pivot->jumlah ?? null,
                ]);
            }
        }

        return [
            [
                'nama' => 'Pembayaran',
                'judul' => [
                    'Nomor Kuitansi', 'Tanggal Bayar', 'Murid', 'Wali', 'Jumlah', 'Kanal', 'Metode', 'Bank Asal', 'Akun Kas', 'Status',
                    'Dicatat Oleh', 'Diverifikasi Oleh', 'Sah Pada', 'Alasan Tolak', 'Keterangan', 'Alasan Batal', 'Dibatalkan Oleh',
                    'Dibatalkan Pada', 'Dibuat Pada',
                ],
                'baris' => $utama,
                'kolomTeks' => [0],
            ],
            ['nama' => 'Rincian Tagihan', 'judul' => ['Nomor Kuitansi', 'Tanggal Bayar', 'Murid', 'Tagihan', 'Dibayar'], 'baris' => $rincian, 'kolomTeks' => [0]],
        ];
    }
}
