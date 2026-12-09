<x-layouts.situs judul="Berita" :kerangka="$kerangka" deskripsi="Berita dan kabar kegiatan terbaru dari sekolah.">
    <div class="isi halaman-berita space-y-6">
        <h1 class="text-4xl text-utama-teks">Berita</h1>

        @if ($berita->isEmpty())
            <x-keadaan.kosong judul="Belum ada berita" keterangan="Berita sekolah akan tampil di sini." />
        @else
            <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($berita as $satu)
                    <li><x-beranda.kartu-berita :berita="$satu" cuplikan class="h-full" /></li>
                @endforeach
            </ul>
            {{ $berita->links("beranda.berita.paginasi") }}
        @endif

        <x-tombol jenis="teks" :href="route('beranda')">Kembali ke Beranda</x-tombol>
    </div>
</x-layouts.situs>
