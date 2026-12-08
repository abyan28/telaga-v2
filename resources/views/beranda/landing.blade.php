<x-layouts.publik tema="sekolah">
    {{-- Susunan dan tampilan akhir mengikuti ui-ux bagian 9 (Task 9.2). Bagian yang kosong tidak tampil (alur 13). --}}
    <div class="space-y-14">
        <section id="pembuka" class="space-y-5" data-bagian="pembuka">
            <x-landing.kata-berganti :kalimat="$pembuka['judul']" :kata="$pembuka['kata']" class="max-w-2xl text-4xl font-bold leading-tight sm:text-5xl" />
            @if ($pembuka['pengantar'])
                <p class="max-w-xl whitespace-pre-line text-lg text-redup">{{ $pembuka['pengantar'] }}</p>
            @endif
            @if ($pembuka['foto'])
                <img src="{{ $pembuka['foto'] }}" alt="Kegiatan di {{ $pengaturan->namaSekolah() ?: 'sekolah' }}" class="lengkung aspect-[4/5] w-full max-w-sm object-cover">
            @endif
            @if ($pembuka['karya'])
                <div class="flex flex-wrap gap-4" data-karya>
                    @foreach ($pembuka['karya'] as $karya)
                        <img src="{{ $karya['url'] }}" alt="Gambar karya murid" loading="lazy" class="h-28 w-auto">
                    @endforeach
                </div>
            @endif
            <x-landing.fakta :fakta="$fakta" />
        </section>

        @if ($profil)
            <section id="profil" class="space-y-4" data-bagian="profil" aria-labelledby="judul-profil">
                <h2 id="judul-profil" class="text-2xl font-bold">Profil sekolah</h2>
                @if ($profil['profil'])
                    <p class="max-w-2xl whitespace-pre-line text-redup">{{ $profil['profil'] }}</p>
                @endif
                @if ($profil['visi'])
                    <div><h3 class="font-bold">Visi</h3><p class="max-w-2xl whitespace-pre-line text-redup">{{ $profil['visi'] }}</p></div>
                @endif
                @if ($profil['misi'])
                    <div>
                        <h3 class="font-bold">Misi</h3>
                        <ol class="max-w-2xl list-decimal pl-5 text-redup">
                            @foreach ($profil['misi'] as $butir)
                                <li>{{ $butir }}</li>
                            @endforeach
                        </ol>
                    </div>
                @endif
                @if ($profil['akreditasi'])
                    <p class="text-redup">Akreditasi: {{ $profil['akreditasi'] }}</p>
                @endif
            </section>
        @endif

        <section id="ppdb" class="space-y-4" data-bagian="ppdb" aria-labelledby="judul-ppdb">
            <h2 id="judul-ppdb" class="text-2xl font-bold">Penerimaan murid baru</h2>
            @if ($periode = $ppdb['periode'])
                <p>Pendaftaran tahun ajaran {{ $periode['tahun'] }} sedang dibuka{{ $periode['tutup'] ? ' sampai '.$periode['tutup'] : '' }}.</p>
                <p class="text-redup">{{ $periode['syaratUsia'] }}</p>
                @if ($periode['dokumen'])
                    <p class="text-redup">Dokumen wajib: {{ implode(', ', $periode['dokumen']) }}.</p>
                @endif
                @if ($periode['biaya'] !== null)
                    <p class="text-redup">Biaya pendaftaran: <span class="angka">{{ \App\Support\Rupiah::format($periode['biaya']) }}</span></p>
                @endif
                @if ($periode['penuh'])
                    <p class="font-semibold" data-ppdb="penuh">Kuota sudah penuh. Formulir yang dikirim masuk daftar tunggu.</p>
                @endif
                <x-tombol :href="route('ppdb.daftar')">Isi Formulir Pendaftaran</x-tombol>
            @else
                <p data-ppdb="tutup">Pendaftaran belum dibuka.</p>
                @if ($ppdb['berikutnya'])
                    <p class="text-redup">Perkiraan dibuka: {{ $ppdb['berikutnya'] }}</p>
                @endif
            @endif
            @if ($ppdb['tanyaJawab'])
                <div class="max-w-2xl divide-y divide-garis rounded-kartu border border-garis bg-permukaan px-5">
                    @foreach ($ppdb['tanyaJawab'] as $butir)
                        <x-tanya-jawab :pertanyaan="$butir['pertanyaan']"><span class="whitespace-pre-line">{{ $butir['jawaban'] }}</span></x-tanya-jawab>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($berita->isNotEmpty())
            <section id="berita" class="space-y-4" data-bagian="berita" aria-labelledby="judul-berita">
                <h2 id="judul-berita" class="text-2xl font-bold">Berita</h2>
                <div class="grid gap-6 md:grid-cols-2">
                    <x-beranda.kartu-berita :berita="$berita->first()" cuplikan />
                    @if ($berita->count() > 1)
                        <ul class="divide-y divide-garis">
                            @foreach ($berita->slice(1) as $satu)
                                <li>
                                    <a href="{{ route('berita.isi', $satu->slug) }}" class="transisi-warna block py-3 hover:text-utama-teks">
                                        <span class="block font-semibold">{{ $satu->judul }}</span>
                                        <span class="block text-sm text-redup">{{ $satu->terbit_pada->translatedFormat('j F Y') }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                <x-tombol jenis="teks" :href="route('berita.daftar')">Semua Berita</x-tombol>
            </section>
        @endif

        @if ($galeri)
            <div id="galeri" class="space-y-2" data-bagian="galeri">
                <h2 class="text-2xl font-bold">Galeri kegiatan</h2>
                <x-landing.galeri-polaroid :foto="$galeri" />
            </div>
        @endif

        @if ($kontak)
            <section id="kontak" class="space-y-3" data-bagian="kontak" aria-labelledby="judul-kontak">
                <h2 id="judul-kontak" class="text-2xl font-bold">Kontak</h2>
                @if ($kontak['alamat'])
                    <p class="max-w-xl whitespace-pre-line text-redup">{{ $kontak['alamat'] }}</p>
                @endif
                <ul class="text-redup">
                    @if ($kontak['telepon'])
                        <li>Telepon: <a class="inline-flex min-h-11 items-center underline" href="{{ $kontak['urlTelepon'] }}">{{ $kontak['telepon'] }}</a></li>
                    @endif
                    @if ($kontak['whatsapp'])
                        <li>WhatsApp: <a class="inline-flex min-h-11 items-center underline" href="{{ $kontak['urlWhatsapp'] }}" rel="noopener" target="_blank">{{ $kontak['whatsapp'] }}</a></li>
                    @endif
                    @if ($kontak['email'])
                        <li>Email: <a class="inline-flex min-h-11 items-center underline" href="mailto:{{ $kontak['email'] }}">{{ $kontak['email'] }}</a></li>
                    @endif
                    @if ($kontak['jam'])
                        <li>Jam layanan: {{ $kontak['jam'] }}</li>
                    @endif
                </ul>
                <x-tombol jenis="kedua" :href="$kontak['urlPeta']" target="_blank" rel="noopener">Buka di Google Maps</x-tombol>
                <iframe title="Peta lokasi sekolah" src="{{ $kontak['urlBingkaiPeta'] }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" class="h-72 w-full max-w-2xl rounded-kartu border border-garis"></iframe>
            </section>
        @endif
    </div>
</x-layouts.publik>
