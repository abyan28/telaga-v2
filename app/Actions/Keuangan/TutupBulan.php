<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\TutupBuku;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\TutupBukuBulanan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menutup buku satu bulan untuk kas dan tabungan sekaligus (alur 7, Tutup buku bulanan; spec 3.6). Bulan ditutup
 * berurutan mulai bulan tanggal mulai, dan hanya bulan yang sudah berakhir. Peringatan tidak memblokir.
 */
class TutupBulan
{
    public function __construct(private CatatLog $catat, private TutupBukuBulanan $tutupBuku) {}

    /**
     * Menutup bulan `$bulan` (tanggal mana pun di bulan itu). Harus sama dengan bulan yang sekarang dapat ditutup.
     */
    public function handle(Akun $pelaku, Carbon $bulan): TutupBuku
    {
        Gate::forUser($pelaku)->authorize('kas.tutup_buku');

        return DB::transaction(function () use ($pelaku, $bulan) {
            // Satu penutupan berjalan pada satu waktu, agar urutan bulan tetap terjaga saat dua orang menekan bersamaan.
            DB::table('tutup_buku')->lockForUpdate()->get(['id']);

            $bulan = $bulan->copy()->startOfMonth();
            $berikutnya = $this->tutupBuku->bulanBerikutnya();

            if ($berikutnya === null) {
                throw ValidationException::withMessages(['bulan' => 'Belum ada akun kas, jadi belum ada bulan yang dapat ditutup.']);
            }

            if (! $bulan->equalTo($berikutnya)) {
                $pesan = $bulan->lt($berikutnya)
                    ? 'Buku bulan '.$bulan->translatedFormat('F Y').' sudah ditutup atau sebelum tanggal mulai pembukuan.'
                    : 'Tutup buku dilakukan berurutan. Tutup dulu bulan '.$berikutnya->translatedFormat('F Y').'.';

                throw ValidationException::withMessages(['bulan' => $pesan]);
            }

            if (! $bulan->lt(today()->startOfMonth())) {
                throw ValidationException::withMessages(['bulan' => 'Bulan '.$bulan->translatedFormat('F Y').' belum berakhir. Buku dapat ditutup mulai tanggal 1 bulan berikutnya.']);
            }

            $peringatan = $this->tutupBuku->peringatan($bulan);
            $baris = TutupBuku::query()->create([
                'bulan' => $bulan->toDateString(),
                'ditutup_oleh_id' => $pelaku->id,
                'ditutup_pada' => now(),
            ]);

            $this->catat->handle(
                AksiLog::KasTutupBuku,
                'menutup buku bulan '.$bulan->translatedFormat('F Y'),
                $baris,
                nilaiBaru: ['bulan' => $bulan->format('m/Y')],
                dataTambahan: $peringatan === [] ? null : ['peringatan' => $peringatan],
                pelaku: $pelaku,
            );

            return $baris;
        });
    }
}
