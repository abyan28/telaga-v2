@props(['kerangka', 'judul' => null, 'deskripsi' => null, 'gambar' => null, 'pratinjau' => false])
{{--
    Kerangka situs sekolah (ui-ux bagian 9, spec 9.5): bilah atas yang menempel, isi, dan kaki halaman hijau tua
    dengan ajakan dan dua maskot. Dipakai landing page dan halaman berita. $kerangka berasal dari IsiSitus::kerangka().
--}}
@php
    $namaSekolah = $pengaturan->namaSekolah() ?: $pengaturan->namaAplikasi();
    $diBeranda = request()->routeIs('beranda');
    $awalan = $diBeranda ? '' : route('beranda');
    $kontak = $kerangka['kontak'];
    // Judul tab untuk beranda memuat nama sekolah, dan deskripsi bawaan dipakai bila halaman tidak memberi sendiri.
    $judulTab = $judul ?: ($namaSekolah !== $pengaturan->namaAplikasi() ? $namaSekolah : null);
    $deskripsiHalaman = $deskripsi ?: trim($namaSekolah.($kerangka['kota'] ? ', Raudhatul Athfal di '.$kerangka['kota'] : '').'. Profil sekolah, program, jadwal harian, pendaftaran murid baru, dan berita kegiatan.');
    $gambarHalaman = $gambar ?: ($pengaturan->urlLogo() ?: asset('images/logo-ra.png'));
@endphp
<x-layouts.dasar :judul="$judulTab" tema="sekolah" :deskripsi="$deskripsiHalaman" :gambar="$gambarHalaman">
    <x-landing.ilustrasi nama="pola-maskot" />

    {{-- Di pratinjau, halaman hanya untuk dilihat: tautan dan tombolnya mati, tetapi tetap dapat digulir. --}}
    <div class="situs" @if ($pratinjau) inert data-pratinjau @endif>
        <a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-kontrol focus:bg-permukaan focus:px-4 focus:py-3">
            Lewati ke isi halaman
        </a>

        <header class="bilah" x-data="{ laci: false }" x-on:tutup-laci="laci = false" x-on:keydown.escape="laci = false">
            <div class="bilah-dalam">
                <a class="merek" href="{{ route('beranda') }}">
                    <x-logo />
                    <span>{{ $namaSekolah }}@if ($kerangka['kota'])<small>Raudhatul Athfal · {{ $kerangka['kota'] }}</small>@endif</span>
                </a>
                <nav class="menu" aria-label="Bagian halaman">
                    @foreach ($kerangka['menu'] as $bagian => $label)
                        <a href="{{ $awalan }}#{{ $bagian }}">{{ $label }}</a>
                    @endforeach
                </nav>
                <x-sakelar-mode-gelap bentuk="geser" />
                <a
                    class="tombol utama kecil"
                    href="{{ auth()->check() ? \App\Http\SesiAkun::halamanAwal(auth()->user()) : \App\Support\AlamatSitus::urlSistem('/login') }}"
                    @if (auth()->check()) aria-label="Buka {{ $pengaturan->namaAplikasi() }}" @else aria-label="Masuk" @endif
                >
                    <x-lucide-log-in aria-hidden="true" />
                    <span class="masuk-teks">{{ auth()->check() ? 'Buka '.$pengaturan->namaAplikasi() : 'Masuk' }}</span>
                </a>
                <button
                    type="button"
                    class="ikon-tombol buka-menu"
                    x-on:click="laci = ! laci"
                    x-bind:aria-expanded="laci.toString()"
                    aria-expanded="false"
                    aria-controls="laci-menu"
                    aria-label="Buka menu"
                >
                    <x-lucide-menu aria-hidden="true" />
                </button>
            </div>
            <nav id="laci-menu" class="laci" aria-label="Menu ponsel" x-show="laci" x-cloak x-on:click.outside="laci = false">
                @foreach ($kerangka['menu'] as $bagian => $label)
                    <a href="{{ $awalan }}#{{ $bagian }}" x-on:click="laci = false">{{ $label }}</a>
                @endforeach
            </nav>
        </header>

        <main id="isi">
            {{ $slot }}
        </main>

        <footer class="kaki">
            <div class="ajak-wadah">
                <div class="dua-maskot m" data-m="naik">
                    <x-landing.maskot jenis="peci" pose="lambai" />
                    <x-landing.maskot jenis="kerudung" pose="lambai" />
                </div>
                <p class="ajak pecah">{{ $kerangka['ajakan'] }}</p>
                <div class="aksi m" data-m="naik"><a class="tombol emas" href="{{ $awalan }}#ppdb">Lihat Info Pendaftaran</a></div>
            </div>
            <div class="isi kaki-grid">
                <div>
                    <a class="merek" href="{{ route('beranda') }}">
                        <x-logo class="size-10" />
                        <span>{{ $namaSekolah }}@if ($kerangka['yayasan'])<small>{{ $kerangka['yayasan'] }}</small>@endif</span>
                    </a>
                    <x-landing.medsos :tombol="$kerangka['medsos']" />
                </div>
                {{-- Menu Jelajahi dibagi dua kolom (4 dan 3 butir pada menu penuh), jadi footer berkolom empat bersama merek dan Kontak. --}}
                @foreach (array_chunk($kerangka['menu'], (int) ceil(count($kerangka['menu']) / 2), true) as $urutan => $kolom)
                    <div>
                        @if ($urutan === 0)
                            <h2>Jelajahi</h2>
                        @else
                            <h2 class="kosong" aria-hidden="true">&nbsp;</h2>
                        @endif
                        <ul>
                            @foreach ($kolom as $bagian => $label)
                                <li><a href="{{ $awalan }}#{{ $bagian }}">{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
                @if ($kontak)
                    <div class="kaki-kontak">
                        <h2>Kontak</h2>
                        <ul>
                            @if ($kontak['alamat'])
                                <li class="whitespace-pre-line">{{ $kontak['alamat'] }}</li>
                            @endif
                            @if ($kontak['whatsapp'])
                                <li>WhatsApp {{ $kontak['whatsapp'] }}</li>
                            @endif
                            @if ($kontak['telepon'])
                                <li>Telepon {{ $kontak['telepon'] }}</li>
                            @endif
                            @if ($kontak['jam'])
                                <li>{{ $kontak['jam'] }}</li>
                            @endif
                        </ul>
                    </div>
                @endif
            </div>
            <div class="isi">
                <div class="hak">
                    <span>© {{ now()->year }} {{ $namaSekolah }}. Hak cipta dilindungi.</span>
                    @if ($kerangka['npsn'])
                        <span>NPSN {{ $kerangka['npsn'] }}</span>
                    @endif
                </div>
            </div>
        </footer>
    </div>

    @vite('resources/js/landing.js')
</x-layouts.dasar>
