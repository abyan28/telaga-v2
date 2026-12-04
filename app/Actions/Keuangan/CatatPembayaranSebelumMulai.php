<?php

namespace App\Actions\Keuangan;

use App\Enums\Keuangan\CaraPembayaran;
use App\Enums\Keuangan\MetodePembayaran;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\AturanPembayaran;
use App\Support\Keuangan\BukuKas;
use App\Support\Keuangan\PembagianPembayaran;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Bendahara mencatat pembayaran sebelum tanggal mulai (alur 6, cara 4; spec 4.4): biaya pendaftaran dan cicilan biaya
 * penerimaan anak peralihan yang sudah dibayar di luar sistem, dengan jumlah dan tanggal dari buku lama. Langsung Sah,
 * tanpa nomor kuitansi, tanpa baris kas (uangnya sudah termasuk saldo awal akun kas), dan tanpa email atau notifikasi.
 */
class CatatPembayaranSebelumMulai
{
    public function __construct(
        private AturanPembayaran $aturan,
        private CatatPembayaran $catat,
        private BukuKas $buku,
    ) {}

    /**
     * Mencatat dari isian: `tagihan` (id), `jumlah`, `metode` (tunai atau transfer), `tanggal_bayar`, `bank_asal`,
     * `keterangan`, dan `pembagian` (id tagihan ke jumlah; kosong = usulan). Semua tagihan milik satu pendaftaran
     * peralihan, dan tanggal bayar sebelum tanggal mulai.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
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
            'bank_asal' => ['nullable', 'string', 'max:50'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'pembagian' => ['nullable', 'array'],
        ], [
            'tagihan.required' => 'Pilih minimal satu tagihan.',
            'jumlah.min' => 'Jumlah bayar minimal Rp1.',
        ], [
            'tagihan' => 'Tagihan', 'jumlah' => 'Jumlah', 'metode' => 'Metode', 'tanggal_bayar' => 'Tanggal Bayar',
            'bank_asal' => 'Bank Asal', 'keterangan' => 'Keterangan',
        ])->validate();

        $metode = MetodePembayaran::from($isian['metode']);
        $jumlah = (int) $isian['jumlah'];
        $tanggal = Carbon::parse($isian['tanggal_bayar'])->startOfDay();
        $this->periksaTanggal($tanggal);

        return DB::transaction(function () use ($pelaku, $isian, $metode, $jumlah, $tanggal): Pembayaran {
            $tagihan = $this->aturan->kunciTagihan($isian['tagihan']);
            self::periksaPeralihan($tagihan);
            PembagianPembayaran::periksaTagihan($tagihan);
            $this->aturan->periksaTanpaBuktiMenunggu($tagihan);

            $usulan = blank($isian['pembagian'] ?? null) ? PembagianPembayaran::usulan($tagihan, $jumlah) : $isian['pembagian'];
            $pembagian = PembagianPembayaran::periksa($tagihan, $usulan, $jumlah);

            return $this->catat->simpanSah($pelaku, $tagihan, $pembagian, [
                'cara' => CaraPembayaran::SaldoAwal,
                'metode' => $metode,
                'jumlah' => $jumlah,
                'tanggal_bayar' => $tanggal->toDateString(),
                'akun_kas_id' => null,
                'bank_asal' => $metode === MetodePembayaran::Transfer ? (filled($isian['bank_asal'] ?? null) ? trim($isian['bank_asal']) : null) : null,
                'keterangan' => filled($isian['keterangan'] ?? null) ? trim($isian['keterangan']) : null,
            ], AksiLog::PembayaranSebelumMulai);
        });
    }

    /**
     * Semua tagihan harus milik satu pendaftaran peralihan (db pembayaran: `saldo_awal` hanya untuk tagihan pendaftaran
     * jenis peralihan).
     *
     * @param  Collection<int, Tagihan>  $tagihan
     *
     * @throws ValidationException
     */
    public static function periksaPeralihan(Collection $tagihan): void
    {
        $bukanPeralihan = $tagihan->first(fn (Tagihan $t): bool => $t->pendaftaran?->jenis !== JenisPendaftaran::Peralihan);

        if ($bukanPeralihan !== null) {
            throw ValidationException::withMessages(['tagihan' => "Tagihan {$bukanPeralihan->label()} bukan tagihan pendaftaran peralihan. Pembayaran sebelum tanggal mulai hanya untuk anak yang mendaftar di luar sistem."]);
        }

        if ($tagihan->pluck('pendaftaran_id')->unique()->count() > 1) {
            throw ValidationException::withMessages(['tagihan' => 'Satu pembayaran sebelum tanggal mulai hanya untuk tagihan satu pendaftaran.']);
        }
    }

    /**
     * Tanggal bayar tidak setelah hari ini dan harus sebelum tanggal mulai, yaitu tanggal saldo awal akun kas yang paling
     * awal (alur 7).
     *
     * @throws ValidationException
     */
    private function periksaTanggal(Carbon $tanggal): void
    {
        $mulai = $this->buku->tanggalMulai();

        if ($mulai === null) {
            throw ValidationException::withMessages(['tanggal_bayar' => 'Tanggal mulai belum ada. Buat akun kas beserta saldo awalnya lebih dulu.']);
        }

        if ($tanggal->toDateString() > today()->toDateString()) {
            throw ValidationException::withMessages(['tanggal_bayar' => 'Tanggal bayar tidak boleh setelah hari ini.']);
        }

        if ($tanggal->toDateString() >= $mulai->toDateString()) {
            throw ValidationException::withMessages(['tanggal_bayar' => 'Tanggal bayar harus sebelum tanggal mulai, '.$mulai->format('d/m/Y').'. Pembayaran sejak tanggal itu dicatat lewat Catat Pembayaran.']);
        }
    }
}
