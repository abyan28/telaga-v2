<?php

namespace App\Filament\Resources\Ppdb\Pendaftaran\Pages;

use App\Actions\Ppdb\AturanFormulirPpdb;
use App\Actions\Ppdb\BatalkanPendaftaran;
use App\Actions\Ppdb\BeriPengecualian;
use App\Actions\Ppdb\BukaKembaliKeputusan;
use App\Actions\Ppdb\CatatPengunduranDiri;
use App\Actions\Ppdb\MintaPerbaikan;
use App\Actions\Ppdb\PeriksaDokumen;
use App\Actions\Ppdb\PilihDariDaftarTunggu;
use App\Actions\Ppdb\SyaratUsiaPpdb;
use App\Actions\Ppdb\TerimaPendaftaran;
use App\Actions\Ppdb\TolakPendaftaran;
use App\Actions\Ppdb\UbahTingkatTujuan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Ppdb\StatusDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Sistem\KunciPengaturan;
use App\Filament\Forms\Select;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Resources\Kesiswaan\Murid\MuridInfolist;
use App\Filament\Resources\Ppdb\CalonMurid\CalonMuridResource;
use App\Filament\Resources\Ppdb\CalonMurid\Pages\ManageCalonMurid;
use App\Filament\Resources\Ppdb\Pendaftaran\PendaftaranResource;
use App\Filament\Support\DenganAksiDiKartu;
use App\Filament\Support\DenganTabAsal;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\PoinDialog;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\DokumenPendaftaran;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\RiwayatPendaftaran;
use App\Support\Pengaturan;
use App\Support\Ppdb\BiayaPenerimaan;
use App\Support\Rupiah;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;

/**
 * Halaman Periksa Pendaftaran (spec 4.3): ringkasan, peringatan NIK, isian formulir, dokumen dengan tombol Terima dan
 * Tolak, riwayat status, tagihan pendaftaran, ringkasan biaya penerimaan, pengunduran diri (spec 4.5), dan Isi Formulir
 * untuk pendaftaran yang diisi sekolah (spec 4.4). Tombol keputusan tampil sesuai status dan izin. Pemegang
 * `ppdb.lihat` saja melihat tanpa tombol. Setiap aksi memuat ulang data, sehingga pendaftaran yang sudah diproses orang
 * lain tampil dengan status terbarunya (alur 12).
 */
class PeriksaPendaftaran extends Page
{
    use DenganAksiDiKartu;
    use DenganTabAsal;
    use InteractsWithRecord {
        getBreadcrumbs as private ruteBawaanRekam;
    }

    /**
     * Rute dengan Beranda di awal, di depan rute bawaan halaman rekam.
     *
     * @return array<string|int, string>
     */
    public function getBreadcrumbs(): array
    {
        return $this->sisipTabAsal(array_unique([Beranda::getUrl() => 'Beranda'] + $this->ruteBawaanRekam()));
    }

    /**
     * Daftar asal halaman ini: Pendaftaran, atau Calon Murid bila dibuka dari sana. Tanpa petunjuk, tab diturunkan dari
     * status pendaftaran (Dikirim dibagi dua menurut lunas tidaknya biaya pendaftaran).
     *
     * @return array{resource: class-string<\Filament\Resources\Resource>, label: array<string, string>, bawaan: string}
     */
    protected function daftarAsal(?string $asal): array
    {
        $pendaftaran = $this->pendaftaran();

        if ($asal === 'calon') {
            return [
                'resource' => CalonMuridResource::class,
                'label' => ManageCalonMurid::LABEL_TAB,
                'bawaan' => $pendaftaran->murid?->status === StatusMurid::Aktif ? 'aktif' : 'calon',
            ];
        }

        $bawaan = match ($pendaftaran->status) {
            StatusPendaftaran::Dikirim => Pendaftaran::query()->whereKey($pendaftaran->getKey())->biayaPendaftaranLunas()->exists() ? 'perlu_diperiksa' : 'menunggu_bayar',
            StatusPendaftaran::Draf => 'belum_dikirim',
            default => $pendaftaran->status->value,
        };

        return ['resource' => PendaftaranResource::class, 'label' => ManagePendaftaran::LABEL_TAB, 'bawaan' => $bawaan];
    }

