{{-- Uraian kokurikuler kelas di halaman Isi Rapor (spec 7.3): hanya dibaca, diubah di halaman Kokurikuler Kelas. --}}
<div class="rounded-lg border border-gray-200 text-sm dark:border-white/10" style="padding: 0.75rem 1rem;" data-rapor="uraian-kokurikuler">
    @if ($uraian)
        <p class="font-medium">Uraian kegiatan kelas (tampil di rapor semua murid kelas ini):</p>
        <p class="text-gray-700 dark:text-gray-300" style="margin-top: 0.3rem; white-space: pre-line;">{{ $uraian }}</p>
    @else
        <p class="text-warning-800 dark:text-warning-300">Uraian kegiatan kokurikuler kelas ini belum diisi. <a href="{{ $url }}" class="font-medium underline">Isi uraian kelas</a></p>
    @endif
</div>
