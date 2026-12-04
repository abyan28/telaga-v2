<?php

namespace App\Actions\Ppdb;

use App\Actions\Keuangan\CatatPengembalian;
use App\Actions\Sistem\CatatLog;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\Pengembalian;
use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use App\Support\Ppdb\BiayaPenerimaan;
use App\Support\Rupiah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Mengembalikan kelebihan bayar anak yang mengundurkan diri setelah diterima, sekaligus (alur 5 dan 6; spec 4.5).
 * Uangnya diambil dari SPP, mutu pendidikan, baju seragam, lalu uang pangkal. Setiap tagihan mendapat baris pengembalian
 * dan uang keluar kas, nominalnya turun sebesar pengembalian, dan tagihan yang seluruh uangnya kembali Dibatalkan.
 */
class KembalikanKelebihanPengunduran
{
    public const ALASAN = 'dikembalikan karena pengunduran diri';

    public function __construct(
        private CatatLog $catat,
        private CatatPengembalian $pengembalian,
        private SesuaikanTagihanPenerimaan $sesuaikan,
    ) {}

    /**
     * Isian: `tanggal`, `akun_kas_id`, dan `penerima`. Mengembalikan baris pengembalian yang dibuat.
     *
     * @param  array<string, mixed>  $data
     * @return Collection<int, Pengembalian>
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Pendaftaran $pendaftaran, array $data): Collection
    {
        Gate::forUser($pelaku)->authorize('pembayaran.pengembalian');

        $isian = Validator::make($data, [
            'tanggal' => ['required', 'date'],
            'akun_kas_id' => ['required', 'integer'],
            'penerima' => ['required', 'string', 'max:100'],
        ], [], ['tanggal' => 'Tanggal', 'akun_kas_id' => 'Akun Kas', 'penerima' => 'Penerima'])->validate();

        return DB::transaction(function () use ($pelaku, $pendaftaran, $isian): Collection {
            $pendaftaran = Pendaftaran::query()->lockForUpdate()->findOrFail($pendaftaran->id);
            Tagihan::query()->where('pendaftaran_id', $pendaftaran->id)->lockForUpdate()->get();
            $biaya = BiayaPenerimaan::untuk($pendaftaran);
            $sisa = $biaya->kelebihan();

            if ($pendaftaran->status !== StatusPendaftaran::Dibatalkan || $sisa <= 0) {
                throw ValidationException::withMessages(['pendaftaran' => "Pendaftaran {$pendaftaran->label()} tidak punya kelebihan bayar pengunduran diri."]);
            }

            $kelebihan = $sisa;
            $dibuat = collect();

            foreach ($biaya->tagihanPenerimaan()->reverse() as $tagihan) {
                $jumlah = min($sisa, $tagihan->terbayar);

                if ($jumlah <= 0) {
                    continue;
                }

                $dibuat->push($this->pengembalian->simpan(
                    $pelaku,
                    $tagihan->id,
                    $jumlah,
                    Carbon::parse($isian['tanggal'])->startOfDay(),
                    $isian['akun_kas_id'],
                    trim((string) $isian['penerima']),
                    'Kelebihan bayar pengunduran diri '.$pendaftaran->label(),
                    kelebihanPengunduran: true,
                ));

                $tagihan->refresh();
                $tagihan->terbayar === 0
                    ? $this->sesuaikan->batalkan($pelaku, $tagihan, self::ALASAN)
                    : $this->sesuaikan->ubahNominal($pelaku, $tagihan, $tagihan->nominal - $jumlah, (string) $tagihan->keterangan);
                $sisa -= $jumlah;

                if ($sisa === 0) {
                    break;
                }
            }

            $this->catat->handle(
                AksiLog::PengembalianKelebihanPengunduran,
                'mengembalikan kelebihan bayar '.Rupiah::format($kelebihan)." pengunduran diri {$pendaftaran->label()}",
                $pendaftaran,
                nilaiBaru: [
                    'jumlah' => $kelebihan,
                    'tagihan' => $dibuat->mapWithKeys(fn ($p): array => [$p->tagihan_id => $p->jumlah])->all(),
                    'penerima' => trim((string) $isian['penerima']),
                ],
                pelaku: $pelaku,
            );

            return $dibuat;
        });
    }

    /**
     * Pendaftaran Dibatalkan karena pengunduran diri yang masih punya kelebihan bayar, untuk pilihan di halaman
     * Pengembalian (label berisi nama dan jumlah kelebihannya).
     *
     * @return array<int, string>
     */
    public static function pilihan(): array
    {
        return Pendaftaran::query()
            ->where('status', StatusPendaftaran::Dibatalkan)
            ->whereNotNull('nominal_potongan')
            ->whereRaw(BiayaPenerimaan::sqlTerbayar().' > nominal_potongan')
            ->orderBy('nama_lengkap')
            ->get()
            ->mapWithKeys(fn (Pendaftaran $p): array => [$p->id => $p->label().' · kelebihan '.Rupiah::format(BiayaPenerimaan::untuk($p)->kelebihan())])
            ->all();
    }
}
