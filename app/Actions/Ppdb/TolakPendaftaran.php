<?php

namespace App\Actions\Ppdb;

use App\Actions\Keuangan\BatalkanTagihan;
use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Sistem\AksiLog;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use App\Notifications\Ppdb\StatusPendaftaranBerubah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Menolak pendaftaran yang Dikirim, Perlu perbaikan, atau Daftar tunggu dengan alasan (alur 5; spec 4.3). Kursinya
 * terbuka lagi, dan biaya pendaftaran yang belum dibayar ikut Dibatalkan. Yang sudah dibayar tidak dikembalikan.
 */
class TolakPendaftaran
{
    public function __construct(
        private CatatLog $catat,
        private UbahStatusPendaftaran $ubahStatus,
        private KabariPendaftaran $kabari,
        private BatalkanTagihan $batalkanTagihan,
    ) {}

    /**
     * Mengubah status menjadi Ditolak.
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Pendaftaran $pendaftaran, ?string $alasan): Pendaftaran
    {
        Gate::forUser($pelaku)->authorize('ppdb.terima');

        return $this->akhiri($pelaku, $pendaftaran, $alasan, StatusPendaftaran::Ditolak, [
            StatusPendaftaran::Dikirim, StatusPendaftaran::PerluPerbaikan, StatusPendaftaran::DaftarTunggu,
        ]);
    }

    /**
     * Mengakhiri pendaftaran yang belum diterima menjadi Ditolak atau Dibatalkan: alasan wajib, status asal harus salah
     * satu `$boleh`, biaya pendaftaran yang belum dibayar Dibatalkan, riwayat dan log ditulis, lalu wali dikabari.
     * Izin diperiksa pemanggil.
     *
     * @param  list<StatusPendaftaran>  $boleh
     *
     * @throws ValidationException
     */
    public function akhiri(Akun $pelaku, Pendaftaran $pendaftaran, ?string $alasan, StatusPendaftaran $tujuan, array $boleh): Pendaftaran
    {
        $isian = Validator::make(['alasan' => $alasan], ['alasan' => ['required', 'string', 'max:255']], [
            'alasan.required' => 'Alasan wajib diisi karena dikirim ke wali lewat email dan notifikasi portal.',
        ], ['alasan' => 'Alasan'])->validate();

        return DB::transaction(function () use ($pelaku, $pendaftaran, $isian, $tujuan, $boleh): Pendaftaran {
            $pendaftaran = Pendaftaran::query()->with('periode.tahunAjaran')->lockForUpdate()->findOrFail($pendaftaran->id);
            $lama = $pendaftaran->status;

            if (! in_array($lama, $boleh, true)) {
                throw ValidationException::withMessages(['alasan' => "Pendaftaran berstatus {$lama->label()}, sehingga tidak dapat {$this->kata($tujuan)}."]);
            }

            $alasan = trim((string) $isian['alasan']);
            $this->ubahStatus->handle($pendaftaran, $tujuan, $pelaku, $alasan);

            $tagihan = $pendaftaran->tagihanBiayaPendaftaran();
            $dibatalkan = $tagihan !== null && $tagihan->status === StatusTagihan::BelumDibayar && ! $tagihan->punyaPembayaranSah();

            if ($dibatalkan) {
                $this->batalkanTagihan->batalkan($pelaku, $tagihan, $alasan);
            }

            $this->catat->handle(
                $tujuan === StatusPendaftaran::Ditolak ? AksiLog::PpdbTolak : AksiLog::PpdbBatal,
                ($tujuan === StatusPendaftaran::Ditolak ? 'menolak' : 'membatalkan')." pendaftaran {$pendaftaran->label()}",
                $pendaftaran,
                nilaiLama: ['status' => $lama->value],
                nilaiBaru: ['status' => $tujuan->value, 'alasan' => $alasan],
                dataTambahan: $dibatalkan ? ['biaya_pendaftaran_dibatalkan' => true] : null,
                pelaku: $pelaku,
            );

            $this->kabari->wali(
                $pendaftaran,
                $tujuan === StatusPendaftaran::Ditolak ? StatusPendaftaranBerubah::DITOLAK : StatusPendaftaranBerubah::DIBATALKAN,
                $alasan,
            );

            return $pendaftaran;
        });
    }

    /**
     * Kata kerja untuk pesan galat.
     */
    private function kata(StatusPendaftaran $tujuan): string
    {
        return $tujuan === StatusPendaftaran::Ditolak ? 'ditolak' : 'dibatalkan';
    }
}
