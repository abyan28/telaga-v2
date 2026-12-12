<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Sistem\AturanIsianAkun;
use App\Enums\Kesiswaan\TingkatWilayah;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Wilayah;
use App\Models\Sistem\Akun;
use App\Support\Impor\KolomImporMurid;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * Memeriksa isi berkas impor murid tanpa menyimpan apa pun (spec 2.5). Setiap baris menghasilkan isian siap simpan,
 * daftar kesalahan (memblokir simpan), dan daftar peringatan (tidak memblokir). Pesan diawali "Baris N: ".
 * Aturan isiannya sama dengan SimpanMurid lewat AturanIsianMurid.
 */
class PeriksaImporMurid
{
    /** Awalan nama wilayah yang diabaikan saat mencocokkan, misalnya "Kec. Cibitung". */
    private const AWALAN_WILAYAH = '/^(kecamatan|kec\.?|kabupaten|kab\.?|kota|kelurahan|kel\.?|desa)\s+/iu';

    /**
     * Nama wilayah yang sudah dibaca selama satu pemeriksaan, menurut kodenya.
     *
     * @var array<string, string|null>
     */
    private array $namaWilayahSimpan = [];

    /**
     * Memeriksa semua baris untuk satu tahun ajaran penempatan.
     *
     * @param  list<array{nomor: int, nilai: array<string, string|null>}>  $baris  keluaran PembacaMurid
     * @return array{baris: list<array{nomor: int, nama: string, isian: array<string, mixed>, kelas: string|null, kelas_id: int|null, wali: array{nama: string, email: string, no_hp: string}|null, kesalahan: list<string>, peringatan: list<string>}>, jumlah_kesalahan: int, jumlah_peringatan: int}
     */
    public function handle(Akun $pelaku, TahunAjaran $tahun, array $baris): array
    {
        Gate::forUser($pelaku)->authorize('murid.impor');

        $kelas = Kelas::query()->where('tahun_ajaran_id', $tahun->id)->pluck('id', 'nama')->mapWithKeys(fn ($id, $nama) => [mb_strtolower($nama) => $id])->all();
        /** @var array<string, array<string, int>> $terlihat */
        $terlihat = ['nik' => [], 'nisn' => [], 'nis' => []];
        $hasil = [];
        $kesalahan = 0;
        $peringatan = 0;

        foreach ($baris as $satu) {
            $periksa = $this->periksaBaris($satu['nomor'], $satu['nilai'], $tahun, $kelas, $terlihat);
            $kesalahan += count($periksa['kesalahan']);
            $peringatan += count($periksa['peringatan']);
            $hasil[] = $periksa;
        }

        return ['baris' => $hasil, 'jumlah_kesalahan' => $kesalahan, 'jumlah_peringatan' => $peringatan];
    }

