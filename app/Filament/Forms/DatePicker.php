<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\DatePicker as DatePickerFilament;
use Filament\Support\Enums\VerticalAlignment;
use Illuminate\Support\Str;

/**
 * Pemilih tanggal panel staf yang memakai Kalender Telaga (Task 14.3), sama dengan isian tanggal di portal wali dan
 * formulir PPDB (`x-kalender`, perilakunya di `resources/js/kalender.js`). Menggantikan `Filament\Forms\Components\DatePicker`
 * di seluruh aplikasi; `KalenderTelagaTest` menjaganya agar tidak ada yang memakai yang bawaan.
 *
 * Tanggal dapat diketik `dd/mm/yyyy` atau dipilih dari kalender. Nilai yang tersimpan tetap `yyyy-mm-dd`.
 * Untuk tanggal selesai, `tidakSebelum('tanggal_mulai')` membatasi tanggal di peramban tanpa kirim data ke server.
 */
class DatePicker extends DatePickerFilament
{
    /** Kunci isian tanggal mulai (saudara di formulir yang sama) yang membatasi isian ini, atau null. */
    protected ?string $kunciMulai = null;

    /**
     * Mengatur bawaan Telaga: tanpa mode bawaan peramban, tampilan dd/mm/yyyy, dan menutup setelah memilih.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->native(false)->displayFormat('d/m/Y')->closeOnDateSelection();
    }

    /**
     * Membatasi tanggal ini agar tidak sebelum isian tanggal lain di formulir yang sama (tanggal mulai), langsung di
     * peramban. Bila tanggal mulai diubah melewati tanggal ini, tanggal ini dikosongkan. Server tetap memeriksa
     * ulang lewat aturan `afterOrEqual` yang dipasang di sini.
     */
    public function tidakSebelum(string $kunciMulai): static
    {
        $this->kunciMulai = $kunciMulai;

        return $this->afterOrEqual($kunciMulai)->validationMessages(['after_or_equal' => 'Tanggal ini tidak boleh sebelum tanggal awalnya.']);
    }

    /**
     * Jalur nilai isian tanggal mulai di komponen Livewire (sejajar dengan jalur isian ini), atau null.
     */
    public function getJalurMulai(): ?string
    {
        if ($this->kunciMulai === null) {
            return null;
        }

        $jalur = $this->getStatePath();

        return Str::contains($jalur, '.') ? Str::beforeLast($jalur, '.').'.'.$this->kunciMulai : $this->kunciMulai;
    }

    /**
     * Menggambar isian: kotak teks dd/mm/yyyy, ikon kalender, dan panel kalender (`components/kalender.blade.php`).
     */
    public function toEmbeddedHtml(): string
    {
        $dibatasi = fn (?string $tanggal): ?string => $tanggal === null ? null : substr($this->getDateLimitForInput($tanggal), 0, 10);
        $statePath = $this->getStatePath();
        $mati = $this->isDisabled();
        $bacaSaja = $this->isReadOnly();

        $isi = view('components.kalender', [
            'id' => $this->getId(),
            'statePath' => $statePath,
            'live' => str_contains($this->applyStateBindingModifiers('x'), '.live'),
            'min' => $dibatasi($this->getMinDate()),
            'max' => $dibatasi($this->getMaxDate()),
            'tidakSebelum' => $this->getJalurMulai(),
            'nonaktif' => collect($this->getDisabledDates())->map(fn ($tanggal): string => substr((string) $tanggal, 0, 10))->all(),
            'wajib' => $this->isRequired() && ! $mati && ! $bacaSaja,
            'bacaSaja' => $bacaSaja,
            'mati' => $mati,
            'fokusOtomatis' => $this->isAutofocused() && ! $mati && ! $bacaSaja,
            'placeholder' => $this->getPlaceholder() ?: 'dd/mm/yyyy',
            'tidakSah' => $this->hasValidationError(),
        ])->render();

        return $this->wrapEmbeddedHtml(
            $this->wrapInputHtml($isi, attributes: $this->getExtraAttributeBag()->class(['fi-fo-date-time-picker', 'telaga-kal-pembungkus'])),
            inlineLabelVerticalAlignment: VerticalAlignment::Center,
        );
    }
}
