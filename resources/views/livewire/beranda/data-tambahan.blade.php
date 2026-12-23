{{-- Ajakan melengkapi data tambahan EMIS di Beranda wali, untuk anak yang diterima lewat PPDB (calon wali maupun wali). --}}
@foreach ($perluDataTambahan as $anak)
    <x-kartu class="border-peringatan-teks" wire:key="data-tambahan-{{ $anak->id }}" role="status">
        <p class="font-semibold text-tinta">Lengkapi data tambahan {{ $anak->nama_lengkap }}</p>
        <p class="mt-1 text-sm text-redup">Sekolah memerlukan data tempat tinggal dan lokasi rumah untuk pelaporan ke EMIS. Bukan syarat menjadi murid aktif.</p>
        <x-tombol :href="route('portal.data-tambahan', $anak->slug)" class="mt-3">Lengkapi Data</x-tombol>
    </x-kartu>
@endforeach
