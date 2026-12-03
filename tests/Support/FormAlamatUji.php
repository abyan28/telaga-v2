<?php

namespace Tests\Support;

use App\Filament\Forms\AlamatBertingkat;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Livewire\Component;

/**
 * Halaman uji yang memuat isian AlamatBertingkat, dipakai tes sebagai pengganti formulir murid (Task 2.2).
 *
 * @property-read Schema $form
 */
class FormAlamatUji extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /**
     * Mengisi formulir: kosong untuk data baru, atau dari data tersimpan untuk ubah.
     */
    public function mount(?string $kodeAwal = null, ?string $kodePosAwal = null): void
    {
        $this->form->fill($kodeAwal === null ? null : ['kode_wilayah' => $kodeAwal, 'kode_pos' => $kodePosAwal]);
    }

    /**
     * Isian yang diuji.
     */
    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components(AlamatBertingkat::skema(wajib: true));
    }

    /**
     * Memeriksa isian lalu menyimpan hasilnya di $disimpan.
     *
     * @var array<string, mixed>
     */
    public array $disimpan = [];

    /**
     * Mengirim formulir: hanya kolom yang benar-benar disimpan yang masuk $disimpan.
     */
    public function kirim(): void
    {
        $this->disimpan = $this->form->getState();
    }

    /**
     * Tampilan: hanya form.
     */
    public function render(): string
    {
        return '<div>{{ $this->form }}</div>';
    }
}
