<?php

namespace App\Actions\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\SimpanBerkas;
use App\Enums\Absensi\StatusPengajuanIzin;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\Izin;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Absensi\JenisKetidakhadiran;
use App\Models\Absensi\PengajuanKetidakhadiran;
use App\Models\Sistem\Akun;
use App\Notifications\Absensi\PengajuanKetidakhadiranBaru;
use App\Support\Absensi\KalenderSekolah;
use App\Support\PenerimaNotifikasi;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pegawai wajib absen mengajukan ketidakhadirannya sendiri (alur 10, Pengajuan ketidakhadiran). Tanggal awal paling
 * lama 7 hari sebelum hari ini dan tidak boleh bertumpuk dengan pengajuan Diajukan atau Diterima miliknya. Pengajuan
 * dari pemegang izin memproses pengajuan langsung Diterima.
 */
class AjukanKetidakhadiran
{
    /** Batas hari ke belakang untuk tanggal awal. */
    public const BATAS_MUNDUR = 7;

    public function __construct(
        private CatatLog $catat,
        private SimpanBerkas $simpan,
        private KalenderSekolah $kalender,
        private TerimaKetidakhadiran $terima,
        private PenerimaNotifikasi $penerima,
    ) {}

    /**
     * Menyimpan pengajuan dari isian `jenis_ketidakhadiran_id`, `tanggal_mulai`, `tanggal_selesai`, dan `keterangan`.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pegawai, array $data, ?UploadedFile $lampiran = null): PengajuanKetidakhadiran
    {
        if (! $pegawai->wajib_absen) {
            throw new AuthorizationException('Hanya pegawai wajib absen yang dapat mengajukan ketidakhadiran.');
        }

        $isian = Validator::make($data, [
            'jenis_ketidakhadiran_id' => ['required', Rule::exists('jenis_ketidakhadiran', 'id')->where('aktif', true)],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'keterangan' => ['required', 'string', 'max:255'],
        ], [
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'keterangan.required' => 'Keterangan wajib diisi, misalnya "demam".',
        ], ['jenis_ketidakhadiran_id' => 'Jenis', 'tanggal_mulai' => 'Tanggal mulai', 'tanggal_selesai' => 'Tanggal selesai', 'keterangan' => 'Keterangan'])->validate();

        $mulai = Carbon::parse($isian['tanggal_mulai']);
        $selesai = Carbon::parse($isian['tanggal_selesai']);

        if ($mulai->lt(today()->subDays(self::BATAS_MUNDUR))) {
            throw ValidationException::withMessages(['tanggal_mulai' => 'Tanggal mulai paling lama '.self::BATAS_MUNDUR.' hari sebelum hari ini. Untuk yang lebih lama, minta Operator mencatatnya.']);
        }

        if ($mulai->diffInDays($selesai) >= CatatKetidakhadiranPegawai::BATAS_HARI) {
            throw ValidationException::withMessages(['tanggal_selesai' => 'Satu pengajuan paling panjang satu tahun.']);
        }

        if ($this->kalender->hariKerjaDalam($mulai, $selesai) === []) {
            throw ValidationException::withMessages(['tanggal_mulai' => 'Tidak ada hari kerja dalam rentang itu.']);
        }

        $jenis = JenisKetidakhadiran::query()->findOrFail((int) $isian['jenis_ketidakhadiran_id']);
        $langsung = $pegawai->can('absensi_pegawai.proses_pengajuan');

        $buat = function (?string $lokasi) use ($pegawai, $isian, $jenis, $mulai, $selesai, $langsung): PengajuanKetidakhadiran {
            // Mengunci akun agar dua pengajuan yang dikirim bersamaan tidak sama-sama lolos pemeriksaan bertumpuk.
            Akun::query()->whereKey($pegawai->id)->lockForUpdate()->first();

            $bentrok = PengajuanKetidakhadiran::query()->aktif()->where('akun_id', $pegawai->id)
                ->whereDate('tanggal_mulai', '<=', $selesai)->whereDate('tanggal_selesai', '>=', $mulai)->exists();

            if ($bentrok) {
                throw ValidationException::withMessages(['tanggal_mulai' => 'Anda sudah punya pengajuan yang tanggalnya bertumpuk.']);
            }

            $pengajuan = PengajuanKetidakhadiran::query()->create([
                'akun_id' => $pegawai->id,
                'jenis_ketidakhadiran_id' => $jenis->id,
                'tanggal_mulai' => $mulai->toDateString(),
                'tanggal_selesai' => $selesai->toDateString(),
                'keterangan' => trim((string) $isian['keterangan']),
                'lampiran' => $lokasi,
                'status' => StatusPengajuanIzin::Diajukan,
            ]);

            $this->catat->handle(
                AksiLog::PengajuanKetidakhadiranAjukan,
                "mengajukan {$jenis->nama} {$pengajuan->rentang()}",
                $pengajuan,
                nilaiBaru: ['jenis' => $jenis->nama, 'tanggal_mulai' => $mulai->toDateString(), 'tanggal_selesai' => $selesai->toDateString(), 'lampiran' => $lokasi !== null],
                pelaku: $pegawai,
            );

            if ($langsung) {
                $this->terima->handle($pegawai, $pengajuan);

                return $pengajuan;
            }

            $penerima = $this->penerima->pemegangIzin(Izin::AbsensiPegawaiProsesPengajuan);

            if ($penerima->isNotEmpty()) {
                Notification::send($penerima, new PengajuanKetidakhadiranBaru($pegawai->nama, $jenis->nama, $pengajuan->rentang()));
            }

            return $pengajuan;
        };

        if ($lampiran === null) {
            return DB::transaction(fn (): PengajuanKetidakhadiran => $buat(null));
        }

        return $this->simpan->handle($lampiran, JenisBerkas::LampiranPengajuan, fn ($berkas): PengajuanKetidakhadiran => $buat($berkas->lokasi));
    }
}
