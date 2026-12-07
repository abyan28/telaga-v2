<div class="space-y-4">
    <a href="{{ route('portal.pengumuman') }}" class="transisi-warna -mx-2 inline-flex min-h-11 items-center gap-1 rounded-kontrol px-2 text-sm font-semibold text-utama-teks hover:bg-utama-muda">
        <x-heroicon-o-chevron-left class="size-4" aria-hidden="true" />
        Semua Pengumuman
    </a>

    <x-kartu data-pengumuman="isi">
        <div class="flex flex-wrap items-center gap-2">
            <h1 class="text-xl font-bold text-tinta">{{ $pengumuman->judul }}</h1>
            @if ($pengumuman->diperbarui_pada)
                <x-label-status warna="peringatan">Diperbarui</x-label-status>
            @endif
        </div>
        <p class="mt-1 text-sm text-redup">
            {{ $pengumuman->terbit_pada->format('d/m/Y') }} · {{ $pengumuman->pembuat->nama }}
            @if ($pengumuman->diperbarui_pada)
                · diperbarui {{ $pengumuman->diperbarui_pada->format('d/m/Y') }}
            @endif
        </p>
        <div class="mt-4 whitespace-pre-line break-words text-tinta">{{ $pengumuman->isi }}</div>

        @if ($pengumuman->lampiran->isNotEmpty())
            <div class="mt-5 border-t border-garis pt-4">
                <h2 class="mb-2 text-sm font-semibold text-redup">Lampiran</h2>
                <ul class="space-y-2">
                    @foreach ($pengumuman->lampiran as $lampiran)
                        <li>
                            <a href="{{ route('berkas', ['jenis' => 'lampiran-pengumuman', 'id' => $lampiran->id]) }}" target="_blank" rel="noopener" class="transisi-warna flex min-h-11 items-center gap-2 rounded-kontrol border border-garis px-3 py-2 text-sm font-medium text-utama-teks hover:bg-utama-muda">
                                <x-heroicon-o-paper-clip class="size-4 shrink-0" aria-hidden="true" />
                                <span class="min-w-0 truncate">{{ $lampiran->nama_berkas_asli }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </x-kartu>
</div>
