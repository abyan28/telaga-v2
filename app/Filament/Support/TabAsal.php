<?php

namespace App\Filament\Support;

use Filament\Tables\Table;

/**
 * Membawa keadaan tabel daftar (tab, pencarian, filter, urutan, nomor halaman) ke halaman rincian lewat parameter `dari`
 * di tautan baris, supaya breadcrumb halaman rincian memuat tab asal yang dapat diklik dan memulihkan tabelnya seperti
 * sebelum baris diklik (Task 14.6, keputusan 161). Isi `dari` berupa query string daftar yang disaring ke kunci yang
 * dikenal Filament; tab yang tidak dikenal atau kosong diganti tab yang diturunkan dari status datanya.
 */
class TabAsal
{
    /** Nama parameter di tautan halaman rincian. */
    public const PARAMETER = 'dari';

    /** Kunci query daftar yang boleh dibawa (alamat daftar Filament). */
    public const KUNCI = ['tab', 'search', 'filters', 'sort', 'page'];

    /**
     * Tautan baris ke halaman rincian, ditambah keadaan tabel saat ini. `$awalan` menandai daftar asal bila satu halaman
     * rincian dibuka dari lebih dari satu daftar (misalnya Calon Murid).
     */
    public static function tautan(string $url, Table $tabel, ?string $awalan = null): string
    {
        $daftar = $tabel->getLivewire();
        $halaman = method_exists($daftar, 'getTablePaginationPageName') && property_exists($daftar, 'paginators')
            ? ($daftar->paginators[$daftar->getTablePaginationPageName()] ?? 1)
            : 1;

        $query = self::bersihkan([
            'asal' => $awalan,
            'tab' => property_exists($daftar, 'activeTab') ? $daftar->activeTab : null,
            'search' => $daftar->tableSearch ?? null,
            'filters' => $daftar->tableFilters ?? null,
            'sort' => $daftar->tableSort ?? null,
            'page' => (int) $halaman > 1 ? $halaman : null,
        ]);

        if ($query === []) {
            return $url;
        }

        return $url.(str_contains($url, '?') ? '&' : '?').self::PARAMETER.'='.rawurlencode(http_build_query($query));
    }

    /**
     * Membaca nilai parameter `dari` menjadi larik query daftar yang aman: hanya kunci yang dikenal, dan nilainya
     * berupa teks atau larik teks.
     *
     * @return array<string, mixed>
     */
    public static function baca(?string $nilai): array
    {
        if (blank($nilai) || strlen($nilai) > 2000) {
            return [];
        }

        parse_str($nilai, $hasil);

        return self::bersihkan(array_intersect_key($hasil, array_flip([...self::KUNCI, 'asal'])));
    }

    /**
     * Membuang nilai kosong dan nilai selain teks, angka, atau larik berisi itu.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function bersihkan(array $data): array
    {
        $hasil = [];

        foreach ($data as $kunci => $nilai) {
            if (is_array($nilai)) {
                $nilai = self::bersihkan($nilai);
            } elseif (! is_string($nilai) && ! is_int($nilai)) {
                continue;
            }

            if ($nilai === '' || $nilai === []) {
                continue;
            }

            $hasil[$kunci] = $nilai;
        }

        return $hasil;
    }
}
