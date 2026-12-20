<?php

namespace App\Filament\Pages\Sistem;

use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Keuangan\JenisAkunKas;
use App\Enums\Sistem\KunciPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Support\DenganBerandaDiRute;
use App\Filament\Support\KerangkaProfil;
use App\Filament\Support\Notifikasi;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\Wilayah;
use App\Models\Keuangan\AkunKas;
use App\Models\Sistem\Akun;
use App\Support\Pengaturan as PembacaPengaturan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Halaman Pengaturan di panel staf (spec 1.4): identitas sekolah, kontak, surat, serta angka dan teks yang dipakai
 * aturan keuangan, PPDB, absensi, rapor, dan email. Hanya pemegang izin pengaturan.ubah (bawaannya Admin). Jam kerja,
 * isi situs, dan gambar rapor atau surat diatur di halamannya sendiri.
 *
 * @property-read Schema $form
 */
class Pengaturan extends Page
{
    use DenganBerandaDiRute;

    protected static ?string $title = 'Pengaturan';

    protected static ?string $slug = 'pengaturan';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-settings';

    protected static string|UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?int $navigationSort = 3;

    /** Pengaturan yang diisi lewat halaman ini, dan isinya berupa teks biasa. */
    private const KUNCI_TEKS = [
        KunciPengaturan::NamaAplikasi,
        KunciPengaturan::KepanjanganAplikasi,
        KunciPengaturan::NamaSekolah,
        KunciPengaturan::Nsm,
        KunciPengaturan::Npsn,
        KunciPengaturan::NamaYayasan,
        KunciPengaturan::AktaNotaris,
        KunciPengaturan::Akreditasi,
        KunciPengaturan::SkIzinOperasional,
        KunciPengaturan::Alamat,
        KunciPengaturan::Kota,
        KunciPengaturan::KontakTelepon,
        KunciPengaturan::KontakWhatsapp,
        KunciPengaturan::KontakEmail,
        KunciPengaturan::KontakJamLayanan,
        KunciPengaturan::FormatNomorSurat,
        KunciPengaturan::JabatanPenandaSurat,
        KunciPengaturan::BatasBayarBiayaPendaftaran,
        KunciPengaturan::PersenSyaratAktif,
        KunciPengaturan::PersenPotonganPengunduranDiri,
        KunciPengaturan::BatasPindahanKelompokB,
        KunciPengaturan::BulanPembagianTabungan,
        KunciPengaturan::FaseRapor,
        KunciPengaturan::RefleksiGuruBawaan,
        KunciPengaturan::BatasEmailMassalHarian,
        KunciPengaturan::JedaTapKartu,
        KunciPengaturan::LamaProfilTap,
    ];

    /** @var array<string, mixed> */
    public ?array $data = [];

    /**
     * Hanya pemegang izin pengaturan.ubah yang boleh membuka halaman ini.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && $akun->can('pengaturan.ubah');
    }

    /**
     * Mengisi form dengan nilai yang tersimpan. Pengaturan yang belum diisi dibiarkan kosong,
     * sedangkan nilai bawaannya tampil sebagai petunjuk di isian.
     */
    public function mount(): void
    {
        $pembaca = app(PembacaPengaturan::class);
        $isi = [];

        foreach ([...self::KUNCI_TEKS, KunciPengaturan::Logo] as $kunci) {
            $isi[$kunci->value] = $pembaca->tersimpan($kunci);
        }

        $isi[KunciPengaturan::KodeWilayahSekolah->value] = $pembaca->tersimpan(KunciPengaturan::KodeWilayahSekolah);
        $isi[KunciPengaturan::TahunBerdiri->value] = $pembaca->tersimpan(KunciPengaturan::TahunBerdiri);
        $isi[KunciPengaturan::AkunPenandaTanganId->value] = $pembaca->tersimpan(KunciPengaturan::AkunPenandaTanganId);
        $isi[KunciPengaturan::TanggalBuatSpp->value] = $pembaca->tersimpan(KunciPengaturan::TanggalBuatSpp);
        $isi[KunciPengaturan::AkunKasTunaiBawaanId->value] = $pembaca->tersimpan(KunciPengaturan::AkunKasTunaiBawaanId);
        $isi[KunciPengaturan::AkunKasTabunganBawaanId->value] = $pembaca->tersimpan(KunciPengaturan::AkunKasTabunganBawaanId);
        $isi[KunciPengaturan::NamaAplikasi->value] = $pembaca->ambil(KunciPengaturan::NamaAplikasi);
        // Kotak centang tidak punya petunjuk bawaan, jadi hari yang sedang berlaku langsung tercentang.
        $isi[KunciPengaturan::HariSekolah->value] = $pembaca->ambil(KunciPengaturan::HariSekolah);
        $isi[KunciPengaturan::AbsenPonselAktif->value] = (bool) $pembaca->ambil(KunciPengaturan::AbsenPonselAktif);

        $this->form->fill($isi);
    }

