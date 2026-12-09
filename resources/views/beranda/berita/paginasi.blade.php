{{-- Paginasi berita: tombol nonaktif adalah teks biasa tanpa aria-label di <span>, warna memakai token situs agar kontras terjaga di mode gelap. --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Halaman berita" class="flex flex-wrap items-center justify-between gap-3 text-sm">
        <p class="text-redup">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</p>
        <div class="flex gap-2">
            @if ($paginator->onFirstPage())
                <span class="inline-flex min-h-11 items-center rounded-kontrol border border-garis px-4 border-dashed text-redup">&laquo; Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="transisi-warna inline-flex min-h-11 items-center rounded-kontrol border border-garis bg-permukaan px-4 font-semibold text-tinta hover:border-utama">&laquo; Sebelumnya</a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="transisi-warna inline-flex min-h-11 items-center rounded-kontrol border border-garis bg-permukaan px-4 font-semibold text-tinta hover:border-utama">Berikutnya &raquo;</a>
            @else
                <span class="inline-flex min-h-11 items-center rounded-kontrol border border-garis px-4 border-dashed text-redup">Berikutnya &raquo;</span>
            @endif
        </div>
    </nav>
@endif
