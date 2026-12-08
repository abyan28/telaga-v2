<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pengaturan as BarisPengaturan;
use App\Support\Pengaturan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan pengaturan sistem (docs/database.md, tabel pengaturan). Hanya pemegang izin
 * pengaturan.ubah (bawaannya Admin). Perubahan dicatat di log, dan cache dihapus agar langsung terlihat.
 */
class SimpanPengaturan
{
    public function __construct(private CatatLog $catat, private Pengaturan $pengaturan) {}

    /**
     * Menyimpan beberapa pengaturan sekaligus.
     *
     * @param  array<string, mixed>  $nilai  kunci pengaturan => nilai baru. Nilai kosong (null, teks kosong,
     *                                       daftar kosong) mengembalikan pengaturan itu ke nilai bawaan.
     *
     * @throws ValidationException jika ada kunci yang tidak dikenal atau isian yang tidak sah
     */
    public function handle(Akun $pelaku, array $nilai): void
    {
        Gate::forUser($pelaku)->authorize('pengaturan.ubah');

        $this->simpan($pelaku, $nilai);
    }

    /**
     * Menyimpan jam kerja pegawai per hari (alur 10). Izinnya terpisah dari pengaturan lain: `absensi_pegawai.atur`.
     * Jam pulang harus sesudah jam masuk.
     *
     * @param  array<string, array{masuk?: string|null, pulang?: string|null}>  $jamPerHari
     */
    public function jamKerja(Akun $pelaku, array $jamPerHari): void
    {
        Gate::forUser($pelaku)->authorize('absensi_pegawai.atur');

        $bersih = [];

        foreach ($jamPerHari as $hari => $jam) {
            if (! in_array($hari, KunciPengaturan::HARI, true)) {
                throw ValidationException::withMessages(['jam_kerja' => "Hari \"{$hari}\" tidak dikenal."]);
            }

            $masuk = substr((string) ($jam['masuk'] ?? ''), 0, 5);
            $pulang = substr((string) ($jam['pulang'] ?? ''), 0, 5);

            if ($masuk === '' || $pulang === '') {
                throw ValidationException::withMessages(['jam_kerja' => 'Jam masuk dan jam pulang '.ucfirst($hari).' wajib diisi.']);
            }

            if ($pulang <= $masuk) {
                throw ValidationException::withMessages(['jam_kerja' => 'Jam pulang '.ucfirst($hari).' harus sesudah jam masuk.']);
            }

            $bersih[$hari] = ['masuk' => $masuk, 'pulang' => $pulang];
        }

        $this->simpan($pelaku, [KunciPengaturan::JamKerja->value => array_merge((array) $this->pengaturan->tersimpan(KunciPengaturan::JamKerja), $bersih)]);
    }

    /**
     * Menyimpan isi landing page (alur 13). Izinnya `situs.kelola`, bukan `pengaturan.ubah`, dan hanya kunci
     * milik situs web yang diterima. Baris daftar yang kosong dibuang sebelum diperiksa.
     *
     * @param  array<string, mixed>  $nilai
     */
    public function isiSitus(Akun $pelaku, array $nilai): void
    {
        Gate::forUser($pelaku)->authorize('situs.kelola');

        $asing = array_diff(array_keys($nilai), array_column(self::kunciSitus(), 'value'));

        if ($asing !== []) {
            throw ValidationException::withMessages(['pengaturan' => 'Pengaturan "'.reset($asing).'" bukan bagian situs web.']);
        }

        $this->simpan($pelaku, array_map($this->buangBarisKosong(...), $nilai));
    }

    /**
     * Pengaturan yang boleh diisi dari halaman Isi Halaman. Foto pembuka dan karya anak punya action sendiri.
     *
     * @return list<KunciPengaturan>
     */
    public static function kunciSitus(): array
    {
        return [
            KunciPengaturan::SitusJudul, KunciPengaturan::SitusKataBerganti, KunciPengaturan::SitusPengantar,
            KunciPengaturan::SitusFakta, KunciPengaturan::SitusProfil, KunciPengaturan::SitusVisi, KunciPengaturan::SitusMisi,
            KunciPengaturan::SitusTanyaJawabPpdb, KunciPengaturan::SitusPpdbBerikutnya,
            KunciPengaturan::KontakTelepon, KunciPengaturan::KontakWhatsapp, KunciPengaturan::KontakEmail,
            KunciPengaturan::KontakJamLayanan, KunciPengaturan::TitikPeta,
        ];
    }

    /**
     * Membuang baris kosong dari daftar (kata, misi, fakta, tanya jawab) dan menomori ulang. Isian lain dibiarkan.
     */
    private function buangBarisKosong(mixed $isi): mixed
    {
        if (! is_array($isi) || array_key_exists('lintang', $isi)) {
            return $isi;
        }

        return array_values(array_filter($isi, fn (mixed $baris): bool => $this->rapikan($baris) !== null));
    }

