<?php

namespace App\Filament\Pages\Rapor;

use App\Actions\Rapor\AjukanRapor;
use App\Actions\Rapor\BukaRevisiRapor;
use App\Actions\Rapor\KembalikanRapor;
use App\Actions\Rapor\SetujuiRapor;
use App\Actions\Rapor\SimpanIsiHafalan;
use App\Actions\Rapor\SimpanIsiRapor;
use App\Enums\Rapor\JenisDaftarRapor;
use App\Enums\Rapor\JenisRapor;
use App\Enums\Rapor\StatusRapor;
use App\Enums\Rapor\TingkatCapaian;
use App\Enums\Sistem\Izin;
use App\Filament\Forms\Select;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\DenganAksiDiKartu;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Rapor\BagianCapaian;
use App\Models\Rapor\BagianHafalan;
use App\Models\Rapor\DaftarRapor;
use App\Models\Rapor\FotoKegiatan as FotoKegiatanModel;
use App\Models\Rapor\KokurikulerKelas as KokurikulerKelasModel;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Support\Rapor\AturanRapor;
use App\Support\Rapor\KelengkapanRapor;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;
use Illuminate\Validation\ValidationException;

/**
 * Halaman isi satu draf rapor murid (alur 9, Penyusunan; spec 7.3): tingkat setiap butir, capaian kokurikuler anak,
 * predikat dan deskripsi Panca Cinta, refleksi guru, serta capaian dan foto lampiran. Dibuka dari Pengisian Rapor, tidak
 * tampil di menu. Aturannya ada di App\Actions\Rapor\SimpanIsiRapor; halaman hanya menyusun isian. Rapor hafalan memakai
 * halaman yang sama dengan isiannya sendiri (spec 7.8).
 *
 * @property-read Schema $form
 */
class IsiRapor extends Page
{
    use DenganAksiDiKartu;

    protected static ?string $title = 'Isi Rapor';

    protected static ?string $slug = 'isi-rapor/{rapor}';

    protected static bool $shouldRegisterNavigation = false;

    public Rapor $rapor;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /**
     * Membuka halaman hanya bagi yang boleh melihat rapor kelas itu.
     */
    public function mount(Rapor $rapor): void
    {
        $akun = Auth::user();
        $rapor->load(['murid', 'kelas.tahunAjaran', 'semester']);

        abort_unless($akun instanceof Akun && AturanRapor::bolehMelihat($akun, $rapor->kelas), 403);

        $this->rapor = $rapor;
        $this->form->fill($this->isianTersimpan());
    }

    /**
     * Judul halaman memuat nama murid.
     */
    public function getTitle(): string
    {
        return $this->rapor->jenis->label().' '.$this->rapor->murid->nama_lengkap;
    }

    /**
     * Rute lengkap: Beranda, lalu Pengisian Rapor untuk kelas ini.
     *
     * @return array<string|int, string>
     */
    public function getBreadcrumbs(): array
    {
        $halaman = $this->rapor->jenis === JenisRapor::Hafalan ? PengisianRaporHafalan::class : PengisianRapor::class;

        return [
            Beranda::getUrl() => 'Beranda',
            $halaman::getUrl(['kelas' => $this->rapor->kelas_id, 'semester' => $this->rapor->semester_id]) => $halaman::getNavigationLabel(),
            '#' => $this->rapor->murid->nama_lengkap,
        ];
    }

    /**
     * Apakah akun yang membuka boleh mengubah isiannya: mengampu kelas, tahun belum Selesai, dan rapor masih Draf atau Dikembalikan.
     */
    public function dapatDiubah(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun
            && $this->rapor->dapatDiubah()
            && AturanRapor::mengisi($akun, $this->rapor->kelas, $this->rapor->jenis)
            && ! $this->rapor->kelas->tahunAjaran->terkunci();
    }

