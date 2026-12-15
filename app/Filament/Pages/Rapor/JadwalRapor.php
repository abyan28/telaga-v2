<?php

namespace App\Filament\Pages\Rapor;

use App\Actions\Rapor\SimpanJadwalRapor;
use App\Enums\Sistem\Izin;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\JalankanAksi;
use App\Models\Kesiswaan\Semester;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Halaman Jadwal Rapor (alur 9; spec 7.3): tanggal akhir hitung dan tanggal pembagian rapor setiap semester.
 * Tanggal akhir hitung kosong berarti sama dengan tanggal selesai semester. Hanya untuk pemegang `rapor.jadwal`.
 *
 * @property-read Schema $form
 */
class JadwalRapor extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Rapor';

    protected static ?string $title = 'Jadwal Rapor';

    protected static ?string $navigationLabel = 'Jadwal Rapor';

    protected static ?string $slug = 'jadwal-rapor';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-calendar-check';

    protected static ?int $navigationSort = 6;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /**
     * Terbuka untuk pemegang `rapor.jadwal`.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && $akun->punyaIzin(Izin::RaporJadwal);
    }

    /**
     * Rute lengkap dengan Beranda di awal.
     *
     * @return array<string|int, string>
     */
    public function getBreadcrumbs(): array
    {
        return [Beranda::getUrl() => 'Beranda'] + parent::getBreadcrumbs();
    }

    /**
     * Memilih tahun ajaran Aktif dan semester yang sedang berjalan sebagai awal.
     */
    public function mount(): void
    {
        $tahun = TahunAjaran::aktif();
        $semester = $tahun === null ? null : (
            $tahun->semester()->whereDate('tanggal_mulai', '<=', today())->orderByDesc('tanggal_mulai')->first()
            ?? $tahun->semester()->orderBy('tanggal_mulai')->first()
        );

        $this->form->fill(['tahun_ajaran_id' => $tahun?->id, 'semester_id' => $semester?->id]);
        $this->muatTanggal();
    }

    /**
     * Mengisi kedua tanggal dari semester terpilih.
     */
    public function muatTanggal(): void
    {
        $semester = Semester::query()->find((int) ($this->data['semester_id'] ?? 0));

        $this->data['tanggal_akhir_hitung'] = $semester?->tanggal_akhir_hitung?->toDateString();
        $this->data['tanggal_pembagian_rapor'] = $semester?->tanggal_pembagian_rapor?->toDateString();
        $this->form->fill($this->data);
    }

    /**
     * Isian halaman: tahun ajaran, semester, dan kedua tanggal.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Select::make('tahun_ajaran_id')
                    ->label('Tahun Ajaran')
                    ->options(fn (): array => TahunAjaran::query()->orderByDesc('tanggal_mulai')->pluck('nama', 'id')->all())
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (Get $get, Set $set): void {
                        $set('semester_id', Semester::query()->where('tahun_ajaran_id', (int) $get('tahun_ajaran_id'))->orderBy('tanggal_mulai')->value('id'));
                        $this->muatTanggal();
                    }),
                Select::make('semester_id')
                    ->label('Semester')
                    ->options(fn (Get $get): array => Semester::query()->where('tahun_ajaran_id', (int) $get('tahun_ajaran_id'))->orderBy('tanggal_mulai')->get()->mapWithKeys(fn (Semester $s): array => [$s->id => 'Semester '.$s->jenis->label()])->all())
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn () => $this->muatTanggal()),
                DatePicker::make('tanggal_akhir_hitung')
                    ->label('Batas Tanggal Kehadiran')
                    ->helperText('Kehadiran dan kelas di rapor mengikuti tanggal ini. Jika kosong, dipakai hari terakhir semester.')
                    ->native(false)
                    ->displayFormat('d/m/Y'),
                DatePicker::make('tanggal_pembagian_rapor')
                    ->label('Tanggal Pembagian Rapor')
                    ->helperText('Rapor Terbit baru dapat dilihat wali mulai tanggal ini. Paling lambat '.SimpanJadwalRapor::BATAS_HARI_PEMBAGIAN.' hari setelah semester selesai.')
                    ->native(false)
                    ->displayFormat('d/m/Y'),
            ]);
    }

    /**
     * Susunan halaman: form dengan tombol Simpan Jadwal.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('simpan')
                ->footer([
                    Actions::make([
                        Action::make('simpan')->label('Simpan Jadwal')->icon('lucide-save')->submit('simpan'),
                    ])->alignEnd(),
                ]),
        ]);
    }

    /**
     * Menyimpan lewat SimpanJadwalRapor.
     */
    public function simpan(): void
    {
        $isi = $this->form->getState();
        $semester = Semester::query()->find((int) ($isi['semester_id'] ?? 0));

        if ($semester === null) {
            return;
        }

        try {
            JalankanAksi::coba(fn () => app(SimpanJadwalRapor::class)->handle(JalankanAksi::pelaku(), $semester, [
                'tanggal_akhir_hitung' => $isi['tanggal_akhir_hitung'] ?? null,
                'tanggal_pembagian_rapor' => $isi['tanggal_pembagian_rapor'] ?? null,
            ]));
        } catch (Halt) {
            return;
        }

        Notification::make()->success()->title('Jadwal rapor disimpan.')->send();
    }
}
