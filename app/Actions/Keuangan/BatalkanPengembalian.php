<?php

namespace App\Actions\Keuangan;

use App\Actions\Ppdb\SesuaikanTagihanPenerimaan;
use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\StatusPengembalian;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\Pengembalian;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Membatalkan pengembalian uang yang salah catat (alur 6, Koreksi dan pengembalian). `terbayar` tagihan asalnya
 * bertambah lagi, sehingga ditolak jika hasilnya melebihi nominal tagihan.
 */
class BatalkanPengembalian
{
    public function __construct(private CatatLog $catat, private HitungUlangTagihan $hitungUlang, private CatatKasPembayaran $kas, private SesuaikanTagihanPenerimaan $sesuaikan) {}

    /**
     * Membatalkan pengembalian Sah dengan alasan.
     */
    public function handle(Akun $pelaku, Pengembalian $pengembalian, ?string $alasan): Pengembalian
    {
        Gate::forUser($pelaku)->authorize('pembayaran.batal');

        $isian = Validator::make(['alasan' => $alasan], [
            'alasan' => ['required', 'string', 'max:255'],
        ], ['alasan.required' => 'Alasan pembatalan wajib diisi.'], ['alasan' => 'Alasan'])->validate();

        return DB::transaction(function () use ($pelaku, $pengembalian, $isian) {
            $pengembalian = Pengembalian::query()->lockForUpdate()->findOrFail($pengembalian->id);
            $tagihan = Tagihan::query()->with(['murid', 'pendaftaran'])->lockForUpdate()->findOrFail($pengembalian->tagihan_id);

            if ($pengembalian->status !== StatusPengembalian::Sah) {
                throw ValidationException::withMessages(['alasan' => 'Pengembalian ini sudah dibatalkan.']);
            }

            // Pengembalian kelebihan pengunduran diri ikut menurunkan nominal atau membatalkan tagihannya (spec 4.5),
            // sehingga keduanya dipulihkan lebih dulu.
            if ($pengembalian->kelebihan_pengunduran) {
                $tagihan->status === StatusTagihan::Dibatalkan
                    ? $this->sesuaikan->bukaLagi($pelaku, $tagihan)
                    : $this->sesuaikan->ubahNominal($pelaku, $tagihan, $tagihan->nominal + $pengembalian->jumlah, (string) $tagihan->keterangan);
            }

            if ($tagihan->terbayar + $pengembalian->jumlah > $tagihan->nominal) {
                throw ValidationException::withMessages(['alasan' => "Jika pengembalian ini dibatalkan, terbayar tagihan {$tagihan->label()} melebihi nominalnya. Periksa pembayaran tagihan itu lebih dulu."]);
            }

            $pengembalian->update([
                'status' => StatusPengembalian::Dibatalkan,
                'alasan_batal' => trim((string) $isian['alasan']),
                'dibatalkan_oleh_id' => $pelaku->id,
                'dibatalkan_pada' => now(),
            ]);

            $this->hitungUlang->handle([$tagihan->id]);
            $this->kas->balikPengembalian($pengembalian, (string) $pengembalian->alasan_batal, $pelaku);

            $this->catat->handle(
                AksiLog::PengembalianBatal,
                'membatalkan pengembalian '.Rupiah::format($pengembalian->jumlah)." dari tagihan {$tagihan->label()}",
                $pengembalian,
                nilaiLama: ['status' => StatusPengembalian::Sah->value],
                nilaiBaru: ['status' => StatusPengembalian::Dibatalkan->value, 'alasan_batal' => $pengembalian->alasan_batal],
                pelaku: $pelaku,
            );

            return $pengembalian;
        });
    }
}
