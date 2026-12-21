<?php

namespace App\Filament\Pages\Beranda;

use App\Actions\Beranda\SimpanFotoKartu;
use App\Actions\Beranda\SimpanFotoPembuka;
use App\Actions\Beranda\SimpanKaryaAnak;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Beranda\BagianSitus;
use App\Enums\Beranda\GambarFasilitas;
use App\Enums\Beranda\GambarPembiasaan;
use App\Enums\Beranda\IkonKegiatan;
use App\Enums\Sistem\Izin;
use App\Enums\Sistem\KunciPengaturan;
use App\Filament\Forms\PetaKoordinat;
use App\Filament\Forms\Select;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\KerangkaProfil;
use App\Filament\Support\Notifikasi;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Sistem\Akun;
use App\Support\AlamatSitus;
use App\Support\Beranda\IsiSitus;
use App\Support\Beranda\PratinjauSitus;
use App\Support\Pengaturan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Renderless;
use UnitEnum;

/**
 * Halaman Isi Halaman (alur 13, spec 9.1): isi landing page per bagian. Susunan bagiannya tetap, Operator hanya
 * mengisi kolomnya. Perubahan langsung tampil tanpa persetujuan.
 *
 * @property-read Schema $form
 */
class IsiHalaman extends Page
{
    protected static ?string $title = 'Isi Halaman';

    protected static ?string $navigationLabel = 'Isi Halaman';

    protected static ?string $slug = 'isi-halaman';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-layout-template';

    protected static string|UnitEnum|null $navigationGroup = 'Situs Sekolah';

    protected static ?int $navigationSort = 1;

    /**
     * Bagian landing page yang diberi bingkai di pratinjau untuk setiap tab, dengan namanya.
     *
     * @var array<string, array<string, string>>
     */
    public const BAGIAN_TAB = [
        'Pembuka' => ['pembuka' => 'Pembuka'],
        'Profil' => ['profil' => 'Profil'],
        'Program Kelas' => ['program' => 'Program Kelas'],
        'Kegiatan Belajar' => ['kegiatan' => 'Kegiatan Belajar'],
        'Sehari di Sekolah' => ['sehari' => 'Sehari di Sekolah'],
        'Pembiasaan Islami' => ['pembiasaan' => 'Pembiasaan Islami'],
        'Fasilitas' => ['fasilitas' => 'Fasilitas'],
        'Info PPDB' => ['ppdb' => 'Info PPDB'],
        'Kontak' => ['kontak' => 'Kontak'],
        'Berita, Galeri, dan Kaki Halaman' => ['berita' => 'Berita', 'galeri' => 'Galeri', 'kaki' => 'Kaki Halaman'],
    ];

    /** @var array<string, mixed> */
    public ?array $data = [];

    /**
     * Hanya pemegang izin `situs.kelola`.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && $akun->punyaIzin(Izin::SitusKelola);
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
     * Mengisi form dengan nilai tersimpan. Isian yang belum disimpan dibiarkan kosong, bawaannya tampil sebagai petunjuk.
     */
    public function mount(): void
    {
        $pembaca = app(Pengaturan::class);
        $isi = [];

        foreach (SimpanPengaturan::kunciSitus() as $kunci) {
            $isi[$kunci->value] = $pembaca->tersimpan($kunci);
        }

        foreach ([
            KunciPengaturan::SitusKataBerganti, KunciPengaturan::SitusFakta, KunciPengaturan::SitusMisi, KunciPengaturan::SitusTanyaJawabPpdb,
            KunciPengaturan::SitusJudulBagian, KunciPengaturan::SitusProgramKelas, KunciPengaturan::SitusKegiatan,
            KunciPengaturan::SitusJadwalHarian, KunciPengaturan::SitusPembiasaan, KunciPengaturan::SitusFasilitas,
        ] as $daftar) {
            $isi[$daftar->value] = (array) $isi[$daftar->value];
        }

        // Pilihan sumber gambar kartu mengikuti isi tersimpan: berfoto sendiri bila ada fotonya, selain itu ilustrasi bawaan.
        foreach ([KunciPengaturan::SitusPembiasaan, KunciPengaturan::SitusFasilitas] as $daftar) {
            $isi[$daftar->value] = array_map(
                fn (mixed $kartu): mixed => is_array($kartu) ? [...$kartu, 'sumber' => filled($kartu['foto'] ?? null) ? 'foto' : 'bawaan'] : $kartu,
                $isi[$daftar->value],
            );
        }

        $this->form->fill($isi);
    }

