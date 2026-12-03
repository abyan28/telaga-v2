<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\Pembayaran;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\AturanPembayaran;
use App\Support\Keuangan\PembagianPembayaran;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Bendahara menandai bukti transfer Sah setelah mencocokkannya dengan mutasi rekening (alur 6, cara 1). Pembagian ke
 * tagihan boleh diubah sebelum disahkan, di antara tagihan pembayaran itu, dan diperiksa ulang terhadap sisa terkini.
 */
class SahkanPembayaran
{
    public function __construct(
        private CatatLog $catat,
        private AturanPembayaran $aturan,
        private HitungUlangTagihan $hitungUlang,
        private BeriNomorKuitansi $nomorKuitansi,
        private KabariPembayaran $kabari,
        private CatatKasPembayaran $kas,
    ) {}

    /**
     * Mengesahkan pembayaran yang Menunggu verifikasi. `$pembagian` (id tagihan ke jumlah) kosong berarti memakai
     * pembagian yang tersimpan.
     *
     * @param  array<array-key, mixed>|null  $pembagian
     */
    public function handle(Akun $pelaku, Pembayaran $pembayaran, ?array $pembagian = null): Pembayaran
    {
        Gate::forUser($pelaku)->authorize('pembayaran.verifikasi');

        return DB::transaction(function () use ($pelaku, $pembayaran, $pembagian) {
            $pembayaran = Pembayaran::query()->with('pembagian')->lockForUpdate()->findOrFail($pembayaran->id);

            if ($pembayaran->status !== StatusPembayaran::MenungguVerifikasi) {
                throw ValidationException::withMessages(['pembagian' => "Pembayaran ini sudah berstatus {$pembayaran->status->label()}."]);
            }

            $lama = $pembayaran->pembagian->mapWithKeys(fn ($b): array => [$b->tagihan_id => $b->jumlah])->all();
            $tagihan = $this->aturan->kunciTagihan(array_keys($lama), 'pembagian');
            PembagianPembayaran::periksaTagihan($tagihan, 'pembagian');
            $baru = PembagianPembayaran::periksa($tagihan, blank($pembagian) ? $lama : $pembagian, $pembayaran->jumlah);

            foreach ($pembayaran->pembagian as $baris) {
                if (! isset($baru[$baris->tagihan_id])) {
                    $baris->delete();
                } elseif ($baru[$baris->tagihan_id] !== $baris->jumlah) {
                    $baris->update(['jumlah' => $baru[$baris->tagihan_id]]);
                }
            }

            $pembayaran->fill([
                'status' => StatusPembayaran::Sah,
                'diverifikasi_oleh_id' => $pelaku->id,
                'sah_pada' => now(),
            ]);
            $this->nomorKuitansi->handle($pembayaran);
            $pembayaran->save();

            $this->hitungUlang->handle(array_keys($lama));
            $this->kas->masuk($pembayaran, $pelaku);

            $this->catat->handle(
                AksiLog::PembayaranSahkan,
                'mengesahkan bukti transfer '.Rupiah::format($pembayaran->jumlah).' untuk '.CatatPembayaran::ringkas($tagihan, $baru),
                $pembayaran,
                nilaiLama: ['status' => StatusPembayaran::MenungguVerifikasi->value, 'pembagian' => $lama],
                nilaiBaru: ['status' => StatusPembayaran::Sah->value, 'pembagian' => $baru, 'nomor_kuitansi' => $pembayaran->nomor_kuitansi],
                pelaku: $pelaku,
            );

            $this->kabari->sah($pembayaran);

            return $pembayaran;
        });
    }
}
