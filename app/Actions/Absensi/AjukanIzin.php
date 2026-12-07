<?php

namespace App\Actions\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\SimpanBerkas;
use App\Enums\Absensi\JenisPengajuanIzin;
use App\Enums\Absensi\StatusPengajuanIzin;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Absensi\PengajuanIzin;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Kesiswaan\Semester;
use App\Models\Sistem\Akun;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Wali mengajukan izin atau sakit untuk anaknya (alur 8, Pengajuan izin dan sakit dari wali). Tanggal awal paling lama
 * 7 hari sebelum hari ini, tanggal akhir paling lambat akhir semester berjalan, dan tidak boleh bertumpuk dengan
 * pengajuan Diajukan atau Diterima anak yang sama. Wali kelas kelas anak dikabari. Formulir portalnya dibuat Task 6.4.
 */
class AjukanIzin
{
    /** Batas hari ke belakang untuk tanggal awal. */
    public const BATAS_MUNDUR = 7;

    public function __construct(private CatatLog $catat, private SimpanBerkas $simpan, private KabariPengajuanIzin $kabari) {}

    /**
     * Menyimpan pengajuan dari isian: `murid_id`, `jenis`, `tanggal_mulai`, `tanggal_selesai`, `keterangan`.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $wali, array $data, ?UploadedFile $lampiran = null): PengajuanIzin
    {
        $isian = Validator::make($data, [
            'murid_id' => ['required', 'integer'],
            'jenis' => ['required', Rule::enum(JenisPengajuanIzin::class)],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'keterangan' => ['required', 'string', 'max:255'],
        ], [
            'jenis.required' => 'Pilih Sakit atau Izin.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'keterangan.required' => 'Keterangan wajib diisi, misalnya "demam".',
            'keterangan.max' => 'Keterangan paling banyak 255 huruf.',
        ], ['murid_id' => 'Anak', 'jenis' => 'Jenis', 'tanggal_mulai' => 'Tanggal mulai', 'tanggal_selesai' => 'Tanggal selesai', 'keterangan' => 'Keterangan'])->validate();

        $anak = $wali->anak()->where('murid.status', StatusMurid::Aktif)->find((int) $isian['murid_id']);

        if ($anak === null) {
            throw new AuthorizationException('Pengajuan hanya untuk anak Anda yang berstatus Aktif.');
        }

        $hari = today();
        $mulai = Carbon::parse($isian['tanggal_mulai'])->startOfDay();
        $selesai = Carbon::parse($isian['tanggal_selesai'])->startOfDay();
        $penempatan = PenempatanKelas::query()->where('murid_id', $anak->id)->berlakuPada($hari)->first();

        if ($penempatan === null) {
            throw ValidationException::withMessages(['murid_id' => "{$anak->nama_lengkap} belum ditempatkan di kelas, jadi belum dapat diajukan izin atau sakit. Hubungi sekolah."]);
        }

        if ($mulai->lt($hari->copy()->subDays(self::BATAS_MUNDUR))) {
            throw ValidationException::withMessages(['tanggal_mulai' => 'Tanggal mulai paling lama '.self::BATAS_MUNDUR.' hari sebelum hari ini. Untuk yang lebih lama, hubungi sekolah.']);
        }

        $semester = Semester::query()->whereDate('tanggal_mulai', '<=', $hari)->whereDate('tanggal_selesai', '>=', $hari)->first();

        if ($semester === null) {
            throw ValidationException::withMessages(['tanggal_mulai' => 'Pengajuan hanya dapat dibuat selama semester berjalan.']);
        }

        if ($selesai->gt($semester->tanggal_selesai)) {
            throw ValidationException::withMessages(['tanggal_selesai' => 'Tanggal selesai paling lambat '.$semester->tanggal_selesai->format('d/m/Y').', akhir semester berjalan.']);
        }

        $bentrok = PengajuanIzin::query()->aktif()->where('murid_id', $anak->id)
            ->whereDate('tanggal_mulai', '<=', $selesai)->whereDate('tanggal_selesai', '>=', $mulai)->exists();

        if ($bentrok) {
            throw ValidationException::withMessages(['tanggal_mulai' => "{$anak->nama_lengkap} sudah punya pengajuan yang tanggalnya bertumpuk. Batalkan pengajuan itu dulu atau pilih tanggal lain."]);
        }

        $buat = function (?string $lokasi) use ($wali, $isian, $anak, $penempatan, $mulai, $selesai): PengajuanIzin {
            $pengajuan = PengajuanIzin::query()->create([
                'murid_id' => $anak->id,
                'akun_id' => $wali->id,
                'kelas_id' => $penempatan->kelas_id,
                'jenis' => $isian['jenis'],
                'tanggal_mulai' => $mulai->toDateString(),
                'tanggal_selesai' => $selesai->toDateString(),
                'keterangan' => trim((string) $isian['keterangan']),
                'lampiran' => $lokasi,
                'status' => StatusPengajuanIzin::Diajukan,
            ]);

            $this->catat->handle(
                AksiLog::PengajuanIzinAjukan,
                "mengajukan {$pengajuan->jenis->value} untuk {$anak->nama_lengkap} ".KabariPengajuanIzin::rentang($pengajuan),
                $pengajuan,
                nilaiBaru: ['jenis' => $pengajuan->jenis->value, 'tanggal_mulai' => $mulai->toDateString(), 'tanggal_selesai' => $selesai->toDateString(), 'lampiran' => $lokasi !== null],
                pelaku: $wali,
            );
            $this->kabari->baru($pengajuan);

            return $pengajuan;
        };

        if ($lampiran === null) {
            return DB::transaction(fn (): PengajuanIzin => $buat(null));
        }

        return $this->simpan->handle($lampiran, JenisBerkas::LampiranPengajuan, fn ($berkas): PengajuanIzin => $buat($berkas->lokasi));
    }
}
