<?php

namespace App\Actions\Pengumuman;

use App\Actions\Sistem\CatatLog;
use App\Enums\Pengumuman\StatusPengumuman;
use App\Enums\Sistem\AksiLog;
use App\Models\Pengumuman\Pengumuman;
use App\Models\Sistem\Akun;
use App\Notifications\Pengumuman\PengumumanBaru;
use App\Support\Pengumuman\PenentuPenerima;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Menerbitkan pengumuman (alur 8, Penerbitan): daftar penerima ditentukan dan disimpan saat ini, sehingga wali yang
 * bergabung sesudahnya tidak menerimanya. Email opsional dikirim lewat antrean; kegagalan email tidak membatalkan terbit.
 */
class TerbitkanPengumuman
{
    public function __construct(private CatatLog $catat, private PenentuPenerima $penentu) {}

    /**
     * Menerbitkan draf milik pelaku. Hasilnya jumlah penerima ada di `penerima()`.
     */
    public function handle(Akun $pelaku, Pengumuman $pengumuman): Pengumuman
    {
        AturanPengumuman::periksaPembuat($pelaku);

        return DB::transaction(function () use ($pelaku, $pengumuman): Pengumuman {
            $pengumuman = Pengumuman::query()->lockForUpdate()->findOrFail($pengumuman->id);

            if ($pengumuman->dibuat_oleh_id !== $pelaku->id) {
                throw new AuthorizationException('Hanya pembuat yang dapat menerbitkan pengumuman ini.');
            }

            if ($pengumuman->status !== StatusPengumuman::Draf) {
                throw ValidationException::withMessages(['status' => "Pengumuman ini sudah {$pengumuman->status->label()}."]);
            }

            $rincian = array_map('intval', $pengumuman->sasaran_rincian ?? []);
            AturanPengumuman::periksaSasaran($pelaku, $pengumuman->sasaran, $rincian);
            $akunId = $this->penentu->akunId($pengumuman->sasaran, $rincian);

            if ($akunId === []) {
                throw ValidationException::withMessages(['sasaran' => 'Tidak ada wali yang menjadi penerima untuk sasaran ini, jadi pengumuman belum dapat diterbitkan.']);
            }

            foreach (array_chunk($akunId, 500) as $bagian) {
                DB::table('penerima_pengumuman')->insert(array_map(fn (int $id): array => ['pengumuman_id' => $pengumuman->id, 'akun_id' => $id], $bagian));
            }

            $pengumuman->update(['status' => StatusPengumuman::Terbit, 'terbit_pada' => now()]);
            $this->catat->handle(
                AksiLog::PengumumanTerbit,
                "menerbitkan pengumuman {$pengumuman->judul}",
                $pengumuman,
                dataTambahan: ['sasaran' => $pengumuman->sasaran->value, 'penerima' => count($akunId), 'email' => $pengumuman->kirim_email],
                pelaku: $pelaku,
            );

            if ($pengumuman->kirim_email) {
                $pengumuman->loadMissing('pembuat');
                Notification::send(
                    Akun::query()->whereIn('id', $akunId)->get(),
                    new PengumumanBaru($pengumuman->id, $pengumuman->judul, $pengumuman->isi, $pengumuman->pembuat->nama),
                );
            }

            return $pengumuman;
        });
    }
}
