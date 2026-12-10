<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\SasaranKeringanan;
use App\Enums\Keuangan\StatusKeringanan;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\Izin;
use App\Models\Keuangan\KeringananMurid;
use App\Models\Sistem\Akun;
use App\Notifications\Keuangan\KeringananDiputuskan;
use App\Notifications\Keuangan\KeringananMenunggu;
use App\Support\PenerimaNotifikasi;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Pencabutan keringanan per murid (spec 11.14), dengan alur yang sama seperti pengajuannya: diajukan dengan alasan,
 * diputuskan Kepala RA. Pengaju yang memegang izin persetujuan langsung mencabut. Keringanan SPP yang dicabut masih
 * berlaku untuk SPP bulan ini, dan tagihan yang sudah disesuaikan tidak dikembalikan.
 */
class CabutKeringananMurid
{
    public function __construct(
        private CatatLog $catat,
        private PutuskanKeringananMurid $putuskan,
        private PenerimaNotifikasi $penerima,
    ) {}

    /**
     * Mengajukan pencabutan dengan alasan.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function ajukan(Akun $pelaku, KeringananMurid $keringanan, ?string $alasan): KeringananMurid
    {
        $alasan = PutuskanKeringananMurid::catatanWajib($alasan, 'Alasan pencabutan');

        return DB::transaction(function () use ($pelaku, $keringanan, $alasan): KeringananMurid {
            $keringanan = KeringananMurid::query()->with('murid')->lockForUpdate()->findOrFail($keringanan->id);
            Gate::forUser($pelaku)->authorize('ajukanCabut', $keringanan);

            $keringanan->update([
                'alasan_pencabutan' => $alasan,
                'pencabutan_diajukan_oleh_id' => $pelaku->id,
                'pencabutan_diajukan_pada' => now(),
            ]);

            $this->catat->handle(
                AksiLog::KeringananAjukanCabut,
                "mengajukan pencabutan keringanan {$keringanan->label()} untuk {$keringanan->murid->nama_lengkap}",
                $keringanan,
                dataTambahan: ['alasan' => $alasan],
                pelaku: $pelaku,
            );

            if ($pelaku->can(Izin::KeringananSetujui->value)) {
                return $this->setujui($pelaku, $keringanan);
            }

            $penerima = $this->penerima->pemegangIzin(Izin::KeringananSetujui);

            if ($penerima->isNotEmpty()) {
                Notification::send($penerima, new KeringananMenunggu($keringanan->murid->nama_lengkap, $keringanan->label(), $pelaku->nama, pencabutan: true));
            }

            return $keringanan;
        });
    }

    /**
     * Menyetujui pencabutan. SPP kembali normal mulai bulan berikutnya.
     *
     * @throws AuthorizationException
     */
    public function setujui(Akun $pelaku, KeringananMurid $keringanan): KeringananMurid
    {
        return DB::transaction(function () use ($pelaku, $keringanan): KeringananMurid {
            $keringanan = KeringananMurid::query()->with(['murid', 'pencabutanDiajukanOleh'])->lockForUpdate()->findOrFail($keringanan->id);
            Gate::forUser($pelaku)->authorize('putuskanCabut', $keringanan);

            $this->putuskan->akhiri($pelaku, $keringanan, $keringanan->sasaran === SasaranKeringanan::Spp ? CarbonImmutable::today() : null);

            $this->catat->handle(
                AksiLog::KeringananCabut,
                "mencabut keringanan {$keringanan->label()} untuk {$keringanan->murid->nama_lengkap}",
                $keringanan,
                nilaiLama: ['status' => StatusKeringanan::Berlaku->value],
                nilaiBaru: AjukanKeringananMurid::ringkas($keringanan),
                dataTambahan: ['alasan' => $keringanan->alasan_pencabutan],
                pelaku: $pelaku,
            );

            $this->kabari($pelaku, $keringanan, disetujui: true);

            return $keringanan;
        });
    }

    /**
     * Menolak pencabutan dengan catatan. Keringanan tetap berlaku.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function tolak(Akun $pelaku, KeringananMurid $keringanan, ?string $catatan): KeringananMurid
    {
        $catatan = PutuskanKeringananMurid::catatanWajib($catatan);

        return DB::transaction(function () use ($pelaku, $keringanan, $catatan): KeringananMurid {
            $keringanan = KeringananMurid::query()->with(['murid', 'pencabutanDiajukanOleh'])->lockForUpdate()->findOrFail($keringanan->id);
            Gate::forUser($pelaku)->authorize('putuskanCabut', $keringanan);

            $this->kabari($pelaku, $keringanan, disetujui: false, catatan: $catatan);

            $keringanan->update([
                'alasan_pencabutan' => null,
                'pencabutan_diajukan_oleh_id' => null,
                'pencabutan_diajukan_pada' => null,
            ]);

            $this->catat->handle(
                AksiLog::KeringananTolakCabut,
                "menolak pencabutan keringanan {$keringanan->label()} untuk {$keringanan->murid->nama_lengkap}",
                $keringanan,
                dataTambahan: ['catatan' => $catatan],
                pelaku: $pelaku,
            );

            return $keringanan;
        });
    }

    /**
     * Mengabari pengaju pencabutan tentang keputusannya, kecuali ia sendiri yang memutuskan.
     */
    private function kabari(Akun $pelaku, KeringananMurid $keringanan, bool $disetujui, ?string $catatan = null): void
    {
        $pengaju = $keringanan->pencabutanDiajukanOleh;

        if ($pengaju !== null && $pengaju->id !== $pelaku->id && $pengaju->status === Akun::STATUS_AKTIF) {
            $pengaju->notify(new KeringananDiputuskan($keringanan->murid->nama_lengkap, $keringanan->label(), $disetujui, pencabutan: true, catatan: $catatan));
        }
    }
}