    /**
     * Memeriksa satu baris.
     *
     * @param  array<string, string|null>  $nilai
     * @param  array<string, int>  $kelas  nama kelas huruf kecil => id
     * @param  array<string, array<string, int>>  $terlihat  nomor baris pertama pemakai tiap nilai
     * @return array{nomor: int, nama: string, isian: array<string, mixed>, kelas: string|null, kelas_id: int|null, wali: array{nama: string, email: string, no_hp: string}|null, kesalahan: list<string>, peringatan: list<string>}
     */
    private function periksaBaris(int $nomor, array $nilai, TahunAjaran $tahun, array $kelas, array &$terlihat): array
    {
        $kesalahan = [];
        $peringatan = [];
        $mentah = [];
        // Kolom yang isinya tidak dikenal sudah punya pesan sendiri, jadi pesan validator untuk kolom itu dilewati.
        $gagalDibaca = [];

        foreach (KolomImporMurid::semua() as $kolom) {
            $teks = $nilai[$kolom['kunci']] ?? null;
            $jumlahSebelum = count($kesalahan);
            $mentah[$kolom['kunci']] = $this->ubah($kolom, $teks, $kesalahan);

            if (count($kesalahan) > $jumlahSebelum) {
                $gagalDibaca[] = $kolom['kunci'];
            }
        }

        $kelasId = null;
        $namaKelas = $mentah[KolomImporMurid::KELAS] ?? null;

        if ($namaKelas === null) {
            $kesalahan[] = 'Kelas wajib diisi.';
        } elseif (! isset($kelas[mb_strtolower((string) $namaKelas)])) {
            $kesalahan[] = "Kelas \"{$namaKelas}\" tidak ada di tahun ajaran {$tahun->nama}.";
        } else {
            $kelasId = $kelas[mb_strtolower((string) $namaKelas)];
        }

        [$kodeWilayah, $kodePosWilayah, $pesanWilayah] = $this->cocokkanWilayah(
            $mentah[KolomImporMurid::DESA] ?? null,
            $mentah[KolomImporMurid::KECAMATAN] ?? null,
            $mentah[KolomImporMurid::KABUPATEN] ?? null,
        );

        if ($pesanWilayah !== null) {
            $peringatan[] = $pesanWilayah;
        }

        $mentah['kode_wilayah'] = $kodeWilayah;
        $mentah['kode_pos'] ??= $kodePosWilayah;
        // Kolom Nama Wali dan Nomor HP Wali di template adalah data akun wali, bukan data wali di tabel murid (spec 4A.2).
        $isian = AturanIsianMurid::bakukan(array_diff_key($mentah, array_flip([KolomImporMurid::WALI_NAMA, KolomImporMurid::WALI_NO_HP])));

        $penguji = Validator::make(
            $isian + ['tanggal_aktif' => $mentah[KolomImporMurid::TANGGAL_AKTIF] ?? null],
            AturanIsianMurid::aturan(null, $isian) + ['tanggal_aktif' => ['nullable', 'date']],
            AturanIsianMurid::pesan() + ['tanggal_aktif.date' => 'Tanggal aktif tidak sah.'],
            AturanIsianMurid::namaIsian() + ['tanggal_aktif' => 'tanggal aktif'],
        );

        foreach ($penguji->errors()->messages() as $isianGagal => $pesanIsian) {
            if (! in_array($isianGagal, $gagalDibaca, true)) {
                array_push($kesalahan, ...$pesanIsian);
            }
        }

        foreach (['nik' => 'NIK', 'nisn' => 'NISN', 'nis' => 'NIS'] as $kolom => $nama) {
            $isi = $isian[$kolom] ?? null;

            if ($isi === null) {
                continue;
            }

            // Kunci diberi awalan agar angka tidak berubah menjadi kunci bilangan bulat.
            $kunci = 'k'.$isi;

            if (isset($terlihat[$kolom][$kunci])) {
                $kesalahan[] = "{$nama} {$isi} sama dengan baris {$terlihat[$kolom][$kunci]}.";
            } else {
                $terlihat[$kolom][$kunci] = $nomor;
            }
        }

        $isian['tanggal_aktif'] = $mentah[KolomImporMurid::TANGGAL_AKTIF] ?? CarbonImmutable::today()->toDateString();
        $wali = $this->periksaWali($mentah, $kesalahan, $peringatan);

        return [
            'nomor' => $nomor,
            'nama' => (string) ($isian['nama_lengkap'] ?? ''),
            'isian' => $isian,
            'kelas' => $namaKelas === null ? null : (string) $namaKelas,
            'kelas_id' => $kelasId,
            'wali' => $wali,
            'kesalahan' => array_map(fn (string $pesan): string => "Baris {$nomor}: {$pesan}", array_values(array_unique($kesalahan))),
            'peringatan' => array_map(fn (string $pesan): string => "Baris {$nomor}: {$pesan}", $peringatan),
        ];
    }