    /**
     * Isian yang sudah tersimpan, dalam bentuk keadaan formulir.
     *
     * @return array<string, mixed>
     */
    private function isianTersimpan(): array
    {
        $rapor = $this->rapor->fresh(['capaian', 'pancaCinta', 'lampiran', 'nilaiHafalan']) ?? $this->rapor;

        if ($rapor->jenis === JenisRapor::Hafalan) {
            return [
                'nilai' => $rapor->nilaiHafalan->mapWithKeys(fn ($n): array => [$n->butir_hafalan_id => $n->tingkat->value])->all(),
                'qiraati' => $rapor->qiraati,
                'catatan_hafalan' => $rapor->catatan_hafalan,
            ];
        }

        return [
            'capaian' => $rapor->capaian->mapWithKeys(fn ($c): array => [$c->butir_capaian_id => $c->tingkat->value])->all(),
            'capaian_kokurikuler' => $rapor->capaian_kokurikuler,
            'refleksi_guru' => $rapor->refleksi_guru,
            'panca_cinta' => $rapor->pancaCinta->mapWithKeys(fn ($p): array => [$p->aspek_id => ['predikat_id' => $p->predikat_id, 'deskripsi' => $p->deskripsi]])->all(),
            'lampiran' => $rapor->lampiran->mapWithKeys(fn ($l): array => [$l->dimensi_id => ['capaian' => $l->capaian, 'foto_kegiatan_id' => $l->foto_kegiatan_id]])->all(),
        ];
    }

    /**
     * Isian halaman, disusun dari template rapor tahun ajaran: bagian A sampai C, kokurikuler, Panca Cinta, refleksi, dan lampiran.
     */
    public function form(Schema $schema): Schema
    {
        $ubah = $this->dapatDiubah();
        $tahunId = $this->rapor->semester->tahun_ajaran_id;
        $komponen = [View::make('filament.rapor.kelengkapan')->viewData(fn (): array => $this->kelengkapan())];

        if ($this->rapor->jenis === JenisRapor::Hafalan) {
            return $schema->statePath('data')->components([...$komponen, ...$this->isianHafalan($ubah)]);
        }

        foreach (BagianCapaian::query()->where('tahun_ajaran_id', $tahunId)->orderBy('urutan')->get() as $bagian) {
            $butir = $bagian->butir()->where('aktif', true)->get();

            $komponen[] = Section::make("{$bagian->kode}. {$bagian->nama}")
                ->description($bagian->kalimat_capaian_umum)
                ->collapsible()
                ->schema($butir->map(fn ($b) => ToggleButtons::make("capaian.{$b->id}")
                    ->label($b->teks)
                    ->options(TingkatCapaian::pilihanSingkat())
                    ->inline()
                    ->colors(['bb' => 'danger', 'mb' => 'warning', 'bsh' => 'info', 'bsb' => 'success'])
                    ->helperText('BB: Belum Berkembang · MB: Mulai Berkembang · BSH: Berkembang Sesuai Harapan · BSB: Berkembang Sangat Baik')
                    ->disabled(! $ubah))->all());
        }

        $komponen[] = Section::make('Deskripsi Kegiatan Kokurikuler')->collapsible()->schema([
            View::make('filament.rapor.uraian-kokurikuler')->viewData(fn (): array => ['uraian' => KokurikulerKelasModel::query()->where('kelas_id', $this->rapor->kelas_id)->where('semester_id', $this->rapor->semester_id)->value('uraian'), 'url' => KokurikulerKelas::getUrl(['kelas' => $this->rapor->kelas_id, 'semester' => $this->rapor->semester_id])]),
            Textarea::make('capaian_kokurikuler')->label('Capaian Anak dalam Kegiatan Kokurikuler')->rows(5)->maxLength(5000)->extraInputAttributes(ValidasiPeramban::atribut())->disabled(! $ubah),
        ]);

        $predikat = DaftarRapor::query()->where('tahun_ajaran_id', $tahunId)->aktif()->jenis(JenisDaftarRapor::PredikatPancaCinta)->pluck('nama', 'id')->all();
        $komponen[] = Section::make('Deskripsi Penilaian Panca Cinta')
            ->description('Pilih predikat, lalu tulis deskripsinya. Di rapor tertulis "Capaian (predikat)." diikuti deskripsi.')
            ->collapsible()
            ->schema(DaftarRapor::query()->where('tahun_ajaran_id', $tahunId)->aktif()->jenis(JenisDaftarRapor::AspekPancaCinta)->get()->map(fn (DaftarRapor $aspek) => Section::make($aspek->nama)->compact()->schema([
                Select::make("panca_cinta.{$aspek->id}.predikat_id")->label('Predikat')->options($predikat)->native(false)->disabled(! $ubah),
                Textarea::make("panca_cinta.{$aspek->id}.deskripsi")->label('Deskripsi')->rows(3)->maxLength(5000)->extraInputAttributes(ValidasiPeramban::atribut())->disabled(! $ubah),
            ]))->all());

        $komponen[] = Section::make('Refleksi Guru')->collapsible()->schema([
            Textarea::make('refleksi_guru')->label('Refleksi Guru')->rows(5)->maxLength(5000)->extraInputAttributes(ValidasiPeramban::atribut())->disabled(! $ubah),
        ]);

        $foto = $this->opsiFoto();
        $komponen[] = Section::make('Lampiran Dokumentasi Kegiatan 8 Dimensi Profil Lulusan')
            ->description('Foto dipilih dari galeri Foto Kegiatan kelas ini. Foto tidak wajib, tetapi teks capaian wajib.')
            ->collapsible()
            ->schema(DaftarRapor::query()->where('tahun_ajaran_id', $tahunId)->aktif()->jenis(JenisDaftarRapor::DimensiProfil)->get()->map(fn (DaftarRapor $dimensi) => Section::make($dimensi->nama)->compact()->schema([
                Textarea::make("lampiran.{$dimensi->id}.capaian")->label('Capaian Pembelajaran')->rows(3)->maxLength(5000)->extraInputAttributes(ValidasiPeramban::atribut())->disabled(! $ubah),
                Select::make("lampiran.{$dimensi->id}.foto_kegiatan_id")->label('Foto')->options($foto)->allowHtml()->native(false)->placeholder('Tanpa foto')->disabled(! $ubah),
            ]))->all());

        return $schema->statePath('data')->components($komponen);
    }

