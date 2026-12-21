<?php

namespace App\Actions\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Enums\Absensi\MetodeAbsen;
use App\Enums\Sistem\AksiLog;
use App\Models\Absensi\AbsensiPegawai;
use App\Models\Absensi\JenisKetidakhadiran;
use App\Models\Sistem\Akun;
use App\Support\Absensi\KalenderSekolah;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Koreksi absensi pegawai pada satu hari kerja (alur 10, Koreksi): menjadi Hadir, Tidak hadir dengan jenis, atau
 * catatannya dihapus. Hadir dipilih lewat keadaan Datang dan Pulang, sehingga jam hanya diketik untuk Terlambat dan
 * Pulang cepat (keputusan 154). Alasan wajib, nilai lama dan baru dicatat di log per pegawai, dan pemegang izin tidak
 * dapat mengoreksi dirinya sendiri.
 */
class KoreksiAbsensiPegawai
{
    public const HADIR = 'hadir';

    public const TIDAK_HADIR = 'tidak_hadir';

    public const KOSONG = 'kosong';

    public const TEPAT_WAKTU = 'tepat_waktu';

    public const TERLAMBAT = 'terlambat';

    public const SESUAI_JAM_PULANG = 'sesuai';

    public const PULANG_CEPAT = 'pulang_cepat';

    public const TIDAK_ABSEN_PULANG = 'tidak_absen_pulang';

    public function __construct(private CatatLog $catat, private KalenderSekolah $kalender, private TulisKetidakhadiran $tulis) {}

    /**
     * Menyimpan koreksi satu pegawai dari isian `keadaan`, `datang`, `jam_masuk`, `pulang`, `jam_pulang`,
     * `jenis_ketidakhadiran_id`, dan `alasan`.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, Akun $pegawai, Carbon $tanggal, array $data): void
    {
        $this->pastikanBoleh($pelaku, $pegawai);

        $isian = Validator::make($data, [
            'keadaan' => ['required', Rule::in([self::HADIR, self::TIDAK_HADIR, self::KOSONG])],
            'datang' => ['nullable', Rule::in([self::TEPAT_WAKTU, self::TERLAMBAT])],
            'jam_masuk' => ['required_if:datang,'.self::TERLAMBAT, 'nullable', 'date_format:H:i'],
            'pulang' => ['required_if:keadaan,'.self::HADIR, 'nullable', Rule::in([self::SESUAI_JAM_PULANG, self::PULANG_CEPAT, self::TIDAK_ABSEN_PULANG])],
            'jam_pulang' => ['required_if:pulang,'.self::PULANG_CEPAT, 'nullable', 'date_format:H:i'],
            'jenis_ketidakhadiran_id' => ['required_if:keadaan,'.self::TIDAK_HADIR, 'nullable', Rule::exists('jenis_ketidakhadiran', 'id')],
            'alasan' => ['required', 'string', 'max:255'],
        ], [
            'jam_masuk.required_if' => 'Jam masuk wajib diisi untuk Terlambat.',
            'pulang.required_if' => 'Pilih keadaan pulang.',
            'jam_pulang.required_if' => 'Jam pulang wajib diisi untuk Pulang cepat.',
            'jenis_ketidakhadiran_id.required_if' => 'Pilih jenis ketidakhadiran.',
            'alasan.required' => 'Alasan koreksi wajib diisi.',
        ], ['keadaan' => 'Keadaan', 'datang' => 'Datang', 'jam_masuk' => 'Jam masuk', 'pulang' => 'Pulang', 'jam_pulang' => 'Jam pulang', 'jenis_ketidakhadiran_id' => 'Jenis', 'alasan' => 'Alasan'])->validate();

        $this->pastikanHariKerja($tanggal);
        $alasan = trim((string) $isian['alasan']);

        DB::transaction(function () use ($pelaku, $pegawai, $tanggal, $isian, $alasan): void {
            $catatan = $this->kunciCatatan($pegawai, $tanggal);
            $lama = $catatan?->ringkasan();

            match ($isian['keadaan']) {
                self::KOSONG => $this->hapus($catatan),
                self::TIDAK_HADIR => $this->tulis->handle($pegawai, JenisKetidakhadiran::query()->findOrFail((int) $isian['jenis_ketidakhadiran_id']), $tanggal, $tanggal, $alasan, ['dikoreksi_oleh_id' => $pelaku->id]),
                default => $this->hadir($pelaku, $pegawai, $tanggal, $catatan, $isian, $alasan),
            };

            $this->catatLog($pelaku, $pegawai, $tanggal, $lama, $alasan);
        });
    }

    /**
     * Tandai Hadir untuk beberapa pegawai sekaligus pada satu tanggal, misalnya saat listrik mati (keputusan 154).
     * Hasilnya sama dengan koreksi Tepat waktu dan Sesuai jam pulang; pegawai yang sudah absen Masuk hanya dilengkapi
     * Pulang-nya, dan Pulang dibiarkan kosong jika jam pulang resmi hari ini belum lewat. Pegawai yang tercatat tidak
     * hadir dengan keterangan atau sudah lengkap dilewati. Satu transaksi, satu log per pegawai.
     *
     * @param  iterable<Akun>  $pegawai
     * @return array{ditandai: int, dilewati: list<string>}
     */
    public function tandaiHadir(Akun $pelaku, iterable $pegawai, Carbon $tanggal, string $alasan): array
    {
        $daftar = collect($pegawai)->values();

        foreach ($daftar as $satu) {
            $this->pastikanBoleh($pelaku, $satu);
        }

        $alasan = trim($alasan);

        if ($alasan === '') {
            throw ValidationException::withMessages(['alasan' => 'Alasan koreksi wajib diisi.']);
        }

        if (mb_strlen($alasan) > 255) {
            throw ValidationException::withMessages(['alasan' => 'Alasan paling banyak 255 karakter.']);
        }

        if ($daftar->isEmpty()) {
            throw ValidationException::withMessages(['alasan' => 'Pilih pegawai yang akan ditandai hadir.']);
        }

        $this->pastikanHariKerja($tanggal);

        return DB::transaction(function () use ($pelaku, $daftar, $tanggal, $alasan): array {
            $hasil = ['ditandai' => 0, 'dilewati' => []];

            foreach ($daftar as $satu) {
                $catatan = $this->kunciCatatan($satu, $tanggal);

                if ($catatan?->jenis_ketidakhadiran_id !== null || ($catatan?->jam_masuk !== null && $catatan->jam_pulang !== null)) {
                    $hasil['dilewati'][] = $satu->nama;

                    continue;
                }

                $lama = $catatan?->ringkasan();
                $pulangLewat = ! $this->diMasaDepan($tanggal, $this->resmi($catatan, $tanggal)['jam_pulang_resmi']);

                $this->hadir($pelaku, $satu, $tanggal, $catatan, [
                    'datang' => self::TEPAT_WAKTU,
                    'pulang' => $pulangLewat ? self::SESUAI_JAM_PULANG : self::TIDAK_ABSEN_PULANG,
                ], $alasan);

                $this->catatLog($pelaku, $satu, $tanggal, $lama, $alasan);
                $hasil['ditandai']++;
            }

            return $hasil;
        });
    }