    protected static string $resource = PendaftaranResource::class;

    protected string $view = 'filament.ppdb.periksa-pendaftaran';

    /**
     * Membuka pendaftaran dari alamat.
     */
    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    /**
     * Pendaftaran yang tampil di panel staf (bukan draf PPDB milik wali), terbuka bagi yang boleh melihatnya.
     */
    protected function resolveRecord(int|string $key): Model
    {
        return PendaftaranResource::getEloquentQuery()->findOrFail($key);
    }

    /**
     * Halaman terbuka bagi yang boleh melihat pendaftaran.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof Model ? Gate::allows('view', $record) : Gate::allows('viewAny', Pendaftaran::class);
    }

    /**
     * Judul halaman: nama anak dan nomornya.
     */
    public function getTitle(): string|Htmlable
    {
        return $this->pendaftaran()->label();
    }

    /**
     * Pendaftaran pada halaman ini, dimuat ulang dari database agar status terbaru yang tampil.
     */
    public function pendaftaran(): Pendaftaran
    {
        $record = $this->getRecord();
        assert($record instanceof Pendaftaran);

        return $record->loadMissing(['periode.tahunAjaran', 'periode.dokumenWajib', 'tingkat', 'akun', 'diisiOleh', 'murid', 'dokumen.jenisDokumen', 'dokumen.diperiksaOleh']);
    }

    /**
     * Apakah akun yang masuk boleh memeriksa dan memutuskan.
     */
    public function bolehPeriksa(): bool
    {
        return Gate::allows('periksa', $this->pendaftaran());
    }

    /**
     * Apakah dokumen dapat diperiksa sekarang: pendaftaran Dikirim dan biaya pendaftaran Lunas.
     */
    public function dokumenDapatDiperiksa(): bool
    {
        $pendaftaran = $this->pendaftaran();

        return $this->bolehPeriksa() && $pendaftaran->status === StatusPendaftaran::Dikirim && $pendaftaran->biayaPendaftaranLunas();
    }

    /**
     * Dokumen wajib periode beserta dokumen yang diunggah untuknya (null jika belum ada).
     *
     * @return Collection<int, array{jenis: string, dokumen: DokumenPendaftaran|null}>
     */
    public function daftarDokumen(): Collection
    {
        $pendaftaran = $this->pendaftaran();
        $terunggah = $pendaftaran->dokumen->keyBy('jenis_dokumen_id');

        return $pendaftaran->periode->dokumenWajib->map(fn ($jenis): array => [
            'jenis' => $jenis->nama,
            'dokumen' => $terunggah->get($jenis->id),
        ])->values();
    }

    /**
     * Riwayat status terbaru di atas.
     *
     * @return Collection<int, RiwayatPendaftaran>
     */
    public function riwayat(): Collection
    {
        return $this->pendaftaran()->riwayat()->with('oleh')->latest('id')->get();
    }

    /**
     * Tagihan yang tertaut ke pendaftaran ini, termasuk biaya penerimaan setelah diterima.
     *
     * @return Collection<int, Tagihan>
     */
    public function tagihan(): Collection
    {
        return $this->pendaftaran()->tagihan()->orderBy('id')->get();
    }

    /**
     * Peringatan NIK ganda, atau null.
     */
    public function peringatanNik(): ?string
    {
        return PendaftaranResource::nikGanda($this->pendaftaran());
    }

    /**
     * Hitungan biaya penerimaan setelah diterima (spec 4.5), atau null jika belum pernah diterima.
     */
    public function biayaPenerimaan(): ?BiayaPenerimaan
    {
        $pendaftaran = $this->pendaftaran();

        return $pendaftaran->total_biaya_penerimaan === null ? null : BiayaPenerimaan::untuk($pendaftaran);
    }

