<?php

namespace App\Actions\Keuangan;

use App\Enums\Keuangan\CaraPembayaran;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Sistem\Izin;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Notifications\Keuangan\BuktiTransferBaru;
use App\Notifications\Keuangan\PembayaranDitolak;
use App\Notifications\Keuangan\PembayaranSah;
use App\Support\PenerimaNotifikasi;
use App\Support\Rupiah;
use Illuminate\Support\Facades\Notification;

/**
 * Kabar pembayaran (alur 6 Email ke wali, alur 12): Sah atau Ditolak ke akun wali murid yang dibayar, dan bukti baru
 * ke pemegang izin verifikasi. Dipanggil di dalam transaksi pencatat: notifikasi di sistem ikut transaksi, dan email
 * baru diantrekan setelah transaksi selesai, sehingga kegagalan email tidak membatalkan transaksi.
 */
class KabariPembayaran
{
    public function __construct(private PenerimaNotifikasi $penerima) {}

    /**
     * Mengabari wali bahwa pembayaran Sah. Pembayaran sebelum tanggal mulai tidak dikabari (alur 6).
     */
    public function sah(Pembayaran $pembayaran): void
    {
        if ($pembayaran->cara === CaraPembayaran::SaldoAwal) {
            return;
        }

        $wali = $this->wali($pembayaran);

        if ($wali === []) {
            return;
        }

        Notification::send($wali, new PembayaranSah(
            Rupiah::format($pembayaran->jumlah),
            $pembayaran->tanggal_bayar->format('d/m/Y'),
            $pembayaran->nomor_kuitansi,
            $this->rincian($pembayaran),
            $this->sisaTunggakan($pembayaran),
            $pembayaran->cara === CaraPembayaran::DariTabungan,
        ));
    }

    /**
     * Mengabari wali bahwa bukti transfernya Ditolak, beserta alasannya.
     */
    public function ditolak(Pembayaran $pembayaran): void
    {
        $wali = $this->wali($pembayaran);

        if ($wali === []) {
            return;
        }

        Notification::send($wali, new PembayaranDitolak(
            Rupiah::format($pembayaran->jumlah),
            $pembayaran->tanggal_bayar->format('d/m/Y'),
            $this->rincian($pembayaran),
            (string) $pembayaran->alasan_tolak,
            $this->sisaTunggakan($pembayaran),
        ));
    }

    /**
     * Mengabari pemegang izin verifikasi (bukan yang hanya Admin) bahwa ada bukti baru, tanpa email.
     */
    public function buktiBaru(Pembayaran $pembayaran): void
    {
        if ($pembayaran->status !== StatusPembayaran::MenungguVerifikasi) {
            return;
        }

        $penerima = $this->penerima->pemegangIzin(Izin::PembayaranVerifikasi);

        if ($penerima->isNotEmpty()) {
            Notification::send($penerima, new BuktiTransferBaru($pembayaran->id, $pembayaran->namaMurid(), Rupiah::format($pembayaran->jumlah)));
        }
    }

    /**
     * Akun wali Aktif atau Belum aktif yang tertaut ke salah satu murid pembayaran, atau akun pendaftar untuk biaya
     * pendaftaran PPDB, tanpa ganda.
     *
     * @return list<Akun>
     */
    private function wali(Pembayaran $pembayaran): array
    {
        // Dimuat ulang, karena pembagian dan tagihan baru saja berubah di transaksi pemanggil.
        $pembayaran->load(['tagihan.murid.wali', 'tagihan.pendaftaran.akun']);
        $hasil = [];

        foreach ($pembayaran->tagihan as $tagihan) {
            foreach ($tagihan->akunPenerimaKabar() as $wali) {
                $hasil[$wali->id] = $wali;
            }
        }

        return array_values($hasil);
    }

    /**
     * Tagihan yang dibayar beserta bagiannya, misalnya "SPP Januari 2027 Aisyah (Rp160.000)".
     *
     * @return list<string>
     */
    private function rincian(Pembayaran $pembayaran): array
    {
        return $pembayaran->tagihan
            ->map(fn (Tagihan $tagihan): string => "{$tagihan->label()} (".Rupiah::format((int) $tagihan->getRelationValue('pivot')->getAttribute('jumlah')).')')
            ->values()
            ->all();
    }

    /**
     * Total tunggakan terkini (lewat jatuh tempo dan belum lunas) semua murid pembayaran itu. Untuk biaya pendaftaran
     * PPDB tanpa murid, dari tagihan pendaftaran itu.
     */
    private function sisaTunggakan(Pembayaran $pembayaran): string
    {
        $murid = $pembayaran->tagihan->pluck('murid_id')->filter()->unique()->all();
        $pendaftaran = $pembayaran->tagihan->whereNull('murid_id')->pluck('pendaftaran_id')->unique()->all();
        $total = Tagihan::query()
            ->where(fn ($q) => $q->whereIn('murid_id', $murid)->orWhere(fn ($p) => $p->whereNull('murid_id')->whereIn('pendaftaran_id', $pendaftaran)))
            ->tunggakan()->get()->sum(fn (Tagihan $t): int => $t->sisa());

        return Rupiah::format($total);
    }
}
