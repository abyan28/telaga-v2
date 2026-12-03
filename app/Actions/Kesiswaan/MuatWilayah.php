<?php

namespace App\Actions\Kesiswaan;

use App\Enums\Kesiswaan\TingkatWilayah;
use Generator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Memuat data wilayah dari CSV ke tabel wilayah (docs/arsitektur.md bagian 8). Dipakai saat pemasangan dan
 * saat Kepmendagri baru terbit. Aman diulang: kode baru ditambahkan, nama dan kode pos kode lama diperbarui,
 * dan kode yang tidak ada lagi di CSV ditandai tidak aktif (tidak dihapus, karena mungkin dipakai alamat murid).
 */
class MuatWilayah
{
    /** Banyak baris yang ditulis sekali kueri. */
    private const UKURAN_BAGIAN = 1000;

    /** Kolom CSV, urutannya tetap. */
    public const KOLOM = ['kode', 'kode_induk', 'nama', 'tingkat', 'kode_pos'];

    /**
     * Memuat berkas CSV. Dibaca per bagian agar memori tetap kecil (sekitar 84 ribu baris).
     *
     * @return array{ditambah: int, diperbarui: int, dinonaktifkan: int}
     *
     * @throws InvalidArgumentException jika berkas tidak ada atau bentuknya salah
     */
    public function handle(string $jalur): array
    {
        $kodeAda = array_flip(DB::table('wilayah')->pluck('kode')->all());
        $kodeBaru = [];
        $hasil = ['ditambah' => 0, 'diperbarui' => 0, 'dinonaktifkan' => 0];

        DB::transaction(function () use ($jalur, $kodeAda, &$kodeBaru, &$hasil): void {
            $bagian = [];

            foreach ($this->baca($jalur) as $satu) {
                isset($kodeAda[$satu['kode']]) ? $hasil['diperbarui']++ : $hasil['ditambah']++;
                $kodeBaru[$satu['kode']] = true;
                $bagian[] = $satu;

                if (count($bagian) === self::UKURAN_BAGIAN) {
                    $this->simpan($bagian);
                    $bagian = [];
                }
            }

            $this->simpan($bagian);
            $hasil['dinonaktifkan'] = $this->nonaktifkanYangHilang($kodeBaru);
        });

        return $hasil;
    }

    /**
     * Menulis satu bagian baris dengan upsert (tambah atau perbarui, dan aktifkan kembali).
     *
     * @param  array<int, array<string, mixed>>  $bagian
     */
    private function simpan(array $bagian): void
    {
        if ($bagian !== []) {
            DB::table('wilayah')->upsert($bagian, ['kode'], ['kode_induk', 'nama', 'tingkat', 'kode_pos', 'aktif']);
        }
    }

    /**
     * Menandai tidak aktif semua kode yang aktif tetapi tidak ada di CSV.
     *
     * @param  array<string, true>  $kodeBaru
     */
    private function nonaktifkanYangHilang(array $kodeBaru): int
    {
        $hilang = [];

        foreach (DB::table('wilayah')->where('aktif', true)->pluck('kode') as $kode) {
            if (! isset($kodeBaru[$kode])) {
                $hilang[] = $kode;
            }
        }

        foreach (array_chunk($hilang, self::UKURAN_BAGIAN) as $bagian) {
            DB::table('wilayah')->whereIn('kode', $bagian)->update(['aktif' => false]);
        }

        return count($hilang);
    }

    /**
     * Membaca dan memeriksa CSV: judul kolom, bentuk kode, tingkat, kode induk, dan kode pos.
     *
     * @return Generator<int, array{kode: string, kode_induk: string|null, nama: string, tingkat: string, kode_pos: string|null, aktif: bool}>
     */
    private function baca(string $jalur): Generator
    {
        if (! is_file($jalur)) {
            throw new InvalidArgumentException("Berkas data wilayah tidak ditemukan: {$jalur}");
        }

        $berkas = fopen($jalur, 'r');

        if ($berkas === false || fgetcsv($berkas, escape: '') !== self::KOLOM) {
            throw new InvalidArgumentException('Judul kolom CSV wilayah harus: '.implode(',', self::KOLOM).'.');
        }

        $nomor = 1;

        while (($kolom = fgetcsv($berkas, escape: '')) !== false) {
            $nomor++;

            if ($kolom === [null]) {
                continue;
            }

            if (count($kolom) !== count(self::KOLOM)) {
                throw new InvalidArgumentException("Baris {$nomor} CSV wilayah tidak memuat ".count(self::KOLOM).' kolom.');
            }

            [$kode, $kodeInduk, $nama, $tingkat, $kodePos] = $kolom;
            $tingkatKode = TingkatWilayah::dariKode($kode);

            if ($tingkatKode === null || $tingkatKode->value !== $tingkat) {
                throw new InvalidArgumentException("Baris {$nomor}: kode {$kode} tidak cocok dengan tingkat {$tingkat}.");
            }

            if (($kodeInduk === '' ? null : $kodeInduk) !== TingkatWilayah::indukDari($kode)) {
                throw new InvalidArgumentException("Baris {$nomor}: kode induk {$kodeInduk} bukan induk dari {$kode}.");
            }

            if ($nama === '' || ($kodePos !== '' && ! preg_match('/^\d{5}$/', $kodePos))) {
                throw new InvalidArgumentException("Baris {$nomor}: nama kosong atau kode pos bukan 5 angka.");
            }

            yield [
                'kode' => $kode,
                'kode_induk' => $kodeInduk === '' ? null : $kodeInduk,
                'nama' => $nama,
                'tingkat' => $tingkat,
                'kode_pos' => $kodePos === '' ? null : $kodePos,
                'aktif' => true,
            ];
        }

        fclose($berkas);
    }
}
