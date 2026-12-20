<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Pages\Sistem\Notifikasi;
use App\Filament\Pages\Sistem\Profil;
use App\Filament\Support\PesanJenisBerkas;
use App\Http\Middleware\PastikanAkunAktif;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Support\Pengaturan;
use Filament\Actions\Action;
use Filament\Enums\UserMenuPosition;
use Filament\FontProviders\LocalFontProvider;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\BasePage;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\Width;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Vite;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Js;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Panel staf (Admin, Operator, Kepala RA, Bendahara, Guru) di alamat /staf.
 * Tampilannya mengikuti docs/ui-ux.md bagian 1 sampai 3.
 */
class StafPanelProvider extends PanelProvider
{
    /**
     * Tombol Konfirmasi di dialog aksi berwarna hijau (`success`) memakai warna utama hijau telaga, bukan hijau
     * bawaan Filament (docs/ui-ux.md: tombol utama hijau telaga). Aksi yang mengatur tombolnya sendiri tidak terpengaruh.
     * Parameter closure wajib bernama `$action`: Filament mengisi tombol kirim lewat nama itu, sedangkan parameter
     * bernama lain bertipe Action berisi aksi pemiliknya, sehingga tombol kirim berubah menjadi tombol pembuka jendela.
     *
     * Lebar jendela bawaan mengikuti isinya (docs/ui-ux.md bagian 2, Jendela mengambang): konfirmasi tanpa isian
     * selebar md, isian satu kolom selebar lg. Bawaan Filament 4xl hanya cocok untuk isian lebar, jadi jendela
     * yang memang lebar menetapkan lebarnya sendiri.
     */
    public function boot(): void
    {
        // Kalender menutup sendiri setelah tanggal dipilih, agar tidak menutupi tombol di bawahnya.
        DatePicker::configureUsing(fn (DatePicker $isian) => $isian->closeOnDateSelection());

        // Semua dropdown memakai tampilan panel, bukan bawaan peramban (ui-ux bagian 2, Dropdown).
        Select::configureUsing(fn (Select $isian) => $isian->native(false));
        SelectFilter::configureUsing(fn (SelectFilter $saring) => $saring->native(false));

        // Pesan tolak jenis berkas bawaan FilePond menyebut jenis MIME, diganti nama berkas yang dikenal pengguna.
        FileUpload::configureUsing(fn (FileUpload $isian) => $isian->extraAlpineAttributes(function (FileUpload $component): array {
            $pesan = PesanJenisBerkas::untuk($component->getAcceptedFileTypes() ?? []);

            return $pesan === null ? [] : ['x-effect' => 'pond && pond.setOptions({ fileValidateTypeLabelExpectedTypes: '.Js::from($pesan).' })'];
        }));

        // Tabel kosong memakai ikon kotak masuk kosong, bukan silang dalam lingkaran yang tampak seperti tombol tutup.
        Table::configureUsing(fn (Table $tabel) => $tabel->emptyStateIcon('lucide-inbox'));

        // Tombol Simpan dan Batal di bawah formulir berada di kanan, tombol utama paling ujung (Task 12.2).
        BasePage::alignFormActionsEnd();

        Action::configureUsing(function (Action $aksi): void {
            // Jendela berisi formulir juga; jendela konfirmasi tetap di tengah.
            $aksi->modalFooterActionsAlignment(fn (): ?Alignment => $aksi->isConfirmationRequired() ? null : Alignment::End);
            $aksi->modalSubmitAction(fn (Action $action): Action => $aksi->getColor() === 'success' ? $action->color('primary') : $action);
            // Tombol jendela konfirmasi memakai kata kerja aksinya (Hapus, Nonaktifkan), bukan "Konfirmasi" bawaan.
            $aksi->modalSubmitActionLabel(fn (): ?string => $aksi->isConfirmationRequired() ? $aksi->getLabel() : null);
            $aksi->modalWidth(fn (): Width => $aksi->isConfirmationRequired() ? Width::Medium : Width::Large);
        });
    }

