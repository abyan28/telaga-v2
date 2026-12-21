{{-- Pratinjau gambar latar PDF rapor (Tampilan Rapor): yang dipakai sekarang, dengan tombol kembali ke bawaan. --}}
{{-- Jarak dipasang inline karena kelas Tailwind kustom tidak selalu ikut dibangun di tema panel. --}}
<div style="display: flex; flex-direction: column; gap: 1rem;">
<x-aksi-kartu style="justify-content: flex-end;" />
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr)); gap: 1rem;" data-rapor="latar">
    @foreach ($latar as $l)
        <figure class="rounded-lg border border-gray-200 dark:border-white/10" style="margin: 0; padding: 0.6rem;" data-latar="{{ $l['jenis'] }}">
            @if ($l['uri'])
                <img src="{{ $l['uri'] }}" alt="{{ $l['nama'] }}" style="width: 100%; max-height: 18rem; object-fit: contain; border-radius: 0.4rem;">
            @endif
            <figcaption class="text-sm text-gray-700 dark:text-gray-300" style="margin-top: 0.4rem;">
                <span class="block font-medium">{{ $l['nama'] }}</span>
                <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $l['diganti'] ? 'Gambar yang Anda unggah' : ($l['uri'] ? 'Gambar bawaan' : 'Belum diunggah') }}</span>
                @if ($l['diganti'])
                    <button type="button" wire:click="mountAction('kembalikanGambar', { jenis: '{{ $l['jenis'] }}' })" class="font-medium text-primary-600 underline dark:text-primary-400" style="margin-top: 0.2rem;">{{ $l['jenis'] === 'qiroati' ? 'Hapus logo' : 'Kembalikan ke bawaan' }}</button>
                @endif
            </figcaption>
        </figure>
    @endforeach
</div>
</div>