    /**
     * Memeriksa, menyimpan, dan mencatat. Izin sudah diperiksa pemanggilnya.
     *
     * @param  array<string, mixed>  $nilai
     */
    private function simpan(Akun $pelaku, array $nilai): void
    {
        $bersih = $this->periksa($nilai);
        $kodeKelompok = (string) Str::uuid();
        $logoLama = null;

        DB::transaction(function () use ($pelaku, $bersih, $kodeKelompok, &$logoLama) {
            foreach ($bersih as $kunci => $baru) {
                $kunciEnum = KunciPengaturan::from($kunci);
                $baris = BarisPengaturan::query()->where('kunci', $kunci)->lockForUpdate()->first();
                $lama = $baris?->nilai;

                if ($lama === $baru) {
                    continue;
                }

                $tersimpan = BarisPengaturan::query()->updateOrCreate(['kunci' => $kunci], ['nilai' => $baru]);

                if ($kunciEnum === KunciPengaturan::Logo && is_string($lama) && $lama !== '') {
                    $logoLama = $lama;
                }

                $this->catat->handle(
                    AksiLog::Ubah,
                    'mengubah pengaturan '.mb_strtolower($kunciEnum->label()),
                    $tersimpan,
                    nilaiLama: [$kunci => $lama],
                    nilaiBaru: [$kunci => $baru],
                    pelaku: $pelaku,
                    kodeKelompok: $kodeKelompok,
                );
            }
        });

        $this->pengaturan->lupakan();

        // Logo lama dihapus dari disk hanya setelah perubahan tersimpan (arsi 5).
        if ($logoLama !== null) {
            Storage::disk('public')->delete($logoLama);
        }
    }

    /**
     * Memeriksa kunci dan isian. Nilai kosong menjadi null (kembali ke bawaan). Teks dirapikan spasinya.
     *
     * @param  array<string, mixed>  $nilai
     * @return array<string, mixed>
     */
    private function periksa(array $nilai): array
    {
        $aturan = [];
        $nama = [];
        $bersih = [];

        foreach ($nilai as $kunci => $isi) {
            $kunciEnum = KunciPengaturan::tryFrom((string) $kunci);

            if ($kunciEnum === null) {
                throw ValidationException::withMessages(['pengaturan' => "Pengaturan \"{$kunci}\" tidak dikenal."]);
            }

            $isi = $this->rapikan($isi);
            $bersih[$kunciEnum->value] = $isi;

            if ($isi === null) {
                continue;
            }

            foreach ($kunciEnum->aturan() as $bagian => $daftar) {
                $jalur = $bagian === '' ? $kunciEnum->value : "{$kunciEnum->value}.{$bagian}";
                $aturan[$jalur] = $daftar;
                $nama[$jalur] = trim(str_replace(['*.', '*'], '', $bagian).' '.mb_strtolower($kunciEnum->label()));
            }
        }

        Validator::make($bersih, $aturan, [
            KunciPengaturan::FormatNomorSurat->value.'.regex' => 'Format nomor surat wajib memuat {urut}, {bulan}, dan {tahun}, agar nomor tidak ganda.',
        ], $nama)->validate();

        // Isian dari formulir berupa teks. Angka disimpan sebagai angka agar sama dengan nilai bawaannya.
        foreach ($bersih as $kunci => $isi) {
            if ($isi !== null) {
                $bersih[$kunci] = $this->sesuaikanTipe($isi, KunciPengaturan::from($kunci)->aturan(), '');
            }
        }

        return $bersih;
    }

    /**
     * Mengubah teks angka menjadi angka, mengikuti aturan integer atau numeric pada jalurnya.
     *
     * @param  array<string, list<mixed>>  $aturan
     */
    private function sesuaikanTipe(mixed $isi, array $aturan, string $jalur): mixed
    {
        if (is_array($isi)) {
            foreach ($isi as $kunci => $bagian) {
                $isi[$kunci] = $this->sesuaikanTipe($bagian, $aturan, $jalur === '' ? (string) $kunci : "{$jalur}.{$kunci}");
            }

            return $isi;
        }

        if (is_string($isi) && is_numeric($isi)) {
            foreach ($aturan as $pola => $daftar) {
                if (preg_match('/^'.str_replace('\*', '[^.]+', preg_quote($pola, '/')).'$/', $jalur) !== 1) {
                    continue;
                }

                if (in_array('integer', $daftar, true)) {
                    return (int) $isi;
                }

                if (in_array('numeric', $daftar, true)) {
                    return $isi + 0;
                }
            }
        }

        return $isi;
    }

    /**
     * Teks dirapikan spasinya. Teks atau daftar yang kosong menjadi null.
     */
    private function rapikan(mixed $isi): mixed
    {
        if (is_string($isi)) {
            $isi = trim($isi);

            return $isi === '' ? null : $isi;
        }

        if (is_array($isi)) {
            $isi = array_map(fn ($bagian) => $this->rapikan($bagian), $isi);

            return array_filter($isi, fn ($bagian) => $bagian !== null) === [] ? null : $isi;
        }

        return $isi;
    }
}
