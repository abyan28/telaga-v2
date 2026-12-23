<?php

namespace App\Filament\Resources\Kesiswaan\Murid\Pages;

use App\Actions\Kesiswaan\BatalkanStatusMurid;
use App\Actions\Kesiswaan\GantiFotoMurid;
use App\Actions\Kesiswaan\TempatkanMurid;
use App\Actions\Kesiswaan\UbahStatusMurid;
use App\Actions\Kesiswaan\UnggahDokumenMurid;
use App\Actions\Wali\BuatAkunWali;
use App\Actions\Wali\KirimTautanAktivasiWali;
use App\Actions\Wali\LepasWali;
use App\Actions\Wali\SalinTautanAktivasiWali;
use App\Enums\Kesiswaan\AlasanKeluar;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Ppdb\KodeJenisDokumen;
use App\Enums\Sistem\Izin;
use App\Enums\Sistem\LingkupData;
use App\Filament\Forms\DatePicker;
use App\Filament\Forms\Select;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Resources\Kesiswaan\AkunWali\AkunWaliResource;
use App\Filament\Resources\Kesiswaan\Murid\MuridInfolist;
use App\Filament\Resources\Kesiswaan\Murid\MuridResource;
use App\Filament\Resources\Kesiswaan\Murid\RelationManagers\KeringananRelationManager;
use App\Filament\Resources\Kesiswaan\Murid\RelationManagers\PembayaranRelationManager;
use App\Filament\Resources\Kesiswaan\Murid\RelationManagers\PenempatanRelationManager;
use App\Filament\Resources\Kesiswaan\Murid\RelationManagers\SuratRelationManager;
use App\Filament\Resources\Kesiswaan\Murid\RelationManagers\TagihanRelationManager;
use App\Filament\Resources\Keuangan\SaldoTabungan\SaldoTabunganResource;
use App\Filament\Support\AksiKartu;
use App\Filament\Support\DenganAksiDiKartu;
use App\Filament\Support\DenganTabAsal;
use App\Filament\Support\IsianAkunLama;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\KerangkaProfil;
use App\Filament\Support\NotifikasiTautanAktivasi;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Support\Kesiswaan\BerkasIdentitasMurid;
use App\Support\Keuangan\BukuTabungan;
use App\Support\Keuangan\RingkasanKeuanganMurid;
use App\Support\Rupiah;
use App\Support\Sistem\EmailAkun;
use Carbon\Carbon;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Halaman Lihat Murid: rincian biodata, status, dan riwayat kelas, dengan tombol Ubah, Ubah Status,
 * Batalkan Status, dan Tempatkan di Kelas. Ubah Biodata tampil bagi pemegang murid.ubah dan wali kelas murid ini
 * (murid.ubah_kelas); tombol lain hanya bagi pemegang murid.ubah (policy `kelola`, Task 14.23).
 */
class LihatMurid extends ViewRecord
{
    use DenganAksiDiKartu;
    use DenganTabAsal;

    protected static string $resource = MuridResource::class;

    /**
     * Murid pada halaman ini.
     */
    private function murid(): Murid
    {
        /** @var Murid */
        return $this->getRecord();
    }

    /**
     * Ringkasan keuangan murid (Task 14.20), disimpan selama satu permintaan.
     *
     * @var array{belumDibayar: int, lewatJatuhTempo: int}|null
     */
    private ?array $ringkasanKeuangan = null;

    /**
     * Judul halaman: nama murid.
     */
    public function getTitle(): string
    {
        return $this->murid()->nama_lengkap;
    }

    /**
     * Judul kartu judul halaman. Nama murid tampil di kepala profil, jadi judulnya penanda jenis halaman (Task 14.5).
     */
    public function getHeading(): string|Htmlable
    {
        return 'Profil Murid';
    }

    /**
     * Rute dengan Beranda di awal dan tab asal (status murid pada daftar) sebelum nama murid.
     *
     * @return array<string|int, string>
     */
    public function getBreadcrumbs(): array
    {
        return $this->sisipTabAsal(array_unique([Beranda::getUrl() => 'Beranda'] + parent::getBreadcrumbs()));
    }