    /**
     * Isian halaman. Peramban memeriksa wajib, panjang, dan pola, server memeriksa ulang di SimpanPengaturan.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([KerangkaProfil::tabs([
                KerangkaProfil::tabForm('Identitas Aplikasi dan Sekolah', 'lucide-school', 'Tampil di bagian atas layar, judul halaman, kaki halaman, dan surat.', 2, [
                    TextInput::make(KunciPengaturan::NamaAplikasi->value)
                        ->label('Nama Aplikasi')
                        ->required()
                        ->maxLength(50)
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                    TextInput::make(KunciPengaturan::KepanjanganAplikasi->value)
                        ->label('Kepanjangan Nama Aplikasi')
                        ->placeholder((string) KunciPengaturan::KepanjanganAplikasi->bawaan())
                        ->helperText('Tampil di halaman masuk dan footer panel. Kosongkan untuk memakai bawaan.')
                        ->maxLength(150)
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                    TextInput::make(KunciPengaturan::NamaSekolah->value)
                        ->label('Nama Sekolah')
                        ->required()
                        ->maxLength(150)
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                    TextInput::make(KunciPengaturan::Kota->value)
                        ->label('Kota')
                        ->required()
                        ->helperText('Tempat di pengesahan rapor dan surat.')
                        ->maxLength(100)
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                    TextInput::make(KunciPengaturan::Nsm->value)
                        ->label('NSM')
                        ->maxLength(12)
                        ->inputMode('numeric')
                        ->helperText('12 digit angka. Dipakai sebagai awalan NIS; selama kosong, NIS belum diberikan.')
                        ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: [
                            'pattern' => '[0-9]{12}',
                            'title' => 'NSM berisi tepat 12 digit angka.',
                        ])),
                    TextInput::make(KunciPengaturan::Npsn->value)
                        ->label('NPSN')
                        ->maxLength(8)
                        ->inputMode('numeric')
                        ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: [
                            'pattern' => '[0-9]{8}',
                            'title' => 'NPSN berisi tepat 8 angka.',
                        ])),
                    TextInput::make(KunciPengaturan::NamaYayasan->value)
                        ->label('Nama Yayasan')
                        ->maxLength(150)
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                    TextInput::make(KunciPengaturan::TahunBerdiri->value)
                        ->label('Tahun Berdiri')
                        ->numeric()
                        ->minValue(1900)
                        ->maxValue((int) now()->year)
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                    TextInput::make(KunciPengaturan::AktaNotaris->value)
                        ->label('Akta Notaris')
                        ->helperText('Nomor dan tanggal akta.')
                        ->maxLength(255)
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                    TextInput::make(KunciPengaturan::SkIzinOperasional->value)
                        ->label('SK Izin Operasional')
                        ->helperText('Nomor dan tanggal SK.')
                        ->maxLength(255)
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                    TextInput::make(KunciPengaturan::Akreditasi->value)
                        ->label('Akreditasi')
                        ->helperText('Peringkat, nomor SK, dan tanggal berlaku sampai.')
                        ->maxLength(255)
                        ->columnSpanFull()
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                    Select::make(KunciPengaturan::KodeWilayahSekolah->value)
                        ->label('Wilayah Sekolah')
                        ->helperText('Kabupaten atau kota sekolah. Menjadi pilihan awal alamat di formulir pendaftaran dan data murid.')
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search): array => Wilayah::pilihanKabupatenLengkap($search))
                        ->searchPrompt('Ketik nama kabupaten atau kota')
                        ->getOptionLabelUsing(fn (?string $value): ?string => Wilayah::namaLengkapDari($value)),
                    Textarea::make(KunciPengaturan::Alamat->value)
                        ->label('Alamat Sekolah')
                        ->required()
                        ->helperText('Tampil di kop surat.')
                        ->rows(3)
                        ->maxLength(500)
                        ->columnSpanFull()
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                    FileUpload::make(KunciPengaturan::Logo->value)
                        ->label('Logo Sekolah')
                        ->helperText('PNG atau JPG, paling besar 1 MB.')
                        ->image()
                        ->acceptedFileTypes(['image/png', 'image/jpeg'])
                        ->maxSize(1024)
                        ->disk('public')
                        ->directory('logo')
                        ->visibility('public')
                        ->columnSpanFull(),
                ]),

                KerangkaProfil::tabForm('Absensi Kartu Pegawai', 'lucide-nfc', 'Cara pegawai absen: kartu NFC di HP absensi, atau dari ponsel pribadi. Titik lokasi dan jam kerja diatur di Absensi Pegawai.', 2, [
                    Toggle::make(KunciPengaturan::AbsenPonselAktif->value)
                        ->label('Absen dari Ponsel Pribadi')
                        ->helperText('Mati: tombol Masuk dan Pulang di ponsel pegawai disembunyikan dan absen dari ponsel ditolak. Pegawai absen dengan kartu di HP absensi. Nyalakan lagi bila absensi kartu tidak berjalan.')
                        ->columnSpanFull(),
                    $this->angka(KunciPengaturan::JedaTapKartu, 'Jeda Tap Kartu (Menit)', 1, 240)
                        ->helperText('Tap kedua dalam jeda ini setelah Masuk ditolak. Sesudahnya, tap berikutnya dicatat sebagai Pulang.'),
                    $this->angka(KunciPengaturan::LamaProfilTap, 'Lama Profil Tampil (Detik)', 2, 30)
                        ->helperText('Berapa lama profil pegawai tampil di layar absen kartu sebelum kembali ke keadaan siap.'),
                ]),

                KerangkaProfil::tabForm('Kontak Sekolah', 'lucide-phone', 'Tampil di kaki situs sekolah.', 2, [
                    TextInput::make(KunciPengaturan::KontakTelepon->value)
                        ->label('Telepon')
                        ->tel()
                        ->maxLength(30)
                        ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: [
                            'pattern' => '[0-9+\-\s()]{6,30}',
                            'title' => 'Nomor telepon berisi angka, spasi, dan tanda + - ( ), 6 sampai 30 karakter.',
                        ])),
                    TextInput::make(KunciPengaturan::KontakWhatsapp->value)
                        ->label('WhatsApp')
                        ->tel()
                        ->maxLength(30)
                        ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: [
                            'pattern' => '[0-9+\-\s()]{6,30}',
                            'title' => 'Nomor WhatsApp berisi angka, spasi, dan tanda + - ( ), 6 sampai 30 karakter.',
                        ])),
                    TextInput::make(KunciPengaturan::KontakEmail->value)
                        ->label('Email Sekolah')
                        ->email()
                        ->maxLength(150)
                        ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: ['autocapitalize' => 'none', 'spellcheck' => 'false'])),
                    TextInput::make(KunciPengaturan::KontakJamLayanan->value)
                        ->label('Jam Layanan')
                        ->placeholder('Senin–Jumat, 07.00–12.00')
                        ->maxLength(100)
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                ]),

                KerangkaProfil::tabForm('Surat dan Penanda Tangan', 'lucide-signature', 'Nama Kepala RA yang dicetak di rapor dan surat, serta susunan nomor surat.', null, [
                    TextInput::make(KunciPengaturan::FormatNomorSurat->value)
                        ->label('Format Nomor Surat')
                        ->placeholder((string) KunciPengaturan::FormatNomorSurat->bawaan())
                        ->helperText('{urut} nomor urut, {kode} kode jenis, {bulan} bulan Romawi, {tahun} tahun. Wajib memuat {urut}, {bulan}, dan {tahun}. Nomor yang sudah terbit tidak berubah.')
                        ->maxLength(60)
                        ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: ['pattern' => '(?=.*\{urut\})(?=.*\{bulan\})(?=.*\{tahun\}).+', 'title' => 'Wajib memuat {urut}, {bulan}, dan {tahun}.'])),
                    TextInput::make(KunciPengaturan::JabatanPenandaSurat->value)
                        ->label('Jabatan Penanda Tangan')
                        ->placeholder((string) KunciPengaturan::JabatanPenandaSurat->bawaan())
                        ->helperText('Ditulis di atas tanda tangan surat, misalnya "Kepala RA Al Kautsar Klari".')
                        ->maxLength(100)
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                    Select::make(KunciPengaturan::AkunPenandaTanganId->value)
                        ->label('Akun Kepala RA')
                        ->helperText('Rapor belum dapat disetujui sebelum isian ini diisi. Pilihannya akun berperan Kepala RA yang tidak nonaktif.')
                        ->options(fn (): array => Akun::query()->where('status', '!=', Akun::STATUS_NONAKTIF)
                            ->whereHas('peran', fn (Builder $peran) => $peran->where('kode', PeranBawaan::KepalaRa->value))
                            ->orderBy('nama')->pluck('nama', 'id')->all()),
                ]),

                KerangkaProfil::tabForm('Keuangan', 'lucide-wallet', 'Dipakai pembuatan tagihan otomatis dan pencatatan kas.', 2, [
                    TextInput::make(KunciPengaturan::TanggalBuatSpp->value)
                        ->label('Tanggal Pembuatan SPP')
                        ->helperText('SPP bulanan dibuat otomatis pada tanggal ini setiap bulan (1–28). Kosongkan untuk memakai tanggal 1.')
                        ->placeholder((string) KunciPengaturan::TanggalBuatSpp->bawaan())
                        ->integer()
                        ->minValue(1)
                        ->maxValue(28)
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                    Select::make(KunciPengaturan::AkunKasTunaiBawaanId->value)
                        ->label('Akun Kas Tunai Bawaan')
                        ->helperText('Tempat pembayaran tunai wali dicatat masuk.')
                        ->options(fn (): array => AkunKas::query()->aktif()->where('jenis', JenisAkunKas::Tunai)->orderBy('nama')->pluck('nama', 'id')->all()),
                    Select::make(KunciPengaturan::AkunKasTabunganBawaanId->value)
                        ->label('Akun Kas Tabungan Bawaan')
                        ->helperText('Pilihan awal akun saat setoran tabungan diterima dan saat penarikan tunai.')
                        ->options(fn (): array => AkunKas::query()->aktif()->orderBy('nama')->pluck('nama', 'id')->all()),
                    Select::make(KunciPengaturan::BulanPembagianTabungan->value)
                        ->label('Bulan Pembagian Tabungan')
                        ->helperText('Penarikan tabungan murid aktif di luar bulan ini wajib beralasan. Kosongkan untuk memakai Mei.')
                        ->placeholder($this->namaBulan((int) KunciPengaturan::BulanPembagianTabungan->bawaan()))
                        ->options($this->pilihanBulan()),
                ]),

                KerangkaProfil::tabForm('Kelas dan PPDB', 'lucide-user-plus', 'Jika isian dikosongkan, yang dipakai adalah nilai yang tampil samar di kotaknya.', 2, [
                    $this->angka(KunciPengaturan::BatasBayarBiayaPendaftaran, 'Batas Bayar Biaya Pendaftaran (Hari)', 1, 90)
                        ->helperText('Dihitung sejak tagihan dibuat.'),
                    $this->angka(KunciPengaturan::PersenSyaratAktif, 'Syarat Menjadi Murid Aktif (%)', 0, 100)
                        ->helperText('Bagian dari total biaya penerimaan yang harus sudah dibayar.'),
                    $this->angka(KunciPengaturan::PersenPotonganPengunduranDiri, 'Potongan Pengunduran Diri (%)', 0, 100)
                        ->helperText('Dari total biaya penerimaan. Pengunduran diri yang sudah tercatat tidak berubah.'),
                    TextInput::make(KunciPengaturan::BatasPindahanKelompokB->value.'.hari')
                        ->label('Batas Pindahan Kelompok B: Tanggal')
                        ->placeholder((string) KunciPengaturan::BatasPindahanKelompokB->bawaan()['hari'])
                        ->integer()
                        ->minValue(1)
                        ->maxValue(31)
                        ->requiredWith(KunciPengaturan::BatasPindahanKelompokB->value.'.bulan')
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                    Select::make(KunciPengaturan::BatasPindahanKelompokB->value.'.bulan')
                        ->label('Batas Pindahan Kelompok B: Bulan')
                        // Placeholder netral: nama bulan bawaan yang samar mudah disangka sudah dipilih (temuan T1 Task 10.3).
                        ->placeholder('Pilih bulan')
                        ->helperText('Bawaan: '.KunciPengaturan::BatasPindahanKelompokB->bawaan()['hari'].' '.$this->namaBulan((int) KunciPengaturan::BatasPindahanKelompokB->bawaan()['bulan']).'. Isi tanggal dan bulan sekaligus, atau kosongkan keduanya.')
                        ->options($this->pilihanBulan())
                        ->requiredWith(KunciPengaturan::BatasPindahanKelompokB->value.'.hari'),
                ]),

                KerangkaProfil::tabForm('Hari Sekolah dan Rapor', 'lucide-calendar-days', null, 2, [
                    CheckboxList::make(KunciPengaturan::HariSekolah->value)
                        ->label('Hari Sekolah')
                        ->helperText('Dipakai absensi murid dan hari kerja pegawai. Mengubahnya juga mengubah hitungan hari yang sudah lewat, jadi ubah di awal tahun ajaran. Jam kerja diatur di Absensi Pegawai.')
                        ->options(array_combine(KunciPengaturan::HARI, array_map('ucfirst', KunciPengaturan::HARI)))
                        ->required()
                        ->columns(4)
                        ->columnSpanFull(),
                    TextInput::make(KunciPengaturan::FaseRapor->value)
                        ->label('Fase di Kepala Rapor')
                        ->placeholder((string) KunciPengaturan::FaseRapor->bawaan())
                        ->helperText('Rapor yang sudah terbit tidak berubah.')
                        ->maxLength(50)
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                    Textarea::make(KunciPengaturan::RefleksiGuruBawaan->value)
                        ->label('Refleksi Guru Bawaan')
                        ->helperText('Isian awal refleksi guru pada draf rapor baru. Guru dapat mengubahnya per murid.')
                        ->rows(3)
                        ->maxLength(2000)
                        ->columnSpanFull()
                        ->extraInputAttributes(ValidasiPeramban::atribut()),
                ]),

                KerangkaProfil::tabForm('Email', 'lucide-mail', null, 2, [
                    $this->angka(KunciPengaturan::BatasEmailMassalHarian, 'Batas Email Massal per Hari', 1, 200)
                        ->helperText('Email massal di atas batas ini dikirim besok, agar email penting tetap terkirim.'),
                ]),
            ])]);
    }

    /**
     * Isian angka bulat dengan nilai bawaan sebagai petunjuk. Kosong berarti memakai bawaan.
     */
    private function angka(KunciPengaturan $kunci, string $label, int $terkecil, int $terbesar): TextInput
    {
        return TextInput::make($kunci->value)
            ->label($label)
            ->placeholder((string) $kunci->bawaan())
            ->integer()
            ->minValue($terkecil)
            ->maxValue($terbesar)
            ->extraInputAttributes(ValidasiPeramban::atribut());
    }

