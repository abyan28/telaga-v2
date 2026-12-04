<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Support\Rupiah;

/**
 * Mengubah nominal atau membatalkan tagihan biaya penerimaan karena pengunduran diri (alur 5; db tagihan), termasuk
 * tagihan yang sudah dibayar. Hanya dipanggil action PPDB dan pengembalian kelebihan, di dalam transaksinya dan setelah
 * baris tagihan dikunci. Nominal tidak pernah di bawah `terbayar` (db `CHECK`), dan nilai lama serta baru dicatat di log.
 */
class SesuaikanTagihanPenerimaan
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Mengganti nominal tagihan dengan keterangan, lalu menghitung ulang statusnya dari `terbayar`.
     */
    public function ubahNominal(?Akun $pelaku, Tagihan $tagihan, int $baru, string $keterangan, ?string $kodeKelompok = null): void
    {
        $lama = $tagihan->nominal;

        if ($baru === $lama) {
            return;
        }

        $tagihan->nominal = $baru;
        $tagihan->keterangan = $keterangan;
        $tagihan->perbaruiStatus();
        $tagihan->save();

        $this->catat->handle(
            AksiLog::TagihanKeringanan,
            "mengubah nominal tagihan {$tagihan->label()} dari ".Rupiah::format($lama).' menjadi '.Rupiah::format($baru)." ({$keterangan})",
            $tagihan,
            nilaiLama: ['nominal' => $lama],
            nilaiBaru: ['nominal' => $baru],
            dataTambahan: ['keterangan' => $keterangan],
            pelaku: $pelaku,
            kodeKelompok: $kodeKelompok,
        );
    }

    /**
     * Membatalkan tagihan yang `terbayar`-nya 0, walaupun pernah punya pembayaran Sah yang sudah dikembalikan.
     */
    public function batalkan(?Akun $pelaku, Tagihan $tagihan, string $alasan, ?string $kodeKelompok = null): void
    {
        $lama = $tagihan->status->value;

        $tagihan->update([
            'status' => StatusTagihan::Dibatalkan,
            'alasan_batal' => $alasan,
            'dibatalkan_oleh_id' => $pelaku?->id,
            'dibatalkan_pada' => now(),
        ]);

        $this->catat->handle(
            AksiLog::TagihanBatal,
            "membatalkan tagihan {$tagihan->label()}",
            $tagihan,
            nilaiLama: ['status' => $lama],
            nilaiBaru: ['status' => StatusTagihan::Dibatalkan->value, 'alasan_batal' => $alasan],
            pelaku: $pelaku,
            kodeKelompok: $kodeKelompok,
        );
    }

    /**
     * Membuka lagi tagihan yang dibatalkan karena seluruh uangnya dikembalikan, saat pengembalian itu dibatalkan.
     */
    public function bukaLagi(?Akun $pelaku, Tagihan $tagihan): void
    {
        $tagihan->forceFill([
            'status' => StatusTagihan::BelumDibayar,
            'alasan_batal' => null,
            'dibatalkan_oleh_id' => null,
            'dibatalkan_pada' => null,
        ])->save();

        $this->catat->handle(
            AksiLog::TagihanBatal,
            "membuka lagi tagihan {$tagihan->label()} karena pengembaliannya dibatalkan",
            $tagihan,
            nilaiLama: ['status' => StatusTagihan::Dibatalkan->value],
            nilaiBaru: ['status' => StatusTagihan::BelumDibayar->value],
            pelaku: $pelaku,
        );
    }
}
