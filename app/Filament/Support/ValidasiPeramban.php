<?php

namespace App\Filament\Support;

/**
 * Atribut isian Filament agar pemeriksaan di peramban memakai pesan berbahasa Indonesia
 * (docs/ui-ux.md bagian 4). Filament sudah memasang atribut required, minlength, maxlength, dan
 * jenis email. Di sini ditambah pesan Indonesia dari resources/js/validasi.js dan pemeriksaan
 * "harus sama dengan isian lain". Server tetap memeriksa ulang semuanya.
 */
class ValidasiPeramban
{
    /**
     * Atribut isian angka yang nilainya paling besar isian lain ditambah satu (Anak Ke dan Jumlah Saudara Kandung,
     * Task 14.15). `:maks` dan `:dasar` pada pesan diganti angkanya. Pesan tidak boleh memuat tanda kutip tunggal.
     *
     * @param  string  $isianLain  nama isian pembanding, misalnya 'jumlah_saudara'
     * @return array<string, string>
     */
    public static function batasDariIsian(string $isianLain, string $pesan): array
    {
        $bawaan = "(window.pesanBawaanPeramban?.(\$el) ?? '')";
        $lain = "(Array.from(\$el.form?.elements ?? []).find((e) => e.id.endsWith('.{$isianLain}'))?.value ?? '')";
        $batas = "((d) => d !== '' && \$el.value !== '' && Number(\$el.value) > Number(d) + 1 ? '{$pesan}'.replace(':maks', Number(d) + 1).replace(':dasar', d) : '')({$lain})";

        return [
            'x-on:invalid' => "\$el.setCustomValidity(''); \$el.setCustomValidity({$bawaan} || {$batas})",
            // Diperiksa ulang setiap kali isian apa pun di halaman berubah, termasuk isian pembanding.
            'x-on:input.window' => "\$el.setCustomValidity({$batas})",
        ];
    }

    /**
     * Atribut untuk extraInputAttributes() sebuah TextInput.
     *
     * @param  string|null  $samaDengan  nama isian lain yang isinya harus sama, misalnya 'kata_sandi'
     * @param  string  $pesanSama  pesan jika isinya berbeda (tanpa tanda kutip)
     * @param  array<string, string>  $tambahan  atribut lain, misalnya pattern dan title
     * @return array<string, string>
     */
    public static function atribut(?string $samaDengan = null, string $pesanSama = 'Isian belum sama.', array $tambahan = []): array
    {
        // Pesan bawaan peramban dalam bahasa Indonesia, atau teks kosong jika isian lolos.
        $bawaan = "(window.pesanBawaanPeramban?.(\$el) ?? '')";

        if ($samaDengan === null) {
            return [
                // Pesan untuk isian yang ditolak saat formulir dikirim, dan dihapus saat isian berubah.
                'x-on:invalid' => "\$el.setCustomValidity(''); \$el.setCustomValidity({$bawaan})",
                'x-on:input' => "\$el.setCustomValidity('')",
                ...$tambahan,
            ];
        }

        // Id isian Filament berakhir dengan nama isiannya, misalnya mountedActionSchema0.kata_sandi.
        $beda = "((\$el.form ? Array.from(\$el.form.elements) : []).some((lain) => lain !== \$el && lain.id.endsWith('.{$samaDengan}') && lain.value !== \$el.value) ? '{$pesanSama}' : '')";

        return [
            'x-on:invalid' => "\$el.setCustomValidity(''); \$el.setCustomValidity({$bawaan} || {$beda})",
            // Diperiksa ulang setiap kali isian apa pun di halaman berubah, termasuk isian yang dibandingkan.
            'x-on:input.window' => "\$el.setCustomValidity(\$el.value === '' ? '' : {$beda})",
            ...$tambahan,
        ];
    }
}
