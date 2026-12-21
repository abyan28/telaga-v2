<?php

namespace App\Filament\Resources\Surat\Surat\Pages;

use App\Actions\Surat\BatalkanSurat;
use App\Actions\Surat\HapusDrafSurat;
use App\Actions\Surat\SimpanPindaianSurat;
use App\Actions\Surat\TerbitkanSurat;
use App\Enums\Sistem\JenisBerkas;
use App\Enums\Surat\StatusSurat;
use App\Enums\Surat\UkuranKertas;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Resources\Surat\Surat\SuratResource;
use App\Filament\Support\AksiKartu;
use App\Filament\Support\DenganAksiDiKartu;
use App\Filament\Support\DenganTabAsal;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Surat\Surat;
use App\Support\Surat\DokumenSurat;
use App\Support\Surat\HtmlSurat;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;

/**
 * Halaman satu surat: rincian, isi, penerbitan, pembatalan, unduhan, dan pindaian.
 */
class LihatSurat extends ViewRecord
{
    use DenganAksiDiKartu;
    use DenganTabAsal;

    protected static string $resource = SuratResource::class;

    /**
     * Rute dengan Beranda di awal dan tab asal (status surat pada daftar) sebelum nomor atau perihal surat.
     *
     * @return array<string|int, string>
     */
    public function getBreadcrumbs(): array
    {
        return $this->sisipTabAsal(array_unique([Beranda::getUrl() => 'Beranda'] + parent::getBreadcrumbs()));
    }

    /**
     * Daftar asal: Surat Keluar, dengan tab per status. Tanpa petunjuk, tab diturunkan dari status surat.
     *
     * @return array{resource: class-string<\Filament\Resources\Resource>, label: array<string, string>, bawaan: string}
     */
    protected function daftarAsal(?string $asal): array
    {
        $label = ['semua' => 'Semua'];

        foreach (StatusSurat::cases() as $status) {
            $label[$status->value] = $status->label();
        }

        /** @var Surat $surat */
        $surat = $this->getRecord();

        return ['resource' => SuratResource::class, 'label' => $label, 'bawaan' => $surat->status->value];
    }

    /**
     * Judul memuat nomor surat, atau sebutan Draf.
     */
    public function getTitle(): string|Htmlable
    {
        return $this->surat()->sebutan();
    }

    /**
     * Surat yang sedang dibuka.
     */
    private function surat(): Surat
    {
        /** @var Surat $surat */
        $surat = $this->getRecord();

        return $surat;
    }

