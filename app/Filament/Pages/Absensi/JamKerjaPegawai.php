<?php

namespace App\Filament\Pages\Absensi;

use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Sistem\KunciPengaturan;
use App\Filament\Clusters\MenuAbsensiPegawai;
use App\Filament\Support\DenganBerandaDiRute;
use App\Filament\Support\JalankanAksi;
use App\Models\Sistem\Akun;
use App\Support\Absensi\KalenderSekolah;
use App\Support\Pengaturan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

/**
 * Tab Jam Kerja (alur 10): jam masuk dan pulang resmi per hari sekolah. Perubahan tidak mengubah rekap yang lalu,
 * karena setiap catatan absensi menyimpan salinan jam resminya.
 *
 * @property-read Schema $form
 */
class JamKerjaPegawai extends Page
{
    use DenganBerandaDiRute;

    protected static ?string $cluster = MenuAbsensiPegawai::class;

    protected static ?string $title = 'Jam Kerja';

    protected static ?string $slug = 'jam-kerja';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-clock';

    protected static ?int $navigationSort = 4;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /**
     * Hanya pemegang `absensi_pegawai.atur`.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && $akun->can('absensi_pegawai.atur');
    }

    /**
     * Hari sekolah per minggu, berurutan dari Senin.
     *
     * @return list<string>
     */
    private function hariSekolah(): array
    {
        $dipakai = (array) app(Pengaturan::class)->ambil(KunciPengaturan::HariSekolah);

        return array_values(array_filter(KunciPengaturan::HARI, fn (string $hari): bool => in_array($hari, $dipakai, true)));
    }

    /**
     * Mengisi form dari pengaturan, atau jam bawaan.
     */
    public function mount(): void
    {
        $tersimpan = (array) app(Pengaturan::class)->ambil(KunciPengaturan::JamKerja);
        $isi = [];

        foreach ($this->hariSekolah() as $hari) {
            $isi[$hari] = $tersimpan[$hari] ?? KalenderSekolah::JAM_BAWAAN;
        }

        $this->form->fill($isi);
    }

    /**
     * Satu kelompok isian per hari sekolah.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Jam Kerja Resmi')->icon('lucide-clock')
                    ->description('Absen Masuk setelah jam masuk ditandai Terlambat, dan Pulang sebelum jam pulang ditandai Pulang cepat.')
                    ->columns(['default' => 1, 'lg' => 2])
                    ->schema(array_map(fn (string $hari): Fieldset => Fieldset::make(ucfirst($hari))
                        ->columns(2)
                        ->schema([
                            TimePicker::make("{$hari}.masuk")->label('Jam Masuk')->seconds(false)->required(),
                            TimePicker::make("{$hari}.pulang")->label('Jam Pulang')->seconds(false)->required(),
                        ]), $this->hariSekolah())),
            ]);
    }

    /**
     * Susunan halaman: form dengan tombol Simpan.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('simpan')
                ->footer([Actions::make([Action::make('simpan')->label('Simpan')->submit('simpan')->keyBindings(['mod+s'])])->alignEnd()]),
        ]);
    }

    /**
     * Menyimpan jam kerja.
     */
    public function simpan(): void
    {
        $isi = $this->form->getState();

        JalankanAksi::coba(fn () => app(SimpanPengaturan::class)->jamKerja(JalankanAksi::pelaku(), $isi));
        Notification::make()->success()->title('Jam kerja disimpan.')->send();
    }
}
