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
use App\Notifications\Ppdb\StatusPendaftaranBerubah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Membuka kembali keputusan pendaftaran (alur 5; spec 4.3, Keputusan 2). Ditolak atau Dibatalkan sebelum diterima
 * kembali ke status sebelumnya. Diterima kembali Dikirim selama biaya penerimaannya belum dibayar: keempat tagihan
 * Dibatalkan dan murid menjadi Keluar. Pengunduran diri setelah diterima tidak dapat diubah. Wali dikabari status
 * terbaru beserta alasannya (Task 12.12).
 */
class BukaKembaliKeputusan
{
    public const KETERANGAN_MURID = 'Penerimaan PPDB ditarik';

    public function __construct(
        private CatatLog $catat,
        private UbahStatusPendaftaran $ubahStatus,
        private BuatTagihanPendaftaran $biayaPendaftaran,
        private BatalkanTagihan $batalkanTagihan,
        private KabariPendaftaran $kabari,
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
            'alasan.required' => 'Alasan mengubah keputusan wajib diisi.',
        ], ['alasan' => 'Alasan'])->validate();

        return DB::transaction(function () use ($pelaku, $pendaftaran, $isian): Pendaftaran {
            $periode = PeriodePpdb::query()->with('tahunAjaran')->lockForUpdate()->findOrFail($pendaftaran->periode_ppdb_id);
            $pendaftaran = Pendaftaran::query()->lockForUpdate()->findOrFail($pendaftaran->id);
            $pendaftaran->setRelation('periode', $periode);
            $alasan = trim((string) $isian['alasan']);
            $lama = $pendaftaran->status;

            [$tujuan, $rincian] = match ($lama) {
                StatusPendaftaran::Diterima => $this->bukaPenerimaan($pelaku, $pendaftaran, $alasan),
                StatusPendaftaran::Ditolak, StatusPendaftaran::Dibatalkan => $this->bukaPenolakan($pelaku, $pendaftaran, $periode),
                default => throw ValidationException::withMessages(['alasan' => "Pendaftaran berstatus {$lama->label()}, belum ada keputusan yang dapat diubah."]),
            };

            $this->catat->handle(
                AksiLog::PpdbBukaKembali,
                "mengubah keputusan pendaftaran {$pendaftaran->label()}",
                $pendaftaran,
                nilaiLama: ['status' => $lama->value],
                nilaiBaru: ['status' => $tujuan->value, 'alasan' => $alasan],
                pelaku: $pelaku,
            );

            $this->ubahStatus->handle($pendaftaran, $tujuan, $pelaku, $alasan);
            $this->kabari->wali($pendaftaran, StatusPendaftaranBerubah::KEPUTUSAN_DIUBAH, $alasan, [self::kalimatStatus($pendaftaran), ...$rincian]);

            return $pendaftaran;
        });
    }

    /**
     * Kalimat status terbaru dan yang perlu dilakukan wali, untuk email dan notifikasi.
     */
    private static function kalimatStatus(Pendaftaran $pendaftaran): string
    {
        $catatan = $pendaftaran->catatanPerbaikan();

        return "Statusnya sekarang {$pendaftaran->status->label()}. ".match ($pendaftaran->status) {
            StatusPendaftaran::Draf => 'Lengkapi lalu kirim formulirnya.',
            StatusPendaftaran::PerluPerbaikan => ($catatan === null ? '' : 'Catatan perbaikan: '.rtrim($catatan, '. ').'. ').'Perbaiki lalu kirim ulang formulirnya.',
            StatusPendaftaran::DaftarTunggu => 'Anda dikabari jika ada kursi kosong.',
            default => $pendaftaran->biayaPendaftaranLunas() ? 'Berkasnya diperiksa lagi oleh sekolah.' : 'Berkasnya diperiksa setelah biaya pendaftaran lunas.',
        };
    }

    /**
     * Apakah keputusan pendaftaran ini dapat dibuka kembali. Diterima selalu diperiksa saat dijalankan. Ditolak atau
     * Dibatalkan hanya jika sebelumnya belum diterima dan bukan pengunduran diri setelah diterima (ditandai potongan).
     */
    public static function dapatDibukaKembali(Pendaftaran $pendaftaran): bool
    {
        if ($pendaftaran->status === StatusPendaftaran::Diterima) {
            return true;
        }

        $tujuan = UbahStatusPendaftaran::sebelumKeputusan($pendaftaran);

        return $tujuan !== null && $tujuan !== StatusPendaftaran::Diterima && $pendaftaran->persen_potongan === null;
    }

    /**
     * Ditolak atau Dibatalkan sebelum diterima: status tujuan dari riwayat. Butuh kursi jika status itu menahan kursi,
     * dan periode Dibuka jika status itu Daftar tunggu. Biaya pendaftaran yang ikut dibatalkan dibuat lagi dan
     * rinciannya masuk ke kabar perubahan keputusan, sehingga wali cukup menerima satu email.
     *
     * @return array{0: StatusPendaftaran, 1: list<string>} status tujuan dan kalimat rincian untuk wali
     *
     * @throws ValidationException
     */
    private function bukaPenolakan(Akun $pelaku, Pendaftaran $pendaftaran, PeriodePpdb $periode): array
    {
        $tujuan = UbahStatusPendaftaran::sebelumKeputusan($pendaftaran);

        if (! self::dapatDibukaKembali($pendaftaran)) {
            throw ValidationException::withMessages(['alasan' => 'Pengunduran diri setelah diterima tidak dapat diubah. Anak perlu mendaftar lagi.']);
        }

        $menahanKursi = in_array($tujuan, StatusPendaftaran::menahanKursi(), true)
            || ($tujuan === StatusPendaftaran::Draf && $pendaftaran->jenis === JenisPendaftaran::Peralihan);

        if ($menahanKursi && $periode->kuotaPenuh()) {
            throw ValidationException::withMessages(['alasan' => 'Kuota sudah penuh, sehingga keputusan pendaftaran ini tidak dapat diubah.']);
        }

        if ($tujuan === StatusPendaftaran::DaftarTunggu && $periode->status !== StatusPeriodePpdb::Dibuka) {
            throw ValidationException::withMessages(['alasan' => 'Pendaftaran hanya dapat kembali ke daftar tunggu saat periode Dibuka.']);
        }

        $adaYangDibatalkan = $pendaftaran->tagihan()
            ->where('status', StatusTagihan::Dibatalkan)
            ->whereHas('jenis', fn ($q) => $q->where('kode', KodeJenisTagihan::BiayaPendaftaran))
            ->exists();

        if (! $menahanKursi || ! $adaYangDibatalkan) {
            return [$tujuan, []];
        }

        $tagihan = $this->biayaPendaftaran->handle($pendaftaran, $pelaku, kabari: false);

        // Biaya pendaftaran peralihan tidak dikabari sebagai tagihan baru (spec 4.4 Keputusan 2).
        return [$tujuan, $pendaftaran->jenis === JenisPendaftaran::Peralihan ? [] : KabariPendaftaran::rincianTagihan([$tagihan])];
    }

    /**
     * Diterima: hanya jika keempat tagihan biaya penerimaan belum punya pembayaran Sah atau bukti yang Menunggu
     * verifikasi. Tagihan itu Dibatalkan, murid menjadi Keluar (datanya tidak dihapus), dan pendaftaran kembali Dikirim.
     *
     * @return array{0: StatusPendaftaran, 1: list<string>} status tujuan dan kalimat rincian untuk wali
     *
     * @throws ValidationException
     */
    private function bukaPenerimaan(Akun $pelaku, Pendaftaran $pendaftaran, string $alasan): array
    {
        $kode = [...BuatTagihanPenerimaan::JENIS_SEKALI, KodeJenisTagihan::Spp];
        $tagihan = Tagihan::query()
            ->where('pendaftaran_id', $pendaftaran->id)
            ->where('status', '<>', StatusTagihan::Dibatalkan)
            ->whereHas('jenis', fn ($q) => $q->whereIn('kode', array_map(fn (KodeJenisTagihan $k): string => $k->value, $kode)))
            ->lockForUpdate()
            ->get();

        if ($tagihan->contains(fn (Tagihan $t): bool => $t->punyaPembayaranSah())) {
            throw ValidationException::withMessages(['alasan' => 'Biaya penerimaan sudah ada yang dibayar, sehingga penerimaan tidak dapat ditarik. Batalkan pembayarannya lebih dulu.']);
        }

        if ($tagihan->contains(fn (Tagihan $t): bool => $t->punyaBuktiMenunggu())) {
            throw ValidationException::withMessages(['alasan' => 'Ada bukti transfer biaya penerimaan yang Menunggu verifikasi. Minta Bendahara mengesahkan atau menolaknya lebih dulu.']);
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

        return [StatusPendaftaran::Dikirim, $tagihan->isEmpty() ? [] : ['Tagihan biaya penerimaan dibatalkan.']];
    }
}
