@props([
    'judul' => null,
    'lebar' => 'sempit',     {{-- sempit: isi selebar ponsel, juga di PC | penuh: isi selebar kartu di PC --}}
    'judulTampil' => true,   {{-- false: judul hanya untuk pembaca layar, misalnya Beranda yang dibuka kartu sambutan --}}
    'remahJudul' => true,    {{-- false: remah roti hanya memuat nama menu, misalnya "Tagihan Aisyah" tetap "Tagihan" --}}
    'induk' => null,         {{-- ['nama' => ..., 'url' => ...] untuk halaman tanpa butir menu, misalnya Profil Anak di bawah Akun --}}
])
{{--
    Kerangka portal wali (Task 14.24, kelompok 14): satu kode untuk ponsel dan PC. Di bawah 1024 px: bilah atas, isi,
    footer pendek, dan menu bawah (wali enam butir, calon wali tiga). Mulai 1024 px: sidebar kiri di atas latar krem,
    isi di dalam kartu membulat seperti panel staf, bilah atas kartu berisi breadcrumb. Kanan bilah atas: mode gelap,
    lonceng, lalu chip anak aktif. Keluar ada di dasar sidebar dan di halaman Akun (ponsel), dengan konfirmasi.
    Penanda angka dihitung PenandaMenu (Task 12.15).
--}}
@php
    $akunPortal = auth()->user();
    $penanda = $akunPortal === null ? [] : app(\App\Support\Portal\PenandaMenu::class)->untuk($akunPortal);
    $calonWali = $akunPortal?->adalahCalonWali() !== false;
    $butir = [
        'beranda' => ['nama' => 'Beranda', 'rute' => 'portal.beranda', 'pola' => 'portal.beranda', 'ikon' => 'home'],
        'tagihan' => ['nama' => 'Tagihan', 'rute' => 'portal.tagihan', 'pola' => 'portal.tagihan*', 'ikon' => 'banknotes'],
        'absensi' => ['nama' => 'Absensi', 'rute' => 'portal.absensi', 'pola' => 'portal.absensi*', 'ikon' => 'calendar-days'],
        'rapor' => ['nama' => 'Rapor', 'rute' => 'portal.rapor', 'pola' => 'portal.rapor*', 'ikon' => 'document-text'],
        'tabungan' => ['nama' => 'Tabungan', 'rute' => 'portal.tabungan', 'pola' => 'portal.tabungan', 'ikon' => 'wallet'],
        'pengumuman' => ['nama' => 'Pengumuman', 'rute' => 'portal.pengumuman', 'pola' => 'portal.pengumuman*', 'ikon' => 'megaphone'],
        'ppdb' => ['nama' => 'PPDB', 'rute' => 'portal.pendaftaran', 'pola' => ['portal.pendaftaran*', 'ppdb.formulir*'], 'ikon' => 'clipboard-document-list'],
        'akun' => ['nama' => 'Akun', 'rute' => 'portal.akun', 'pola' => 'portal.akun', 'ikon' => 'user-circle'],
    ];
    $pilih = fn (array $kunci): array => array_values(array_map(fn (string $k): array => $butir[$k], $kunci));
    $menuBawah = $pilih($calonWali ? ['beranda', 'ppdb', 'akun'] : ['beranda', 'tagihan', 'absensi', 'rapor', 'ppdb', 'akun']);
    $menuSamping = $calonWali ? [$pilih(['beranda']), $pilih(['ppdb', 'akun'])] : [$pilih(['beranda', 'tagihan', 'absensi', 'rapor', 'tabungan', 'pengumuman']), $pilih(['ppdb', 'akun'])];
    $menuAktif = collect($butir)->first(fn (array $b): bool => request()->routeIs(...(array) $b['pola']));
    $namaAktif = $menuAktif['nama'] ?? null;
    $remah = array_values(array_filter([
        $menuAktif === null ? $induk : ['nama' => $menuAktif['nama'], 'url' => route($menuAktif['rute'])],
        $remahJudul && $judul !== null && $judul !== $namaAktif ? ['nama' => $judul, 'url' => null] : null,
    ]));
