<div class="space-y-4">
    <h1 class="text-xl font-bold text-tinta">Pengumuman</h1>

    @if ($daftar->isEmpty())
        <x-keadaan.kosong judul="Belum ada pengumuman" keterangan="Pengumuman dari sekolah akan tampil di sini." />
    @else
        <ul class="divide-y divide-garis overflow-hidden rounded-kartu border border-garis bg-permukaan" data-daftar="pengumuman">
            @foreach ($daftar as $item)
                <li wire:key="pengumuman-{{ $item->id }}">
                    <a href="{{ route('portal.pengumuman.detail', $item->id) }}" class="transisi-warna flex min-h-16 items-center justify-between gap-3 px-4 py-3 hover:bg-permukaan-2">
                        <span class="min-w-0">
                            <span class="block font-semibold text-tinta">{{ $item->judul }}</span>
                            <span class="block text-sm text-redup">{{ $item->terbit_pada->format('d/m/Y') }}</span>
                        </span>
                        <span class="flex shrink-0 items-center gap-2">
                            @if ($item->dibaca_pada === null)
                                <x-label-status warna="sukses">Baru</x-label-status>
                            @endif
                            @if ($item->diperbarui_pada)
                                <x-label-status warna="peringatan">Diperbarui</x-label-status>
                            @endif
                            <x-heroicon-o-chevron-right class="size-5 text-redup" aria-hidden="true" />
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        @if ($adaLagi)
            <x-tombol jenis="kedua" wire:click="muatLagi" target="muatLagi" teks-memuat="Memuat..." class="w-full">Muat Lebih Banyak</x-tombol>
        @endif
    @endif
</div>
