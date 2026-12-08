<?php

namespace App\Support\Grafik;

/**
 * Satu saringan grafik beranda: pilihan yang sah dan nilai yang dipakai. Nilai dari peramban tidak dipercaya; yang
 * bukan salah satu pilihan diganti nilai bawaan (spec 7A.2).
 */
final readonly class SaringanGrafik
{
    /**
     * @param  array<int|string, string>  $pilihan  nilai ke label
     */
    private function __construct(
        public string $kunci,
        public string $label,
        public array $pilihan,
        public string $nilai,
    ) {}

    /**
     * Menyusun saringan dari nilai yang diminta. Bawaannya `$bawaan`, atau pilihan pertama.
     *
     * @param  array<int|string, string>  $pilihan
     * @param  array<string, mixed>  $diminta  nilai saringan dari peramban, berkunci nama saringan
     */
    public static function buat(string $kunci, string $label, array $pilihan, array $diminta, int|string|null $bawaan = null): self
    {
        $nilai = $diminta[$kunci] ?? null;

        if (! (is_string($nilai) || is_int($nilai)) || ! array_key_exists($nilai, $pilihan)) {
            $nilai = $bawaan !== null && array_key_exists($bawaan, $pilihan) ? $bawaan : (array_key_first($pilihan) ?? '');
        }

        return new self($kunci, $label, $pilihan, (string) $nilai);
    }
}
