<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\JenisMutasiTabungan;
use App\Enums\Keuangan\JenisTransaksiKas;
use App\Enums\Keuangan\StatusSetoran;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\SetoranTabungan;
use App\Models\Keuangan\SetoranTabunganRincian;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\AturanPembayaran;
use App\Support\Keuangan\BukuKas;
use App\Support\Keuangan\BukuTabungan;
use App\Support\Rupiah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Bendahara memposting setoran kelas setelah menghitung uangnya (alur 7, Setoran tabungan langkah 3 dan 4). Saldo setiap
 * anak bertambah sebesar nominal diterima, dan akun kas mendapat satu titipan masuk sebesar totalnya.
 */
class PostingSetoran
{
    public function __construct(
        private CatatLog $catat,
        private AturanPembayaran $aturan,
        private BukuTabungan $tabungan,
        private BukuKas $kas,
    ) {}

    /**
     * Memposting dari isian: `tanggal_diposting`, `akun_kas_id` (kosong = akun tabungan bawaan), dan `rincian` (daftar
     * `id` rincian, `nominal_diterima`, `keterangan`; rincian yang tidak diisi diterima sama dengan yang dicatat).
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, SetoranTabungan $setoran, array $data): SetoranTabungan
    {
        Gate::forUser($pelaku)->authorize('tabungan.posting');

        $isian = Validator::make($data, [
            'tanggal_diposting' => ['required', 'date', 'before_or_equal:today'],
            'akun_kas_id' => ['nullable', 'integer'],
            'rincian' => ['nullable', 'array'],
            'rincian.*.id' => ['required', 'integer'],
            'rincian.*.nominal_diterima' => ['nullable', 'integer', 'min:0', 'max:999999999'],
            'rincian.*.keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal_diposting.before_or_equal' => 'Tanggal diposting tidak boleh setelah hari ini.',
            'rincian.*.nominal_diterima.min' => 'Nominal diterima paling kecil 0.',
        ], ['tanggal_diposting' => 'Tanggal Diposting', 'akun_kas_id' => 'Akun Kas'])->validate();

        $tanggal = Carbon::parse($isian['tanggal_diposting'])->startOfDay();
        $ubahan = [];

        foreach ((array) ($isian['rincian'] ?? []) as $baris) {
            $ubahan[(int) $baris['id']] = (array) $baris;
        }

        return DB::transaction(function () use ($pelaku, $setoran, $tanggal, $isian, $ubahan) {
            $setoran = SetoranTabungan::query()->with(['rincian.murid', 'kelas'])->lockForUpdate()->findOrFail($setoran->id);

            if ($setoran->status !== StatusSetoran::Dicatat) {
                throw ValidationException::withMessages(['tanggal_diposting' => "Hanya setoran berstatus Dicatat yang dapat diposting. Setoran ini {$setoran->status->label()}."]);
            }

            if ($tanggal->lt($setoran->tanggal)) {
                throw ValidationException::withMessages(['tanggal_diposting' => "Tanggal diposting tidak boleh sebelum tanggal setoran ({$setoran->tanggal->format('d/m/Y')})."]);
            }

            $akun = $this->aturan->akunTabungan($isian['akun_kas_id'] ?? null);
            $this->aturan->periksaTanggal($tanggal, $akun, 'tanggal_diposting');
            $this->periksaBulan($tanggal, 'tanggal_diposting');

            foreach ($setoran->rincian as $rincian) {
                $baris = $ubahan[$rincian->id] ?? [];
                $diterima = filled($baris['nominal_diterima'] ?? null) ? (int) $baris['nominal_diterima'] : $rincian->nominal_dicatat;
                $keterangan = filled($baris['keterangan'] ?? null) ? trim((string) $baris['keterangan']) : null;

                if ($diterima !== $rincian->nominal_dicatat && $keterangan === null) {
                    throw ValidationException::withMessages(['rincian' => "Keterangan wajib diisi untuk {$rincian->murid->nama_lengkap}, karena nominal diterima berbeda dari yang dicatat."]);
                }

                $rincian->update(['nominal_diterima' => $diterima, 'keterangan' => $keterangan]);
            }

            $setoran->update([
                'status' => StatusSetoran::Diposting,
                'akun_kas_id' => $akun->id,
                'tanggal_diposting' => $tanggal->toDateString(),
                'diposting_oleh_id' => $pelaku->id,
            ]);
            $total = $this->bukukan($setoran, $pelaku);

            $this->catat->handle(
                AksiLog::TabunganPosting,
                "memposting {$setoran->label()} ke {$akun->nama}: diterima ".Rupiah::format($total),
                $setoran,
                nilaiLama: ['status' => StatusSetoran::Dicatat->value],
                nilaiBaru: [
                    'status' => StatusSetoran::Diposting->value,
                    'akun_kas' => $akun->nama,
                    'tanggal_diposting' => $tanggal->toDateString(),
                    'diterima' => $setoran->rincian->pluck('nominal_diterima', 'murid_id')->all(),
                ],
                pelaku: $pelaku,
            );

            return $setoran;
        });
    }

    /**
     * Mencatat setoran yang sudah berstatus Diposting ke kedua buku besar: satu mutasi `setoran` per anak bernominal
     * diterima lebih dari 0, dan satu titipan masuk sebesar totalnya (tanpa baris jika total 0). Mengembalikan total.
     * Dipakai juga setoran langsung.
     */
    public function bukukan(SetoranTabungan $setoran, Akun $pelaku): int
    {
        $rincian = $setoran->rincian()->with('murid')->where('nominal_diterima', '>', 0)->orderBy('murid_id')->get();

        foreach ($rincian as $satu) {
            /** @var SetoranTabunganRincian $satu */
            $this->tabungan->catat($this->tabungan->rekening($satu->murid_id), [
                'tanggal' => $setoran->tanggal_diposting,
                'jenis' => JenisMutasiTabungan::Setoran,
                'nominal' => (int) $satu->nominal_diterima,
                'setoran_tabungan_rincian_id' => $satu->id,
                'keterangan' => $satu->keterangan,
            ], $pelaku, 'rincian');
        }

        $total = (int) $rincian->sum('nominal_diterima');

        if ($total > 0) {
            $this->kas->catat([
                'tanggal' => $setoran->tanggal_diposting,
                'akun_kas_id' => $setoran->akun_kas_id,
                'jenis' => JenisTransaksiKas::TitipanMasuk,
                'nominal' => $total,
                'keterangan' => mb_substr('Titipan '.$setoran->label().($rincian->count() === 1 ? ' '.$rincian->first()?->murid?->nama_lengkap : " ({$rincian->count()} anak)"), 0, 255),
                'setoran_tabungan_id' => $setoran->id,
            ], $pelaku, 'akun_kas_id');
        }

        return $total;
    }

    /**
     * Menolak tanggal di bulan yang sudah ditutup, juga saat total diterima 0 dan tidak ada baris buku besar.
     */
    private function periksaBulan(Carbon $tanggal, string $kunci): void
    {
        if ($this->kas->bulanDitutup($tanggal)) {
            throw ValidationException::withMessages([$kunci => 'Buku bulan '.$tanggal->translatedFormat('F Y').' sudah ditutup. Pakai tanggal di bulan yang belum ditutup.']);
        }
    }
}
