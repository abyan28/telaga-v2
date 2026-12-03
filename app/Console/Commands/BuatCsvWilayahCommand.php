<?php

namespace App\Console\Commands;

use App\Actions\Kesiswaan\MuatWilayah;
use App\Enums\Kesiswaan\TingkatWilayah;
use Generator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Alat pengembang: mengubah dump SQL wilayah (repositori cahyadsn/wilayah dan cahyadsn/wilayah_kodepos)
 * menjadi CSV yang disimpan di repositori. Berkas SQL hanya dibaca barisnya, tidak pernah dijalankan.
 * Cara pembaruan data ada di docs/arsitektur.md bagian 8.
 */
#[Signature('telaga:buat-csv-wilayah {wilayah : Jalur wilayah.sql} {kodepos : Jalur wilayah_kodepos.sql} {--keluaran= : Jalur CSV hasil, bawaannya database/data/wilayah-kepmendagri-2025.csv}')]
#[Description('Mengubah dump SQL wilayah dan kode pos menjadi CSV data wilayah')]
class BuatCsvWilayahCommand extends Command
{
    /** Baris data wilayah di dump: ('kode','nama'), nama boleh memuat \' atau ''. */
    private const POLA_WILAYAH = "/^\\('([0-9.]+)',\\s*'((?:[^'\\\\]|\\\\.|'')*)'\\)\\s*[,;]?\\s*\$/u";

    /** Baris data kode pos di dump: ('kode', 'kodepos'). */
    private const POLA_KODE_POS = "/^\\('([0-9.]+)',\\s*'(\\d{5})'\\)\\s*[,;]?\\s*\$/";

    /**
     * Membaca kedua dump, memeriksa kode dan induknya, lalu menulis CSV terurut menurut kode.
     */
    public function handle(): int
    {
        $wilayah = $this->baca((string) $this->argument('wilayah'), self::POLA_WILAYAH, true);
        $kodePos = $this->baca((string) $this->argument('kodepos'), self::POLA_KODE_POS, false);

        if ($wilayah === null || $kodePos === null) {
            return self::FAILURE;
        }

        ksort($wilayah, SORT_STRING);
        $jumlah = array_fill_keys(array_column(TingkatWilayah::cases(), 'value'), 0);
        $tanpaPos = 0;
        $keluaran = (string) ($this->option('keluaran') ?: base_path(MuatWilayahCommand::BERKAS_BAWAAN));

        if (! is_dir(dirname($keluaran))) {
            mkdir(dirname($keluaran), 0775, true);
        }

        $berkas = fopen($keluaran, 'w');
        fputcsv($berkas, MuatWilayah::KOLOM, escape: '');

        foreach ($wilayah as $kode => $nama) {
            $kode = (string) $kode;
            $tingkat = TingkatWilayah::dariKode($kode);
            $induk = TingkatWilayah::indukDari($kode);

            if ($tingkat === null) {
                $this->error("Kode {$kode} tidak berbentuk kode wilayah.");

                return self::FAILURE;
            }

            if ($induk !== null && ! isset($wilayah[$induk])) {
                $this->error("Kode {$kode} tidak punya induk {$induk} di data.");

                return self::FAILURE;
            }

            $pos = $tingkat === TingkatWilayah::Desa ? ($kodePos[$kode] ?? null) : null;

            if ($tingkat === TingkatWilayah::Desa && $pos === null) {
                $tanpaPos++;
            }

            $jumlah[$tingkat->value]++;
            fputcsv($berkas, [$kode, $induk ?? '', $nama, $tingkat->value, $pos ?? ''], escape: '');
        }

        fclose($berkas);

        $this->info('CSV ditulis ke '.$keluaran);
        $this->table(['Tingkat', 'Jumlah'], collect($jumlah)->map(fn (int $n, string $t): array => [$t, number_format($n, 0, ',', '.')])->values()->all());
        $this->line("Desa/kelurahan tanpa kode pos: {$tanpaPos}");

        return self::SUCCESS;
    }

    /**
     * Membaca baris data yang cocok dengan pola dan menyimpannya sebagai kode => isi (nama atau kode pos).
     *
     * @return array<string, string>|null
     */
    private function baca(string $jalur, string $pola, bool $bukaKutip): ?array
    {
        if (! is_file($jalur)) {
            $this->error("Berkas tidak ditemukan: {$jalur}");

            return null;
        }

        $hasil = [];

        foreach ($this->barisSql($jalur) as $baris) {
            if (preg_match($pola, $baris, $cocok) === 1) {
                $hasil[$cocok[1]] = $bukaKutip ? $this->bukaKutip($cocok[2]) : $cocok[2];
            }
        }

        if ($hasil === []) {
            $this->error('Tidak ada baris data yang dikenali di '.$jalur);

            return null;
        }

        return $hasil;
    }

    /**
     * Baris berkas satu per satu, tanpa tanda urutan byte (BOM) di awal.
     *
     * @return Generator<int, string>
     */
    private function barisSql(string $jalur): Generator
    {
        $berkas = fopen($jalur, 'r');
        $awal = true;

        while (($baris = fgets($berkas)) !== false) {
            if ($awal) {
                $baris = preg_replace('/^\xEF\xBB\xBF/', '', $baris) ?? $baris;
                $awal = false;
            }

            yield trim($baris);
        }

        fclose($berkas);
    }

    /**
     * Mengubah penulisan SQL (\' dan '') menjadi tanda petik biasa, dan \\ menjadi satu garis miring.
     */
    private function bukaKutip(string $teks): string
    {
        return str_replace(["\\'", "''", '\\\\'], ["'", "'", '\\'], $teks);
    }
}
