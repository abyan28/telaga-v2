<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Murid;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use App\Support\Ppdb\BiayaPenerimaan;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Calon menjadi Aktif (alur 5 NIS dan menjadi murid aktif; spec 4.5), oleh Operator setelah tahun ajaran tujuan
 * Aktif, atau otomatis saat tahun itu diaktifkan (`TerapkanCalonPpdb`). Murid mendapat NIS lanjutan bila belum punya,
 * dan SPP susulan mulai bulan pertama semester saat ia menjadi Aktif.
 */
class JadikanAktif
{
    public function __construct(private CatatLog $catat, private BeriNis $nis, private BuatSppSusulan $spp) {}

    /**
     * Menjadikan satu Calon Aktif mulai hari ini (atau tanggal mulai tahun ajaran jika belum tiba).
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Pendaftaran $pendaftaran): Murid
    {
        Gate::forUser($pelaku)->authorize('ppdb.nis');

        return DB::transaction(function () use ($pelaku, $pendaftaran): Murid {
            $pendaftaran = Pendaftaran::query()->with(['periode.tahunAjaran', 'murid'])->lockForUpdate()->findOrFail($pendaftaran->id);
            $tahun = $pendaftaran->periode->tahunAjaran;

            if (! BeriPengecualian::calon($pendaftaran)) {
                throw ValidationException::withMessages(['pendaftaran' => 'Hanya anak yang sudah diterima dan masih berstatus Calon yang dapat dijadikan Aktif.']);
            }

            if ($tahun->status !== StatusTahunAjaran::Aktif) {
                throw ValidationException::withMessages(['pendaftaran' => "Tahun ajaran {$tahun->nama} belum Aktif. Calon yang memenuhi syarat menjadi Aktif otomatis saat tahun itu diaktifkan."]);
            }

            if (! BiayaPenerimaan::untuk($pendaftaran)->bolehAktif()) {
                throw ValidationException::withMessages(['pendaftaran' => "{$pendaftaran->nama_lengkap} belum memenuhi syarat pembayaran dan belum diberi pengecualian."]);
            }

            $mulai = CarbonImmutable::parse($tahun->tanggal_mulai);
            $tanggal = today()->lessThan($mulai) ? $mulai : CarbonImmutable::today();

            return $this->aktifkan($pelaku, $pendaftaran, $tanggal);
        });
    }

    /**
     * Langkah menjadi Aktif tanpa memeriksa izin dan syarat, untuk pendaftaran yang sudah dikunci beserta murid dan
     * tahun ajarannya. Dipanggil di dalam transaksi.
     */
    public function aktifkan(?Akun $pelaku, Pendaftaran $pendaftaran, CarbonInterface $tanggal, ?string $kodeKelompok = null): Murid
    {
        $murid = Murid::query()->lockForUpdate()->findOrFail($pendaftaran->murid_id);
        $tahun = $pendaftaran->periode->tahunAjaran;

        $murid->forceFill(['status' => StatusMurid::Aktif, 'tanggal_aktif' => $tanggal->toDateString()])->save();
        $nis = $this->nis->beri($murid, $tahun);
        $spp = $this->spp->handle($murid, $tahun, $tanggal, $pelaku, $kodeKelompok);

        $this->catat->handle(
            AksiLog::PpdbJadikanAktif,
            "menjadikan {$murid->nama_lengkap} murid Aktif",
            $murid,
            nilaiLama: ['status' => StatusMurid::Calon->value],
            nilaiBaru: ['status' => StatusMurid::Aktif->value, 'tanggal_aktif' => $tanggal->toDateString(), 'nis' => $murid->nis],
            dataTambahan: ['nis_baru' => $nis !== null, 'spp_susulan' => $spp->pluck('nama')->all()],
            pelaku: $pelaku,
            kodeKelompok: $kodeKelompok,
        );

        return $murid;
    }
}