    /**
     * Daftar asal: Murid, dengan tab per status. Tanpa petunjuk, tab diturunkan dari status murid.
     *
     * @return array{resource: class-string<\Filament\Resources\Resource>, label: array<string, string>, bawaan: string}
     */
    protected function daftarAsal(?string $asal): array
    {
        $label = ['semua' => 'Semua'];

        foreach (StatusMurid::cases() as $status) {
            $label[$status->value] = $status->label();
        }

        return ['resource' => MuridResource::class, 'label' => $label, 'bawaan' => $this->murid()->status->value];
    }

    /**
     * Rute terakhir adalah nama murid, bukan kata "Lihat".
     */
    public function getBreadcrumb(): string
    {
        return $this->murid()->nama_lengkap;
    }

    /**
     * Relation manager halaman Lihat: Riwayat Kelas dan Surat tampil sebagai tab profil, bukan di bawah rincian.
     * Tagihan, Pembayaran, dan Keringanan ada di dalam tab Keuangan (tabKeuangan). Halaman Ubah tidak menampilkannya
     * (MuridResource::getRelations() kosong).
     *
     * @return array<int, class-string>
     */
    protected function getAllRelationManagers(): array
    {
        return [PenempatanRelationManager::class, SuratRelationManager::class];
    }

    /**
     * Isi halaman: kepala profil yang selalu terlihat, lalu tab rincian, Riwayat Kelas, dan Surat (tab diingat di
     * alamat halaman lewat `?tab=`).
     */
    public function content(Schema $schema): Schema
    {
        return $schema
            ->record($this->murid())
            ->columns(1)
            ->components([
                MuridInfolist::kepala(),
                KerangkaProfil::tabs([...MuridInfolist::tab(kartuAwal: ['orang-tua' => [$this->kartuAkunWali()]]), $this->tabDokumen(), $this->tabKeuangan(), ...$this->tabRelasi()]),
            ]);
    }

