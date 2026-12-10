<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\SasaranKeringanan;
use App\Enums\Keuangan\StatusKeringanan;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\KeringananMurid;
use App\Models\Sistem\Akun;
use App\Notifications\Keuangan\KeringananDiputuskan;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Keputusan Kepala RA atas pengajuan keringanan per murid (spec 11.14). Setujui mengakhiri keringanan lama di sasaran
 * yang sama, lalu menyesuaikan tagihan yang belum lunas lewat TerapkanKeringananMurid. Tolak wajib catatan.
 */
class PutuskanKeringananMurid
{
    public function __construct(private CatatLog $catat, private TerapkanKeringananMurid $terapkan) {}

    /**
     * Menyetujui pengajuan. Dipanggil juga AjukanKeringananMurid di dalam transaksinya untuk pengaju yang memegang izin
     * persetujuan, dengan kode kelompok log yang sama.
     *
     * @throws AuthorizationException
     */
    public function setujui(Akun $pelaku, KeringananMurid $keringanan, ?string $catatan = null, ?string $kodeKelompok = null): KeringananMurid
    {
        return DB::transaction(function () use ($pelaku, $keringanan, $catatan, $kodeKelompok): KeringananMurid {
            $keringanan = KeringananMurid::query()->with(['murid', 'diajukanOleh'])->lockForUpdate()->findOrFail($keringanan->id);
            Gate::forUser($pelaku)->authorize('putuskan', $keringanan);
            $kodeKelompok ??= (string) Str::uuid();

            $lama = KeringananMurid::query()
                ->where('murid_id', $keringanan->murid_id)
                ->berlaku($keringanan->sasaran)
                ->lockForUpdate()
                ->first();

            if ($lama !== null) {
                $this->akhiri($pelaku, $lama, $keringanan->berlaku_mulai === null ? null : CarbonImmutable::parse($keringanan->berlaku_mulai)->subMonthNoOverflow());

                $this->catat->handle(
                    AksiLog::KeringananCabut,
                    "mengakhiri keringanan {$lama->label()} untuk {$keringanan->murid->nama_lengkap} karena digantikan keringanan {$keringanan->persen}%",
                    $lama,
                    nilaiLama: ['status' => StatusKeringanan::Berlaku->value],
                    nilaiBaru: AjukanKeringananMurid::ringkas($lama),
                    pelaku: $pelaku,
                    kodeKelompok: $kodeKelompok,
                );
            }

            $keringanan->update([
                'status' => StatusKeringanan::Berlaku,
                'diputuskan_oleh_id' => $pelaku->id,
                'diputuskan_pada' => now(),
                'catatan_keputusan' => filled($catatan) ? trim((string) $catatan) : null,
            ]);

            $potongan = $this->terapkan->handle($pelaku, $keringanan, $kodeKelompok);

            $this->catat->handle(
                AksiLog::KeringananSetujui,
                "menyetujui keringanan {$keringanan->label()} untuk {$keringanan->murid->nama_lengkap}".($potongan > 0 ? ', tagihan berjalan berkurang '.Rupiah::format($potongan) : ''),
                $keringanan,
                nilaiLama: ['status' => StatusKeringanan::Diajukan->value],
                nilaiBaru: [...AjukanKeringananMurid::ringkas($keringanan), 'potongan_tagihan_berjalan' => $potongan],
                dataTambahan: filled($catatan) ? ['catatan' => trim((string) $catatan)] : null,
                pelaku: $pelaku,
                kodeKelompok: $kodeKelompok,
            );

            $this->kabari($pelaku, $keringanan, disetujui: true, catatan: $catatan);

            return $keringanan;
        });
    }

    /**
     * Menolak pengajuan dengan catatan.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function tolak(Akun $pelaku, KeringananMurid $keringanan, ?string $catatan): KeringananMurid
    {
        $catatan = self::catatanWajib($catatan);

        return DB::transaction(function () use ($pelaku, $keringanan, $catatan): KeringananMurid {
            $keringanan = KeringananMurid::query()->with(['murid', 'diajukanOleh'])->lockForUpdate()->findOrFail($keringanan->id);
            Gate::forUser($pelaku)->authorize('putuskan', $keringanan);

            $keringanan->update([
                'status' => StatusKeringanan::Ditolak,
                'diputuskan_oleh_id' => $pelaku->id,
                'diputuskan_pada' => now(),
                'catatan_keputusan' => $catatan,
            ]);

            $this->catat->handle(
                AksiLog::KeringananTolak,
                "menolak keringanan {$keringanan->label()} untuk {$keringanan->murid->nama_lengkap}",
                $keringanan,
                nilaiLama: ['status' => StatusKeringanan::Diajukan->value],
                nilaiBaru: ['status' => StatusKeringanan::Ditolak->value],
                dataTambahan: ['catatan' => $catatan],
                pelaku: $pelaku,
            );

            $this->kabari($pelaku, $keringanan, disetujui: false, catatan: $catatan);

            return $keringanan;
        });
    }

    /**
     * Mengakhiri keringanan yang Berlaku. SPP tetap berlaku sampai `$sampai` (tanggal mana pun di bulan terakhirnya)
     * atau `berlaku_sampai` lamanya jika lebih awal. Biaya Masuk berhenti untuk tagihan yang dibuat sesudahnya.
     */
    public function akhiri(Akun $pelaku, KeringananMurid $keringanan, ?CarbonImmutable $sampai): void
    {
        $kolom = [
            'status' => StatusKeringanan::Berakhir,
            'diakhiri_oleh_id' => $pelaku->id,
            'diakhiri_pada' => now(),
        ];

        if ($keringanan->sasaran === SasaranKeringanan::Spp && $sampai !== null) {
            $bulan = $sampai->startOfMonth()->toDateString();
            $lama = $keringanan->berlaku_sampai?->toDateString();
            $kolom['berlaku_sampai'] = $lama !== null && $lama < $bulan ? $lama : $bulan;
        }

        $keringanan->update($kolom);
    }

    /**
     * Catatan atau alasan yang wajib diisi, sudah dirapikan.
     *
     * @throws ValidationException
     */
    public static function catatanWajib(?string $catatan, string $nama = 'Catatan'): string
    {
        Validator::make(['catatan' => $catatan], ['catatan' => ['required', 'string', 'max:500']], [
            'catatan.required' => "{$nama} wajib diisi.",
        ], ['catatan' => $nama])->validate();

        return trim((string) $catatan);
    }

    /**
     * Mengabari pengaju tentang keputusannya, kecuali ia sendiri yang memutuskan.
     */
    private function kabari(Akun $pelaku, KeringananMurid $keringanan, bool $disetujui, ?string $catatan): void
    {
        $pengaju = $keringanan->diajukanOleh;

        if ($pengaju !== null && $pengaju->id !== $pelaku->id && $pengaju->status === Akun::STATUS_AKTIF) {
            $pengaju->notify(new KeringananDiputuskan($keringanan->murid->nama_lengkap, $keringanan->label(), $disetujui, catatan: $catatan));
        }
    }
}