    /**
     * Isian per bagian landing page. Peramban memeriksa panjang dan pola, server memeriksa ulang di SimpanPengaturan.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([KerangkaProfil::tabs([
                KerangkaProfil::tabForm('Pembuka', 'lucide-door-open', 'Bagian paling atas. Tulisan {kata} di judul diganti bergantian dengan kata-kata di bawah.', null, [
                    TextInput::make(KunciPengaturan::SitusJudul->value)
                        ->label('Judul')
                        ->placeholder((string) KunciPengaturan::SitusJudul->bawaan())
                        ->helperText('Kosongkan untuk memakai judul bawaan.')
                        ->maxLength(150)
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                    TagsInput::make(KunciPengaturan::SitusKataBerganti->value)
                        ->label('Kata yang Berganti')
                        ->placeholder('Ketik kata lalu tekan Enter')
                        ->helperText('Kosongkan untuk memakai '.implode(', ', (array) KunciPengaturan::SitusKataBerganti->bawaan()).'. Paling panjang 30 huruf per kata.')
                        ->nestedRecursiveRules(['max:30']),
                    Textarea::make(KunciPengaturan::SitusPengantar->value)
                        ->label('Kalimat Pengantar')
                        ->rows(3)
                        ->maxLength(2000)
                        ->extraInputAttributes(ValidasiPeramban::atribut()),

                    // Tombol unggah ada di kepala kartu (kunci `foto` dan `karya`).
                    Section::make('Foto Pembuka')->icon('lucide-image')
                        ->key('foto')
                        ->description('Tampil di bingkai lengkung. JPG, PNG, atau WebP, paling besar 10 MB.')
                        ->headerActions([$this->aksiUnggahFoto(), $this->aksiHapusFoto()])
                        ->schema([
                            View::make('filament.situs.foto-pembuka')->viewData(fn (): array => ['url' => app(IsiSitus::class)->pembuka()['foto']]),
                        ]),

                    Section::make('Karya Anak')->icon('lucide-palette')
                        ->key('karya')
                        ->description('Paling banyak 4 gambar karya murid yang sudah dipindai, sebagai hiasan di bagian pembuka. PNG atau JPG, paling besar 5 MB. Nama anak tidak ditampilkan.')
                        ->headerActions([$this->aksiUnggahKarya()])
                        ->schema([
                            View::make('filament.situs.karya-anak')->viewData(fn (): array => ['karya' => app(IsiSitus::class)->karyaAnak()]),
                        ]),

                    Section::make('Fakta Sekolah')->icon('lucide-hash')
                        ->description('Paling banyak tiga, misalnya tahun berdiri atau jumlah guru. Isi hanya angka yang dapat dibuktikan. Fakta tidak tampil jika kosong.')
                        ->schema([
                            Repeater::make(KunciPengaturan::SitusFakta->value)
                                ->hiddenLabel()
                                ->maxItems(3)
                                ->defaultItems(0)
                                ->addActionLabel('Tambah Fakta')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('nilai')->label('Nilai')->placeholder('2002')->required()->maxLength(20)->extraInputAttributes(ValidasiPeramban::atribut()),
                                    TextInput::make('keterangan')->label('Keterangan')->placeholder('mendidik anak usia dini sejak')->required()->maxLength(100)->extraInputAttributes(ValidasiPeramban::atribut()),
                                ]),
                        ]),
                ]),

                KerangkaProfil::tabForm('Profil', 'lucide-school', 'Bagian ini tidak tampil jika semuanya kosong. Akreditasi diambil dari Pengaturan.', null, [
                    $this->isianJudul(BagianSitus::Profil),
                    Textarea::make(KunciPengaturan::SitusProfil->value)->label('Profil Sekolah')->rows(5)->maxLength(5000)->extraInputAttributes(ValidasiPeramban::atribut()),
                    Textarea::make(KunciPengaturan::SitusVisi->value)->label('Visi')->rows(3)->maxLength(2000)->extraInputAttributes(ValidasiPeramban::atribut()),
                    Repeater::make(KunciPengaturan::SitusMisi->value)
                        ->label('Misi')
                        ->defaultItems(0)
                        ->addActionLabel('Tambah Misi')
                        ->simple(TextInput::make('teks')->label('Butir Misi')->required()->maxLength(500)->extraInputAttributes(ValidasiPeramban::atribut())),
                ]),

                KerangkaProfil::tabForm('Program Kelas', 'lucide-users', 'Satu kartu untuk setiap kelompok, paling banyak 4. Bagian ini tidak tampil jika kosong.', null, [
                    $this->isianJudul(BagianSitus::Program),
                    Repeater::make(KunciPengaturan::SitusProgramKelas->value)
                        ->label('Kelompok')
                        ->defaultItems(0)
                        ->maxItems(4)
                        ->addActionLabel('Tambah Kelompok')
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => $state['nama'] ?? null)
                        ->columns(2)
                        ->schema([
                            TextInput::make('nama')->label('Nama Kelompok')->placeholder('Kelompok A')->required()->maxLength(50)->extraInputAttributes(ValidasiPeramban::atribut()),
                            TextInput::make('usia')->label('Usia')->placeholder('Usia 4–5 tahun')->maxLength(50)->extraInputAttributes(ValidasiPeramban::atribut()),
                            Textarea::make('keterangan')->label('Keterangan')->rows(2)->maxLength(300)->columnSpanFull()->extraInputAttributes(ValidasiPeramban::atribut()),
                            TagsInput::make('poin')->label('Butir Program')->placeholder('Ketik butir lalu tekan Enter')
                                ->helperText('Paling banyak 6 butir, masing-masing paling panjang 100 huruf.')
                                ->nestedRecursiveRules(['max:100'])->rules(['max:6'])->columnSpanFull(),
                        ]),
                ]),

                KerangkaProfil::tabForm('Kegiatan Belajar', 'lucide-puzzle', 'Kotak kegiatan dengan ikon, paling banyak 9. Bagian ini tidak tampil jika kosong.', null, [
                    $this->isianJudul(BagianSitus::Kegiatan),
                    Repeater::make(KunciPengaturan::SitusKegiatan->value)
                        ->label('Kegiatan')
                        ->defaultItems(0)
                        ->maxItems(9)
                        ->addActionLabel('Tambah Kegiatan')
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => $state['judul'] ?? null)
                        ->columns(2)
                        ->schema([
                            Select::make('ikon')->label('Ikon')->options(IkonKegiatan::pilihan())->required()->native(false),
                            TextInput::make('judul')->label('Judul')->required()->maxLength(60)->extraInputAttributes(ValidasiPeramban::atribut()),
                            Textarea::make('keterangan')->label('Keterangan')->rows(2)->maxLength(200)->columnSpanFull()->extraInputAttributes(ValidasiPeramban::atribut()),
                        ]),
                ]),

                KerangkaProfil::tabForm('Sehari di Sekolah', 'lucide-sun', 'Jadwal kegiatan sehari, paling banyak 10, ditampilkan urut jam. Bagian ini tidak tampil jika kosong.', null, [
                    $this->isianJudul(BagianSitus::Sehari),
                    Repeater::make(KunciPengaturan::SitusJadwalHarian->value)
                        ->label('Jadwal')
                        ->defaultItems(0)
                        ->maxItems(10)
                        ->addActionLabel('Tambah Jadwal')
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => trim(substr((string) ($state['jam'] ?? ''), 0, 5).' '.($state['kegiatan'] ?? '')) ?: null)
                        ->columns(2)
                        ->schema([
                            TimePicker::make('jam')->label('Jam')->seconds(false)->required(),
                            TextInput::make('kegiatan')->label('Kegiatan')->required()->maxLength(60)->extraInputAttributes(ValidasiPeramban::atribut()),
                            Textarea::make('keterangan')->label('Keterangan')->rows(2)->maxLength(200)->columnSpanFull()->extraInputAttributes(ValidasiPeramban::atribut()),
                        ]),
                ]),

                KerangkaProfil::tabForm('Pembiasaan Islami', 'lucide-hand-heart', 'Kartu pembiasaan dengan ilustrasi bawaan atau foto sendiri, paling banyak 8. Bagian ini tidak tampil jika kosong.', null, [
                    $this->isianJudul(BagianSitus::Pembiasaan),
                    Repeater::make(KunciPengaturan::SitusPembiasaan->value)
                        ->label('Pembiasaan')
                        ->defaultItems(0)
                        ->maxItems(8)
                        ->addActionLabel('Tambah Pembiasaan')
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => $state['judul'] ?? null)
                        ->columns(2)
                        ->schema([
                            ...$this->isianGambarKartu(GambarPembiasaan::pilihan()),
                            TextInput::make('judul')->label('Judul')->required()->maxLength(60)->extraInputAttributes(ValidasiPeramban::atribut()),
                            Textarea::make('keterangan')->label('Keterangan')->rows(2)->maxLength(200)->columnSpanFull()->extraInputAttributes(ValidasiPeramban::atribut()),
                        ]),
                ]),

                KerangkaProfil::tabForm('Fasilitas', 'lucide-house', 'Kartu fasilitas dengan ilustrasi bawaan atau foto sendiri, paling banyak 8. Bagian ini tidak tampil jika kosong.', null, [
                    $this->isianJudul(BagianSitus::Fasilitas),
                    Repeater::make(KunciPengaturan::SitusFasilitas->value)
                        ->label('Fasilitas')
                        ->defaultItems(0)
                        ->maxItems(8)
                        ->addActionLabel('Tambah Fasilitas')
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => $state['nama'] ?? null)
                        ->columns(2)
                        ->schema([
                            ...$this->isianGambarKartu(GambarFasilitas::pilihan()),
                            TextInput::make('nama')->label('Nama')->required()->maxLength(60)->extraInputAttributes(ValidasiPeramban::atribut()),
                            Textarea::make('keterangan')->label('Keterangan')->rows(2)->maxLength(200)->columnSpanFull()->extraInputAttributes(ValidasiPeramban::atribut()),
                        ]),
                ]),

                KerangkaProfil::tabForm('Info PPDB', 'lucide-clipboard-list', 'Tanggal, syarat usia, dokumen, dan biaya diambil otomatis dari periode PPDB yang dibuka. Langkah mendaftar mengikuti alur PPDB.', null, [
                    $this->isianJudul(BagianSitus::Langkah),
                    $this->isianJudul(BagianSitus::Tanya),
                    TextInput::make(KunciPengaturan::SitusPpdbBerikutnya->value)
                        ->label('Perkiraan Dibuka Berikutnya')
                        ->placeholder('Oktober 2027')
                        ->helperText('Tampil saat tidak ada periode yang dibuka.')
                        ->maxLength(100)
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                    Repeater::make(KunciPengaturan::SitusTanyaJawabPpdb->value)
                        ->label('Tanya Jawab')
                        ->defaultItems(0)
                        ->addActionLabel('Tambah Tanya Jawab')
                        ->schema([
                            TextInput::make('pertanyaan')->label('Pertanyaan')->required()->maxLength(300)->extraInputAttributes(ValidasiPeramban::atribut()),
                            Textarea::make('jawaban')->label('Jawaban')->required()->rows(3)->maxLength(2000)->extraInputAttributes(ValidasiPeramban::atribut()),
                        ]),
                ]),

                KerangkaProfil::tabForm('Kontak', 'lucide-phone', 'Alamat diambil dari Pengaturan. Bagian ini tidak tampil jika alamat dan semua kontak kosong. Nomor WhatsApp juga dipakai tombol WhatsApp.', 2, [
                    $this->isianJudul(BagianSitus::Kontak)->columnSpanFull(),
                    TextInput::make(KunciPengaturan::KontakWhatsapp->value)->label('WhatsApp')->inputMode('numeric')->maxLength(14)
                        ->helperText('Angka saja. Tanda baca ditambahkan otomatis saat tampil.')
                        ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: ['pattern' => '[0-9]{9,14}', 'title' => 'Nomor WhatsApp hanya berisi angka, 9 sampai 14 digit.'])),
                    TextInput::make(KunciPengaturan::KontakEmail->value)->label('Email Sekolah')->email()->maxLength(150)
                        ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: ['autocapitalize' => 'none', 'spellcheck' => 'false'])),
                    TextInput::make(KunciPengaturan::KontakJamLayanan->value)->label('Jam Layanan')->placeholder('Senin–Jumat, 07.00–12.00')->maxLength(100)
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                    PetaKoordinat::make()->isian(KunciPengaturan::TitikPeta->value.'.lintang', KunciPengaturan::TitikPeta->value.'.bujur')->judul('Geser pin ke lokasi sekolah', 'Peta untuk memilih lokasi sekolah di situs', 'lokasi sekolah'),
                    TextInput::make(KunciPengaturan::TitikPeta->value.'.lintang')->label('Lintang Peta')
                        ->placeholder((string) KunciPengaturan::TitikPeta->bawaan()['lintang'])
                        ->helperText('Salin dari Google Maps. Kosongkan keduanya untuk memakai titik bawaan.')
                        ->numeric()->minValue(-90)->maxValue(90)->requiredWith(KunciPengaturan::TitikPeta->value.'.bujur')
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                    TextInput::make(KunciPengaturan::TitikPeta->value.'.bujur')->label('Bujur Peta')
                        ->placeholder((string) KunciPengaturan::TitikPeta->bawaan()['bujur'])
                        ->numeric()->minValue(-180)->maxValue(180)->requiredWith(KunciPengaturan::TitikPeta->value.'.lintang')
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                    ...array_map(fn (KunciPengaturan $kunci): TextInput => TextInput::make($kunci->value)
                        ->label($kunci->label())
                        ->url()
                        ->maxLength(255)
                        ->placeholder((string) $kunci->bawaan())
                        ->helperText('Alamat lengkap berawalan https://. Kosongkan untuk memakai alamat bawaan.')
                        ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: ['autocapitalize' => 'none', 'spellcheck' => 'false'])),
                        [KunciPengaturan::MedsosInstagram, KunciPengaturan::MedsosFacebook, KunciPengaturan::MedsosYoutube]),
                ]),

                KerangkaProfil::tabForm('Berita, Galeri, dan Kaki Halaman', 'lucide-heading', 'Judul bagian Berita dan Galeri, serta kalimat ajakan di kaki halaman.', null, [
                    $this->isianJudul(BagianSitus::Berita),
                    $this->isianJudul(BagianSitus::Galeri),
                    $this->isianJudul(BagianSitus::Ajakan),
                ]),
            ])]);
    }

    /**
     * Pilihan gambar satu kartu Pembiasaan Islami atau Fasilitas (Task 14.30): ilustrasi bawaan, atau foto sendiri yang
     * dikecilkan dan dikompres saat disimpan. Ilustrasi tetap tersimpan sebagai cadangan, sehingga kartu tanpa foto
     * memakainya. Berkas fotonya diperiksa isinya di `SimpanFotoKartu`, bukan hanya dari ekstensi.
     *
     * @param  array<string, string>  $ilustrasi  nilai => nama ilustrasi bawaan
     * @return list<Component>
     */
    private function isianGambarKartu(array $ilustrasi): array
    {
        return [
            Radio::make('sumber')->label('Gambar')
                ->options(['bawaan' => 'Ilustrasi bawaan', 'foto' => 'Foto sendiri'])
                ->default('bawaan')
                ->inline()
                ->live()
                ->dehydrated(false)
                ->columnSpanFull(),
            Select::make('gambar')->label('Ilustrasi')->options($ilustrasi)->default(array_key_first($ilustrasi))->required()->native(false)
                ->visible(fn (Get $get): bool => $get('sumber') !== 'foto')
                ->dehydratedWhenHidden(),
            FileUpload::make('foto')->label('Foto')
                ->helperText('JPG, PNG, atau WebP, paling besar 10 MB. Foto dikecilkan otomatis. Foto yang menampilkan wajah anak mengikuti kebijakan sekolah, sama seperti Galeri.')
                ->image()
                ->imagePreviewHeight('160')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(10240)
                ->disk('public')
                ->visibility('public')
                ->visible(fn (Get $get): bool => $get('sumber') === 'foto')
                ->required(fn (Get $get): bool => $get('sumber') === 'foto')
                ->saveUploadedFileUsing(fn (UploadedFile $file): string => app(SimpanFotoKartu::class)->handle(JalankanAksi::pelaku(), $file)),
        ];
    }

