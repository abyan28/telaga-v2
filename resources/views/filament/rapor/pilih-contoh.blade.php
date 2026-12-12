{{-- Pilihan tahun ajaran (dan kelompok, untuk hafalan) pada jendela Lihat Contoh Rapor. --}}
<ul class="telaga-contoh-rapor">
    @forelse ($tahun as $satu)
        <li>
            <span>{{ $satu->nama }} · {{ $satu->status->label() }}</span>

            <span class="telaga-contoh-rapor-tombol">
                @if ($tingkat === null)
                    <x-filament::button tag="a" size="sm" color="gray" icon="lucide-external-link" target="_blank" :href="route('rapor.contoh', $satu)">Buka</x-filament::button>
                @else
                    @foreach ($tingkat as $kelompok)
                        <x-filament::button tag="a" size="sm" color="gray" icon="lucide-external-link" target="_blank" :href="route('rapor.contoh-hafalan', [$satu, $kelompok])">{{ $kelompok->nama }}</x-filament::button>
                    @endforeach
                @endif
            </span>
        </li>
    @empty
        <li><span>Belum ada tahun ajaran.</span></li>
    @endforelse
</ul>