    /**
     * Isian rapor hafalan: tingkat setiap butir per bagian, baris Qiraati, dan catatan guru.
     *
     * @return list<Section>
     */
    private function isianHafalan(bool $ubah): array
    {
        $komponen = BagianHafalan::query()->where('tahun_ajaran_id', $this->rapor->semester->tahun_ajaran_id)->where('tingkat_id', $this->rapor->kelas->tingkat_id)
            ->orderBy('urutan')->get()
            ->map(fn (BagianHafalan $bagian): Section => Section::make("{$bagian->kode}. {$bagian->nama}")
                ->description('BB: Belum Berkembang · MB: Mulai Berkembang · BSH: Berkembang Sesuai Harapan · BSB: Berkembang Sangat Baik')
                ->collapsible()
                ->schema($bagian->butir()->where('aktif', true)->get()->map(fn ($b) => ToggleButtons::make("nilai.{$b->id}")
                    ->label($b->teks)
                    ->options(TingkatCapaian::pilihanSingkat())
                    ->inline()
                    ->colors(['bb' => 'danger', 'mb' => 'warning', 'bsh' => 'info', 'bsb' => 'success'])
                    ->disabled(! $ubah))->all()))
            ->all();

        $komponen[] = Section::make('Qiraati dan Catatan Guru')->collapsible()->schema([
            TextInput::make('qiraati')->label('Qiraati (Jilid dan Halaman)')->placeholder('Jilid 2. Hal 8.')->maxLength(SimpanIsiHafalan::MAKS_QIRAATI)->extraInputAttributes(ValidasiPeramban::atribut())->disabled(! $ubah),
            Textarea::make('catatan_hafalan')->label('Catatan Guru')->helperText('Perkembangan hafalan dan Qiraati anak. Wajib diisi sebelum diajukan.')->rows(6)->maxLength(SimpanIsiHafalan::MAKS_CATATAN)->extraInputAttributes(ValidasiPeramban::atribut())->disabled(! $ubah),
        ]);

        return $komponen;
    }

    /**
     * Pilihan foto galeri kelas dan semester rapor, dengan gambar kecil dan keterangan.
     *
     * @return array<int, string>
     */
    private function opsiFoto(): array
    {
        return FotoKegiatanModel::query()->where('kelas_id', $this->rapor->kelas_id)->where('semester_id', $this->rapor->semester_id)->orderBy('id')->get()
            ->mapWithKeys(fn (FotoKegiatanModel $f): array => [$f->id => (new HtmlString(
                '<span style="display:flex;align-items:center;gap:0.6rem;"><img src="'.e(route('berkas', ['jenis' => 'foto-kegiatan', 'id' => $f->id])).'" alt="" style="width:2.5rem;height:2.5rem;object-fit:cover;border-radius:0.3rem;"><span>Foto '.$f->id.($f->keterangan ? ' · '.e($f->keterangan) : '').'</span></span>'
            ))->toHtml()])->all();
    }

