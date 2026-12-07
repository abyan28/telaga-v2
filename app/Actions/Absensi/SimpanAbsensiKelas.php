<?php

namespace App\Actions\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Enums\Absensi\StatusAbsensi;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\Izin;
use App\Enums\Sistem\LingkupData;
use App\Models\Absensi\AbsensiKelas;
use App\Models\Absensi\AbsensiMurid;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Sistem\Akun;
use App\Support\Absensi\KalenderSekolah;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Guru mencatat atau mengoreksi absensi satu kelas pada satu tanggal (alur 8, Pencatatan absensi). Semua murid Aktif
 * yang ditempatkan di kelas pada tanggal itu wajib punya satu status. Wali kelas dan guru pendamping hanya untuk kelas
 * yang penugasannya berlaku pada tanggal itu; pemegang izin koreksi boleh untuk semua kelas.
 */
class SimpanAbsensiKelas
{
    public function __construct(private CatatLog $catat, private KalenderSekolah $kalender) {}

    /**
     * Menyimpan absensi. `$baris` berisi `murid_id`, `status`, dan `keterangan` (boleh kosong) untuk setiap murid.
     *
     * @param  list<array<string, mixed>>  $baris
     */
    public function handle(Akun $pelaku, int $idKelas, string $tanggal, array $baris): AbsensiKelas
    {
        $isian = Validator::make(
            ['tanggal' => $tanggal, 'baris' => $baris],
            [
                'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'baris' => ['required', 'array', 'min:1'],
                'baris.*.murid_id' => ['required', 'integer'],
                'baris.*.status' => ['required', Rule::enum(StatusAbsensi::class)],
                'baris.*.keterangan' => ['nullable', 'string', 'max:255'],
            ],
            [
                'tanggal.before_or_equal' => 'Tanggal absensi tidak boleh setelah hari ini.',
                'baris.required' => 'Kelas ini belum punya murid pada tanggal itu.',
                'baris.min' => 'Kelas ini belum punya murid pada tanggal itu.',
                'baris.*.status.required' => 'Setiap murid harus punya status.',
                'baris.*.keterangan.max' => 'Keterangan paling banyak 255 huruf.',
            ],
            ['tanggal' => 'Tanggal'],
        )->validate();

        $hari = Carbon::parse($isian['tanggal'])->startOfDay();
        $kelas = $this->kelasBoleh($pelaku, $idKelas, $hari);

        if ($kelas->tahunAjaran->terkunci()) {
            throw ValidationException::withMessages(['tanggal' => 'Tahun ajaran kelas ini sudah Selesai, jadi absensinya dikunci.']);
        }

        if (! $this->kalender->hariEfektif($hari)) {
            throw ValidationException::withMessages(['tanggal' => 'Tanggal itu bukan hari efektif (hari libur, akhir pekan, atau di luar semester), jadi absensi tidak dapat diisi.']);
        }

        $status = [];
        $keterangan = [];

        foreach ($isian['baris'] as $b) {
            $status[(int) $b['murid_id']] = StatusAbsensi::from($b['status']);
            $keterangan[(int) $b['murid_id']] = filled($b['keterangan'] ?? null) ? trim((string) $b['keterangan']) : null;
        }

        $anggota = self::muridKelas($kelas->id, $hari);
        $selisih = array_merge(array_diff(array_keys($status), $anggota), array_diff($anggota, array_keys($status)));

        if ($selisih !== []) {
            throw ValidationException::withMessages(['baris' => "Daftar murid tidak sesuai dengan murid kelas {$kelas->nama} pada tanggal itu. Muat ulang halaman, lalu coba lagi."]);
        }

        return DB::transaction(function () use ($pelaku, $kelas, $hari, $status, $keterangan) {
            $penanda = AbsensiKelas::query()->where('kelas_id', $kelas->id)->whereDate('tanggal', $hari)->lockForUpdate()->first();
            $sudahTersimpan = $penanda !== null;
            $penanda ??= AbsensiKelas::query()->create(['kelas_id' => $kelas->id, 'tanggal' => $hari->toDateString(), 'disimpan_oleh_id' => $pelaku->id]);

            $ada = AbsensiMurid::query()->whereDate('tanggal', $hari)->whereIn('murid_id', array_keys($status))->lockForUpdate()->get()->keyBy('murid_id');
            $ubah = [];

            foreach ($status as $idMurid => $baru) {
                $catatan = $ada->get($idMurid);

                if ($catatan === null) {
                    AbsensiMurid::query()->create([
                        'murid_id' => $idMurid,
                        'tanggal' => $hari->toDateString(),
                        'kelas_id' => $kelas->id,
                        'status' => $baru,
                        'keterangan' => $keterangan[$idMurid],
                        'diubah_oleh_id' => $pelaku->id,
                    ]);

                    continue;
                }

                $sama = $catatan->status === $baru && $catatan->keterangan === $keterangan[$idMurid] && $catatan->kelas_id === $kelas->id;

                if ($sama) {
                    continue;
                }

                if ($sudahTersimpan && $catatan->status !== $baru) {
                    $ubah[$idMurid] = ['lama' => $catatan->status->value, 'baru' => $baru->value];
                }

                // Hubungan ke pengajuan wali hanya dipertahankan selama statusnya tidak diubah.
                $catatan->update([
                    'kelas_id' => $kelas->id,
                    'status' => $baru,
                    'keterangan' => $keterangan[$idMurid],
                    'pengajuan_izin_id' => $catatan->status === $baru ? $catatan->pengajuan_izin_id : null,
                    'diubah_oleh_id' => $pelaku->id,
                ]);
            }

            $hitung = array_count_values(array_map(fn (StatusAbsensi $s): string => $s->value, $status));
            $this->catat->handle(
                AksiLog::AbsensiSimpan,
                ($sudahTersimpan ? 'mengoreksi' : 'menyimpan')." absensi kelas {$kelas->nama} tanggal {$hari->format('d/m/Y')}",
                $penanda,
                nilaiLama: $ubah === [] ? null : $this->kolomStatus($ubah, 'lama'),
                nilaiBaru: $ubah === [] ? null : $this->kolomStatus($ubah, 'baru'),
                dataTambahan: ['tanggal' => $hari->toDateString(), 'jumlah' => $hitung],
                pelaku: $pelaku,
            );

            return $penanda;
        });
    }