    /**
     * Apakah Masuk pegawai pada catatan itu berasal dari kartu atau ponsel. Jam masuk asli dipertahankan saat koreksi.
     */
    public static function masukAsli(?AbsensiPegawai $catatan): bool
    {
        return $catatan?->jam_masuk !== null && in_array($catatan->metode_masuk, [MetodeAbsen::Kartu, MetodeAbsen::Ponsel], true);
    }

    /**
     * Izin koreksi, dan pemegang izin tidak mengoreksi dirinya sendiri.
     */
    private function pastikanBoleh(Akun $pelaku, Akun $pegawai): void
    {
        Gate::forUser($pelaku)->authorize('absensi_pegawai.koreksi');

        if ($pegawai->id === $pelaku->id) {
            throw new AuthorizationException('Absensi sendiri dikoreksi oleh pemegang izin lain.');
        }
    }

    /**
     * Koreksi hanya pada hari kerja pegawai.
     */
    private function pastikanHariKerja(Carbon $tanggal): void
    {
        if (! $this->kalender->hariKerja($tanggal)) {
            throw ValidationException::withMessages(['keadaan' => 'Tanggal itu bukan hari kerja.']);
        }
    }

    /**
     * Mengunci akun pegawai agar koreksi dan absen yang bersamaan tidak bertabrakan, lalu membaca catatannya.
     */
    private function kunciCatatan(Akun $pegawai, Carbon $tanggal): ?AbsensiPegawai
    {
        Akun::query()->whereKey($pegawai->id)->lockForUpdate()->first();

        return AbsensiPegawai::query()->where('akun_id', $pegawai->id)->whereDate('tanggal', $tanggal)->first();
    }

    /**
     * Jam resmi dan toleransi yang berlaku: salinan di catatan jika ada, selain itu dari pengaturan saat ini.
     *
     * @return array{jam_masuk_resmi: string, jam_pulang_resmi: string, toleransi_menit: int}
     */
    private function resmi(?AbsensiPegawai $catatan, Carbon $tanggal): array
    {
        if ($catatan?->jam_masuk_resmi !== null && $catatan->jam_pulang_resmi !== null) {
            return ['jam_masuk_resmi' => $catatan->jam_masuk_resmi, 'jam_pulang_resmi' => $catatan->jam_pulang_resmi, 'toleransi_menit' => $catatan->toleransi_menit];
        }

        return $this->kalender->salinanResmi($tanggal);
    }

    /**
     * Apakah jam pada tanggal itu belum terjadi.
     */
    private function diMasaDepan(Carbon $tanggal, string $jam): bool
    {
        return Carbon::parse($tanggal->toDateString().' '.$jam)->gt(now());
    }

    /**
     * Menghapus catatan hari itu, sehingga kembali menjadi Tanpa keterangan atau Belum absen.
     */
    private function hapus(?AbsensiPegawai $catatan): void
    {
        if ($catatan === null) {
            throw ValidationException::withMessages(['keadaan' => 'Belum ada catatan pada tanggal itu.']);
        }

        $catatan->delete();
    }

