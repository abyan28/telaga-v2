<?php

namespace App\Filament\Pages\Absensi;

use App\Actions\Absensi\SimpanAbsensiKelas;
use App\Enums\Absensi\StatusAbsensi;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Resources\Absensi\PengajuanIzin\PengajuanIzinResource;
use App\Filament\Support\JalankanAksi;
use App\Models\Absensi\AbsensiKelas;
use App\Models\Absensi\AbsensiMurid;
use App\Models\Absensi\PengajuanIzin;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Support\Absensi\KalenderSekolah;
use App\Support\Absensi\RekapAbsensi;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Throwable;
use UnitEnum;

/**
 * Halaman Absensi Kelas (alur 8, Pencatatan absensi; spec 6.2): pilih kelas dan tanggal, lalu tandai status setiap
 * murid. Dibuka dari ponsel, jadi isiannya satu kolom. Semua murid terpilih Hadir pada tanggal yang belum diisi.
 * Aturannya ada di App\Actions\Absensi\SimpanAbsensiKelas.
 *
 * @property-read Schema $form
 */
class AbsensiKelasHarian extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Absensi';

    protected static ?string $title = 'Absensi Kelas';

    protected static ?string $navigationLabel = 'Absensi Kelas';

    protected static ?string $slug = 'absensi-kelas';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-clipboard-check';

    protected static ?int $navigationSort = 1;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /**
     * Terbuka untuk pemegang `absensi.catat_kelas` atau `absensi.koreksi`.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && ($akun->can('absensi.catat_kelas') || $akun->can('absensi.koreksi'));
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
     * Mengisi tanggal hari ini (atau dari alamat `?tanggal=`), dan kelasnya jika hanya satu atau diminta lewat `?kelas=`.
     */
    public function mount(): void
    {
        $tanggal = $this->tanggalDariAlamat() ?? today();
        $pilihan = $this->pilihanKelas($tanggal);
        $diminta = (int) request()->query('kelas');
        $kelas = isset($pilihan[$diminta]) ? $diminta : (count($pilihan) === 1 ? (int) array_key_first($pilihan) : null);

        $this->form->fill([
            'kelas_id' => $kelas,
            'tanggal' => $tanggal->toDateString(),
            'baris' => $kelas === null ? [] : self::barisMurid($kelas, $tanggal),
        ]);
    }

    /**
     * Tanggal dari alamat, atau null jika tidak sah atau di masa depan.
     */
    private function tanggalDariAlamat(): ?Carbon
    {
        $nilai = request()->query('tanggal');

        if (! is_string($nilai) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai) !== 1) {
            return null;
        }

        try {
            $tanggal = Carbon::createFromFormat('Y-m-d', $nilai)->startOfDay();
        } catch (Throwable) {
            return null;
        }

        return $tanggal->lte(today()) ? $tanggal : null;
    }

    /**
     * Kelas yang boleh diisi akun pada tanggal itu: semua kelas bagi pemegang koreksi, kelas yang diampu bagi guru.
     *
     * @return array<int, string>
     */
    private function pilihanKelas(Carbon $tanggal): array
    {
        $akun = Auth::user();

        if (! $akun instanceof Akun) {
            return [];
        }

        if ($akun->can('absensi.koreksi')) {
            return RekapAbsensi::kelasUntuk($akun, untukMengisi: true)?->with('tahunAjaran')->orderBy('nama')->get()
                ->mapWithKeys(fn (Kelas $k): array => [$k->id => "{$k->nama} ({$k->tahunAjaran->nama})"])->all() ?? [];
        }

        return Kelas::query()->diampuOleh($akun, $tanggal)->orderBy('nama')->pluck('nama', 'id')->all();
    }

    /**
     * Isian halaman: kelas, tanggal, lalu status setiap murid.
     */
    public function form(Schema $schema): Schema
    {
        $muat = fn (Get $get, Set $set) => $set('baris', blank($get('kelas_id')) || blank($get('tanggal')) ? [] : self::barisMurid((int) $get('kelas_id'), Carbon::parse($get('tanggal'))));

        return $schema
            ->statePath('data')
            ->components([
                Select::make('kelas_id')
                    ->label('Kelas')
                    ->options(fn (Get $get): array => $this->pilihanKelas(Carbon::parse($get('tanggal') ?: today())))
                    ->required()
                    ->live()
                    ->helperText(fn (Get $get): ?string => $this->pilihanKelas(Carbon::parse($get('tanggal') ?: today())) === [] ? 'Tidak ada kelas yang sedang Anda ampu pada tanggal ini.' : null)
                    ->afterStateUpdated(fn (Get $get, Set $set) => $muat($get, $set)),
                DatePicker::make('tanggal')
                    ->label('Tanggal')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->maxDate(today())
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (Get $get, Set $set) use ($muat): void {
                        if (! array_key_exists((int) $get('kelas_id'), $this->pilihanKelas(Carbon::parse($get('tanggal') ?: today())))) {
                            $set('kelas_id', null);
                        }

                        $muat($get, $set);
                    }),
                View::make('filament.absensi.keadaan-absensi')->viewData(fn (): array => ['keadaan' => $this->keadaan(), 'menunggu' => $this->pengajuanMenunggu(), 'urlPengajuan' => PengajuanIzinResource::getUrl()]),
                Repeater::make('baris')
                    ->label('Murid')
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable(false)
                    ->visible(fn (): bool => $this->keadaan()['bisaDiisi'])
                    ->schema([
                        Hidden::make('murid_id'),
                        Hidden::make('dari_pengajuan'),
                        TextInput::make('nama')->label('Nama')->disabled()->dehydrated(false),
                        ToggleButtons::make('status')
                            ->label('Status')
                            ->options(StatusAbsensi::pilihan())
                            ->colors(['hadir' => 'success', 'sakit' => 'warning', 'izin' => 'info', 'alpa' => 'danger'])
                            ->inline()
                            ->helperText(fn (Get $get): ?string => $get('dari_pengajuan') ? 'Dari pengajuan wali.' : null)
                            ->required(),
                        TextInput::make('keterangan')->label('Keterangan')->placeholder('Misalnya: demam')->maxLength(255),
                    ]),
            ]);
    }

    /**
     * Keadaan pilihan saat ini: apakah dapat diisi, alasannya jika tidak, dan penanda absensi yang sudah tersimpan.
     *
     * @return array{bisaDiisi: bool, pesan: string|null, tersimpan: string|null, jumlahMurid: int}
     */
    public function keadaan(): array
    {
        $kelas = (int) ($this->data['kelas_id'] ?? 0);
        $nilai = $this->data['tanggal'] ?? null;
        $kosong = ['bisaDiisi' => false, 'pesan' => null, 'tersimpan' => null, 'jumlahMurid' => 0];

        if ($kelas === 0 || ! is_string($nilai) || $nilai === '') {
            return $kosong;
        }

        $tanggal = Carbon::parse($nilai)->startOfDay();
        $model = Kelas::query()->with('tahunAjaran')->find($kelas);

        if ($model === null) {
            return $kosong;
        }

        if ($model->tahunAjaran->terkunci()) {
            return ['pesan' => 'Tahun ajaran kelas ini sudah Selesai, jadi absensinya dikunci.'] + $kosong;
        }

        if (! app(KalenderSekolah::class)->hariEfektif($tanggal)) {
            return ['pesan' => 'Tanggal ini bukan hari efektif (akhir pekan, hari libur, atau di luar semester), jadi absensi tidak dapat diisi.'] + $kosong;
        }

        $jumlah = count(SimpanAbsensiKelas::muridKelas($kelas, $tanggal));
        $penanda = AbsensiKelas::query()->with('penyimpan')->where('kelas_id', $kelas)->whereDate('tanggal', $tanggal)->first();

        if ($jumlah === 0) {
            return ['pesan' => 'Belum ada murid Aktif di kelas ini pada tanggal tersebut.'] + $kosong;
        }

        return [
            'bisaDiisi' => true,
            'pesan' => null,
            'tersimpan' => $penanda === null ? null : 'Absensi tanggal ini sudah disimpan oleh '.$penanda->penyimpan->nama.'. Perubahan akan dicatat di log sebagai koreksi.',
            'jumlahMurid' => $jumlah,
        ];
    }

    /**
     * Banyak pengajuan izin atau sakit yang menunggu untuk kelas terpilih, jika akun boleh melihat daftarnya (alur 8:
     * pengajuan yang belum diproses ditampilkan di halaman absensi kelas).
     */
    public function pengajuanMenunggu(): int
    {
        $kelas = (int) ($this->data['kelas_id'] ?? 0);

        if ($kelas === 0 || ! Gate::allows('viewAny', PengajuanIzin::class)) {
            return 0;
        }

        return PengajuanIzinResource::getEloquentQuery()->menunggu()->where('kelas_id', $kelas)->count();
    }

    /**
     * Baris murid yang ditempatkan di kelas pada tanggal itu, urut nama. Murid yang sudah punya catatan memakai status
     * catatannya; selain itu Hadir.
     *
     * @return list<array{murid_id: int, nama: string, status: string, keterangan: string|null, dari_pengajuan: bool}>
     */
    public static function barisMurid(int $idKelas, Carbon $tanggal): array
    {
        $murid = Murid::query()->whereIn('id', SimpanAbsensiKelas::muridKelas($idKelas, $tanggal))->orderBy('nama_lengkap')->get();
        $catatan = AbsensiMurid::query()->whereDate('tanggal', $tanggal)->whereIn('murid_id', $murid->modelKeys())->get()->keyBy('murid_id');

        return $murid->map(function (Murid $m) use ($catatan): array {
            $c = $catatan->get($m->id);

            return [
                'murid_id' => $m->id,
                'nama' => $m->nama_lengkap,
                'status' => $c?->status->value ?? StatusAbsensi::Hadir->value,
                'keterangan' => $c?->keterangan,
                'dari_pengajuan' => $c?->pengajuan_izin_id !== null,
            ];
        })->values()->all();
    }

    /**
     * Susunan halaman: satu form dengan tombol Simpan Absensi.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('simpan')
                ->footer([
                    Actions::make([
                        Action::make('simpan')->label('Simpan Absensi')->icon('lucide-save')->submit('simpan')->visible(fn (): bool => $this->keadaan()['bisaDiisi']),
                    ])->alignEnd(),
                ]),
        ]);
    }

    /**
     * Menyimpan lewat SimpanAbsensiKelas, lalu memuat ulang baris agar status terbaru tampil.
     */
    public function simpan(): void
    {
        $isi = $this->form->getState();

        try {
            JalankanAksi::coba(fn () => app(SimpanAbsensiKelas::class)->handle(
                JalankanAksi::pelaku(),
                (int) $isi['kelas_id'],
                (string) $isi['tanggal'],
                array_map(fn (array $b): array => ['murid_id' => $b['murid_id'], 'status' => $b['status'], 'keterangan' => $b['keterangan'] ?? null], array_values((array) ($isi['baris'] ?? []))),
            ));
        } catch (Halt) {
            return;
        }

        $this->form->fill([
            'kelas_id' => $isi['kelas_id'],
            'tanggal' => $isi['tanggal'],
            'baris' => self::barisMurid((int) $isi['kelas_id'], Carbon::parse($isi['tanggal'])),
        ]);

        Notification::make()->success()->title('Absensi disimpan.')->send();
    }
}