    /**
     * Mengubah teks sel menjadi nilai simpan menurut jenis kolomnya. Pilihan menjadi kode enum, ya/tidak menjadi
     * boolean, dan tanggal menjadi Y-m-d. Nilai yang tidak dikenal menambah kesalahan dan menjadi null.
     *
     * @param  array{kunci: string, judul: string, tipe: string, enum?: class-string, wajib?: bool, contoh: string}  $kolom
     * @param  list<string>  $kesalahan
     */
    private function ubah(array $kolom, ?string $teks, array &$kesalahan): mixed
    {
        if ($teks === null) {
            return null;
        }

        switch ($kolom['tipe']) {
            case 'pilihan':
                $pilihan = $kolom['enum']::dariTeks($teks);

                if ($pilihan === null) {
                    $kesalahan[] = "{$kolom['judul']} \"{$teks}\" tidak dikenal. Pilih dari daftar.";
                }

                return $pilihan?->value;
            case 'ya_tidak':
                $kecil = mb_strtolower($teks);

                if (in_array($kecil, ['ya', 'y', '1', 'true', 'sudah'], true)) {
                    return true;
                }

                if (in_array($kecil, ['tidak', 't', '0', 'false', 'belum'], true)) {
                    return false;
                }

                $kesalahan[] = "{$kolom['judul']} \"{$teks}\" tidak dikenal. Isi Ya atau Tidak.";

                return null;
            case 'tanggal':
                $tanggal = $this->bacaTanggal($teks);

                if ($tanggal === null) {
                    $kesalahan[] = "{$kolom['judul']} \"{$teks}\" bukan tanggal yang sah. Tulis hari/bulan/tahun, misalnya 14/02/2021.";
                }

                return $tanggal;
            default:
                return $teks;
        }
    }

    /**
     * Membaca tanggal dari Y-m-d atau d/m/Y (juga d-m-Y). Hasilnya Y-m-d, atau null jika tidak sah.
     */
    private function bacaTanggal(string $teks): ?string
    {
        foreach (['!Y-m-d', '!d/m/Y', '!d-m-Y'] as $format) {
            try {
                $tanggal = CarbonImmutable::createFromFormat($format, $teks);
            } catch (Throwable) {
                continue;
            }

            if ($tanggal?->format(ltrim($format, '!')) === $teks) {
                return $tanggal->toDateString();
            }
        }

        return null;
    }

    /**
     * Mencocokkan nama desa/kelurahan (dan kecamatan serta kabupaten bila ditulis) ke satu kode desa. Hasilnya
     * [kode desa, kode pos, peringatan]. Tidak cocok atau lebih dari satu cocok menghasilkan peringatan dan kode kosong.
     *
     * @return array{0: string|null, 1: string|null, 2: string|null}
     */
    private function cocokkanWilayah(?string $desa, ?string $kecamatan, ?string $kabupaten): array
    {
        if ($desa === null) {
            return [null, null, $kecamatan !== null || $kabupaten !== null ? 'Desa/Kelurahan kosong, wilayah alamat tidak diisi.' : null];
        }

        $namaDesa = $this->tanpaAwalan($desa);

        $calon = Wilayah::query()->aktif()->tingkat(TingkatWilayah::Desa)->whereRaw('LOWER(nama) = ?', [$namaDesa])->get();

        $cocok = $calon->filter(function (Wilayah $wilayah) use ($desa, $kecamatan, $kabupaten): bool {
            return $this->samaNama($wilayah->nama, $desa)
                && ($kecamatan === null || $this->samaNama($this->namaWilayah(substr($wilayah->kode, 0, 8)), $kecamatan))
                && ($kabupaten === null || $this->samaNama($this->namaWilayah(substr($wilayah->kode, 0, 5)), $kabupaten));
        })->values();

        if ($cocok->count() === 1) {
            return [$cocok[0]->kode, $cocok[0]->kode_pos, null];
        }

        $alasan = $cocok->isEmpty() ? 'tidak ditemukan di data wilayah' : 'cocok dengan lebih dari satu wilayah';

        return [null, null, "Desa/Kelurahan \"{$desa}\" {$alasan}, wilayah alamat dikosongkan. Murid tetap dapat disimpan dan alamatnya dilengkapi nanti."];
    }

    /**
     * Nama wilayah dari kodenya, dengan hasil disimpan selama pemeriksaan agar kueri tidak berulang.
     */
    private function namaWilayah(string $kode): ?string
    {
        if (! array_key_exists($kode, $this->namaWilayahSimpan)) {
            $this->namaWilayahSimpan[$kode] = Wilayah::query()->whereKey($kode)->value('nama');
        }

        return $this->namaWilayahSimpan[$kode];
    }