    /**
     * Isian judul dan pengantar satu bagian. Bawaannya tampil sebagai petunjuk dan dipakai bila dikosongkan.
     */
    private function isianJudul(BagianSitus $bagian): Component
    {
        $jalur = KunciPengaturan::SitusJudulBagian->value.'.'.$bagian->value;
        $isian = [
            TextInput::make("{$jalur}.judul")
                ->label($bagian === BagianSitus::Ajakan ? 'Kalimat Ajakan' : 'Judul '.$bagian->label())
                ->placeholder($bagian->judulBawaan())
                ->helperText('Kosongkan untuk memakai bawaan.')
                ->maxLength(120)
                ->extraInputAttributes(ValidasiPeramban::atribut()),
        ];

        if ($bagian->punyaPengantar()) {
            $isian[] = TextInput::make("{$jalur}.pengantar")
                ->label('Pengantar '.$bagian->label())
                ->placeholder($bagian->pengantarBawaan() ?? 'Tanpa pengantar')
                ->maxLength(300)
                ->extraInputAttributes(ValidasiPeramban::atribut());
        }

        return Grid::make(2)->schema($isian);
    }

    /**
     * Susunan halaman: satu form dengan tombol Simpan di bawahnya.
     */
    public function content(Schema $schema): Schema
    {
        // Isian di kiri, panel Pratinjau di kanan (ui 2).
        return $schema->components([
            Grid::make(1)->extraAttributes(['class' => 'telaga-berpratinjau'])->schema([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('simpan')
                    ->footer([
                        Actions::make([
                            // Lihat Situs ada di kartu isian (Task 14.5), bukan di kepala halaman.
                            Action::make('lihat')->label('Lihat Situs')->icon('lucide-external-link')->color('gray')->url(AlamatSitus::urlLanding(), shouldOpenInNewTab: true),
                            Action::make('simpan')->label('Simpan')->icon('lucide-save')->submit('simpan')->keyBindings(['mod+s']),
                        ])->alignEnd(),
                    ]),
                View::make('filament.situs.lembar-pratinjau')->viewData(['bagian' => self::BAGIAN_TAB]),
            ]),
        ]);
    }