    /**
     * Kartu Akun Wali di paling atas tab Orang Tua/Wali (Task 14.13, keputusan 136): rincian akun yang tertaut atau
     * "Belum punya akun wali". Isinya hanya bagi pemegang izin akun wali, dan aksinya hanya bagi pengelola akun wali.
     */
    private function kartuAkunWali(): Section
    {
        $akun = fn (): ?Akun => $this->akunWali();
        $tertaut = fn (): bool => $akun() !== null;

        return KerangkaProfil::kartu('Akun Wali', 'lucide-user-round-cog', [
            TextEntry::make('akun_wali_kosong')
                ->hiddenLabel()
                ->state('Belum punya akun wali.')
                ->color('gray')
                ->visible(fn (): bool => ! $tertaut())
                ->columnSpanFull(),
            TextEntry::make('akun_wali_nama')
                ->label('Nama')
                ->state(fn (): ?string => $akun()?->nama)
                ->weight('bold')
                ->url(fn (): ?string => AkunWaliResource::canViewAny() && $tertaut() ? AkunWaliResource::getUrl(parameters: ['search' => $akun()->email]) : null)
                ->color(fn (): ?string => AkunWaliResource::canViewAny() ? 'primary' : null)
                ->visible($tertaut),
            TextEntry::make('akun_wali_email')->label('Email')->state(fn (): ?string => $akun()?->email)->visible($tertaut),
            TextEntry::make('akun_wali_username')->label('Username')->state(fn (): ?string => $akun()?->username)->placeholder('-')->visible($tertaut),
            TextEntry::make('akun_wali_status')
                ->label('Status')
                ->state(fn (): ?string => ($satu = $akun()) ? EmailAkun::labelStatus($satu) : null)
                ->badge()
                ->color(fn (): string => match ($akun()?->status) {
                    Akun::STATUS_AKTIF => 'success',
                    Akun::STATUS_BELUM_AKTIF => 'warning',
                    default => 'danger',
                })
                ->visible($tertaut),
            TextEntry::make('akun_wali_login')
                ->label('Terakhir Masuk')
                ->state(fn (): ?string => $akun()?->terakhir_login_pada?->format('d/m/Y H:i'))
                ->placeholder('Belum pernah')
                ->visible($tertaut),
        ], 3)
            ->key('akun-wali')
            ->columnSpanFull()
            ->visible(fn (): bool => MuridResource::bolehLihatAkunWali())
            ->headerActions([
                $this->aksiTautkanAkunWali(),
                $this->aksiAkunWali('kirimTautanAktivasiWali', 'Kirim Tautan Aktivasi', 'lucide-mail',
                    fn (Akun $wali): bool => $wali->status === Akun::STATUS_BELUM_AKTIF || $wali->nonaktifOtomatis())
                    ->requiresConfirmation()
                    ->modalHeading('Kirim Tautan Aktivasi?')
                    ->modalDescription(fn (): string => 'Tautan baru dikirim ke '.$akun()?->email.'. Tautan yang lama tidak berlaku lagi.')
                    ->modalSubmitActionLabel('Kirim Tautan')
                    ->action(function () use ($akun): void {
                        JalankanAksi::coba(fn () => app(KirimTautanAktivasiWali::class)->handle(JalankanAksi::pelaku(), $akun()));
                        Notification::make()->success()->title('Tautan aktivasi dikirim ke email.')->send();
                    }),
                $this->aksiAkunWali('salinTautanAktivasiWali', 'Salin Tautan', 'lucide-link',
                    fn (Akun $wali): bool => $wali->status === Akun::STATUS_BELUM_AKTIF)
                    ->requiresConfirmation()
                    ->modalHeading('Buat Tautan Aktivasi untuk Disalin?')
                    ->modalDescription('Untuk dikirim manual, misalnya lewat WhatsApp. Tautan yang sudah terkirim lewat email tidak berlaku lagi, dan siapa pun yang memegang tautan baru dapat mengaktifkan akun ini.')
                    ->modalSubmitActionLabel('Buat Tautan')
                    ->action(function () use ($akun): void {
                        NotifikasiTautanAktivasi::kirim(JalankanAksi::coba(fn () => app(SalinTautanAktivasiWali::class)->handle(JalankanAksi::pelaku(), $akun())));
                    }),
                $this->aksiAkunWali('lepasAkunWali', 'Lepas', 'lucide-unlink-2', fn (): bool => true, bolehStaf: true)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(fn (): string => 'Lepas '.$this->murid()->nama_lengkap.' dari akun '.$akun()?->nama.'?')
                    ->modalDescription('Jika ini anak terakhirnya, peran Wali dicabut dari akun itu.')
                    ->modalSubmitActionLabel('Lepas')
                    ->action(function () use ($akun): void {
                        JalankanAksi::coba(fn () => app(LepasWali::class)->handle(JalankanAksi::pelaku(), $akun(), $this->murid()));
                        $this->murid()->unsetRelation('wali');
                        Notification::make()->success()->title('Tautan akun wali dilepas.')->send();
                    }),
            ]);
    }

    /**
     * Akun wali yang tertaut ke murid ini beserta perannya, dimuat sekali per permintaan.
     */
    private function akunWali(): ?Akun
    {
        return $this->murid()->loadMissing('wali.peran')->wali->first();
    }

    /**
     * Satu aksi kartu Akun Wali untuk akun yang tertaut, hanya bagi pengelola akun wali. Kirim dan salin tautan tidak
     * untuk akun yang juga berperan staf (akunnya diurus Admin), sedangkan Lepas boleh (`$bolehStaf`).
     *
     * @param  Closure(Akun): bool  $syarat
     */
    private function aksiAkunWali(string $nama, string $label, string $ikon, Closure $syarat, bool $bolehStaf = false): Action
    {
        return Action::make($nama)
            ->label($label)
            ->icon($ikon)
            ->color('gray')
            ->visible(function () use ($syarat, $bolehStaf): bool {
                $wali = $this->akunWali();

                return $wali !== null && Gate::allows('akun_wali.kelola') && ($bolehStaf || ! $wali->punyaPeranStaf()) && $syarat($wali);
            });
    }