    /**
     * Anak dari isian formulir, sebagai murid sementara (tidak disimpan) yang dibaca rincian murid.
     */
    private function anakDariFormulir(): Murid
    {
        $isian = AturanFormulirPpdb::isianDari($this->pendaftaran());

        return (new Murid)->forceFill(array_intersect_key($isian, array_flip([...array_diff(Murid::KOLOM_BIODATA, ['nis', 'foto']), ...AturanFormulirPpdb::KOLOM_WALI])));
    }

    /**
     * Identitas anak dari formulir (kartu Identitas Dasar, Kelahiran, Identitas Resmi, Kesehatan, dan Alamat).
     */
    public function infolistAnak(Schema $schema): Schema
    {
        return MuridInfolist::skemaBagian($schema->record($this->anakDariFormulir()), 'ringkasan', denganStatus: false);
    }

    /**
     * Isian ayah dan ibu dari formulir.
     */
    public function infolistOrangTua(Schema $schema): Schema
    {
        return MuridInfolist::skemaBagian($schema->record($this->anakDariFormulir()), 'orang-tua', denganStatus: false);
    }

    /**
     * Keterangan lain dari formulir (mengaji, pendidikan sebelumnya, kebutuhan anak).
     */
    public function infolistKeterangan(Schema $schema): Schema
    {
        return MuridInfolist::skemaBagian($schema->record($this->anakDariFormulir()), 'keterangan-lain', denganStatus: false);
    }

    /**
     * Isian buku induk dari formulir.
     */
    public function infolistBukuInduk(Schema $schema): Schema
    {
        return MuridInfolist::skemaBagian($schema->record($this->anakDariFormulir()), 'buku-induk', denganStatus: false);
    }

    /**
     * Data kepala profil: nama anak, lencana status pendaftaran, dan baris "Nomor, periode, jenis, tingkat".
     *
     * @return array{foto: null, nama: string, lencana: array{label: string, warna: string}, baris: list<string>}
     */
    public function kepalaProfil(): array
    {
        $pendaftaran = $this->pendaftaran();

        return [
            'foto' => null,
            'nama' => $pendaftaran->nama_lengkap,
            'lencana' => ['label' => $pendaftaran->status->label(), 'warna' => $pendaftaran->status->warna()],
            'baris' => array_values(array_filter([
                $pendaftaran->nomor,
                $pendaftaran->periode->nama(),
                $pendaftaran->jenis->label(),
                $pendaftaran->tingkat?->nama === null ? null : 'Tingkat '.$pendaftaran->tingkat->nama,
            ])),
        ];
    }

    /**
     * Judul kartu judul halaman. Nama anak tampil di kepala profil, jadi judulnya penanda jenis halaman (Task 14.5).
     */
    public function getHeading(): string|Htmlable
    {
        return 'Periksa Pendaftaran';
    }