    /**
     * Mengatur panel: alamat, menu akun, warna TELAGA, huruf, dan tema.
     * Menu dan halaman setiap modul ditambahkan di task modulnya masing-masing.
     */
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('staf')
            ->path('staf')
            ->brandName(fn (): string => app(Pengaturan::class)->namaAplikasi())
            // Logo RA bawaan (sementara) dan nama aplikasi; saat sidebar ciut hanya ikon logonya (SIDEBAR_LOGO_AFTER).
            ->brandLogo(fn (): Htmlable => view('filament.merek'))
            ->brandLogoHeight('2rem')
            ->favicon(fn (): string => asset('favicon.ico'))
            ->darkMode()
            // Breadcrumb "Kelompok Menu / Halaman" di kartu judul (ui-ux bagian 2).
            ->breadcrumbs(true, hasNavigationHierarchy: true)
            // Satu tombol matahari dan bulan di bilah atas menggantikan tiga pilihan di menu akun.
            ->themeSwitcher(false)
            ->maxContentWidth(Width::Full)
            // Sub-halaman kelompok (Tahun Ajaran, Kelas, Penugasan Guru) menjadi tab di bawah judul,
            // bukan sidebar kedua, supaya tabel melebar penuh (ui-ux bagian 6).
            ->subNavigationPosition(SubNavigationPosition::Top)
            // Kerangka inset seperti demo shadcn: sidebar setinggi layar berisi logo dan menu,
            // bilah atas ada di dalam kartu isi (resources/views/filament/bilah-atas.blade.php).
            ->topbar(false)
            // Menu akun tetap di bilah atas, di samping lonceng (bukan di kaki sidebar).
            ->userMenu(position: UserMenuPosition::Topbar)
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('16rem')
            // Tidak ada kotak cari global (ui-ux bagian 6); murid dicari lewat kolom cari di halaman Murid.
            ->globalSearch(false)
            ->collapsedSidebarWidth('3rem')
            // Pindah halaman tanpa muat ulang: hanya isi yang berganti, sidebar tetap (ui-ux bagian 5).
            ->spa()
            ->spaUrlExceptions(fn (): array => [url('/portal').'*', url('/login').'*', url('/logout')])
            ->font('Plus Jakarta Sans Variable', provider: LocalFontProvider::class)
            ->viteTheme('resources/css/filament/staf/theme.css')
            ->colors([
                // Hijau telaga: 600 = warna utama mode terang, 400 = mode gelap, 100 = Telaga muda.
                'primary' => [
                    50 => '#eef8f6',
                    100 => '#ddefea',
                    200 => '#badfd8',
                    300 => '#8fcbc1',
                    400 => '#5cc2b5',
                    500 => '#2f9488',
                    600 => '#0e6b63',
                    700 => '#0b5953',
                    800 => '#094842',
                    900 => '#073834',
                    950 => '#04201e',
                ],
                // Abu-abu hangat: 50 = latar kertas, 200 = garis, 500 = teks redup (terang),
                // 400 = teks redup (gelap), 800 = garis gelap, 900 = permukaan gelap, 950 = latar gelap.
                'gray' => [
                    50 => '#faf7f1',
                    100 => '#f3eee4',
                    200 => '#e4ddcf',
                    300 => '#cfc8b9',
                    400 => '#a7b3af',
                    500 => '#56605c',
                    600 => '#46514d',
                    700 => '#3a4743',
                    800 => '#2f3b38',
                    900 => '#1a2220',
                    950 => '#121816',
                ],
            ])
            // Urutan kelompok menu mengikuti docs/ui-ux.md bagian 6. Kelompok tanpa halaman yang boleh dibuka tidak tampil.
            ->navigationGroups(array_map(NavigationGroup::make(...), ['Kesiswaan', 'Keuangan', 'Absensi', 'Rapor', 'Komunikasi', 'Kepegawaian', 'Situs Sekolah', 'Sistem']))
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\Filament\Clusters')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Beranda::class,
                Profil::class,
                Notifikasi::class,
            ])
            // Panel tidak memakai halaman login dan profil bawaan Filament. Login memakai
            // halaman bersama /login, dan menu akun berisi Profil TELAGA serta Portal wali.
            ->userMenuItems([
                Action::make('profil')
                    ->label('Profil')
                    ->icon('lucide-circle-user')
                    ->url(fn () => Profil::getUrl()),
                Action::make('portalWali')
                    ->label('Portal Wali')
                    ->icon('lucide-house')
                    ->url(fn () => route('portal.beranda'))
                    ->visible(fn () => Auth::user() instanceof Akun && Auth::user()->adalahWali()),
                // Akun staf yang belum berperan Wali (peran Wali baru terpasang setelah pendaftaran anaknya diterima)
                // mendaftarkan anaknya sendiri lewat formulir PPDB, selama ada periode yang Dibuka (spec 11.13).
                Action::make('daftarkanAnak')
                    ->label('Daftarkan Anak ke RA')
                    ->icon('lucide-baby')
                    ->url(fn () => route('ppdb.formulir.baru'))
                    ->visible(fn () => Auth::user() instanceof Akun && ! Auth::user()->adalahWali() && PeriodePpdb::dibuka() !== null),
            ])
            // Pesan validasi peramban berbahasa Indonesia untuk isian di panel (ui-ux bagian 4).
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): Htmlable => app(Vite::class)(['resources/js/validasi.js', 'resources/js/sesi-berakhir.js', 'resources/js/tema.js', 'resources/js/sidebar-geser.js', 'resources/js/datatable.js', 'resources/js/bilah-aksi.js', 'resources/js/pratinjau-situs.js', 'resources/js/pulih-css.js', 'resources/js/teks-terpotong.js', 'resources/js/hitung-mundur.js', 'resources/js/salin.js', 'resources/js/absen-kartu.js']))
            ->renderHook(PanelsRenderHook::SIDEBAR_LOGO_AFTER, fn (): Htmlable => view('filament.logo-ciut'))
            // Bilah atas dalam kartu isi: tombol sidebar, sakelar mode, dan lonceng notifikasi (alur 12).
            ->renderHook(PanelsRenderHook::CONTENT_BEFORE, fn (): string => Blade::render('@include("filament.bilah-atas", ["urlNotifikasi" => $url])', ['url' => Notifikasi::getUrl()]))
            // Footer di dasar kartu konten (spec 11.1).
            ->renderHook(PanelsRenderHook::FOOTER, fn (): string => Blade::render('<x-footer-sistem />'))
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                // Sebelum pemeriksaan akses Filament, agar akun yang dinonaktifkan saat
                // sedang masuk dikeluarkan ke /login, bukan mendapat halaman 403.
                PastikanAkunAktif::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