    /**
     * Tautkan Akun Wali untuk murid yang belum punya akun wali: cara kerjanya sama dengan Tambah Akun Wali, dengan anak
     * terisi murid ini, saran akun saudara (satu kueri), dan cek email langsung.
     */
    private function aksiTautkanAkunWali(): Action
    {
        return IsianAkunLama::pasangTombol(Action::make('tautkanAkunWali')
            ->label('Tautkan Akun Wali')
            ->icon('lucide-link-2')
            ->visible(fn (): bool => Gate::allows('akun_wali.kelola') && $this->akunWali() === null)
            ->modalHeading(fn (): string => 'Tautkan Akun Wali '.$this->murid()->nama_lengkap)
            ->modalSubmitActionLabel('Buat dan Tautkan')
            ->schema([
                IsianAkunLama::saranSaudara(fn (): array => [$this->murid()->id]),
                ...AkunWaliResource::isianAkun('Simpan akan menautkan '.$this->murid()->nama_lengkap.' ke akun ini.'),
            ])
            ->action(function (array $data, array $arguments): void {
                $akun = JalankanAksi::coba(fn () => app(BuatAkunWali::class)->handle(
                    JalankanAksi::pelaku(),
                    [...$data, 'akun_lama_id' => IsianAkunLama::akunLamaId($arguments)],
                    [$this->murid()],
                    periksaAkunLama: true,
                ));
                $this->murid()->unsetRelation('wali');

                Notification::make()->success()->title($akun->wasRecentlyCreated
                    ? 'Akun wali dibuat dan ditautkan. Tautan aktivasi dikirim ke emailnya.'
                    : "{$this->murid()->nama_lengkap} ditautkan ke akun {$akun->nama}.")->send();
            }), 'Tautkan ke Akun Ini');
    }

    /**
     * Tab Keuangan (Task 14.20): ringkasan, tabel Tagihan, tabel Pembayaran, dua puluh mutasi tabungan terakhir, dan
     * Keringanan. Isinya dimuat saat tab dibuka (tabel adalah komponen Livewire yang lazy), dan tiap bagian mengikuti
     * izinnya sendiri: tagihan, pembayaran, tabungan (saldo untuk wali kelas, ditambah mutasi untuk pemegang semua
     * kelas), dan keringanan. Tab tersembunyi bila tidak ada satu pun yang boleh dilihat.
     */
    private function tabKeuangan(): Tab
    {
        $murid = $this->murid();
        $data = $this->getRelationManagerLivewireData();
        $manager = fn (string $kelas): Livewire => Livewire::make($kelas, [...$data, ...$kelas::getDefaultProperties()])
            ->key($kelas)
            ->visible(fn (): bool => $kelas::canViewForRecord($murid, static::class));
        $tagihan = fn (): bool => TagihanRelationManager::canViewForRecord($murid, static::class);

        return Tab::make('Keuangan')
            ->key('keuangan')
            ->icon('lucide-wallet')
            ->visible(fn (): bool => $tagihan()
                || PembayaranRelationManager::canViewForRecord($murid, static::class)
                || KeringananRelationManager::canViewForRecord($murid, static::class)
                || $this->saldoTabunganTerlihat())
            ->schema([
                KerangkaProfil::kartu('Ringkasan Keuangan', 'lucide-wallet', [
                    TextEntry::make('keuangan_belum_dibayar')->label('Belum Dibayar')
                        ->state(fn (): string => Rupiah::format($this->ringkasanKeuangan()['belumDibayar']))
                        ->visible($tagihan),
                    TextEntry::make('keuangan_lewat_jatuh_tempo')->label('Lewat Jatuh Tempo')
                        ->state(fn (): string => Rupiah::format($this->ringkasanKeuangan()['lewatJatuhTempo']))
                        ->color(fn (): ?string => $this->ringkasanKeuangan()['lewatJatuhTempo'] > 0 ? 'danger' : null)
                        ->visible($tagihan),
                    TextEntry::make('keuangan_saldo_tabungan')->label('Saldo Tabungan')
                        ->state(fn (): string => Rupiah::format(app(BukuTabungan::class)->saldo($murid)))
                        ->visible(fn (): bool => $this->saldoTabunganTerlihat()),
                ], 3)->columnSpanFull(),
                $manager(TagihanRelationManager::class),
                $manager(PembayaranRelationManager::class),
                KerangkaProfil::kartu('Mutasi Tabungan (20 Terakhir)', 'lucide-vault', [
                    View::make('filament.keuangan.mutasi-tabungan')
                        ->viewData(fn (): array => ['baris' => array_slice(app(BukuTabungan::class)->riwayat($murid), 0, 20)]),
                ], 1)->columnSpanFull()
                    ->visible(fn (): bool => $this->mutasiTabunganTerlihat())
                    ->headerActions([
                        Action::make('lihatSemuaMutasi')
                            ->label('Lihat Semua')
                            ->icon('lucide-external-link')
                            ->color('gray')
                            ->url(fn (): string => SaldoTabunganResource::getUrl()),
                    ]),
                $manager(KeringananRelationManager::class),
            ]);
    }