    /**
     * Tombol keputusan di kepala halaman sesuai status dan izin.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('isiFormulir')
                ->label('Isi Formulir')
                ->icon('lucide-file-pen')
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('ppdb.daftarkan') && Gate::allows('update', $this->pendaftaran()))
                ->url(fn (): string => route('ppdb.formulir.ubah', ['pendaftaran' => $this->pendaftaran()->id])),
            Action::make('betulkanIsian')
                ->label('Betulkan Isian')
                ->icon('lucide-pencil-line')
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('betulkan', $this->pendaftaran()))
                ->url(fn (): string => route('ppdb.formulir.betulkan', ['pendaftaran' => $this->pendaftaran()->id])),
            $this->aksiMintaPerbaikan(),
            Action::make('prosesPenerimaan')
                ->label('Terima Pendaftaran')
                ->extraAttributes(['data-telaga-utama' => 'true'])
                ->icon('lucide-user-check')
                ->color('success')
                ->visible(fn (): bool => $this->bolehPeriksa() && $this->status() === StatusPendaftaran::Dikirim)
                ->requiresConfirmation()
                ->modalHeading('Terima Pendaftaran?')
                ->modalDescription(PoinDialog::buat([
                    'Anak diterima jika semua dokumen wajib sudah Diterima dan biaya pendaftaran sudah Lunas.',
                    'Setelah itu anak tercatat sebagai calon murid, akun orang tua ditautkan ke anak, dan tagihan biaya penerimaan dibuat.',
                ]))
                ->modalSubmitActionLabel('Terima')
                ->action(fn () => $this->jalankan(
                    fn () => app(TerimaPendaftaran::class)->handle(JalankanAksi::pelaku(), $this->pendaftaran()),
                    'Pendaftaran Diterima. Murid Calon dibuat dan biaya penerimaan ditagihkan.',
                )),
            Action::make('pilihDaftarTunggu')
                ->label('Pilih dari Daftar Tunggu')
                ->icon('lucide-list-checks')
                ->color('success')
                ->visible(fn (): bool => $this->bolehPeriksa() && $this->status() === StatusPendaftaran::DaftarTunggu)
                ->requiresConfirmation()
                ->modalHeading('Pilih dari Daftar Tunggu?')
                ->modalDescription('Status menjadi Dikirim, biaya pendaftaran ditagihkan, dan wali dikabari lewat email dan notifikasi portal.')
                ->modalSubmitActionLabel('Pilih')
                ->action(fn () => $this->jalankan(
                    fn () => app(PilihDariDaftarTunggu::class)->handle(JalankanAksi::pelaku(), $this->pendaftaran()),
                    'Pendaftaran dipilih dan biaya pendaftaran ditagihkan.',
                )),
            Action::make('ubahTingkat')
                ->label('Ubah Tingkat')
                ->icon('lucide-layers')
                ->color('gray')
                ->visible(fn (): bool => $this->bolehPeriksa() && ! in_array($this->status(), [StatusPendaftaran::Ditolak, StatusPendaftaran::Dibatalkan], true))
                ->modalHeading('Ubah Tingkat Tujuan')
                ->schema([
                    Select::make('tingkat_id')
                        ->label('Tingkat')
                        ->options(fn (): array => Tingkat::query()->orderBy('urutan')->pluck('nama', 'id')->all())
                        ->default(fn (): int => $this->pendaftaran()->tingkat_id)
                        ->live()
                        ->helperText(fn (?string $state): ?string => ($tingkat = Tingkat::query()->find($state)) === null ? null : SyaratUsiaPpdb::peringatanTingkat(
                            $tingkat,
                            $this->pendaftaran()->tanggal_lahir,
                            $this->pendaftaran()->periode->tahunAjaran,
                        ))
                        ->required(),
                ])
                ->modalSubmitActionLabel('Simpan')
                ->action(fn (array $data) => $this->jalankan(
                    fn () => app(UbahTingkatTujuan::class)->handle(JalankanAksi::pelaku(), $this->pendaftaran(), $data['tingkat_id'] ?? null),
                    'Tingkat tujuan diubah.',
                )),
            $this->aksiAlasan('tolak', 'Tolak', 'lucide-circle-x', 'danger', 'alasan', 'Alasan')
                ->visible(fn (): bool => $this->bolehPeriksa() && in_array($this->status(), [StatusPendaftaran::Dikirim, StatusPendaftaran::PerluPerbaikan, StatusPendaftaran::DaftarTunggu], true))
                ->modalDescription(PoinDialog::buat([
                    'Kuota yang tersedia dapat diberikan kepada pendaftar lain.',
                    'Tagihan biaya pendaftaran yang belum dibayar akan dibatalkan.',
                    'Biaya yang sudah dibayar tidak dikembalikan.',
                    'Alasan penolakan akan dikirim ke wali lewat email dan notifikasi portal.',
                ]))
                ->action(fn (array $data) => $this->jalankan(
                    fn () => app(TolakPendaftaran::class)->handle(JalankanAksi::pelaku(), $this->pendaftaran(), $data['alasan'] ?? null),
                    'Pendaftaran ditolak. Wali dikabari lewat email dan notifikasi portal.',
                )),
            $this->aksiAlasan('batalkan', 'Batalkan', 'lucide-ban', 'danger', 'alasan', 'Alasan')
                ->visible(fn (): bool => (Gate::allows('ppdb.terima') || Gate::allows('ppdb.pengunduran_diri'))
                    && in_array($this->status(), BatalkanPendaftaran::bolehDibatalkan($this->pendaftaran()), true))
                ->modalDescription(PoinDialog::buat([
                    'Gunakan pembatalan ini jika orang tua mengundurkan diri sebelum anak diterima atau jika biaya pendaftaran tidak dibayar hingga batas waktu.',
                    'Tagihan yang belum dibayar akan dibatalkan.',
                    'Alasan pembatalan akan dikirim ke wali lewat email dan notifikasi portal.',
                ]))
                ->action(fn (array $data) => $this->jalankan(
                    fn () => app(BatalkanPendaftaran::class)->handle(JalankanAksi::pelaku(), $this->pendaftaran(), $data['alasan'] ?? null),
                    'Pendaftaran dibatalkan. Wali dikabari lewat email dan notifikasi portal.',
                )),
            $this->aksiAlasan('pengunduranDiri', 'Pengunduran Diri', 'lucide-user-x', 'danger', 'alasan', 'Alasan')
                ->visible(fn (): bool => Gate::allows('ppdb.pengunduran_diri') && BeriPengecualian::calon($this->pendaftaran()))
                ->modalDescription(fn (): string => self::penjelasanPengunduran($this->pendaftaran()))
                ->action(fn (array $data) => $this->jalankan(
                    fn () => app(CatatPengunduranDiri::class)->handle(JalankanAksi::pelaku(), $this->pendaftaran(), $data['alasan'] ?? null),
                    'Pengunduran diri dicatat dan tagihan disesuaikan. Wali dikabari lewat email dan notifikasi portal.',
                )),
            $this->aksiAlasan('bukaKembali', 'Ubah Keputusan', 'lucide-rotate-ccw', 'gray', 'alasan', 'Alasan')
                ->visible(fn (): bool => $this->bolehPeriksa() && in_array($this->status(), [StatusPendaftaran::Diterima, StatusPendaftaran::Ditolak, StatusPendaftaran::Dibatalkan], true) && BukaKembaliKeputusan::dapatDibukaKembali($this->pendaftaran()))
                ->modalDescription(fn (): HtmlString => PoinDialog::buat($this->status() === StatusPendaftaran::Diterima
                    ? [
                        'Penerimaan ditarik dan pendaftaran kembali menunggu diperiksa.',
                        'Tagihan biaya penerimaan dibatalkan dan data muridnya berstatus Keluar.',
                        'Hanya bisa jika biaya penerimaan belum dibayar sama sekali dan tidak ada bukti transfernya yang menunggu verifikasi.',
                        'Alasan Anda dikirim ke wali lewat email dan notifikasi portal.',
                    ]
                    : [
                        'Pendaftaran kembali ke keadaan sebelum keputusan.',
                        'Jika keadaan itu memakai kursi, kuota harus masih ada.',
                        'Alasan Anda dikirim ke wali lewat email dan notifikasi portal.',
                    ]))
                ->action(fn (array $data) => $this->jalankan(
                    fn () => app(BukaKembaliKeputusan::class)->handle(JalankanAksi::pelaku(), $this->pendaftaran(), $data['alasan'] ?? null),
                    'Keputusan diubah. Wali dikabari lewat email dan notifikasi portal.',
                )),
        ];
    }

    /**
     * Minta Perbaikan: catatan untuk wali dan daftar centang dokumen yang harus diunggah ulang (spec 12.12). Daftarnya
     * tampil setelah biaya pendaftaran Lunas. Saat diulang, catatan sebelumnya sudah terisi agar tetap lengkap.
     */
    private function aksiMintaPerbaikan(): Action
    {
        return $this->aksiAlasan('mintaPerbaikan', 'Minta Perbaikan', 'lucide-message-square-warning', 'warning', 'catatan', 'Catatan untuk Wali')
            ->visible(fn (): bool => $this->bolehPeriksa() && in_array($this->status(), MintaPerbaikan::statusBoleh(), true))
            ->modalDescription('Wali menerima email dan notifikasi portal berisi catatan ini dan dokumen yang harus diunggah ulang, lalu mengirim ulang formulirnya.')
            ->schema([
                Textarea::make('catatan')
                    ->label('Catatan untuk Wali')
                    ->default(fn (): ?string => $this->pendaftaran()->catatanPerbaikan())
                    ->rows(3)
                    ->required()
                    ->maxLength(1000)
                    ->extraInputAttributes(ValidasiPeramban::atribut()),
                CheckboxList::make('dokumen')
                    ->label('Dokumen yang Harus Diunggah Ulang')
                    ->helperText('Dokumen yang dicentang menjadi Ditolak. Jika centangnya dilepas, dokumen itu kembali menunggu pemeriksaan.')
                    ->options(fn (): array => $this->pendaftaran()->dokumen
                        ->mapWithKeys(fn (DokumenPendaftaran $dokumen): array => [$dokumen->id => "{$dokumen->jenisDokumen->nama} ({$dokumen->status->label()})"])
                        ->all())
                    ->default(fn (): array => $this->pendaftaran()->dokumen->where('status', StatusDokumen::Ditolak)->modelKeys())
                    ->visible(fn (): bool => $this->pendaftaran()->biayaPendaftaranLunas() && $this->pendaftaran()->dokumen->isNotEmpty()),
                Hidden::make('berkasDilihat')
                    ->default(fn (): array => $this->pendaftaran()->dokumen
                        ->mapWithKeys(fn (DokumenPendaftaran $dokumen): array => [$dokumen->id => MintaPerbaikan::penandaBerkas($dokumen)])
                        ->all()),
            ])
            ->action(fn (array $data) => $this->jalankan(
                fn () => app(MintaPerbaikan::class)->handle(
                    JalankanAksi::pelaku(),
                    $this->pendaftaran(),
                    $data['catatan'] ?? null,
                    $data['dokumen'] ?? null,
                    (array) ($data['berkasDilihat'] ?? []),
                ),
                'Wali diminta memperbaiki formulir.',
            ));
    }