    /**
     * Nama huruf kecil tanpa awalan jenis wilayah ("Kec.", "Kabupaten", dan sejenisnya).
     */
    private function tanpaAwalan(string $nama): string
    {
        return mb_strtolower(trim((string) preg_replace(self::AWALAN_WILAYAH, '', trim($nama))));
    }

    /**
     * Apakah nama di data wilayah sama dengan nama yang ditulis. Awalan boleh dihilangkan, tetapi jika ditulis harus
     * sejenis, sehingga "Kota Bekasi" tidak cocok dengan "Kabupaten Bekasi". Nama kosong di data tidak pernah cocok.
     */
    private function samaNama(?string $dataWilayah, string $ditulis): bool
    {
        if ($dataWilayah === null || $this->tanpaAwalan($dataWilayah) !== $this->tanpaAwalan($ditulis)) {
            return false;
        }

        $jenis = fn (string $nama): ?string => preg_match(self::AWALAN_WILAYAH, trim($nama), $cocok) === 1 ? mb_substr(mb_strtolower($cocok[1]), 0, 3) : null;
        $jenisData = $jenis($dataWilayah);
        $jenisTulis = $jenis($ditulis);

        return $jenisData === null || $jenisTulis === null || $jenisData === $jenisTulis;
    }

    /**
     * Memeriksa kolom wali. Email kosong menghasilkan peringatan (akun tidak dibuat), dan email yang sudah dipakai
     * akun lain menghasilkan catatan penautan, atau kesalahan jika akun itu bukan akun wali murni atau dinonaktifkan sekolah.
     *
     * @param  array<string, mixed>  $mentah
     * @param  list<string>  $kesalahan
     * @param  list<string>  $peringatan
     * @return array{nama: string, email: string, no_hp: string}|null
     */
    private function periksaWali(array $mentah, array &$kesalahan, array &$peringatan): ?array
    {
        $nama = $mentah[KolomImporMurid::WALI_NAMA] ?? null;
        $email = $mentah[KolomImporMurid::WALI_EMAIL] ?? null;
        $noHp = $mentah[KolomImporMurid::WALI_NO_HP] ?? null;

        if ($email === null) {
            $peringatan[] = 'Email wali kosong, akun wali tidak dibuat.';

            return null;
        }

        $email = mb_strtolower((string) $email);
        $penguji = Validator::make(
            ['nama' => $nama, 'email' => $email, 'no_hp' => $noHp],
            ['nama' => ['required', 'string', 'max:100'], 'email' => ['required', 'email', 'max:255'], 'no_hp' => AturanIsianAkun::noHpWajib()],
            ['nama.required' => 'Nama wali wajib diisi jika email wali diisi.', 'no_hp.required' => 'Nomor HP wali wajib diisi jika email wali diisi.'] + AturanIsianAkun::pesanNoHp(),
            ['nama' => 'nama wali', 'email' => 'email wali', 'no_hp' => 'nomor HP wali'],
        );

        if ($penguji->fails()) {
            array_push($kesalahan, ...$penguji->errors()->all());

            return null;
        }

        $akun = Akun::query()->with('peran')->where('email', $email)->first();

        if ($akun !== null) {
            if ($akun->punyaPeranStaf()) {
                $kesalahan[] = "Email wali {$email} dipakai {$akun->nama}, yang juga berperan sebagai staf. Akunnya diubah Admin lewat Manajemen Akun.";

                return null;
            }

            if ($akun->status === Akun::STATUS_NONAKTIF && $akun->nonaktif_karena === Akun::NONAKTIF_MANUAL) {
                $kesalahan[] = "Email wali {$email} dipakai akun yang dinonaktifkan oleh sekolah.";

                return null;
            }

            $peringatan[] = "Email wali {$email} sudah dipakai akun {$akun->nama}, murid ditautkan ke akun itu.";
        }

        return ['nama' => (string) $nama, 'email' => $email, 'no_hp' => (string) $noHp];
    }
}
