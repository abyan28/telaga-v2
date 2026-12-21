<?php

namespace App\Actions\Sistem;

use App\Actions\Beranda\SimpanFotoKartu;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pengaturan as BarisPengaturan;
use App\Support\Pengaturan;
use App\Support\Teks\HurufKapital;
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
     * Menyimpan jam kerja pegawai per hari dan toleransinya (alur 10). Izinnya terpisah dari pengaturan lain:
     * `absensi_pegawai.atur`. Jam pulang harus sesudah jam masuk. Toleransi null berarti tidak diubah.
     *
     * @param  array<string, array{masuk?: string|null, pulang?: string|null}>  $jamPerHari
     */
    public function jamKerja(Akun $pelaku, array $jamPerHari, mixed $toleransi = null): void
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

        $nilai = [KunciPengaturan::JamKerja->value => array_merge((array) $this->pengaturan->tersimpan(KunciPengaturan::JamKerja), $bersih)];

        if ($toleransi !== null && $toleransi !== '') {
            $nilai[KunciPengaturan::ToleransiTelat->value] = $toleransi;
        }

        $this->simpan($pelaku, $nilai);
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
            throw ValidationException::withMessages(['pengaturan' => 'Pengaturan "'.reset($asing).'" bukan bagian situs sekolah.']);
        }

        foreach ($nilai as $kunci => $isi) {
            $nilai[$kunci] = $this->buangBarisKosong(KunciPengaturan::from($kunci), $isi);
        }

        $this->simpan($pelaku, $nilai);
    }

    /**
     * Isian halaman Isi Halaman yang belum disimpan, dirapikan seperti saat disimpan tetapi tanpa diperiksa,
     * untuk pratinjau.
     *
     * @param  array<string, mixed>  $nilai
     * @return array<string, mixed>
     */
    public function rapikanDraf(array $nilai): array
    {
        $draf = [];

        foreach (self::kunciSitus() as $kunci) {
            if (array_key_exists($kunci->value, $nilai)) {
                $draf[$kunci->value] = $this->rapikan($this->buangBarisKosong($kunci, $nilai[$kunci->value]));
            }
        }

        return $draf;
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
            KunciPengaturan::SitusJudulBagian, KunciPengaturan::SitusProgramKelas, KunciPengaturan::SitusKegiatan,
            KunciPengaturan::SitusJadwalHarian, KunciPengaturan::SitusPembiasaan, KunciPengaturan::SitusFasilitas,
            KunciPengaturan::KontakWhatsapp, KunciPengaturan::KontakEmail,
            KunciPengaturan::KontakJamLayanan, KunciPengaturan::MedsosInstagram, KunciPengaturan::MedsosFacebook,
            KunciPengaturan::MedsosYoutube, KunciPengaturan::TitikPeta,
        ];
    }

    /**
     * Membuang baris kosong dari daftar (kata, misi, fakta, tanya jawab, dan daftar situs lain) lalu menomori ulang.
     * Judul bagian hanya dibuang isian kosongnya, butir program kelas yang kosong ikut dibuang, dan jam jadwal
     * dipotong menjadi jam dan menit. Isian lain dibiarkan.
     */
    private function buangBarisKosong(KunciPengaturan $kunci, mixed $isi): mixed
    {
        if (! is_array($isi) || $kunci === KunciPengaturan::TitikPeta) {
            return $isi;
        }

        if ($kunci === KunciPengaturan::SitusJudulBagian) {
            return array_filter(array_map(
                fn (mixed $bagian): mixed => is_array($bagian) ? array_filter($bagian, fn (mixed $teks): bool => $this->rapikan($teks) !== null) : $bagian,
                $isi,
            ), fn (mixed $bagian): bool => $this->rapikan($bagian) !== null);
        }

        $daftar = array_values(array_filter($isi, fn (mixed $baris): bool => $this->rapikan($baris) !== null));

        return array_map(function (mixed $baris) use ($kunci): mixed {
            if ($kunci === KunciPengaturan::SitusProgramKelas && is_array($baris) && is_array($baris['poin'] ?? null)) {
                $baris['poin'] = array_values(array_filter($baris['poin'], fn (mixed $butir): bool => $this->rapikan($butir) !== null));
            }

            if ($kunci === KunciPengaturan::SitusJadwalHarian && is_array($baris) && is_string($baris['jam'] ?? null)) {
                $baris['jam'] = substr(trim($baris['jam']), 0, 5);
            }

            return $baris;
        }, $daftar);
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
        $fotoKartuLepas = [];

        DB::transaction(function () use ($pelaku, $bersih, $kodeKelompok, &$logoLama, &$fotoKartuLepas) {
            foreach ($bersih as $kunci => $baru) {
                $kunciEnum = KunciPengaturan::from($kunci);
                $baris = BarisPengaturan::query()->where('kunci', $kunci)->lockForUpdate()->first();
                $lama = $baris?->nilai;

                if ($lama === $baru) {
                    continue;
                }

                $tersimpan = BarisPengaturan::query()->updateOrCreate(['kunci' => $kunci], ['nilai' => $baru]);

                if (in_array($kunciEnum, [KunciPengaturan::SitusPembiasaan, KunciPengaturan::SitusFasilitas], true)) {
                    $fotoKartuLepas = [...$fotoKartuLepas, ...array_diff(self::fotoKartu($lama), self::fotoKartu($baru))];
                }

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

        // Foto kartu yang tidak dipakai lagi (kartu dihapus atau kembali ke ilustrasi bawaan) ikut dihapus dari disk.
        foreach ($fotoKartuLepas as $lokasi) {
            Storage::disk('public')->delete($lokasi);
        }
    }

    /**
     * Lokasi foto sendiri yang dipakai daftar kartu Pembiasaan Islami atau Fasilitas. Hanya lokasi berpola sah yang dihitung.
     *
     * @return list<string>
     */
    private static function fotoKartu(mixed $daftar): array
    {
        if (! is_array($daftar)) {
            return [];
        }

        $lokasi = array_map(fn (mixed $kartu): mixed => is_array($kartu) ? ($kartu['foto'] ?? null) : null, $daftar);

        return array_values(array_filter($lokasi, fn (mixed $satu): bool => is_string($satu) && preg_match(SimpanFotoKartu::POLA_LOKASI, $satu) === 1));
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

            if (is_string($isi) && in_array($kunciEnum, [KunciPengaturan::NamaSekolah, KunciPengaturan::Alamat, KunciPengaturan::JabatanPenandaSurat], true)) {
                $isi = HurufKapital::rapikan($isi);
            }

            $bersih[$kunciEnum->value] = $isi;

            if ($isi === null) {
                if ($kunciEnum->wajib()) {
                    throw ValidationException::withMessages([$kunciEnum->value => "{$kunciEnum->label()} wajib diisi."]);
                }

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

        $batas = $bersih[KunciPengaturan::BatasPindahanKelompokB->value] ?? null;

        // Tahun biasa dipakai, agar 29 Februari juga ditolak: batas ini berulang setiap tahun.
        if (is_array($batas) && ! checkdate((int) $batas['bulan'], (int) $batas['hari'], 2001)) {
            throw ValidationException::withMessages([KunciPengaturan::BatasPindahanKelompokB->value.'.hari' => 'Tanggal itu tidak ada pada bulan yang dipilih.']);
        }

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
