<x-layouts.situs :kerangka="$kerangka">
    {{--
        Urutan bagian mengikuti ui-ux bagian 9. Bagian yang kosong tidak tampil (alur 13).
        Ombak dipasang di antara dua bagian yang latarnya berbeda, sehingga tetap pas saat ada bagian yang tidak tampil.
    --}}
    @php
        $bagian = array_values(array_filter([
            ['pembuka', 'latar', ['pembuka' => $pembuka, 'fakta' => $fakta, 'adaKontak' => $kontak !== null]],
            $profil ? ['profil', 'krem', ['profil' => $profil, 'judul' => $judul['profil']]] : null,
            $program ? ['program', 'latar', ['program' => $program, 'judul' => $judul['program']]] : null,
            $kegiatan ? ['kegiatan', 'hijau', ['kegiatan' => $kegiatan, 'judul' => $judul['kegiatan']]] : null,
            $jadwal ? ['sehari', 'latar', ['jadwal' => $jadwal, 'judul' => $judul['sehari']]] : null,
            $pembiasaan ? ['pembiasaan', 'krem', ['pembiasaan' => $pembiasaan, 'judul' => $judul['pembiasaan']]] : null,
            $fasilitas ? ['fasilitas', 'latar', ['fasilitas' => $fasilitas, 'judul' => $judul['fasilitas']]] : null,
            ['ppdb', 'hijau', ['ppdb' => $ppdb, 'langkah' => $langkah, 'judul' => $judul]],
            $berita->isNotEmpty() ? ['berita', 'latar', ['berita' => $berita, 'judul' => $judul['berita']]] : null,
            $galeri ? ['galeri', 'krem', ['foto' => $galeri, 'judul' => $judul['galeri']]] : null,
            $kontak ? ['kontak', 'latar', ['kontak' => $kontak, 'medsos' => $kerangka['medsos'], 'judul' => $judul['kontak']]] : null,
        ]));
    @endphp

    @foreach ($bagian as $i => [$nama, $latar, $isi])
        @if ($i > 0 && $bagian[$i - 1][1] !== $latar)
            <x-landing.ombak :atas="$bagian[$i - 1][1]" :bawah="$latar" :balik="$i % 2 === 0" />
        @endif
        <x-dynamic-component :component="'landing.'.$nama" :attributes="new \Illuminate\View\ComponentAttributeBag($isi)" />
    @endforeach
</x-layouts.situs>