    /**
     * Menyimpan keadaan Hadir dari pilihan Datang dan Pulang. Tepat waktu dan Sesuai jam pulang memakai jam resmi;
     * jam yang diketik untuk Terlambat dan Pulang cepat harus memang lewat dari toleransi. Jam masuk dari kartu atau
     * ponsel dipertahankan, dan data lokasi dipertahankan hanya jika jamnya tidak berubah.
     *
     * @param  array<string, mixed>  $isian
     */
    private function hadir(Akun $pelaku, Akun $pegawai, Carbon $tanggal, ?AbsensiPegawai $catatan, array $isian, string $alasan): void
    {
        $resmi = $this->resmi($catatan, $tanggal);
        $toleransi = $resmi['toleransi_menit'];
        $datang = $isian['datang'] ?? null;
        $pilihanPulang = $isian['pulang'] ?? null;

        if (self::masukAsli($catatan)) {
            $masuk = (string) $catatan?->jam_masuk;
        } elseif ($datang === self::TERLAMBAT) {
            $masuk = $isian['jam_masuk'].':00';

            if (AbsensiPegawai::menit($masuk) - AbsensiPegawai::menit($resmi['jam_masuk_resmi']) <= $toleransi) {
                throw ValidationException::withMessages(['jam_masuk' => 'Jam masuk '.AbsensiPegawai::jam($masuk)." masih dalam toleransi {$toleransi} menit. Pilih Tepat waktu."]);
            }
        } elseif ($datang === self::TEPAT_WAKTU) {
            $masuk = $resmi['jam_masuk_resmi'];
        } else {
            throw ValidationException::withMessages(['datang' => 'Pilih keadaan datang.']);
        }

        $pulang = match ($pilihanPulang) {
            self::SESUAI_JAM_PULANG => $resmi['jam_pulang_resmi'],
            self::PULANG_CEPAT => $isian['jam_pulang'].':00',
            default => null,
        };

        if ($pilihanPulang === self::PULANG_CEPAT && AbsensiPegawai::menit($resmi['jam_pulang_resmi']) - AbsensiPegawai::menit((string) $pulang) <= $toleransi) {
            throw ValidationException::withMessages(['jam_pulang' => 'Jam pulang '.AbsensiPegawai::jam($pulang)." masih dalam toleransi {$toleransi} menit. Pilih Sesuai jam pulang."]);
        }

        if ($pulang !== null && AbsensiPegawai::menit($pulang) <= AbsensiPegawai::menit($masuk)) {
            throw ValidationException::withMessages(['jam_pulang' => 'Jam pulang harus sesudah jam masuk.']);
        }

        if ($this->diMasaDepan($tanggal, $masuk)) {
            throw ValidationException::withMessages([$datang === self::TERLAMBAT ? 'jam_masuk' : 'datang' => 'Jam masuk tidak boleh di masa depan.']);
        }

        if ($pulang !== null && $this->diMasaDepan($tanggal, $pulang)) {
            throw ValidationException::withMessages($pilihanPulang === self::SESUAI_JAM_PULANG
                ? ['pulang' => 'Jam pulang resmi hari ini belum lewat.']
                : ['jam_pulang' => 'Jam pulang tidak boleh di masa depan.']);
        }

        $kolom = [
            'jam_masuk' => $masuk,
            'jam_pulang' => $pulang,
            'jenis_ketidakhadiran_id' => null,
            'pengajuan_ketidakhadiran_id' => null,
            'keterangan' => $alasan,
            'dikoreksi_oleh_id' => $pelaku->id,
        ];

        foreach (['masuk', 'pulang'] as $arah) {
            if ($catatan?->getAttribute("jam_{$arah}") !== $kolom["jam_{$arah}"]) {
                $kolom += ["titik_{$arah}_id" => null, "jarak_{$arah}" => null, "akurasi_{$arah}" => null, "metode_{$arah}" => $kolom["jam_{$arah}"] === null ? null : MetodeAbsen::Koreksi->value];
            }
        }

        if ($catatan === null) {
            AbsensiPegawai::query()->create($kolom + $resmi + ['akun_id' => $pegawai->id, 'tanggal' => $tanggal->toDateString()]);

            return;
        }

        $catatan->update($kolom);
    }

    /**
     * Mencatat nilai lama dan baru satu pegawai di log aktivitas.
     *
     * @param  array<string, mixed>|null  $lama
     */
    private function catatLog(Akun $pelaku, Akun $pegawai, Carbon $tanggal, ?array $lama, string $alasan): void
    {
        $baru = AbsensiPegawai::query()->where('akun_id', $pegawai->id)->whereDate('tanggal', $tanggal)->first();

        $this->catat->handle(
            AksiLog::AbsensiPegawaiKoreksi,
            "mengoreksi absensi {$pegawai->nama} tanggal ".$tanggal->format('d/m/Y'),
            $baru ?? $pegawai,
            nilaiLama: $lama,
            nilaiBaru: $baru?->ringkasan(),
            dataTambahan: ['alasan' => $alasan, 'tanggal' => $tanggal->toDateString()],
            pelaku: $pelaku,
        );
    }
}