    /**
     * Landing page dengan isian yang sedang diketik, diminta panel Pratinjau. Tidak menyimpan dan tidak memeriksa isian.
     */
    #[Renderless]
    public function htmlPratinjau(): string
    {
        // Bentuknya disamakan dengan getState(), tanpa memeriksa isian yang belum selesai diketik.
        $isi = ['data' => $this->data ?? []];
        $this->form->dehydrateState($isi);
        $this->form->mutateDehydratedState($isi);

        return app(PratinjauSitus::class)->landing((array) ($isi['data'] ?? []));
    }

    /**
     * Menyimpan semua isian lewat SimpanPengaturan, yang memeriksa izin, memeriksa isian, dan mencatat log.
     */
    public function simpan(): void
    {
        $isi = $this->form->getState();

        try {
            app(SimpanPengaturan::class)->isiSitus(JalankanAksi::pelaku(), $isi);
        } catch (ValidationException $e) {
            Notifikasi::gagal($e->validator->errors()->first())->send();

            return;
        }

        $this->dispatch('isi-tersimpan');
        Notification::make()->success()->title('Isi halaman disimpan.')->send();
    }

    /**
     * Konfirmasi hapus satu gambar karya anak, dipanggil dari tombol di bawah gambarnya.
     */
    public function hapusKaryaAction(): Action
    {
        return Action::make('hapusKarya')
            ->label('Hapus')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Hapus Gambar Karya Anak?')
            ->modalDescription('Gambar ini tidak lagi tampil di situs.')
            ->action(function (array $arguments): void {
                JalankanAksi::coba(fn () => app(SimpanKaryaAnak::class)->hapus(JalankanAksi::pelaku(), (string) ($arguments['lokasi'] ?? '')));
                $this->dispatch('pratinjau-segarkan');
                Notification::make()->success()->title('Gambar dihapus.')->send();
            });
    }

