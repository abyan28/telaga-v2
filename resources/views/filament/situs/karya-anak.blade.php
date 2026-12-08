{{-- Gambar karya anak yang tersimpan, dengan tombol hapus per gambar (spec 9.3). --}}
@if ($karya === [])
    <p class="text-sm text-gray-500 dark:text-gray-400" data-kosong="karya-anak">Belum ada gambar. Bagian pembuka tampil tanpa hiasan karya anak.</p>
@else
    <div style="display: flex; flex-wrap: wrap; gap: 0.75rem;">
        @foreach ($karya as $satu)
            <figure class="rounded-lg border border-gray-200 dark:border-white/10" style="margin: 0; padding: 0.4rem; text-align: center;">
                <img src="{{ $satu['url'] }}" alt="Gambar karya murid" style="height: 7rem; max-width: 12rem; object-fit: contain;">
                <button type="button" wire:click="mountAction('hapusKarya', { lokasi: @js($satu['lokasi']) })" class="text-sm font-medium text-danger-600 underline dark:text-danger-400" style="min-height: 2.25rem;">Hapus</button>
            </figure>
        @endforeach
    </div>
@endif