    /**
     * Rincian dan isi surat. Isi surat terbit dibaca dari salinannya.
     */
    public function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Rincian')->icon('lucide-info')->columns(3)->afterHeader([AksiKartu::bilah()])->schema([
                TextEntry::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (StatusSurat $state): string => $state->label())
                    ->color(fn (StatusSurat $state): string => $state->warna()),
                TextEntry::make('nomor')->label('Nomor')->placeholder('Dibuat saat terbit'),
                TextEntry::make('tanggal_surat')->label('Tanggal Surat')->date('d/m/Y')->placeholder('-'),
                TextEntry::make('jenis.nama')->label('Jenis'),
                TextEntry::make('perihal')->label('Murid atau Pegawai')->state(fn (): ?string => $this->surat()->perihalNama())->placeholder('-'),
                TextEntry::make('ukuran_kertas')->label('Kertas')->formatStateUsing(fn (UkuranKertas $state): string => $state->label()),
                TextEntry::make('alasan_batal')->label('Alasan Batal')->columnSpanFull()->visible(fn (): bool => $this->surat()->status === StatusSurat::Dibatalkan),
            ]),
            Section::make('Isi Surat')->icon('lucide-file-text')
                ->description('Tampilan ringkas. Bentuk cetaknya dilihat lewat Unduh PDF.')
                ->schema([
                    TextEntry::make('isi_tampil')->hiddenLabel()->prose()
                        ->state(fn (): HtmlString => new HtmlString(HtmlSurat::untukCetak(HtmlSurat::bersihkan(app(DokumenSurat::class)->susun($this->surat())[0]['isi'])))),
                ]),
        ]);
    }

    /**
     * Tombol sesuai status dan izin.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('terbitkan')->label('Terbitkan')->icon('lucide-send')
                ->visible(fn (): bool => Gate::allows('terbitkan', $this->surat()))
                ->requiresConfirmation()
                ->modalHeading('Terbitkan surat ini?')
                ->modalDescription('Surat diberi nomor, dan isinya tidak dapat diubah lagi.')
                ->modalSubmitActionLabel('Terbitkan')
                ->action(function (): void {
                    $surat = JalankanAksi::coba(fn () => app(TerbitkanSurat::class)->handle(JalankanAksi::pelaku(), $this->surat()));
                    Notification::make()->success()->title("Surat terbit dengan nomor {$surat->nomor}.")->send();
                    $this->redirect(SuratResource::getUrl('view', ['record' => $surat]), navigate: true);
                }),
            Action::make('pdf')->label('Unduh PDF')->icon('lucide-download')->color('gray')
                ->url(fn (): string => route('surat.pdf', $this->surat()), shouldOpenInNewTab: true),
            Action::make('word')->label('Unduh Word')->icon('lucide-file-down')->color('gray')
                ->visible(fn (): bool => $this->surat()->status === StatusSurat::Terbit)
                ->url(fn (): string => route('surat.word', $this->surat()), shouldOpenInNewTab: true),
            EditAction::make()->label('Ubah Isi')->icon('lucide-pen')
                ->visible(fn (): bool => Gate::allows('update', $this->surat())),
            Action::make('lihatPindaian')->label('Lihat Scan Surat')->icon('lucide-paperclip')->color('gray')
                ->visible(fn (): bool => filled($this->surat()->pindaian))
                ->url(fn (): string => route('berkas', ['jenis' => 'pindaian-surat', 'id' => $this->surat()->id, 'v' => md5((string) $this->surat()->pindaian)]), shouldOpenInNewTab: true),
            $this->aksiUnggahPindaian(),
            $this->aksiBatalkan(),
            DeleteAction::make()->label('Hapus Draf')
                ->visible(fn (): bool => Gate::allows('delete', $this->surat()))
                ->modalHeading('Hapus Draf ini?')
                ->modalDescription('Draf yang dihapus tidak dapat dikembalikan.')
                ->using(function (): bool {
                    JalankanAksi::coba(fn () => app(HapusDrafSurat::class)->handle(JalankanAksi::pelaku(), $this->surat()));

                    return true;
                })
                ->successRedirectUrl(SuratResource::getUrl()),
        ];
    }

    /**
     * Jendela unggah pindaian surat yang sudah ditandatangani.
     */
    private function aksiUnggahPindaian(): Action
    {
        return Action::make('unggahPindaian')
            ->label(fn (): string => filled($this->surat()->pindaian) ? 'Ganti Scan Surat' : 'Unggah Scan Surat')
            ->icon('lucide-upload')->color('gray')
            ->visible(fn (): bool => Gate::allows('unggahPindaian', $this->surat()))
            ->modalHeading('Scan Surat')
            ->modalDescription('Surat yang sudah ditandatangani, sebagai arsip. Foto atau PDF, paling besar 5 MB. Tidak wajib.')
            ->modalSubmitActionLabel('Unggah')
            ->schema([
                FileUpload::make('berkas')->label('Scan Surat')->required()->storeFiles(false)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])
                    ->maxSize(JenisBerkas::PindaianSurat->batasKb()),
            ])
            ->action(function (array $data): void {
                $berkas = is_array($data['berkas']) ? reset($data['berkas']) : $data['berkas'];

                if (! $berkas instanceof UploadedFile) {
                    return;
                }

                JalankanAksi::coba(fn () => app(SimpanPindaianSurat::class)->handle(JalankanAksi::pelaku(), $this->surat(), $berkas));
                $this->surat()->refresh();
                Notification::make()->success()->title('Scan surat tersimpan.')->send();
            });
    }

    /**
     * Jendela pembatalan dengan alasan.
     */
    private function aksiBatalkan(): Action
    {
        return Action::make('batalkan')->label('Batalkan Surat')->icon('lucide-ban')->color('danger')
            ->visible(fn (): bool => Gate::allows('batalkan', $this->surat()))
            ->modalHeading(fn (): string => "Batalkan surat {$this->surat()->nomor}?")
            ->modalDescription('Nomornya tidak dipakai lagi. Jika surat perlu diperbaiki, buat surat baru.')
            ->modalSubmitActionLabel('Batalkan Surat')
            ->schema([Textarea::make('alasan')->label('Alasan')->required()->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut())])
            ->action(function (array $data): void {
                JalankanAksi::coba(fn () => app(BatalkanSurat::class)->handle(JalankanAksi::pelaku(), $this->surat(), (string) $data['alasan']));
                Notification::make()->success()->title('Surat dibatalkan.')->send();
                $this->redirect(SuratResource::getUrl('view', ['record' => $this->surat()]), navigate: true);
            });
    }
}