    /**
     * Penjelasan jendela pengunduran diri: akibatnya dan perkiraan potongan menurut pengaturan saat ini.
     */
    public static function penjelasanPengunduran(Pendaftaran $pendaftaran): string
    {
        $biaya = BiayaPenerimaan::untuk($pendaftaran);
        $persen = (int) app(Pengaturan::class)->ambil(KunciPengaturan::PersenPotonganPengunduranDiri);
        $potongan = intdiv($persen * $biaya->dasar() + 50, 100);
        $selisih = $biaya->terbayar() - $potongan;

        return "Pendaftaran Dibatalkan dan murid menjadi Keluar. Potongan {$persen}% dari ".Rupiah::format($biaya->dasar()).' = '.Rupiah::format($potongan).'. '
            .'Sudah dibayar '.Rupiah::format($biaya->terbayar()).', sehingga '
            .($selisih >= 0 ? 'kelebihan '.Rupiah::format($selisih).' dikembalikan Bendahara.' : 'kekurangan '.Rupiah::format(-$selisih).' ditagih ke wali.')
            .' Alasan dikirim ke wali lewat email dan notifikasi portal.';
    }

    /**
     * Apakah tombol yang menandai dokumen `$hasil` perlu tampil: dokumen dapat diperiksa dan belum bertanda itu.
     *
     * @param  array<string, mixed>  $arguments
     */
    private function dapatDitandai(array $arguments, StatusDokumen $hasil): bool
    {
        return $this->dokumenDapatDiperiksa()
            && $this->pendaftaran()->dokumen->find((int) ($arguments['dokumen'] ?? 0))?->status !== $hasil;
    }

