<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Membatalkan tagihan yang salah dibuat (alur 6, Status tagihan). Tagihan tidak pernah dihapus, dan hanya dapat
 * dibatalkan jika belum ada pembayaran yang Sah. Alasan wajib dan dicatat di log.
 */
class BatalkanTagihan
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Mengubah status tagihan menjadi Dibatalkan beserta alasan, pelaku, dan waktunya.
     */
    public function handle(Akun $pelaku, Tagihan $tagihan, ?string $alasan): Tagihan
    {
        Gate::forUser($pelaku)->authorize('tagihan.kelola');

        $isian = Validator::make(['alasan' => $alasan], [
            'alasan' => ['required', 'string', 'max:255'],
        ], [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
        ], ['alasan' => 'Alasan'])->validate();

        return DB::transaction(fn () => $this->batalkan($pelaku, $tagihan, trim((string) $isian['alasan'])));
    }

    /**
     * Membatalkan tagihan tanpa memeriksa izin, untuk alur lain yang sudah memeriksa izinnya sendiri, misalnya biaya
     * pendaftaran yang belum dibayar saat pendaftaran PPDB ditolak (spec 4.3). Dipanggil di dalam transaksi pemanggil.
     */
    public function batalkan(?Akun $pelaku, Tagihan $tagihan, string $alasan): Tagihan
    {
        $tagihan = Tagihan::query()->with(['murid', 'pendaftaran'])->lockForUpdate()->findOrFail($tagihan->id);

        if ($tagihan->status === StatusTagihan::Dibatalkan) {
            throw ValidationException::withMessages(['alasan' => "Tagihan {$tagihan->nama} sudah dibatalkan."]);
        }

        if ($tagihan->punyaPembayaranSah()) {
            throw ValidationException::withMessages(['alasan' => "Tagihan {$tagihan->nama} sudah punya pembayaran yang Sah, jadi tidak dapat dibatalkan. Batalkan pembayarannya lebih dulu."]);
        }

        $lama = $tagihan->status->value;

        $tagihan->update([
            'status' => StatusTagihan::Dibatalkan,
            'alasan_batal' => $alasan,
            'dibatalkan_oleh_id' => $pelaku?->id,
            'dibatalkan_pada' => now(),
        ]);

        $this->catat->handle(
            AksiLog::TagihanBatal,
            "membatalkan tagihan {$tagihan->nama} {$tagihan->namaAnak()}",
            $tagihan,
            nilaiLama: ['status' => $lama],
            nilaiBaru: ['status' => StatusTagihan::Dibatalkan->value, 'alasan_batal' => $tagihan->alasan_batal],
            pelaku: $pelaku,
        );

        return $tagihan;
    }
}
