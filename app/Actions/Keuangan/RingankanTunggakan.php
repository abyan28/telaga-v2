<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\KeringananTagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Ringankan Tunggakan (spec 11.14 bagian B): mengurangi total sisa tagihan satu murid sekaligus menjadi "sisa yang harus
 * dibayar". Pengurangan dibagi dari tagihan terbaru dan boleh diubah per baris. Tagihan yang habis dan belum dibayar
 * dibatalkan, tagihan Sebagian yang berkurang sampai sebesar yang sudah dibayar menjadi Lunas. Pembayaran dan kas tidak
 * berubah, dan dasar hitung PPDB tidak berubah.
 */
class RingankanTunggakan
{
    public function __construct(private CatatLog $catat, private BeriKeringanan $beri) {}

    /**
     * Tagihan murid yang belum lunas: yang diikutkan (urut terbaru lebih dulu) dan yang tertahan bukti transfer yang
     * menunggu verifikasi.
     *
     * @return array{ikut: Collection<int, Tagihan>, tertahan: Collection<int, Tagihan>}
     */
    public function tagihan(Murid $murid, bool $kunci = false): array
    {
        $semua = Tagihan::query()
            ->with('murid')
            ->where('murid_id', $murid->id)
            ->belumLunas()
            ->withExists(['pembagian as tertahan_bukti' => fn (Builder $p) => $p
                ->whereHas('pembayaran', fn (Builder $q) => $q->where('status', StatusPembayaran::MenungguVerifikasi))])
            ->orderByDesc('jatuh_tempo')
            ->orderByDesc('id')
            ->when($kunci, fn (Builder $q) => $q->lockForUpdate())
            ->get();

        [$tertahan, $ikut] = $semua->partition(fn (Tagihan $t): bool => (bool) $t->getAttribute('tertahan_bukti'));

        return ['ikut' => $ikut->values(), 'tertahan' => $tertahan->values()];
    }

    /**
     * Pembagian otomatis: pengurangan dibagi dari tagihan pertama (terbaru), masing-masing paling banyak sebesar sisanya.
     * Kuncinya id tagihan.
     *
     * @param  Collection<int, Tagihan>  $tagihan
     * @return array<int, int>
     */
    public static function bagi(Collection $tagihan, int $pengurangan): array
    {
        $hasil = [];

        foreach ($tagihan as $satu) {
            $bagian = max(0, min($satu->sisa(), $pengurangan));
            $hasil[$satu->id] = $bagian;
            $pengurangan -= $bagian;
        }

        return $hasil;
    }