    /**
     * Tombol Terima pada satu dokumen, kecuali yang sudah Diterima. Argumen `dokumen` berisi id dokumen.
     */
    public function terimaDokumenAction(): Action
    {
        return Action::make('terimaDokumen')
            ->label('Terima')
            ->icon('lucide-check')
            ->color('success')
            ->size('sm')
            ->visible(fn (array $arguments): bool => $this->dapatDitandai($arguments, StatusDokumen::Diterima))
            ->action(function (array $arguments): void {
                $diterima = JalankanAksi::coba(fn () => app(PeriksaDokumen::class)->handle(JalankanAksi::pelaku(), $this->dokumen($arguments), StatusDokumen::Diterima->value));
                $this->segarkan();
                Notification::make()->success()
                    ->title($diterima ? 'Semua dokumen Diterima. Pendaftaran Diterima.' : 'Dokumen Diterima.')
                    ->send();
            });
    }

    /**
     * Tombol Tolak pada satu dokumen, kecuali yang sudah Ditolak, dengan catatan wajib.
     */
    public function tolakDokumenAction(): Action
    {
        return Action::make('tolakDokumen')
            ->label('Tolak')
            ->icon('lucide-x')
            ->color('danger')
            ->size('sm')
            ->visible(fn (array $arguments): bool => $this->dapatDitandai($arguments, StatusDokumen::Ditolak))
            ->modalHeading('Tolak Dokumen')
            ->modalDescription('Catatan ikut dikirim ke wali saat Anda menekan Minta Perbaikan.')
            ->schema([
                Textarea::make('catatan')->label('Catatan')->required()->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut()),
            ])
            ->modalSubmitActionLabel('Tolak')
            ->action(function (array $data, array $arguments): void {
                JalankanAksi::coba(fn () => app(PeriksaDokumen::class)->handle(JalankanAksi::pelaku(), $this->dokumen($arguments), StatusDokumen::Ditolak->value, $data['catatan'] ?? null));
                $this->segarkan();
                Notification::make()->success()->title('Dokumen ditolak. Tekan Minta Perbaikan setelah semua dokumen diperiksa.')->send();
            });
    }

    /**
     * Aksi dengan satu isian teks wajib (alasan atau catatan) yang dikirim ke wali.
     */
    private function aksiAlasan(string $nama, string $label, string $ikon, string $warna, string $isian, string $labelIsian): Action
    {
        return Action::make($nama)
            ->label($label)
            ->icon($ikon)
            ->color($warna)
            ->modalHeading($label.'?')
            ->modalIcon($ikon)
            ->schema([
                Textarea::make($isian)->label($labelIsian)->required()->maxLength($isian === 'catatan' ? 1000 : 255)->extraInputAttributes(ValidasiPeramban::atribut()),
            ])
            ->modalCancelActionLabel('Kembali')
            ->modalSubmitActionLabel($label);
    }

    /**
     * Menjalankan action, memuat ulang halaman, lalu menampilkan pesan berhasil.
     *
     * @param  \Closure(): mixed  $kerja
     */
    private function jalankan(\Closure $kerja, string $pesan): void
    {
        JalankanAksi::coba($kerja);
        $this->segarkan();
        Notification::make()->success()->title($pesan)->send();
    }

    /**
     * Status pendaftaran saat ini.
     */
    private function status(): StatusPendaftaran
    {
        return $this->pendaftaran()->status;
    }

    /**
     * Dokumen dari argumen aksi, hanya milik pendaftaran ini.
     *
     * @param  array<string, mixed>  $arguments
     */
    private function dokumen(array $arguments): DokumenPendaftaran
    {
        return DokumenPendaftaran::query()
            ->where('pendaftaran_id', $this->pendaftaran()->id)
            ->findOrFail((int) ($arguments['dokumen'] ?? 0));
    }

    /**
     * Memuat ulang pendaftaran setelah diproses.
     */
    private function segarkan(): void
    {
        $this->record = Pendaftaran::query()->findOrFail($this->pendaftaran()->id);
    }
}
