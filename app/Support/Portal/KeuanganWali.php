<?php

namespace App\Support\Portal;

use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusTagihan;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Data keuangan yang dilihat wali di portal (alur 6 dan 7, Yang dilihat wali; spec 3.9). Semua pembacaan dimulai dari
 * `Akun::anak()` atau pendaftaran PPDB milik akun (spec 4.6), jadi wali tidak pernah mendapat tagihan, pembayaran, atau
 * tabungan anak lain.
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
            ->with(['murid', 'keringananMurid:id,persen'])
            ->withExists(['pembagian as bukti_menunggu' => fn (Builder $q) => $q->whereHas('pembayaran', fn (Builder $p) => $p->where('status', StatusPembayaran::MenungguVerifikasi))])
            ->orderBy('jatuh_tempo')
            ->orderBy('id')
            ->get();

        [$belum, $lain] = $tagihan->partition(fn (Tagihan $t): bool => in_array($t->status, StatusTagihan::belumLunas(), true));

        return new Collection([...$belum->values()->all(), ...$lain->sortByDesc(fn (Tagihan $t): string => $t->jatuh_tempo->toDateString().sprintf('%010d', $t->id))->values()->all()]);
    }

    /**
     * Tagihan belum lunas semua anak akun ini dan biaya pendaftaran PPDB miliknya yang belum punya murid (spec 4.6),
     * untuk pilihan di formulir unggah bukti (alur 6: satu pembayaran boleh mencakup tagihan beberapa anak dari wali
     * yang sama). `bukti_menunggu` menandai tagihan yang belum dapat dipilih.
     *
     * @return Collection<int, Tagihan>
     */
    public function belumLunasKeluarga(Akun $akun): Collection
    {
        return Tagihan::query()
            ->where(fn (Builder $q) => $q->whereIn('murid_id', $akun->anak()->select('murid.id'))
                ->orWhere(fn (Builder $p) => $p->whereNull('murid_id')->whereIn('pendaftaran_id', self::idPendaftaran($akun))))
            ->belumLunas()
            ->with(['murid', 'pendaftaran', 'jenis'])
            ->withExists(['pembagian as bukti_menunggu' => fn (Builder $q) => $q->whereHas('pembayaran', fn (Builder $p) => $p->where('status', StatusPembayaran::MenungguVerifikasi))])
            ->orderBy('jatuh_tempo')
            ->orderBy('id')
            ->get()
            ->sortBy(fn (Tagihan $t): string => $t->namaAnak().'|'.$t->jatuh_tempo->toDateString().sprintf('%010d', $t->id))
            ->values();
    }

    /**
     * Semua tagihan satu pendaftaran milik akun ini (spec 4.6): biaya pendaftaran, dan setelah diterima keempat
     * biaya penerimaan. Belum lunas lebih dulu, jatuh tempo terlama di atas. Pendaftaran akun lain menghasilkan
     * daftar kosong.
     *
     * @return Collection<int, Tagihan>
     */
    public function tagihanPendaftaran(Akun $akun, int $idPendaftaran): Collection
    {
        $tagihan = Tagihan::query()
            ->whereIn('pendaftaran_id', self::idPendaftaran($akun)->whereKey($idPendaftaran))
            ->with(['murid', 'pendaftaran', 'keringananMurid:id,persen'])
            ->withExists(['pembagian as bukti_menunggu' => fn (Builder $q) => $q->whereHas('pembayaran', fn (Builder $p) => $p->where('status', StatusPembayaran::MenungguVerifikasi))])
            ->orderBy('jatuh_tempo')
            ->orderBy('id')
            ->get();

        [$belum, $lain] = $tagihan->partition(fn (Tagihan $t): bool => in_array($t->status, StatusTagihan::belumLunas(), true));

        return new Collection([...$belum->values()->all(), ...$lain->values()->all()]);
    }

    /**
     * Riwayat pembayaran tagihan satu pendaftaran milik akun ini, sama bentuknya dengan `riwayat()` (spec 4.6).
     *
     * @return list<array{pembayaran: Pembayaran, tagihan: list<string>, kuitansi: ?string, bukti: ?string}>
     */
    public function riwayatPendaftaran(Akun $akun, int $idPendaftaran): array
    {
        return $this->riwayatDari($akun, Tagihan::query()->whereIn('pendaftaran_id', self::idPendaftaran($akun)->whereKey($idPendaftaran))->select('id'));
    }

    /**
     * Subkueri id pendaftaran PPDB yang dibuat untuk akun ini.
     *
     * @return Builder<Pendaftaran>
     */
    private static function idPendaftaran(Akun $akun): Builder
    {
        return Pendaftaran::query()->where('akun_id', $akun->id)->select('id');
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
        return $this->riwayatDari($akun, Tagihan::query()->whereIn('murid_id', $akun->anak()->whereKey($idMurid)->select('murid.id'))->select('id'));
    }

    /**
     * Riwayat pembayaran yang menyentuh tagihan dari subkueri id tagihan, terbaru di atas.
     *
     * @param  Builder<Tagihan>  $idTagihan
     * @return list<array{pembayaran: Pembayaran, tagihan: list<string>, kuitansi: ?string, bukti: ?string}>
     */
    private function riwayatDari(Akun $akun, Builder $idTagihan): array
    {
        return Pembayaran::query()
            ->whereHas('pembagian', fn (Builder $q) => $q->whereIn('tagihan_id', $idTagihan))
            ->with(['pembagian.tagihan.murid', 'pembagian.tagihan.pendaftaran'])
            ->orderByDesc('tanggal_bayar')
            ->orderByDesc('id')
            ->get()
            ->map(function (Pembayaran $p) use ($akun): array {
                $banyakAnak = $p->pembagian->pluck('tagihan.murid_id')->unique()->count() > 1;

                return [
                    'pembayaran' => $p,
                    'tagihan' => $p->pembagian->map(fn ($bagian): string => $banyakAnak ? $bagian->tagihan->label() : $bagian->tagihan->nama)->values()->all(),
                    'kuitansi' => Gate::forUser($akun)->allows('kuitansi', $p) ? route('kuitansi', $p) : null,
                    'bukti' => filled($p->bukti) ? route('berkas', ['jenis' => 'bukti-transfer', 'id' => $p->slug]) : null,
                ];
            })
            ->values()
            ->all();
    }
}