    /**
     * Data tampilan kelengkapan: status, versi, kemajuan, isian yang masih kosong, catatan pengembalian, dan alasan
     * revisi, dari isian yang sudah tersimpan.
     *
     * @return array{status: string, versi: int, terisi: int, total: int, kekurangan: list<string>, dapatDiubah: bool, catatan: string|null, alasanRevisi: string|null}
     */
    public function kelengkapan(): array
    {
        $rapor = $this->rapor->fresh() ?? $this->rapor;
        $kemajuan = KelengkapanRapor::kemajuan($rapor);

        return [
            'status' => $rapor->status->label(),
            'versi' => $rapor->versi,
            'terisi' => $kemajuan['terisi'],
            'total' => $kemajuan['total'],
            'kekurangan' => KelengkapanRapor::kekurangan($rapor),
            'dapatDiubah' => $this->dapatDiubah(),
            'catatan' => $rapor->status === StatusRapor::Dikembalikan ? $rapor->catatan_pengembalian : null,
            'alasanRevisi' => $rapor->alasan_revisi,
        ];
    }

    /**
     * Tombol kepala halaman: Pratinjau; Ajukan untuk wali kelas; Setujui, Kembalikan, dan Buka Revisi untuk Kepala RA.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            // Yang dapat diubah disimpan dulu, lalu PDF dibuka. Tab dibuka saat diklik agar tidak diblokir peramban.
            Action::make('pratinjau')
                ->label('Pratinjau')
                ->icon('lucide-eye')
                ->color('gray')
                ->visible(fn (): bool => $this->dapatDiubah())
                ->alpineClickHandler("window.telagaPratinjau = window.open('', '_blank'); \$wire.mountAction('pratinjau')")
                ->action(fn () => $this->simpanLaluPratinjau()),
            Action::make('pdf')
                ->label('Pratinjau')
                ->icon('lucide-eye')
                ->color('gray')
                ->visible(fn (): bool => ! $this->dapatDiubah())
                ->url(fn (): string => route('rapor.unduh', $this->rapor), shouldOpenInNewTab: true),
            Action::make('ajukan')
                ->label('Ajukan ke Kepala RA')
                ->extraAttributes(['data-telaga-utama' => 'true'])
                ->icon('lucide-send')
                ->visible(fn (): bool => $this->dapatDiubah() && AturanRapor::mengajukan(JalankanAksi::pelaku(), $this->rapor->kelas, $this->rapor->jenis))
                ->requiresConfirmation()
                ->modalHeading('Ajukan rapor ini ke Kepala RA?')
                ->modalDescription('Setelah diajukan, rapor tidak dapat diubah sampai Kepala RA menyetujui atau mengembalikannya. Simpan draf lebih dulu jika ada isian yang belum disimpan.')
                ->modalSubmitActionLabel('Ajukan')
                ->action(function (): void {
                    // Jendela konfirmasi tidak punya isian yang dapat diperbaiki, jadi ditutup saat gagal (T14 Task 10.3).
                    JalankanAksi::coba(fn () => app(AjukanRapor::class)->handle(JalankanAksi::pelaku(), [$this->rapor]), fn () => $this->unmountAction());
                    $this->muatUlang('Rapor diajukan ke Kepala RA.');
                }),
            Action::make('setujui')
                ->label('Setujui')
                ->extraAttributes(['data-telaga-utama' => 'true'])
                ->icon('lucide-badge-check')
                ->color('success')
                ->visible(fn (): bool => $this->rapor->status === StatusRapor::Diajukan && JalankanAksi::pelaku()->punyaIzin(Izin::RaporSetujui))
                ->requiresConfirmation()
                ->modalHeading('Setujui rapor ini?')
                ->modalDescription('Rapor langsung Terbit dan isinya tidak dapat diubah lagi.')
                ->modalSubmitActionLabel('Setujui dan Terbitkan')
                ->action(function (): void {
                    JalankanAksi::coba(fn () => app(SetujuiRapor::class)->handle(JalankanAksi::pelaku(), [$this->rapor]));
                    $this->muatUlang('Rapor terbit.');
                }),
            Action::make('kembalikan')
                ->label('Kembalikan')
                ->icon('lucide-undo-2')
                ->color('warning')
                ->visible(fn (): bool => $this->rapor->status === StatusRapor::Diajukan && JalankanAksi::pelaku()->punyaIzin(Izin::RaporSetujui))
                ->modalHeading(fn (): string => 'Kembalikan rapor ke '.$this->rapor->jenis->pengaju())
                ->modalSubmitActionLabel('Kembalikan')
                ->schema(fn (): array => [($this->rapor->jenis === JenisRapor::Hafalan ? PersetujuanRaporHafalan::class : PersetujuanRapor::class)::isianCatatan()])
                ->action(function (array $data): void {
                    JalankanAksi::coba(fn () => app(KembalikanRapor::class)->handle(JalankanAksi::pelaku(), $this->rapor, $data['catatan'] ?? null));
                    $this->muatUlang('Rapor dikembalikan ke '.$this->rapor->jenis->pengaju().'.');
                }),
            Action::make('bukaRevisi')
                ->label('Buka Revisi')
                ->icon('lucide-file-pen-line')
                ->visible(fn (): bool => $this->rapor->status === StatusRapor::Terbit && JalankanAksi::pelaku()->punyaIzin(Izin::RaporSetujui)
                    && $this->rapor->versiTerbaru() && ! $this->rapor->kelas->tahunAjaran->terkunci())
                ->modalHeading('Buka kembali rapor ini')
                ->modalDescription('Versi baru berstatus Draf dibuat dari isi rapor ini. Wali tetap melihat versi yang sudah Terbit sampai versi baru terbit.')
                ->modalSubmitActionLabel('Buka Revisi')
                ->schema([PersetujuanRapor::isianAlasan()])
                ->action(function (array $data): void {
                    $baru = JalankanAksi::coba(fn () => app(BukaRevisiRapor::class)->handle(JalankanAksi::pelaku(), $this->rapor, $data['alasan'] ?? null));
                    Notification::make()->success()->title("Versi {$baru->versi} dibuat sebagai Draf.")->send();
                    $this->redirect(self::getUrl(['rapor' => $baru->id]), navigate: true);
                }),
        ];
    }

    /**
     * Memuat ulang rapor, isian, dan kelengkapan setelah status berubah, lalu memberi kabar.
     */
    private function muatUlang(string $pesan): void
    {
        $this->rapor = $this->rapor->fresh(['murid', 'kelas.tahunAjaran', 'semester']) ?? $this->rapor;
        $this->form->fill($this->isianTersimpan());
        Notification::make()->success()->title($pesan)->send();
    }

