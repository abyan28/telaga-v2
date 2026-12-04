<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\AksiLog;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Notifications\Ppdb\StatusPendaftaranBerubah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Memilih satu pendaftaran dari daftar tunggu saat ada kursi kosong (alur 5, Kuota dan daftar tunggu; spec 4.3).
 * Operator boleh memilih yang mana saja, walau halaman menyarankan urutan waktu kirim.
 */
class PilihDariDaftarTunggu
{
    public function __construct(
        private CatatLog $catat,
        private UbahStatusPendaftaran $ubahStatus,
        private BuatTagihanPendaftaran $biayaPendaftaran,
        private KabariPendaftaran $kabari,
    ) {}

    /**
     * Daftar tunggu menjadi Dikirim dan ditagih biaya pendaftaran. Hanya saat periode Dibuka dan kuota belum penuh.
     * Periode dikunci agar dua Operator tidak mengisi kursi terakhir bersamaan.
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Pendaftaran $pendaftaran): Pendaftaran
    {
        Gate::forUser($pelaku)->authorize('ppdb.terima');

        return DB::transaction(function () use ($pelaku, $pendaftaran): Pendaftaran {
            $periode = PeriodePpdb::query()->with('tahunAjaran')->lockForUpdate()->findOrFail($pendaftaran->periode_ppdb_id);
            $pendaftaran = Pendaftaran::query()->lockForUpdate()->findOrFail($pendaftaran->id);
            $pendaftaran->setRelation('periode', $periode);

            if ($pendaftaran->status !== StatusPendaftaran::DaftarTunggu) {
                throw ValidationException::withMessages(['pendaftaran' => "Pendaftaran berstatus {$pendaftaran->status->label()}, bukan Daftar tunggu."]);
            }

            if ($periode->status !== StatusPeriodePpdb::Dibuka) {
                throw ValidationException::withMessages(['pendaftaran' => 'Daftar tunggu hanya dapat dipilih saat periode Dibuka.']);
            }

            if ($periode->kuotaPenuh()) {
                throw ValidationException::withMessages(['pendaftaran' => 'Kuota masih penuh. Pilih dari daftar tunggu setelah ada kursi kosong.']);
            }

            $this->ubahStatus->handle($pendaftaran, StatusPendaftaran::Dikirim, $pelaku);
            $tagihan = $this->biayaPendaftaran->handle($pendaftaran, $pelaku, kabari: false);

            $this->catat->handle(
                AksiLog::PpdbPilihDaftarTunggu,
                "memilih pendaftaran {$pendaftaran->label()} dari daftar tunggu",
                $pendaftaran,
                nilaiLama: ['status' => StatusPendaftaran::DaftarTunggu->value],
                nilaiBaru: ['status' => StatusPendaftaran::Dikirim->value],
                pelaku: $pelaku,
            );

            $this->kabari->wali($pendaftaran, StatusPendaftaranBerubah::DIPILIH, rincian: KabariPendaftaran::rincianTagihan([$tagihan]));

            return $pendaftaran;
        });
    }
}
