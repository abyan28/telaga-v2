@props(['pembuka', 'fakta' => [], 'adaKontak' => false])
{{--
    Pembuka: langit gradasi, judul dengan kata berganti, dua tombol, foto di pintu lengkung,
    karya anak di sekitarnya, lalu fakta sekolah.
--}}
@php
    $foto = $pembuka['foto'];
    $karya = array_column($pembuka['karya'], 'url');
    $duaKolom = $foto || $karya;
@endphp
<section id="pembuka" data-bagian="pembuka" class="langit overflow-x-clip">
    <div @class(['relative mx-auto grid max-w-6xl items-center gap-12 px-6 pb-14 pt-20', 'lg:grid-cols-[1.15fr_1fr]' => $duaKolom])>
        @if ($foto && isset($karya[1]))
            <x-landing.karya :url="$karya[1]" class="goyang-lambat absolute right-4 top-2 lg:left-[47%] lg:right-auto" />
        @endif

        <div class="space-y-6">
            <x-landing.kata-berganti
                :kalimat="$pembuka['judul']"
                :kata="$pembuka['kata']"
                kelas-kata="text-aksen-teks"
                class="text-4xl font-extrabold leading-[1.1] text-utama-teks sm:text-5xl lg:text-6xl"
            />
            @if ($pembuka['pengantar'])
                <p class="max-w-xl whitespace-pre-line text-lg text-redup">{{ $pembuka['pengantar'] }}</p>
            @endif
            <div class="flex flex-wrap gap-3">
                <x-tombol href="#ppdb" class="min-h-12">Lihat info pendaftaran</x-tombol>
                @if ($adaKontak)
                    <x-tombol jenis="teks" href="#kontak" class="min-h-12">Datang ke sekolah</x-tombol>
                @endif
            </div>
        </div>

        @if ($foto)
            <div class="relative mx-auto w-full max-w-105">
                <div class="lengkung aspect-[4/5] overflow-hidden border-6 border-aksen bg-utama">
                    <img src="{{ $foto }}" alt="Kegiatan di {{ $pengaturan->namaSekolah() ?: 'sekolah' }}" fetchpriority="high" class="pintu size-full object-cover">
                </div>
                @if (isset($karya[0]))
                    <x-landing.karya :url="$karya[0]" class="absolute -right-2 -top-6" />
                @endif
                @if (isset($karya[2]))
                    <x-landing.karya :url="$karya[2]" class="goyang-lambat absolute -bottom-6 -left-2" />
                @endif
                @if (isset($karya[3]))
                    <x-landing.karya :url="$karya[3]" class="absolute -bottom-8 -right-3" />
                @endif
            </div>
        @elseif ($karya)
            <div class="flex flex-wrap items-center justify-center gap-8">
                @foreach ($karya as $i => $url)
                    <x-landing.karya :url="$url" :class="$i % 2 === 0 ? 'sm:size-36' : 'goyang-lambat sm:size-36'" />
                @endforeach
            </div>
        @endif
    </div>

    <x-landing.fakta :fakta="$fakta" class="mx-auto max-w-6xl px-6 pb-14" />
</section>
