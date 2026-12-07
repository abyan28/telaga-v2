{{-- Galeri Foto Kegiatan (spec 7.3): foto kelas dan semester terpilih, dengan tombol hapus bagi yang mengampu kelas. --}}
{{-- Jarak dipasang inline karena kelas Tailwind kustom tidak selalu ikut dibangun di tema panel. --}}
@if ($pilihan)
    @if ($foto === [])
        <div class="rounded-lg border border-gray-200 text-sm text-gray-600 dark:border-white/10 dark:text-gray-400" style="padding: 0.75rem 1rem;" data-galeri="kosong">Belum ada foto kegiatan untuk kelas dan semester ini.</div>
    @else
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(9.5rem, 1fr)); gap: 0.75rem;" data-galeri="foto">
            @foreach ($foto as $f)
                <figure class="rounded-lg border border-gray-200 dark:border-white/10" style="margin: 0; padding: 0.4rem;" data-foto="{{ $f['id'] }}">
                    <img src="{{ $f['url'] }}" alt="{{ $f['keterangan'] ?? 'Foto kegiatan' }}" loading="lazy" style="width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 0.4rem;">
                    <figcaption class="text-xs text-gray-600 dark:text-gray-400" style="margin-top: 0.3rem;">
                        <span class="block">{{ $f['keterangan'] ?? 'Tanpa keterangan' }}</span>
                        <span class="block">Dipakai di {{ $f['dipakai'] }} rapor</span>
                        @if ($dapatDiubah)
                            <button type="button" wire:click="hapus({{ $f['id'] }})" wire:confirm="Hapus foto ini dari galeri?" class="font-medium text-danger-600 underline dark:text-danger-400" style="margin-top: 0.2rem;">Hapus</button>
                        @endif
                    </figcaption>
                </figure>
            @endforeach
        </div>
    @endif
@endif
