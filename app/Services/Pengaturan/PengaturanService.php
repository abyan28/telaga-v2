<?php

namespace App\Services\Pengaturan;

use App\Models\PengaturanSistem;
use App\Models\Pengguna;
use App\Models\RiwayatPengaturanSistem;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Pembaca/penulis pengaturan sistem. Setiap perubahan tercatat di riwayat dan audit log (BR-FIN-008).
 * Nilai dibaca langsung dari database pada setiap permintaan (tanpa cache lintas permintaan)
 * agar perubahan langsung berlaku di semua proses (mis. worker antrean).
 */
class PengaturanService
{
    /** @var array<string, PengaturanSistem> */
    private array $memo = [];

    public function __construct(private readonly AuditLogger $audit) {}

    public function ambil(string $kunci, mixed $bawaan = null): mixed
    {
        $baris = $this->baris($kunci);

        if ($baris === null || $baris->nilai === null) {
            return $bawaan;
        }

        return $this->ubahKeTipe($baris->nilai, $baris->tipe);
    }

    public function ubah(string $kunci, mixed $nilai, ?Pengguna $pelaku = null): void
    {
        $baris = PengaturanSistem::query()->find($kunci);
        if ($baris === null) {
            throw new InvalidArgumentException("Kunci pengaturan tidak dikenal: {$kunci}");
        }

        $baru = $this->keTeks($nilai, $baris->tipe);
        $lama = $baris->nilai;

        if ($lama === $baru) {
            return;
        }

        DB::transaction(function () use ($baris, $kunci, $baru, $lama, $pelaku): void {
            $baris->forceFill([
                'nilai' => $baru,
                'id_pengguna_pengubah' => $pelaku?->getKey(),
                'updated_at' => Carbon::now(),
            ])->save();

            RiwayatPengaturanSistem::query()->create([
                'kunci' => $kunci,
                'nilai_lama' => $lama,
                'nilai_baru' => $baru,
                'id_pengguna' => $pelaku?->getKey(),
                'waktu' => Carbon::now(),
            ]);

            $this->audit->catat('pengaturan.ubah', 'pengaturan_sistem', $kunci, AuditLogger::BERHASIL, [
                'nilai_lama' => $lama,
                'nilai_baru' => $baru,
            ], $pelaku);
        });

        unset($this->memo[$kunci]);
    }

    private function baris(string $kunci): ?PengaturanSistem
    {
        return $this->memo[$kunci] ??= PengaturanSistem::query()->find($kunci);
    }

    private function ubahKeTipe(string $nilai, string $tipe): mixed
    {
        return match ($tipe) {
            'integer' => (int) $nilai,
            'desimal' => (float) $nilai,
            'boolean' => in_array(strtolower($nilai), ['1', 'true', 'ya'], true),
            default => $nilai,
        };
    }

    private function keTeks(mixed $nilai, string $tipe): string
    {
        return match ($tipe) {
            'integer' => (string) (int) $nilai,
            'desimal' => (string) (float) $nilai,
            'boolean' => $nilai ? '1' : '0',
            default => (string) $nilai,
        };
    }
}
