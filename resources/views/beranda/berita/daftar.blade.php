<x-layouts.situs judul="Berita" :kerangka="$kerangka">
    <div class="mx-auto max-w-6xl space-y-6 px-6 py-10">
        <h1 class="text-3xl font-bold">Berita</h1>

        @if ($berita->isEmpty())
            <x-keadaan.kosong judul="Belum ada berita" keterangan="Berita sekolah akan tampil di sini." />
        @else
            <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($berita as $satu)
                    <li><x-beranda.kartu-berita :berita="$satu" cuplikan class="h-full" /></li>
                @endforeach
            </ul>
            {{ $berita->links() }}
        @endif

        <x-tombol jenis="teks" :href="route('beranda')">Kembali ke Beranda</x-tombol>
    </div>
</x-layouts.situs>
