{{-- Bagian Pengumuman Terbaru di Beranda wali (Task 14.25): selalu tampil, dengan tampilan kosong bila belum ada pengumuman. --}}
<x-kartu judul="Pengumuman Terbaru" data-kartu="pengumuman">
    @if ($pengumuman->isEmpty())
        <p class="text-sm text-redup" data-kosong>Belum ada pengumuman dari sekolah.</p>
    @else
        <ul class="-mx-2 divide-y divide-garis">
            @foreach ($pengumuman as $item)
                <li wire:key="beranda-pengumuman-{{ $item->id }}">
                    <a href="{{ route('portal.pengumuman', ['baca' => $item->slug]) }}" class="transisi-warna flex min-h-14 items-center justify-between gap-3 rounded-kontrol px-2 py-2 hover:bg-permukaan-2">
                        <span class="min-w-0">
                            <span class="block font-medium text-tinta">{{ $item->judul }}</span>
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
        <a href="{{ route('portal.pengumuman') }}" class="transisi-warna -mx-2 mt-2 inline-flex min-h-11 items-center rounded-kontrol px-2 text-sm font-semibold text-utama-teks hover:bg-utama-muda">Lihat Semua Pengumuman</a>
    @endif
</x-kartu>
