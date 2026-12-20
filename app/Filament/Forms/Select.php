<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\Select as SelectBawaan;

/**
 * Dropdown panel staf (Task 14.4). Turunan Select Filament dengan dua perbedaan, agar sama dengan dropdown portal:
 * - tidak ada tombol × untuk mengosongkan pilihan;
 * - isian opsional (tidak wajib, bukan pilihan ganda) mendapat baris pertama "Tidak dipilih" untuk mengosongkan pilihan.
 * Semua isian pilihan di app/Filament memakai kelas ini, bukan Filament\Forms\Components\Select.
 */
class Select extends SelectBawaan
{
    /** Tulisan baris yang mengosongkan pilihan. */
    public const TULISAN_KOSONG = 'Tidak dipilih';

    /**
     * Dropdown buatan Filament (bukan <select> bawaan peramban). Tombol × dimatikan; mengosongkan pilihan dilakukan lewat baris "Tidak dipilih" di getOptions().
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->native(false)->selectablePlaceholder(false);
    }

    /**
     * Daftar pilihan; untuk isian opsional diberi baris kosong di depan agar pilihan dapat dikembalikan ke kosong.
     *
     * @return array<string | array<string>>
     */
    public function getOptions(): array
    {
        $opsi = parent::getOptions();

        // Di luar skema (misalnya dibuat langsung di tes) belum ada induk yang menentukan wajib atau tidaknya.
        if (! $this->hasContainer() || $opsi === [] || $this->isMultiple() || $this->isRequired() || $this->isDisabled()) {
            return $opsi;
        }

        return ['' => self::TULISAN_KOSONG] + $opsi;
    }
}