    /**
     * Ringkasan tagihan murid ini, dihitung sekali per permintaan.
     *
     * @return array{belumDibayar: int, lewatJatuhTempo: int}
     */
    private function ringkasanKeuangan(): array
    {
        return $this->ringkasanKeuangan ??= app(RingkasanKeuanganMurid::class)->hitung($this->murid());
    }

    /**
     * Apakah akun ini boleh melihat saldo tabungan murid ini: semua murid untuk `tabungan.lihat`, murid kelasnya untuk
     * wali kelas dengan `tabungan.lihat_kelas`.
     */
    private function saldoTabunganTerlihat(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && Murid::query()->tabunganDapatDilihatOleh($akun)->whereKey($this->murid()->id)->exists();
    }

    /**
     * Apakah akun ini boleh melihat mutasi tabungan: hanya pemegang izin semua kelas. Wali kelas hanya melihat saldo.
     */
    private function mutasiTabunganTerlihat(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && $akun->lingkupIzin(Izin::TabunganLihatKelas) === LingkupData::Semua;
    }

    /**
     * Tab Dokumen: Kartu Keluarga dan akta kelahiran, hanya bagi pemegang izin lihat PPDB.
     */
    private function tabDokumen(): Tab
    {
        return KerangkaProfil::tab('dokumen', 'Dokumen', 'lucide-folder-open', array_map(
            fn (KodeJenisDokumen $jenis): Section => $this->kartuDokumen($jenis),
            BerkasIdentitasMurid::JENIS,
        ))->visible(fn (): bool => Gate::allows('lihatDokumen', $this->murid()));
    }

    /**
     * Kartu satu dokumen: nama berkas dan asalnya, dengan tombol Lihat dan Unggah atau Ganti.
     */
    private function kartuDokumen(KodeJenisDokumen $jenis): Section
    {
        $berlaku = fn (): ?array => BerkasIdentitasMurid::berlaku($this->murid(), $jenis);

        // Gambar tampil sebagai gambar kecil yang dapat dibesarkan, PDF sebagai kartu berikon (Task 14.20).
        return KerangkaProfil::kartu($jenis->nama(), 'lucide-file-text', [
            View::make('filament.murid.pratinjau-dokumen')
                ->viewData(fn (): array => ['berkas' => $berlaku(), 'jenis' => $jenis->nama()])
                ->columnSpanFull(),
        ], 1)->headerActions([
            Action::make("lihat_{$jenis->value}")
                ->label('Lihat')
                ->icon('lucide-eye')
                ->color('gray')
                ->visible(fn (): bool => $berlaku() !== null)
                ->url(fn (): ?string => $berlaku()['url'] ?? null, shouldOpenInNewTab: true),
            $this->aksiUnggahDokumen($jenis, $berlaku),
        ]);
    }

