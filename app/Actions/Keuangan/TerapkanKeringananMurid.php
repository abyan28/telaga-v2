<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\SasaranKeringanan;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\KeringananMurid;
use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\HitungKeringanan;
use App\Support\Ppdb\BiayaPenerimaan;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Menyesuaikan tagihan yang sudah terbit saat keringanan per murid disetujui (spec 11.14, Penyesuaian tagihan yang sudah
 * terbit). Biaya Masuk: keempat tagihan biaya penerimaan dari pendaftaran Diterima terakhir. SPP: SPP bulanan di dalam
 * masa berlaku. Hanya tagihan Belum dibayar atau Sebagian tanpa bukti menunggu dan tanpa keringanan tagihan sebelumnya.
 * Nominal tidak pernah dinaikkan dan tidak di bawah `terbayar`.
 */
class TerapkanKeringananMurid
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Rencana penyesuaian tanpa menyimpan apa pun: tagihan yang diubah beserta nominal barunya, dan tagihan yang
     * dilewati beserta alasannya. Dipakai pratinjau di modal Setujui dan oleh `handle()`.
     *
     * @return array{ubah: list<array{tagihan: Tagihan, baru: int}>, lewati: list<array{tagihan: Tagihan, alasan: string}>}
     */
    public function rencana(KeringananMurid $keringanan, bool $kunci = false): array
    {
        $tagihan = $this->calon($keringanan, $kunci);
        $target = $this->target($keringanan, $tagihan);
        $menunggu = $this->idTertahanBukti($tagihan);
        $ubah = [];
        $lewati = [];

        foreach ($tagihan as $satu) {
            $baru = max($satu->terbayar, $target[$satu->id]);

            $alasan = match (true) {
                $satu->status === StatusTagihan::Lunas => 'sudah lunas',
                in_array($satu->id, $menunggu, true) => 'ada bukti transfer yang menunggu verifikasi',
                $satu->pernahDiringankanManual() => 'sudah diberi keringanan tagihan',
                $baru >= $satu->nominal => 'nominalnya sudah sama atau lebih kecil',
                default => null,
            };

            if ($alasan === null) {
                $ubah[] = ['tagihan' => $satu, 'baru' => $baru];
            } else {
                $lewati[] = ['tagihan' => $satu, 'alasan' => $alasan];
            }
        }

        return ['ubah' => $ubah, 'lewati' => $lewati];
    }

    /**
     * Menyimpan penyesuaian di dalam transaksi pemanggil, mencatat log per tagihan, dan mengurangi dasar hitung PPDB
     * untuk Biaya Masuk. Hasilnya jumlah potongan yang diterapkan.
     */
    public function handle(?Akun $pelaku, KeringananMurid $keringanan, ?string $kodeKelompok = null): int
    {
        $total = 0;

        foreach ($this->rencana($keringanan, kunci: true)['ubah'] as ['tagihan' => $tagihan, 'baru' => $baru]) {
            $lama = $tagihan->nominal;
            $penuh = $tagihan->nominalPenuh();

            $tagihan->forceFill([
                'nominal' => $baru,
                'nominal_penuh' => $penuh,
                'keringanan_murid_id' => $keringanan->id,
                'potongan_keringanan' => $penuh - $baru,
            ]);
            $tagihan->perbaruiStatus();
            $tagihan->save();
            $total += $lama - $baru;

            $this->catat->handle(
                AksiLog::TagihanKeringanan,
                "mengubah nominal tagihan {$tagihan->label()} dari ".Rupiah::format($lama).' menjadi '.Rupiah::format($baru)." (keringanan {$keringanan->persen}%)",
                $tagihan,
                nilaiLama: ['nominal' => $lama],
                nilaiBaru: ['nominal' => $baru],
                dataTambahan: ['keringanan_murid_id' => $keringanan->id],
                pelaku: $pelaku,
                kodeKelompok: $kodeKelompok,
            );
        }

        if ($keringanan->sasaran === SasaranKeringanan::BiayaMasuk && $total > 0) {
            $pendaftaran = $this->pendaftaran($keringanan);

            if ($pendaftaran !== null && $pendaftaran->total_biaya_penerimaan !== null) {
                $pendaftaran->forceFill(['total_biaya_penerimaan' => max(0, $pendaftaran->total_biaya_penerimaan - $total)])->save();
            }
        }

        return $total;
    }

    /**
     * Tagihan sasaran yang belum dibatalkan, urut uang pangkal lebih dulu untuk Biaya Masuk dan bulan untuk SPP.
     *
     * @return Collection<int, Tagihan>
     */
    private function calon(KeringananMurid $keringanan, bool $kunci): Collection
    {
        $query = Tagihan::query()
            ->with(['jenis', 'murid'])
            ->where('murid_id', $keringanan->murid_id)
            ->where('status', '<>', StatusTagihan::Dibatalkan)
            ->when($kunci, fn (Builder $q) => $q->lockForUpdate());

        if ($keringanan->sasaran === SasaranKeringanan::BiayaMasuk) {
            $pendaftaran = $this->pendaftaran($keringanan);

            if ($pendaftaran === null) {
                return collect();
            }

            $urutan = array_flip(array_map(fn (KodeJenisTagihan $k): string => $k->value, BiayaPenerimaan::URUTAN));

            return $query
                ->where('pendaftaran_id', $pendaftaran->id)
                ->whereHas('jenis', fn (Builder $j) => $j->whereIn('kode', array_keys($urutan)))
                ->get()
                ->sortBy(fn (Tagihan $t): int => $urutan[$t->jenis->kode->value])
                ->values();
        }

        return $query
            ->whereNull('pendaftaran_id')
            ->whereHas('jenis', fn (Builder $j) => $j->where('kode', KodeJenisTagihan::Spp))
            ->whereDate('bulan', '>=', $keringanan->berlaku_mulai?->toDateString())
            ->when($keringanan->berlaku_sampai !== null, fn (Builder $q) => $q->whereDate('bulan', '<=', $keringanan->berlaku_sampai->toDateString()))
            ->orderBy('bulan')
            ->get();
    }

    /**
     * Nominal tujuan per tagihan (kunci id). Biaya Masuk dihitung sebagai satu kelompok dengan sisa pembulatan di uang
     * pangkal, SPP per tagihan.
     *
     * @param  Collection<int, Tagihan>  $tagihan
     * @return array<int, int>
     */
    private function target(KeringananMurid $keringanan, Collection $tagihan): array
    {
        $penuh = $tagihan->mapWithKeys(fn (Tagihan $t): array => [$t->id => $t->nominalPenuh()])->all();

        if ($keringanan->sasaran === SasaranKeringanan::BiayaMasuk) {
            $uangPangkal = $tagihan->first(fn (Tagihan $t): bool => $t->jenis->kode === KodeJenisTagihan::UangPangkal)?->id;
            $potongan = HitungKeringanan::potonganKelompok($penuh, $keringanan->persen, $uangPangkal);
        } else {
            $potongan = array_map(fn (int $n): int => HitungKeringanan::potongan($n, $keringanan->persen), $penuh);
        }

        $hasil = [];

        foreach ($penuh as $id => $nominal) {
            $hasil[$id] = $nominal - $potongan[$id];
        }

        return $hasil;
    }

    /**
     * Id tagihan yang masih punya bukti transfer Menunggu verifikasi.
     *
     * @param  Collection<int, Tagihan>  $tagihan
     * @return list<int>
     */
    private function idTertahanBukti(Collection $tagihan): array
    {
        if ($tagihan->isEmpty()) {
            return [];
        }

        return Tagihan::query()
            ->whereKey($tagihan->pluck('id')->all())
            ->whereHas('pembagian.pembayaran', fn (Builder $q) => $q->where('status', StatusPembayaran::MenungguVerifikasi))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * Pendaftaran Diterima terakhir murid itu, asal tagihan biaya penerimaannya.
     */
    private function pendaftaran(KeringananMurid $keringanan): ?Pendaftaran
    {
        return Pendaftaran::query()
            ->where('murid_id', $keringanan->murid_id)
            ->where('status', StatusPendaftaran::Diterima)
            ->latest('id')
            ->first();
    }
}