@endphp
<x-layouts.dasar :judul="$judul" class="min-h-dvh bg-latar">
    <a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[70] focus:rounded-kontrol focus:bg-permukaan focus:px-4 focus:py-3">
        Lewati ke isi halaman
    </a>

    <div class="lg:flex lg:min-h-dvh">
        {{-- Sidebar PC. --}}
        <aside class="hidden lg:sticky lg:top-0 lg:flex lg:h-dvh lg:w-64 lg:shrink-0 lg:flex-col lg:px-3 lg:pb-4 lg:pt-5" aria-label="Menu portal">
            <a href="{{ route('portal.beranda') }}" class="telaga-tekan mb-4 flex items-center gap-2.5 rounded-kontrol px-2.5 py-1">
                <x-logo class="size-9" />
                <span class="min-w-0 leading-tight">
                    <span class="block font-extrabold text-tinta">{{ $pengaturan->namaAplikasi() }}</span>
                    @if ($pengaturan->namaSekolah() !== '')
                        <span class="block truncate text-xs font-medium text-redup">{{ $pengaturan->namaSekolah() }}</span>
                    @endif
                </span>
            </a>

            <nav aria-label="Menu utama" class="flex flex-1 flex-col gap-1 overflow-y-auto">
                @foreach ($menuSamping as $kelompok)
                    @if (! $loop->first)
                        <div class="mx-2 my-2.5 h-px bg-garis" aria-hidden="true"></div>
                    @endif
                    @foreach ($kelompok as $item)
                        <x-portal.butir-samping :item="$item" :tanda="$penanda[$item['rute']] ?? null" />
                    @endforeach
                @endforeach
            </nav>

            <div class="mx-2 my-2.5 h-px bg-garis" aria-hidden="true"></div>
            @if ($akunPortal?->punyaPeranStaf())
                <a href="{{ url('/staf') }}" class="telaga-tekan flex min-h-11 items-center gap-3 rounded-xl px-3 text-[0.9375rem] font-semibold text-redup hover:bg-permukaan-2 hover:text-tinta">
                    <x-heroicon-o-building-office-2 class="size-5 shrink-0" aria-hidden="true" />
                    Panel Staf
                </a>
            @endif
            <x-portal.tombol-keluar />
        </aside>

        <div class="flex min-h-dvh min-w-0 flex-1 flex-col lg:p-2.5 lg:pl-0">
            <div class="flex min-w-0 flex-1 flex-col lg:rounded-[1.125rem] lg:border lg:border-garis lg:bg-permukaan">
                <header class="sticky top-0 z-40 border-b border-garis bg-latar/90 backdrop-blur lg:rounded-t-[1.125rem] lg:bg-permukaan/90">
                    <div class="flex h-14 items-center justify-between gap-3 px-3 pl-4 lg:h-16 lg:pl-6">
                        <a href="{{ route('portal.beranda') }}" class="flex min-h-11 min-w-0 items-center gap-2 font-semibold text-tinta lg:hidden">
                            <x-logo />
                            <span class="truncate">{{ $pengaturan->namaAplikasi() }}</span>
                        </a>

                        <nav aria-label="Remah roti" class="hidden min-w-0 lg:block">
                            <ol class="flex items-center gap-2 text-[0.9375rem] font-semibold">
                                @foreach ($remah as $r)
                                    <li class="flex min-w-0 items-center gap-2">
                                        @if (! $loop->first)
                                            <x-heroicon-m-chevron-right class="size-4 shrink-0 text-redup" aria-hidden="true" />
                                        @endif
                                        @if ($r['url'] !== null && ! $loop->last)
                                            <a href="{{ $r['url'] }}" class="transisi-warna truncate text-redup hover:text-tinta">{{ $r['nama'] }}</a>
                                        @else
                                            <span class="truncate text-tinta" @if ($loop->last) aria-current="page" @endif>{{ $r['nama'] }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        </nav>

                        <div class="flex shrink-0 items-center gap-1">
                            {{ $aksi ?? '' }}
                            <x-sakelar-mode-gelap />
                            <livewire:sistem.lonceng-notifikasi :url-semua="route('portal.notifikasi')" />
                            @if ($akunPortal !== null)
                                <livewire:portal.pemilih-anak />
                            @endif
                        </div>
                    </div>
                </header>

                <main id="isi" @class([
                    'mx-auto flex w-full flex-1 flex-col px-4 pt-6 lg:px-7',
                    'max-w-2xl lg:max-w-3xl' => $lebar !== 'penuh',
                ])>
                    @if ($judul)
                        <h1 @class(['mb-4 text-xl font-bold text-tinta lg:text-2xl', 'sr-only' => ! $judulTampil])>{{ $judul }}</h1>
                    @endif

                    <div class="flex-1">
                        {{ $slot }}
                    </div>
                </main>

                <x-footer-sistem class="mb-[calc(4rem+env(safe-area-inset-bottom))] mt-10 lg:mb-0" />
            </div>
        </div>
    </div>

    <x-navigasi-bawah class="lg:hidden" :menu="$menuBawah" :penanda="$penanda" />
    <x-portal.konfirmasi-keluar />
</x-layouts.dasar>
