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
 * Koreksi absensi satu pegawai pada satu hari kerja (alur 10, Koreksi): menjadi Hadir dengan jam, Tidak hadir dengan
 * jenis, atau catatannya dihapus. Alasan wajib, nilai lama dan baru dicatat di log, dan pemegang izin tidak dapat
 * mengoreksi dirinya sendiri.
 */
class KoreksiAbsensiPegawai
{
    public const HADIR = 'hadir';

    public const TIDAK_HADIR = 'tidak_hadir';

    public const KOSONG = 'kosong';

    public function __construct(private CatatLog $catat, private KalenderSekolah $kalender, private TulisKetidakhadiran $tulis) {}

    /**
     * Menyimpan koreksi dari isian `keadaan`, `jam_masuk`, `jam_pulang`, `jenis_ketidakhadiran_id`, dan `alasan`.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, Akun $pegawai, Carbon $tanggal, array $data): void
    {
        Gate::forUser($pelaku)->authorize('absensi_pegawai.koreksi');

        if ($pegawai->id === $pelaku->id) {
            throw new AuthorizationException('Absensi sendiri dikoreksi oleh pemegang izin lain.');
        }

        $isian = Validator::make($data, [
            'keadaan' => ['required', Rule::in([self::HADIR, self::TIDAK_HADIR, self::KOSONG])],
            'jam_masuk' => ['required_if:keadaan,'.self::HADIR, 'nullable', 'date_format:H:i'],
            'jam_pulang' => ['nullable', 'date_format:H:i', 'after:jam_masuk'],
            'jenis_ketidakhadiran_id' => ['required_if:keadaan,'.self::TIDAK_HADIR, 'nullable', Rule::exists('jenis_ketidakhadiran', 'id')],
            'alasan' => ['required', 'string', 'max:255'],
        ], [
            'jam_masuk.required_if' => 'Jam masuk wajib diisi.',
            'jam_pulang.after' => 'Jam pulang harus sesudah jam masuk.',
            'jenis_ketidakhadiran_id.required_if' => 'Pilih jenis ketidakhadiran.',
            'alasan.required' => 'Alasan koreksi wajib diisi.',
        ], ['keadaan' => 'Keadaan', 'jam_masuk' => 'Jam masuk', 'jam_pulang' => 'Jam pulang', 'jenis_ketidakhadiran_id' => 'Jenis', 'alasan' => 'Alasan'])->validate();

        if (! $this->kalender->hariKerja($tanggal)) {
            throw ValidationException::withMessages(['keadaan' => 'Tanggal itu bukan hari kerja.']);
        }

        if ($isian['keadaan'] === self::HADIR) {
            $this->pastikanTidakDiMasaDepan($tanggal, $isian['jam_pulang'] ?? $isian['jam_masuk']);
        }

        $alasan = trim((string) $isian['alasan']);

        DB::transaction(function () use ($pelaku, $pegawai, $tanggal, $isian, $alasan): void {
            Akun::query()->whereKey($pegawai->id)->lockForUpdate()->first();

            $catatan = AbsensiPegawai::query()->where('akun_id', $pegawai->id)->whereDate('tanggal', $tanggal)->first();
            $lama = $catatan?->ringkasan();

            match ($isian['keadaan']) {
                self::KOSONG => $this->hapus($catatan),
                self::TIDAK_HADIR => $this->tulis->handle($pegawai, JenisKetidakhadiran::query()->findOrFail((int) $isian['jenis_ketidakhadiran_id']), $tanggal, $tanggal, $alasan, ['dikoreksi_oleh_id' => $pelaku->id]),
                default => $this->hadir($pelaku, $pegawai, $tanggal, $catatan, $isian['jam_masuk'], $isian['jam_pulang'] ?? null, $alasan),
            };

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
        });
    }

    /**
     * Jam Hadir tidak boleh pada tanggal atau jam yang belum terjadi.
     */
    private function pastikanTidakDiMasaDepan(Carbon $tanggal, string $jamTerakhir): void
    {
        if (Carbon::parse($tanggal->toDateString().' '.$jamTerakhir)->gt(now())) {
            throw ValidationException::withMessages(['jam_masuk' => 'Jam hadir tidak boleh di masa depan.']);
        }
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
     * Menyimpan keadaan Hadir. Data lokasi dipertahankan hanya jika jamnya tidak berubah.
     */
    private function hadir(Akun $pelaku, Akun $pegawai, Carbon $tanggal, ?AbsensiPegawai $catatan, string $masuk, ?string $pulang, string $alasan): void
    {
        $kolom = [
            'jam_masuk' => $masuk.':00',
            'jam_pulang' => $pulang === null ? null : $pulang.':00',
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
            $resmi = $this->kalender->jamKerja($tanggal);
            AbsensiPegawai::query()->create($kolom + [
                'akun_id' => $pegawai->id,
                'tanggal' => $tanggal->toDateString(),
                'jam_masuk_resmi' => $resmi['masuk'].':00',
                'jam_pulang_resmi' => $resmi['pulang'].':00',
            ]);

            return;
        }

        $catatan->update($kolom);
    }
}