    /**
     * Mengunggah atau mengganti satu dokumen murid.
     *
     * @param  Closure(): ?array{nama: string, sumber: string, url: string}  $berlaku
     */
    private function aksiUnggahDokumen(KodeJenisDokumen $jenis, Closure $berlaku): Action
    {
        return Action::make("unggah_{$jenis->value}")
            ->label(fn (): string => $berlaku() === null ? 'Unggah' : 'Ganti')
            ->icon('lucide-upload')
            ->color('gray')
            ->visible(fn (): bool => Gate::allows('unggahDokumen', $this->murid()))
            ->modalHeading("{$jenis->nama()} murid")
            ->modalDescription('Format JPG, PNG, WebP, atau PDF, maksimal 5 MB.')
            ->modalSubmitActionLabel('Simpan')
            ->schema([
                FileUpload::make('berkas')
                    ->label('Berkas')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])
                    ->maxSize(5120)
                    ->storeFiles(false)
                    ->required(),
            ])
            ->action(function (array $data) use ($jenis): void {
                $berkas = is_array($data['berkas']) ? reset($data['berkas']) : $data['berkas'];

                JalankanAksi::coba(fn () => app(UnggahDokumenMurid::class)->handle(JalankanAksi::pelaku(), $this->murid(), $jenis, $berkas));

                Notification::make()->success()->title("{$jenis->nama()} disimpan.")->send();
            });
    }

    /**
     * Tab Riwayat Kelas dan Surat dari relation manager, dengan kunci pendek (`riwayat-kelas`, `surat`) agar alamat
     * halaman tetap rapi.
     *
     * @return array<int, Tab>
     */
    private function tabRelasi(): array
    {
        return array_values(array_map(
            fn (Tab $tab): Tab => $tab->key(Str::slug((string) $tab->getLabel())),
            $this->getRelationManagerTabComponents(),
        ));
    }

    /**
     * Tombol di kepala halaman.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->label('Ubah Biodata')->icon('lucide-pen')->extraAttributes(['data-telaga-utama' => 'true']),
            // Foto diganti dengan mengeklik foto di kepala profil, jadi aksinya tanpa tombol sendiri.
            $this->aksiGantiFoto()->extraAttributes([AksiKartu::TANPA_TOMBOL => 'true'], merge: true),
            $this->aksiHapusFoto(),
            $this->aksiTempatkan(),
            $this->aksiUbahStatus(),
            $this->aksiBatalkanStatus(),
            // Biodata (PDF) satu murid (Task 14.21): pemegang izin data lengkap yang boleh melihat murid ini, termasuk Guru kelasnya.
            Action::make('unduhBiodata')
                ->label('Unduh Biodata')
                ->icon('lucide-file-down')
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('unduhBiodata', $this->murid()))
                ->url(fn (): string => route('biodata-murid.unduh', ['murid' => $this->murid()->id]), shouldOpenInNewTab: true),
        ];
    }

    /**
     * Mengunggah foto murid. Foto disimpan privat, dikecilkan, dan dibersihkan dari data lokasi (SimpanBerkas).
     */
    private function aksiGantiFoto(): Action
    {
        return Action::make('gantiFoto')
            ->modalSubmitActionLabel('Simpan')
            ->label(fn (): string => filled($this->murid()->foto) ? 'Ganti Foto' : 'Unggah Foto')
            ->icon('lucide-camera')
            ->color('gray')
            ->visible(fn (): bool => Gate::allows('kelola', $this->murid()))
            ->modalHeading(fn (): string => "Foto {$this->murid()->nama_lengkap}")
            ->modalDescription('Format JPG, PNG, atau WebP, maksimal 5 MB. Foto dikecilkan otomatis dan data lokasinya dibuang.')
            ->schema([
                FileUpload::make('foto')
                    ->label('Foto')
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    ->storeFiles(false)
                    ->required(),
            ])
            ->action(function (array $data): void {
                $foto = $data['foto'];
                $foto = is_array($foto) ? reset($foto) : $foto;

                JalankanAksi::coba(fn () => app(GantiFotoMurid::class)->handle(JalankanAksi::pelaku(), $this->murid(), $foto));

                $this->murid()->refresh();
                Notification::make()->success()->title('Foto disimpan.')->send();
            });
    }

    /**
     * Menghapus foto murid.
     */
    private function aksiHapusFoto(): Action
    {
        return Action::make('hapusFoto')
            ->label('Hapus Foto')
            ->icon('lucide-image-off')
            ->color('gray')
            ->visible(fn (): bool => Gate::allows('kelola', $this->murid()) && filled($this->murid()->foto))
            ->requiresConfirmation()
            ->modalHeading('Hapus foto?')
            ->modalDescription('Berkas fotonya ikut dihapus dari penyimpanan.')
            ->action(function (): void {
                JalankanAksi::coba(fn () => app(GantiFotoMurid::class)->hapus(JalankanAksi::pelaku(), $this->murid()));

                $this->murid()->refresh();
                Notification::make()->success()->title('Foto dihapus.')->send();
            });
    }

    /**
     * Tempatkan di kelas (atau pindahkan kelas) pada satu tanggal.
     */
    private function aksiTempatkan(): Action
    {
        return Action::make('tempatkan')
            ->modalSubmitActionLabel('Tempatkan')
            ->label('Tempatkan di Kelas')
            ->icon('lucide-school')
            ->color('gray')
            ->visible(fn (): bool => Gate::allows('kelola', $this->murid())
                && in_array($this->murid()->status, [StatusMurid::Calon, StatusMurid::Aktif], true))
            ->modalHeading(fn (): string => "Tempatkan {$this->murid()->nama_lengkap} di Kelas")
            ->modalDescription('Jika murid sudah memiliki kelas, penempatan di kelas lama akan berakhir sehari sebelum tanggal yang Anda pilih.')
            ->schema([
                Select::make('kelas_id')
                    ->label('Kelas')
                    ->options(fn (): array => Kelas::query()
                        ->with('tahunAjaran')
                        ->whereHas('tahunAjaran', fn ($tahun) => $tahun->where('status', '!=', StatusTahunAjaran::Selesai))
                        ->get()
                        ->sortByDesc(fn (Kelas $kelas) => $kelas->tahunAjaran->tanggal_mulai)
                        ->mapWithKeys(fn (Kelas $kelas): array => [$kelas->id => "{$kelas->nama} ({$kelas->tahunAjaran->nama})"])
                        ->all())
                    ->searchable()
                    ->required(),
                DatePicker::make('tanggal_mulai')
                    ->label('Mulai Tanggal')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->default(now())
                    ->required(),
            ])
            ->action(function (array $data): void {
                JalankanAksi::coba(fn () => app(TempatkanMurid::class)->handle(
                    JalankanAksi::pelaku(),
                    $this->murid(),
                    Kelas::query()->findOrFail($data['kelas_id']),
                    Carbon::parse($data['tanggal_mulai']),
                ));

                Notification::make()->success()->title('Murid ditempatkan di kelas.')->send();
                $this->murid()->refresh();
                $this->dispatch('refreshRelationManagers');
            });
    }

    /**
     * Ubah status murid Aktif menjadi Lulus, Pindah, atau Keluar.
     */
    private function aksiUbahStatus(): Action
    {
        return Action::make('ubahStatus')
            ->modalSubmitActionLabel('Ubah Status')
            ->label('Ubah Status')
            ->icon('lucide-log-out')
            ->color('gray')
            ->visible(fn (): bool => Gate::allows('kelola', $this->murid()) && $this->murid()->status === StatusMurid::Aktif)
            ->modalHeading(fn (): string => "Ubah Status {$this->murid()->nama_lengkap}")
            ->modalDescription('Mulai Tanggal Keluar, murid tidak lagi menerima tagihan baru. Hari Terakhir di Kelas dapat berbeda dari tanggal keluar. Isi salah satu tanggal, dan tanggal lainnya akan terisi otomatis.')
            ->schema([
                Select::make('status')
                    ->label('Status Baru')
                    ->options([
                        StatusMurid::Lulus->value => StatusMurid::Lulus->label(),
                        StatusMurid::Pindah->value => StatusMurid::Pindah->label(),
                        StatusMurid::Keluar->value => StatusMurid::Keluar->label(),
                    ])
                    ->required()
                    ->live(),
                DatePicker::make('tanggal_keluar')->label('Tanggal Keluar')->native(false)->displayFormat('d/m/Y')->maxDate(now()),
                DatePicker::make('tanggal_terakhir_kelas')->label('Hari Terakhir di Kelas')->native(false)->displayFormat('d/m/Y')->maxDate(now()),
                TextInput::make('sekolah_tujuan')
                    ->label('Sekolah Tujuan')
                    ->maxLength(150)
                    ->visible(fn (Get $get): bool => $get('status') === StatusMurid::Pindah->value)
                    ->required(fn (Get $get): bool => $get('status') === StatusMurid::Pindah->value),
                Select::make('alasan_keluar')
                    ->label(fn (Get $get): string => $get('status') === StatusMurid::Pindah->value ? 'Alasan Pindah' : 'Alasan Keluar')
                    ->options(AlasanKeluar::pilihan())
                    ->visible(fn (Get $get): bool => filled($get('status')) && $get('status') !== StatusMurid::Lulus->value)
                    ->required(fn (Get $get): bool => filled($get('status')) && $get('status') !== StatusMurid::Lulus->value)
                    ->live(),
                Textarea::make('keterangan_keluar')
                    ->label('Keterangan')
                    ->helperText(fn (Get $get): ?string => $get('alasan_keluar') === AlasanKeluar::Lainnya->value ? null : 'Boleh dikosongkan.')
                    ->maxLength(2000)
                    ->visible(fn (Get $get): bool => filled($get('status')) && $get('status') !== StatusMurid::Lulus->value)
                    ->required(fn (Get $get): bool => $get('alasan_keluar') === AlasanKeluar::Lainnya->value),
            ])
            ->action(function (array $data): void {
                JalankanAksi::coba(fn () => app(UbahStatusMurid::class)->handle(
                    JalankanAksi::pelaku(),
                    $this->murid(),
                    StatusMurid::from($data['status']),
                    $data,
                ));

                Notification::make()->success()->title('Status murid diubah.')->send();
                $this->murid()->refresh();
                $this->dispatch('refreshRelationManagers');
            });
    }

    /**
     * Batalkan status Lulus, Pindah, atau Keluar yang salah dicatat.
     */
    private function aksiBatalkanStatus(): Action
    {
        return Action::make('batalkanStatus')
            ->label('Batalkan Status')
            ->icon('lucide-undo-2')
            ->color('gray')
            ->visible(fn (): bool => Gate::allows('kelola', $this->murid())
                && $this->murid()->status->sudahTidakBersekolah()
                && $this->murid()->tanggal_aktif !== null)
            ->requiresConfirmation()
            ->modalHeading(fn (): string => "Batalkan Status {$this->murid()->status->label()}?")
            ->modalDescription('Murid kembali Aktif dan kelas terakhirnya dibuka lagi. Pembatalan dicatat di log aktivitas.')
            ->action(function (): void {
                JalankanAksi::coba(fn () => app(BatalkanStatusMurid::class)->handle(JalankanAksi::pelaku(), $this->murid()));

                Notification::make()->success()->title('Status dibatalkan. Murid kembali Aktif.')->send();
                $this->murid()->refresh();
                $this->dispatch('refreshRelationManagers');
            });
    }
}