    /**
     * Jendela unggah satu gambar karya anak. Hilang setelah sudah ada empat.
     */
    private function aksiUnggahKarya(): Action
    {
        return Action::make('unggahKarya')
            ->label('Unggah Gambar')
            ->icon('lucide-upload')
            ->visible(fn (): bool => count(app(IsiSitus::class)->karyaAnak()) < SimpanKaryaAnak::MAKSIMAL)
            ->modalHeading('Unggah Karya Anak')
            ->modalSubmitActionLabel('Unggah')
            ->schema([
                FileUpload::make('berkas')->label('Gambar')->image()->acceptedFileTypes(['image/png', 'image/jpeg'])
                    ->maxSize(5120)->storeFiles(false)->required(),
            ])
            ->action(function (array $data): void {
                $berkas = is_array($data['berkas']) ? reset($data['berkas']) : $data['berkas'];

                if (! $berkas instanceof UploadedFile) {
                    return;
                }

                JalankanAksi::coba(fn () => app(SimpanKaryaAnak::class)->tambah(JalankanAksi::pelaku(), $berkas));
                $this->dispatch('pratinjau-segarkan');
                Notification::make()->success()->title('Gambar tersimpan.')->send();
            });
    }

    /**
     * Jendela unggah foto pembuka. Foto lama diganti.
     */
    private function aksiUnggahFoto(): Action
    {
        return Action::make('unggahFotoPembuka')
            ->label('Unggah Foto')
            ->icon('lucide-upload')
            ->modalHeading('Unggah Foto Pembuka')
            ->modalSubmitActionLabel('Unggah')
            ->schema([
                FileUpload::make('berkas')->label('Foto')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(10240)->storeFiles(false)->required(),
            ])
            ->action(function (array $data): void {
                $berkas = is_array($data['berkas']) ? reset($data['berkas']) : $data['berkas'];

                if (! $berkas instanceof UploadedFile) {
                    return;
                }

                JalankanAksi::coba(fn () => app(SimpanFotoPembuka::class)->handle(JalankanAksi::pelaku(), $berkas));
                $this->dispatch('pratinjau-segarkan');
                Notification::make()->success()->title('Foto pembuka tersimpan.')->send();
            });
    }

    /**
     * Konfirmasi hapus foto pembuka. Hanya tampil jika fotonya ada.
     */
    private function aksiHapusFoto(): Action
    {
        return Action::make('hapusFotoPembuka')
            ->label('Hapus Foto')
            ->icon('lucide-trash-2')
            ->color('danger')
            ->outlined()
            ->visible(fn (): bool => app(IsiSitus::class)->pembuka()['foto'] !== null)
            ->requiresConfirmation()
            ->modalHeading('Hapus Foto Pembuka?')
            ->modalDescription('Situs sekolah akan tampil tanpa foto pembuka.')
            ->action(function (): void {
                JalankanAksi::coba(fn () => app(SimpanFotoPembuka::class)->handle(JalankanAksi::pelaku(), null));
                $this->dispatch('pratinjau-segarkan');
                Notification::make()->success()->title('Foto pembuka dihapus.')->send();
            });
    }
}
