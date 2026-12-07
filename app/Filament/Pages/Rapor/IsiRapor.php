<?php

namespace App\Filament\Pages\Rapor;

use App\Actions\Rapor\SimpanIsiRapor;
use App\Enums\Rapor\JenisDaftarRapor;
use App\Enums\Rapor\TingkatCapaian;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Rapor\BagianCapaian;
use App\Models\Rapor\DaftarRapor;
use App\Models\Rapor\FotoKegiatan as FotoKegiatanModel;
use App\Models\Rapor\KokurikulerKelas as KokurikulerKelasModel;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Support\Rapor\AturanRapor;
use App\Support\Rapor\KelengkapanRapor;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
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

/**
 * Halaman isi satu draf rapor murid (alur 9, Penyusunan; spec 7.3): tingkat setiap butir, capaian kokurikuler anak,
 * predikat dan deskripsi Panca Cinta, refleksi guru, serta capaian dan foto lampiran. Dibuka dari Pengisian Rapor, tidak
 * tampil di menu. Aturannya ada di App\Actions\Rapor\SimpanIsiRapor; halaman hanya menyusun isian.
 *
 * @property-read Schema $form
 */
class IsiRapor extends Page
{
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
        return 'Rapor '.$this->rapor->murid->nama_lengkap;
    }

    /**
     * Rute lengkap: Beranda, lalu Pengisian Rapor untuk kelas ini.
     *
     * @return array<string|int, string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            Beranda::getUrl() => 'Beranda',
            PengisianRapor::getUrl(['kelas' => $this->rapor->kelas_id, 'semester' => $this->rapor->semester_id]) => 'Pengisian Rapor',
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
            && AturanRapor::mengampu($akun, $this->rapor->kelas)
            && ! $this->rapor->kelas->tahunAjaran->terkunci();
    }

    /**
     * Isian yang sudah tersimpan, dalam bentuk keadaan formulir.
     *
     * @return array<string, mixed>
     */
    private function isianTersimpan(): array
    {
        $rapor = $this->rapor->fresh(['capaian', 'pancaCinta', 'lampiran']) ?? $this->rapor;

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
     * Data tampilan kelengkapan: status, kemajuan, dan isian yang masih kosong, dari isian yang sudah tersimpan.
     *
     * @return array{status: string, terisi: int, total: int, kekurangan: list<string>, dapatDiubah: bool}
     */
    public function kelengkapan(): array
    {
        $rapor = $this->rapor->fresh() ?? $this->rapor;
        $kemajuan = KelengkapanRapor::kemajuan($rapor);

        return [
            'status' => $rapor->status->label(),
            'terisi' => $kemajuan['terisi'],
            'total' => $kemajuan['total'],
            'kekurangan' => KelengkapanRapor::kekurangan($rapor),
            'dapatDiubah' => $this->dapatDiubah(),
        ];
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
                    ]),
                ]),
        ]);
    }

    /**
     * Menyimpan lewat SimpanIsiRapor, lalu memuat ulang isian dan kelengkapan.
     */
    public function simpan(): void
    {
        $isi = $this->form->getState();

        try {
            JalankanAksi::coba(fn () => app(SimpanIsiRapor::class)->handle(JalankanAksi::pelaku(), $this->rapor, [
                'capaian' => (array) ($isi['capaian'] ?? []),
                'capaian_kokurikuler' => $isi['capaian_kokurikuler'] ?? null,
                'refleksi_guru' => $isi['refleksi_guru'] ?? null,
                'panca_cinta' => (array) ($isi['panca_cinta'] ?? []),
                'lampiran' => (array) ($isi['lampiran'] ?? []),
            ]));
        } catch (Halt) {
            return;
        }

        $this->rapor = $this->rapor->fresh(['murid', 'kelas.tahunAjaran', 'semester']) ?? $this->rapor;
        $this->form->fill($this->isianTersimpan());

        Notification::make()->success()->title('Draf rapor disimpan.')->send();
    }
}
