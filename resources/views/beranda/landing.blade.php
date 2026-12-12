<x-layouts.situs :kerangka="$kerangka" :pratinjau="$pratinjau ?? false">
    {{--
        Urutan bagian mengikuti ui-ux bagian 9. Bagian yang kosong tidak tampil (alur 13).
        Ombak dipasang di antara dua bagian yang latarnya berbeda, sehingga tetap pas saat ada bagian yang tidak tampil.
    --}}
    @php
        $pratinjau ??= false;
        $namaBagian = [
            'profil' => 'Profil', 'program' => 'Program Kelas', 'kegiatan' => 'Kegiatan Belajar', 'sehari' => 'Sehari di Sekolah',
            'pembiasaan' => 'Pembiasaan Islami', 'fasilitas' => 'Fasilitas', 'berita' => 'Berita', 'galeri' => 'Galeri', 'kontak' => 'Kontak',
        ];
        $bagian = [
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
        ];

        // Di pratinjau, bagian yang kosong tidak dibuang tetapi ditandai di tempatnya.
        if ($pratinjau) {
            $urutan = ['pembuka', 'profil', 'program', 'kegiatan', 'sehari', 'pembiasaan', 'fasilitas', 'ppdb', 'berita', 'galeri', 'kontak'];

            foreach ($bagian as $i => $satu) {
                $bagian[$i] = $satu ?? ['kosong', 'latar', ['id' => $urutan[$i], 'nama' => $namaBagian[$urutan[$i]]]];
            }
        }

        $bagian = array_values(array_filter($bagian));
    @endphp

    @foreach ($bagian as $i => [$nama, $latar, $isi])
        @if ($i > 0 && $bagian[$i - 1][1] !== $latar)
            <x-landing.ombak :atas="$bagian[$i - 1][1]" :bawah="$latar" :balik="$i % 2 === 0" />
        @endif
        @if ($nama === 'kosong')
            <section id="{{ $isi['id'] }}" data-bagian="{{ $isi['id'] }}" class="band kosong-pratinjau">
                <div class="isi">
                    <h2>{{ $isi['nama'] }}</h2>
                    <p>Belum tampil karena belum diisi.</p>
                </div>
            </section>
        @else
            <x-dynamic-component :component="'landing.'.$nama" :attributes="new \Illuminate\View\ComponentAttributeBag($isi + ['pratinjau' => $pratinjau])" />
        @endif
    @endforeach
</x-layouts.situs>