    /**
     * Status lama atau baru murid yang berubah, berkunci `murid_{id}` untuk dicatat di log.
     *
     * @param  array<int, array{lama: string, baru: string}>  $ubah
     * @return array<string, string>
     */
    private function kolomStatus(array $ubah, string $sisi): array
    {
        $hasil = [];

        foreach ($ubah as $idMurid => $u) {
            $hasil["murid_{$idMurid}"] = $u[$sisi];
        }

        return $hasil;
    }

    /**
     * Id murid Aktif yang ditempatkan di kelas pada tanggal itu.
     *
     * @return list<int>
     */
    public static function muridKelas(int $idKelas, Carbon $tanggal): array
    {
        return PenempatanKelas::query()
            ->where('kelas_id', $idKelas)
            ->berlakuPada($tanggal)
            ->whereHas('murid', fn ($m) => $m->where('status', StatusMurid::Aktif))
            ->pluck('murid_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * Kelas yang boleh diabsen pelaku pada tanggal itu, atau galat izin.
     */
    private function kelasBoleh(Akun $pelaku, int $idKelas, Carbon $hari): Kelas
    {
        $lingkup = $pelaku->lingkupIzin(Izin::AbsensiCatatKelas);

        if ($lingkup === null) {
            throw new AuthorizationException('Anda tidak berizin mencatat absensi kelas.');
        }

        $kelas = Kelas::query()->with('tahunAjaran')->find($idKelas);

        if ($kelas === null) {
            throw ValidationException::withMessages(['kelas_id' => 'Kelas tidak ditemukan.']);
        }

        if ($lingkup !== LingkupData::Semua && ! Kelas::query()->diampuOleh($pelaku, $hari)->whereKey($idKelas)->exists()) {
            throw ValidationException::withMessages(['kelas_id' => 'Hanya guru yang penugasannya berlaku pada tanggal itu yang dapat mengisi absensi kelas ini.']);
        }

        return $kelas;
    }
}
