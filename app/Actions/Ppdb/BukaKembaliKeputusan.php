<?php

namespace App\Actions\Ppdb;

use App\Actions\Keuangan\BatalkanTagihan;
use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Membuka kembali keputusan pendaftaran (alur 5; spec 4.3, Keputusan 2). Ditolak atau Dibatalkan sebelum diterima
 * kembali ke status sebelumnya. Diterima kembali Dikirim selama biaya penerimaannya belum dibayar: keempat tagihan
 * Dibatalkan dan murid menjadi Keluar. Pengunduran diri setelah diterima tidak dapat dibuka kembali.
 */
class BukaKembaliKeputusan
{
    public const KETERANGAN_MURID = 'Penerimaan PPDB dibuka kembali';

    public function __construct(
        private CatatLog $catat,
        private UbahStatusPendaftaran $ubahStatus,
        private BuatTagihanPendaftaran $biayaPendaftaran,
        private BatalkanTagihan $batalkanTagihan,
    ) {}

    /**
     * Membuka kembali dengan alasan wajib. Periode dikunci karena status tujuan dapat menahan kursi.
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Pendaftaran $pendaftaran, ?string $alasan): Pendaftaran
    {
        Gate::forUser($pelaku)->authorize('ppdb.terima');

        $isian = Validator::make(['alasan' => $alasan], ['alasan' => ['required', 'string', 'max:255']], [
            'alasan.required' => 'Alasan membuka kembali wajib diisi.',
        ], ['alasan' => 'Alasan'])->validate();

        return DB::transaction(function () use ($pelaku, $pendaftaran, $isian): Pendaftaran {
            $periode = PeriodePpdb::query()->with('tahunAjaran')->lockForUpdate()->findOrFail($pendaftaran->periode_ppdb_id);
            $pendaftaran = Pendaftaran::query()->lockForUpdate()->findOrFail($pendaftaran->id);
            $pendaftaran->setRelation('periode', $periode);
            $alasan = trim((string) $isian['alasan']);
            $lama = $pendaftaran->status;

            $tujuan = match ($lama) {
                StatusPendaftaran::Diterima => $this->bukaPenerimaan($pelaku, $pendaftaran, $alasan),
                StatusPendaftaran::Ditolak, StatusPendaftaran::Dibatalkan => $this->bukaPenolakan($pelaku, $pendaftaran, $periode),
                default => throw ValidationException::withMessages(['alasan' => "Pendaftaran berstatus {$lama->label()}, belum ada keputusan yang dapat dibuka kembali."]),
            };

            $this->catat->handle(
                AksiLog::PpdbBukaKembali,
                "membuka kembali keputusan pendaftaran {$pendaftaran->label()}",
                $pendaftaran,
                nilaiLama: ['status' => $lama->value],
                nilaiBaru: ['status' => $tujuan->value, 'alasan' => $alasan],
                pelaku: $pelaku,
            );

            $this->ubahStatus->handle($pendaftaran, $tujuan, $pelaku, $alasan);

            return $pendaftaran;
        });
    }

    /**
     * Ditolak atau Dibatalkan sebelum diterima: status tujuan dari riwayat. Butuh kursi jika status itu menahan kursi,
     * dan periode Dibuka jika status itu Daftar tunggu. Biaya pendaftaran yang ikut dibatalkan dibuat lagi.
     *
     * @throws ValidationException
     */
    private function bukaPenolakan(Akun $pelaku, Pendaftaran $pendaftaran, PeriodePpdb $periode): StatusPendaftaran
    {
        $tujuan = UbahStatusPendaftaran::sebelumKeputusan($pendaftaran);

        if ($tujuan === null || $tujuan === StatusPendaftaran::Diterima || $pendaftaran->persen_potongan !== null) {
            throw ValidationException::withMessages(['alasan' => 'Pengunduran diri setelah diterima tidak dapat dibuka kembali. Anak perlu mendaftar lagi.']);
        }

        $menahanKursi = in_array($tujuan, StatusPendaftaran::menahanKursi(), true)
            || ($tujuan === StatusPendaftaran::Draf && $pendaftaran->jenis === JenisPendaftaran::Peralihan);

        if ($menahanKursi && $periode->kuotaPenuh()) {
            throw ValidationException::withMessages(['alasan' => 'Kuota sudah penuh, sehingga pendaftaran ini tidak dapat dibuka kembali.']);
        }

        if ($tujuan === StatusPendaftaran::DaftarTunggu && $periode->status !== StatusPeriodePpdb::Dibuka) {
            throw ValidationException::withMessages(['alasan' => 'Daftar tunggu hanya dapat dibuka kembali saat periode Dibuka.']);
        }

        $adaYangDibatalkan = $pendaftaran->tagihan()
            ->where('status', StatusTagihan::Dibatalkan)
            ->whereHas('jenis', fn ($q) => $q->where('kode', KodeJenisTagihan::BiayaPendaftaran))
            ->exists();

        if ($menahanKursi && $adaYangDibatalkan) {
            // Biaya pendaftaran peralihan tidak dikabari sebagai tagihan baru (spec 4.4 Keputusan 2).
            $this->biayaPendaftaran->handle($pendaftaran, $pelaku, kabari: $pendaftaran->jenis !== JenisPendaftaran::Peralihan);
        }

        return $tujuan;
    }

    /**
     * Diterima: hanya jika keempat tagihan biaya penerimaan belum punya pembayaran Sah. Tagihan itu Dibatalkan, murid
     * menjadi Keluar (datanya tidak dihapus), dan pendaftaran kembali Dikirim.
     *
     * @throws ValidationException
     */
    private function bukaPenerimaan(Akun $pelaku, Pendaftaran $pendaftaran, string $alasan): StatusPendaftaran
    {
        $kode = [...BuatTagihanPenerimaan::JENIS_SEKALI, KodeJenisTagihan::Spp];
        $tagihan = Tagihan::query()
            ->where('pendaftaran_id', $pendaftaran->id)
            ->where('status', '<>', StatusTagihan::Dibatalkan)
            ->whereHas('jenis', fn ($q) => $q->whereIn('kode', array_map(fn (KodeJenisTagihan $k): string => $k->value, $kode)))
            ->lockForUpdate()
            ->get();

        if ($tagihan->contains(fn (Tagihan $t): bool => $t->punyaPembayaranSah())) {
            throw ValidationException::withMessages(['alasan' => 'Biaya penerimaan sudah ada yang dibayar, sehingga penerimaan tidak dapat dibuka kembali. Batalkan pembayarannya lebih dulu.']);
        }

        foreach ($tagihan as $satu) {
            $this->batalkanTagihan->batalkan($pelaku, $satu, self::KETERANGAN_MURID);
        }

        if ($pendaftaran->murid_id !== null) {
            Murid::query()->lockForUpdate()->findOrFail($pendaftaran->murid_id)->forceFill([
                'status' => StatusMurid::Keluar,
                'tanggal_keluar' => today()->toDateString(),
                'keterangan_keluar' => self::KETERANGAN_MURID,
            ])->save();
        }

        $pendaftaran->forceFill(['total_biaya_penerimaan' => null])->save();

        return StatusPendaftaran::Dikirim;
    }
}