    /**
     * Meringankan tunggakan murid menjadi `$sisaBaru`. `$pembagian` (id tagihan => pengurangan) kosong berarti pembagian
     * otomatis. Hasilnya catatan keringanan tagihan.
     *
     * @param  array<int|string, mixed>|null  $pembagian
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Murid $murid, mixed $sisaBaru, ?string $alasan, ?array $pembagian = null): KeringananTagihan
    {
        Gate::forUser($pelaku)->authorize('tagihan.keringanan');

        $isian = Validator::make(['sisa' => $sisaBaru, 'alasan' => $alasan], [
            'sisa' => ['required', 'integer', 'min:1'],
            'alasan' => ['required', 'string', 'max:255'],
        ], [
            'sisa.min' => 'Sisa yang harus dibayar minimal Rp1. Untuk membebaskan tagihan sepenuhnya, batalkan tagihannya.',
            'alasan.required' => 'Alasan keringanan wajib diisi.',
        ], ['sisa' => 'Sisa yang harus dibayar', 'alasan' => 'Alasan'])->validate();

        $sisaBaru = (int) $isian['sisa'];
        $alasan = trim((string) $isian['alasan']);

        return DB::transaction(function () use ($pelaku, $murid, $sisaBaru, $alasan, $pembagian): KeringananTagihan {
            $murid = Murid::query()->lockForUpdate()->findOrFail($murid->id);
            $tagihan = $this->tagihan($murid, kunci: true)['ikut'];
            $total = (int) $tagihan->sum(fn (Tagihan $t): int => $t->sisa());

            if ($tagihan->isEmpty()) {
                throw ValidationException::withMessages(['sisa' => "{$murid->nama_lengkap} tidak punya tagihan yang dapat diringankan."]);
            }

            if ($sisaBaru >= $total) {
                throw ValidationException::withMessages(['sisa' => 'Sisa yang harus dibayar harus lebih kecil dari total sisa sekarang, '.Rupiah::format($total).'.']);
            }

            $pengurangan = $total - $sisaBaru;
            $bagian = $pembagian === null ? self::bagi($tagihan, $pengurangan) : $this->periksaPembagian($tagihan, $pembagian, $pengurangan);
            $kodeKelompok = (string) Str::uuid();

            foreach ($tagihan as $satu) {
                $kurang = $bagian[$satu->id] ?? 0;

                if ($kurang <= 0) {
                    continue;
                }

                $baru = $satu->nominal - $kurang;

                // Pengurangan paling banyak sebesar sisa, jadi nominal 0 berarti tagihan ini belum dibayar sama sekali.
                if ($baru === 0) {
                    $this->batalkan($pelaku, $satu, $alasan, $kodeKelompok);
                } else {
                    $this->beri->ubahNominal($pelaku, $satu, $baru, $alasan, $kodeKelompok);
                }
            }

            $catatan = KeringananTagihan::query()->create([
                'murid_id' => $murid->id,
                'jenis' => KeringananTagihan::TUNGGAKAN,
                'sisa_sebelum' => $total,
                'sisa_sesudah' => $sisaBaru,
                'alasan' => $alasan,
                'dibuat_oleh_id' => $pelaku->id,
            ]);

            $this->catat->handle(
                AksiLog::TagihanRingankanTunggakan,
                "meringankan tunggakan {$murid->nama_lengkap} dari ".Rupiah::format($total).' menjadi '.Rupiah::format($sisaBaru),
                $murid,
                nilaiLama: ['sisa' => $total],
                nilaiBaru: ['sisa' => $sisaBaru],
                dataTambahan: ['alasan' => $alasan, 'pembagian' => array_filter($bagian)],
                pelaku: $pelaku,
                kodeKelompok: $kodeKelompok,
            );

            return $catatan;
        });
    }

    /**
     * Memeriksa pembagian ubahan: setiap baris 0 sampai sisa tagihannya, dan jumlahnya sama dengan pengurangan.
     *
     * @param  Collection<int, Tagihan>  $tagihan
     * @param  array<int|string, mixed>  $pembagian
     * @return array<int, int>
     *
     * @throws ValidationException
     */
    private function periksaPembagian(Collection $tagihan, array $pembagian, int $pengurangan): array
    {
        $hasil = [];

        foreach ($tagihan as $satu) {
            $nilai = $pembagian[$satu->id] ?? 0;

            if (blank($nilai)) {
                $nilai = 0;
            }

            if (filter_var($nilai, FILTER_VALIDATE_INT) === false || (int) $nilai < 0 || (int) $nilai > $satu->sisa()) {
                throw ValidationException::withMessages(['pembagian' => "Pengurangan {$satu->nama} harus 0 sampai ".Rupiah::format($satu->sisa()).'.']);
            }

            $hasil[$satu->id] = (int) $nilai;
        }

        $lain = array_diff(array_map('intval', array_keys(array_filter($pembagian, fn ($n): bool => filled($n) && (int) $n !== 0))), $tagihan->pluck('id')->all());

        if ($lain !== []) {
            throw ValidationException::withMessages(['pembagian' => 'Pembagian memuat tagihan yang tidak dapat diringankan. Muat ulang halamannya.']);
        }

        if (array_sum($hasil) !== $pengurangan) {
            throw ValidationException::withMessages(['pembagian' => 'Jumlah pembagian '.Rupiah::format(array_sum($hasil)).' harus sama dengan pengurangan '.Rupiah::format($pengurangan).'.']);
        }

        return $hasil;
    }

    /**
     * Membatalkan tagihan yang belum dibayar dan dikurangi sampai habis.
     */
    private function batalkan(Akun $pelaku, Tagihan $tagihan, string $alasan, string $kodeKelompok): void
    {
        $lama = $tagihan->status->value;

        $tagihan->update([
            'status' => StatusTagihan::Dibatalkan,
            'alasan_batal' => "Keringanan tunggakan: {$alasan}",
            'dibatalkan_oleh_id' => $pelaku->id,
            'dibatalkan_pada' => now(),
        ]);

        $this->catat->handle(
            AksiLog::TagihanBatal,
            "membatalkan tagihan {$tagihan->label()} (keringanan tunggakan)",
            $tagihan,
            nilaiLama: ['status' => $lama],
            nilaiBaru: ['status' => StatusTagihan::Dibatalkan->value, 'alasan_batal' => $tagihan->alasan_batal],
            pelaku: $pelaku,
            kodeKelompok: $kodeKelompok,
        );
    }
}
