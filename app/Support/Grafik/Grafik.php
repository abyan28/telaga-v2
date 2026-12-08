<?php

namespace App\Support\Grafik;

use App\Support\Rupiah;

/**
 * Data satu grafik untuk komponen `x-grafik` (spec 7A.1): garis untuk tren, batang untuk perbandingan, dan batang datar
 * untuk kategori berlabel panjang. Kelas ini hanya menyusun skala dan teks angka; datanya disiapkan pemanggil, yang
 * juga memeriksa izin dan batas data.
 */
final readonly class Grafik
{
    public const GARIS = 'garis';

    public const BATANG = 'batang';

    public const BATANG_DATAR = 'batang-datar';

    public const ANGKA = 'angka';

    public const RUPIAH = 'rupiah';

    public const PERSEN = 'persen';

    public const CM = 'cm';

    public const KG = 'kg';

    /**
     * @param  self::GARIS|self::BATANG|self::BATANG_DATAR  $jenis
     * @param  list<string>  $kategori  label sumbu mendatar, atau label baris untuk batang datar
     * @param  list<SeriGrafik>  $seri
     * @param  self::ANGKA|self::RUPIAH|self::PERSEN|self::CM|self::KG  $satuan
     * @param  bool  $susun  batang ditumpuk, bukan berjajar
     * @param  bool  $dariNol  sumbu angka dimulai dari nol; garis ukuran tubuh tidak memerlukannya
     */
    public function __construct(
        public string $jenis,
        public array $kategori,
        public array $seri,
        public string $satuan = self::ANGKA,
        public bool $susun = false,
        public bool $dariNol = true,
        public ?string $catatan = null,
        public string $pesanKosong = 'Belum ada data untuk ditampilkan.',
    ) {}

    /**
     * Apakah tidak ada satu pun nilai yang dapat digambar.
     */
    public function kosong(): bool
    {
        if ($this->kategori === []) {
            return true;
        }

        foreach ($this->seri as $seri) {
            foreach ($seri->nilai as $nilai) {
                if (! $seri->acuan && $nilai !== null) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Garis skala dari bawah ke atas dengan jarak bulat (1, 2, 2,5, atau 5 kali pangkat sepuluh).
     *
     * @return non-empty-list<float>
     */
    public function skala(): array
    {
        [$min, $maks] = $this->rentang();

        if ($this->dariNol) {
            $min = min(0.0, $min);
            $maks = max(0.0, $maks);
        }

        if ($maks - $min <= 0) {
            $maks = $min + ($this->satuan === self::PERSEN ? 100 : 1);
        }

        $kasar = ($maks - $min) / 4;
        $pangkat = 10 ** floor(log10($kasar));
        $jarak = 10 * $pangkat;

        foreach ([1, 2, 2.5, 5] as $pengali) {
            if ($pengali * $pangkat >= $kasar) {
                $jarak = $pengali * $pangkat;
                break;
            }
        }

        // Hitungan tidak pernah pecahan: jarak 0,5 anak tidak bermakna.
        if ($this->satuan === self::ANGKA) {
            $jarak = max(1.0, ceil($jarak));
        }

        $skala = [];

        for ($nilai = floor($min / $jarak) * $jarak; $nilai < $maks + $jarak - $jarak / 1000; $nilai += $jarak) {
            $skala[] = round($nilai, 6);
        }

        return $skala === [] ? [0.0, 1.0] : $skala;
    }

    /**
     * Nilai terkecil dan terbesar yang digambar. Batang bertumpuk memakai jumlah per kategori.
     *
     * @return array{0: float, 1: float}
     */
    private function rentang(): array
    {
        $semua = [];

        if ($this->susun) {
            foreach (array_keys($this->kategori) as $i) {
                $naik = 0.0;
                $turun = 0.0;

                foreach ($this->seri as $seri) {
                    $nilai = (float) ($seri->nilai[$i] ?? 0);
                    $nilai >= 0 ? $naik += $nilai : $turun += $nilai;
                }

                array_push($semua, $naik, $turun);
            }
        } else {
            foreach ($this->seri as $seri) {
                foreach ($seri->nilai as $nilai) {
                    if ($nilai !== null) {
                        $semua[] = (float) $nilai;
                    }
                }
            }
        }

        return $semua === [] ? [0.0, 0.0] : [min($semua), max($semua)];
    }

    /**
     * Posisi sebuah nilai dalam persen dari dasar bidang gambar.
     */
    public function posisi(float $nilai): float
    {
        $skala = $this->skala();
        $bawah = $skala[0];
        $atas = $skala[count($skala) - 1];

        return round(($nilai - $bawah) / ($atas - $bawah) * 100, 3);
    }

    /**
     * Letak mendatar tengah kategori ke-i dalam persen lebar.
     */
    public function letak(int $i): float
    {
        return round(($i + 0.5) / max(1, count($this->kategori)) * 100, 3);
    }

    /**
     * Jalur SVG (`d`) sebuah seri garis pada bidang 100 x 100. Nilai kosong memutus garis.
     */
    public function jalur(SeriGrafik $seri): string
    {
        $jalur = '';
        $putus = true;

        foreach (array_keys($this->kategori) as $i) {
            $nilai = $seri->nilai[$i] ?? null;

            if ($nilai === null) {
                $putus = true;

                continue;
            }

            $jalur .= ($putus ? 'M' : 'L').$this->letak($i).' '.round(100 - $this->posisi((float) $nilai), 3).' ';
            $putus = false;
        }

        return trim($jalur);
    }

    /**
     * Angka lengkap beserta satuannya, untuk tooltip dan tabel angka.
     */
    public function tulis(int|float|null $nilai): string
    {
        if ($nilai === null) {
            return '—';
        }

        return match ($this->satuan) {
            self::RUPIAH => Rupiah::format((int) round($nilai)),
            self::PERSEN => self::desimal($nilai).'%',
            self::CM => self::desimal($nilai).' cm',
            self::KG => self::desimal($nilai).' kg',
            self::ANGKA => self::desimal($nilai),
        };
    }

    /**
     * Angka ringkas untuk sumbu, misalnya "1,5 jt" atau "500 rb".
     */
    public function tulisSumbu(float $nilai): string
    {
        if ($this->satuan === self::PERSEN) {
            return self::desimal($nilai).'%';
        }

        if ($this->satuan !== self::RUPIAH) {
            return self::desimal($nilai);
        }

        $mutlak = abs($nilai);

        return match (true) {
            $mutlak >= 1_000_000_000 => self::desimal($nilai / 1_000_000_000).' M',
            $mutlak >= 1_000_000 => self::desimal($nilai / 1_000_000).' jt',
            $mutlak >= 1_000 => self::desimal($nilai / 1_000).' rb',
            default => self::desimal($nilai),
        };
    }

    /**
     * Angka bergaya Indonesia dengan paling banyak satu desimal.
     */
    private static function desimal(int|float $nilai): string
    {
        $teks = number_format($nilai, 1, ',', '.');

        return str_ends_with($teks, ',0') ? substr($teks, 0, -2) : $teks;
    }
}
