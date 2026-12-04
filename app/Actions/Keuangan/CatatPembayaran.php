<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\CaraPembayaran;
use App\Enums\Keuangan\MetodePembayaran;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\AturanPembayaran;
use App\Support\Keuangan\PembagianPembayaran;
use App\Support\Rupiah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Bendahara mencatat pembayaran langsung (alur 6, cara 2): tunai di sekolah, atau transfer yang sudah terlihat di
 * mutasi rekening. Pembayaran ini langsung Sah dan mendapat nomor kuitansi. `simpanSah()` juga dipakai bayar dari
 * tabungan (Task 3.7), sehingga semua pembayaran yang Sah sejak dicatat melewati satu jalan.
 */
class CatatPembayaran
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
     * Mencatat pembayaran dari isian: `tagihan` (id), `jumlah`, `metode` (tunai atau transfer), `tanggal_bayar`,
     * `akun_kas_id` (transfer), `bank_asal`, `keterangan`, dan `pembagian` (id tagihan ke jumlah; kosong = usulan).
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data): Pembayaran
    {
        Gate::forUser($pelaku)->authorize('pembayaran.catat');

        $isian = Validator::make($data, [
            'tagihan' => ['required', 'array', 'min:1'],
            'tagihan.*' => ['integer'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'metode' => ['required', Rule::in([MetodePembayaran::Tunai->value, MetodePembayaran::Transfer->value])],
            'tanggal_bayar' => ['required', 'date'],
            'akun_kas_id' => ['nullable', 'integer'],
            'bank_asal' => ['nullable', 'string', 'max:50'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'pembagian' => ['nullable', 'array'],
        ], [
            'tagihan.required' => 'Pilih minimal satu tagihan.',
            'jumlah.min' => 'Jumlah bayar minimal Rp1.',
        ], [
            'tagihan' => 'Tagihan', 'jumlah' => 'Jumlah', 'metode' => 'Metode', 'tanggal_bayar' => 'Tanggal Bayar',
            'akun_kas_id' => 'Akun Kas', 'bank_asal' => 'Bank Asal', 'keterangan' => 'Keterangan',
        ])->validate();

        $metode = MetodePembayaran::from($isian['metode']);
        $jumlah = (int) $isian['jumlah'];
        $tanggal = Carbon::parse($isian['tanggal_bayar'])->startOfDay();

        return DB::transaction(function () use ($pelaku, $isian, $metode, $jumlah, $tanggal) {
            $akun = $this->aturan->akunTujuan($metode, $isian['akun_kas_id'] ?? null);
            $this->aturan->periksaTanggal($tanggal, $akun);

            $tagihan = $this->aturan->kunciTagihan($isian['tagihan']);
            PembagianPembayaran::periksaTagihan($tagihan);
            PembagianPembayaran::periksaSatuKeluarga($tagihan);
            $this->aturan->periksaTanpaBuktiMenunggu($tagihan);

            $usulan = blank($isian['pembagian'] ?? null) ? PembagianPembayaran::usulan($tagihan, $jumlah) : $isian['pembagian'];
            $pembagian = PembagianPembayaran::periksa($tagihan, $usulan, $jumlah);

            return $this->simpanSah($pelaku, $tagihan, $pembagian, [
                'cara' => CaraPembayaran::DicatatBendahara,
                'metode' => $metode,
                'jumlah' => $jumlah,
                'tanggal_bayar' => $tanggal->toDateString(),
                'akun_kas_id' => $akun->id,
                'bank_asal' => $metode === MetodePembayaran::Transfer ? (filled($isian['bank_asal'] ?? null) ? trim($isian['bank_asal']) : null) : null,
                'keterangan' => filled($isian['keterangan'] ?? null) ? trim($isian['keterangan']) : null,
            ], AksiLog::PembayaranCatat);
        });
    }

    /**
     * Menyimpan pembayaran yang langsung Sah beserta pembagiannya, memberi nomor kuitansi, menghitung ulang tagihan,
     * mencatat log, dan mengabari wali. Pembayaran sebelum tanggal mulai (`saldo_awal`) tanpa kuitansi, kas, dan kabar. Dipanggil di dalam transaksi setelah tagihan dikunci dan pembagian diperiksa.
     *
     * @param  Collection<int, Tagihan>  $tagihan
     * @param  array<int, int>  $pembagian
     * @param  array<string, mixed>  $kolom  kolom pembayaran selain status, pencatat, dan verifikator
     */
    public function simpanSah(Akun $pelaku, Collection $tagihan, array $pembagian, array $kolom, AksiLog $aksi, ?string $kodeKelompok = null): Pembayaran
    {
        $pembayaran = new Pembayaran(array_merge($kolom, [
            'status' => StatusPembayaran::Sah,
            'dicatat_oleh_id' => $pelaku->id,
            'diverifikasi_oleh_id' => $pelaku->id,
            'sah_pada' => now(),
        ]));

        // Pembayaran sebelum tanggal mulai tidak diberi nomor kuitansi, karena wali sudah menerima kuitansi kertas (alur 6).
        if ($pembayaran->cara !== CaraPembayaran::SaldoAwal) {
            $this->nomorKuitansi->handle($pembayaran);
        }

        $pembayaran->save();

        foreach ($pembagian as $idTagihan => $bagian) {
            $pembayaran->pembagian()->create(['tagihan_id' => $idTagihan, 'jumlah' => $bagian]);
        }

        $this->hitungUlang->handle(array_keys($pembagian));
        $this->kas->masuk($pembayaran, $pelaku);

        $akun = $pembayaran->akun_kas_id === null ? null : AkunKas::query()->find($pembayaran->akun_kas_id);
        $this->catat->handle(
            $aksi,
            'mencatat pembayaran '.($pembayaran->cara === CaraPembayaran::SaldoAwal ? 'sebelum tanggal mulai ' : '').Rupiah::format($pembayaran->jumlah)." ({$pembayaran->metode->label()}) untuk ".$this->ringkas($tagihan, $pembagian),
            $pembayaran,
            nilaiBaru: [
                'nomor_kuitansi' => $pembayaran->nomor_kuitansi,
                'cara' => $pembayaran->cara->value,
                'jumlah' => $pembayaran->jumlah,
                'tanggal_bayar' => $pembayaran->tanggal_bayar->toDateString(),
                'akun_kas' => $akun?->nama,
                'pembagian' => $pembagian,
            ],
            pelaku: $pelaku,
            kodeKelompok: $kodeKelompok,
        );

        $this->kabari->sah($pembayaran);

        return $pembayaran;
    }

    /**
     * Ringkasan tagihan yang dibayar untuk keterangan log, misalnya "SPP Januari 2027 Aisyah (Rp160.000)".
     *
     * @param  Collection<int, Tagihan>  $tagihan
     * @param  array<int, int>  $pembagian
     */
    public static function ringkas(Collection $tagihan, array $pembagian): string
    {
        $perId = $tagihan->keyBy('id');

        return collect($pembagian)
            ->map(fn (int $bagian, int $id): string => $perId[$id]->label().' ('.Rupiah::format($bagian).')')
            ->implode(', ');
    }
}
