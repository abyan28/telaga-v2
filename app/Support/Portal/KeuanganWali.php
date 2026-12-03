<?php

namespace App\Support\Portal;

use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusTagihan;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Data keuangan yang dilihat wali di portal (alur 6 dan 7, Yang dilihat wali; spec 3.9). Semua pembacaan dimulai dari
 * `Akun::anak()`, jadi wali tidak pernah mendapat tagihan, pembayaran, atau tabungan anak lain.
 */
class KeuanganWali
{
    /**
     * Semua tagihan satu anak milik akun ini: belum lunas lebih dulu (jatuh tempo terlama di atas), lalu yang lain
     * terbaru di atas. Murid yang bukan anak akun ini menghasilkan daftar kosong.
     *
     * @return Collection<int, Tagihan>
     */
    public function tagihan(Akun $akun, int $idMurid): Collection
    {
        $tagihan = Tagihan::query()
            ->whereIn('murid_id', $akun->anak()->whereKey($idMurid)->select('murid.id'))
            ->with('murid')
            ->withExists(['pembagian as bukti_menunggu' => fn (Builder $q) => $q->whereHas('pembayaran', fn (Builder $p) => $p->where('status', StatusPembayaran::MenungguVerifikasi))])
            ->orderBy('jatuh_tempo')
            ->orderBy('id')
            ->get();

        [$belum, $lain] = $tagihan->partition(fn (Tagihan $t): bool => in_array($t->status, StatusTagihan::belumLunas(), true));

        return new Collection([...$belum->values()->all(), ...$lain->sortByDesc(fn (Tagihan $t): string => $t->jatuh_tempo->toDateString().sprintf('%010d', $t->id))->values()->all()]);
    }

    /**
     * Tagihan belum lunas semua anak akun ini, untuk pilihan di formulir unggah bukti (alur 6: satu pembayaran boleh
     * mencakup tagihan beberapa anak dari wali yang sama). `bukti_menunggu` menandai tagihan yang belum dapat dipilih.
     *
     * @return Collection<int, Tagihan>
     */
    public function belumLunasKeluarga(Akun $akun): Collection
    {
        return Tagihan::query()
            ->whereIn('murid_id', $akun->anak()->select('murid.id'))
            ->belumLunas()
            ->with(['murid', 'jenis'])
            ->withExists(['pembagian as bukti_menunggu' => fn (Builder $q) => $q->whereHas('pembayaran', fn (Builder $p) => $p->where('status', StatusPembayaran::MenungguVerifikasi))])
            ->orderBy('jatuh_tempo')
            ->orderBy('id')
            ->get()
            ->sortBy(fn (Tagihan $t): string => $t->murid->nama_lengkap.'|'.$t->jatuh_tempo->toDateString().sprintf('%010d', $t->id))
            ->values();
    }

    /**
     * Ringkasan satu anak: sisa semua tagihan belum lunas dan sisa yang sudah lewat jatuh tempo (tunggakan).
     *
     * @return array{sisa: int, tunggakan: int, jumlah: int}
     */
    public function ringkasan(Akun $akun, int $idMurid): array
    {
        $belum = Tagihan::query()
            ->whereIn('murid_id', $akun->anak()->whereKey($idMurid)->select('murid.id'))
            ->belumLunas()
            ->get(['id', 'nominal', 'terbayar', 'status', 'jatuh_tempo']);
        $hariIni = today()->toDateString();

        return [
            'sisa' => (int) $belum->sum(fn (Tagihan $t): int => $t->sisa()),
            'tunggakan' => (int) $belum->filter(fn (Tagihan $t): bool => $t->jatuh_tempo->toDateString() < $hariIni)->sum(fn (Tagihan $t): int => $t->sisa()),
            'jumlah' => $belum->count(),
        ];
    }

    /**
     * Riwayat pembayaran yang menyentuh tagihan satu anak, semua status, terbaru di atas. Setiap baris membawa tautan
     * kuitansi (hanya pembayaran yang lolos `Gate::allows('kuitansi')`) dan tautan bukti transfer bila ada.
     *
     * @return list<array{pembayaran: Pembayaran, tagihan: list<string>, kuitansi: ?string, bukti: ?string}>
     */
    public function riwayat(Akun $akun, int $idMurid): array
    {
        $idTagihan = Tagihan::query()->whereIn('murid_id', $akun->anak()->whereKey($idMurid)->select('murid.id'))->select('id');

        return Pembayaran::query()
            ->whereHas('pembagian', fn (Builder $q) => $q->whereIn('tagihan_id', $idTagihan))
            ->with('pembagian.tagihan.murid')
            ->orderByDesc('tanggal_bayar')
            ->orderByDesc('id')
            ->get()
            ->map(function (Pembayaran $p) use ($akun): array {
                $banyakAnak = $p->pembagian->pluck('tagihan.murid_id')->unique()->count() > 1;

                return [
                    'pembayaran' => $p,
                    'tagihan' => $p->pembagian->map(fn ($bagian): string => $banyakAnak ? $bagian->tagihan->label() : $bagian->tagihan->nama)->values()->all(),
                    'kuitansi' => Gate::forUser($akun)->allows('kuitansi', $p) ? route('kuitansi', $p) : null,
                    'bukti' => filled($p->bukti) ? route('berkas', ['jenis' => 'bukti-transfer', 'id' => $p->id]) : null,
                ];
            })
            ->values()
            ->all();
    }
}