    /**
     * Susunan halaman: satu form dengan tombol Simpan Draf bila rapor dapat diubah.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('simpan')
                ->footer([
                    Actions::make([
                        Action::make('simpan')->label('Simpan Draf')->icon('lucide-save')->submit('simpan')->visible(fn (): bool => $this->dapatDiubah()),
                    ])->alignEnd(),
                ]),
        ]);
    }

    /**
     * Menyimpan lewat SimpanIsiRapor, lalu memuat ulang isian dan kelengkapan.
     */
    public function simpan(): bool
    {
        $isi = $this->form->getState();

        if ($this->rapor->jenis === JenisRapor::Hafalan) {
            try {
                JalankanAksi::coba(fn () => app(SimpanIsiHafalan::class)->handle(JalankanAksi::pelaku(), $this->rapor, [
                    'nilai' => (array) ($isi['nilai'] ?? []),
                    'qiraati' => $isi['qiraati'] ?? null,
                    'catatan_hafalan' => $isi['catatan_hafalan'] ?? null,
                ]));
            } catch (Halt) {
                return false;
            }

            $this->muatUlang('Draf rapor hafalan disimpan.');

            return true;
        }

        try {
            JalankanAksi::coba(fn () => app(SimpanIsiRapor::class)->handle(JalankanAksi::pelaku(), $this->rapor, [
                'capaian' => (array) ($isi['capaian'] ?? []),
                'capaian_kokurikuler' => $isi['capaian_kokurikuler'] ?? null,
                'refleksi_guru' => $isi['refleksi_guru'] ?? null,
                'panca_cinta' => (array) ($isi['panca_cinta'] ?? []),
                'lampiran' => (array) ($isi['lampiran'] ?? []),
            ]));
        } catch (Halt) {
            return false;
        }

        $this->rapor = $this->rapor->fresh(['murid', 'kelas.tahunAjaran', 'semester']) ?? $this->rapor;
        $this->form->fill($this->isianTersimpan());

        Notification::make()->success()->title('Draf rapor disimpan.')->send();

        return true;
    }

    /**
     * Menyimpan draf, lalu mengarahkan tab yang sudah dibuka ke PDF. Tab ditutup lagi bila simpan gagal.
     */
    public function simpanLaluPratinjau(): void
    {
        $tutup = 'window.telagaPratinjau?.close()';

        try {
            $tersimpan = $this->simpan();
        } catch (ValidationException $galat) {
            $this->js($tutup);

            throw $galat;
        }

        $this->js($tersimpan ? 'window.telagaPratinjau && (window.telagaPratinjau.location = '.Js::from(route('rapor.unduh', $this->rapor)).')' : $tutup);
    }
}