    /**
     * Nama bulan berbahasa Indonesia.
     */
    private function namaBulan(int $bulan): string
    {
        return Carbon::create(2001, $bulan, 1)->locale('id')->translatedFormat('F');
    }

    /**
     * Pilihan bulan 1 sampai 12 beserta namanya.
     *
     * @return array<int, string>
     */
    private function pilihanBulan(): array
    {
        return array_combine(range(1, 12), array_map($this->namaBulan(...), range(1, 12)));
    }

    /**
     * Susunan halaman: satu form dengan tombol Simpan di bawahnya.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('simpan')
                ->footer([
                    Actions::make([
                        Action::make('simpan')
                            ->label('Simpan')
                            ->submit('simpan')
                            ->keyBindings(['mod+s']),
                    ])->alignEnd(),
                ]),
        ]);
    }

    /**
     * Menyimpan isian lewat SimpanPengaturan, yang memeriksa izin dan isian, mencatat log,
     * dan menghapus cache.
     */
    public function simpan(): void
    {
        /** @var Akun $akun */
        $akun = Auth::user();

        // Isian form diperiksa lebih dulu (galatnya tampil di isian), baru SimpanPengaturan memeriksa ulang di server.
        $isi = $this->form->getState();

        // Urutan hari mengikuti urutan minggu, bukan urutan dicentang. Selama sama dengan bawaan dan belum pernah
        // disimpan, tidak perlu ditulis (dan tidak perlu masuk log).
        $kunciHari = KunciPengaturan::HariSekolah;
        $isi[$kunciHari->value] = array_values(array_intersect(KunciPengaturan::HARI, $isi[$kunciHari->value] ?? []));

        if ($isi[$kunciHari->value] === $kunciHari->bawaan() && app(PembacaPengaturan::class)->tersimpan($kunciHari) === null) {
            unset($isi[$kunciHari->value]);
        }

        // Saklar yang belum pernah disimpan dan masih sama dengan bawaannya tidak perlu ditulis (dan tidak masuk log).
        $kunciPonsel = KunciPengaturan::AbsenPonselAktif;

        if ((bool) ($isi[$kunciPonsel->value] ?? false) === $kunciPonsel->bawaan() && app(PembacaPengaturan::class)->tersimpan($kunciPonsel) === null) {
            unset($isi[$kunciPonsel->value]);
        }

        try {
            app(SimpanPengaturan::class)->handle($akun, $isi);
        } catch (ValidationException $e) {
            Notifikasi::gagal($e->validator->errors()->first())->send();

            return;
        }

        Notification::make()->success()->title('Pengaturan disimpan.')->send();
    }
}
