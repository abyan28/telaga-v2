<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\TutupBuku;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\TutupBukuBulanan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Membuka kembali bulan yang sudah ditutup (alur 7, Tutup buku bulanan; spec 3.6). Hanya bulan terakhir yang ditutup,
 * agar tidak ada bulan terbuka di antara bulan tertutup. Barisnya dihapus dan pembukaannya dicatat di log.
 */
class BukaBulan
{
    public function __construct(private CatatLog $catat, private TutupBukuBulanan $tutupBuku) {}

    /**
     * Membuka kembali bulan `$baris`.
     */
    public function handle(Akun $pelaku, TutupBuku $baris): void
    {
        Gate::forUser($pelaku)->authorize('kas.buka_bulan');

        DB::transaction(function () use ($pelaku, $baris) {
            DB::table('tutup_buku')->lockForUpdate()->get(['id']);
            $baris = TutupBuku::query()->with('ditutupOleh')->find($baris->id);

            if ($baris === null) {
                throw ValidationException::withMessages(['bulan' => 'Bulan ini sudah dibuka kembali.']);
            }

            $terakhir = $this->tutupBuku->terakhirDitutup();

            if ($terakhir !== null && ! $baris->bulan->equalTo($terakhir)) {
                throw ValidationException::withMessages(['bulan' => 'Buka dulu bulan '.$terakhir->translatedFormat('F Y').'. Bulan dibuka kembali mulai dari yang terakhir ditutup.']);
            }

            $this->catat->handle(
                AksiLog::KasBukaBulan,
                'membuka kembali buku bulan '.$baris->bulan->translatedFormat('F Y'),
                $baris,
                nilaiLama: [
                    'bulan' => $baris->bulan->format('m/Y'),
                    'ditutup_oleh' => $baris->ditutupOleh->nama ?? null,
                    'ditutup_pada' => $baris->ditutup_pada->format('d/m/Y H:i'),
                ],
                pelaku: $pelaku,
            );

            $baris->delete();
        });
    }
}
