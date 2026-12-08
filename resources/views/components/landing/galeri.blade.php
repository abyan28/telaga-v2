@props(['foto'])
{{-- Galeri kegiatan: judul, petunjuk, dan polaroid yang bergeser. --}}
<div id="galeri" data-bagian="galeri" class="py-20">
    <div class="muncul mx-auto flex max-w-6xl flex-wrap items-baseline justify-between gap-x-6 gap-y-2 px-6">
        <h2 class="text-3xl font-extrabold text-utama-teks">Galeri Kegiatan</h2>
        <p class="text-sm text-redup">Sentuh foto untuk berhenti dan melihat lebih dekat</p>
    </div>
    <x-landing.galeri-polaroid :foto="$foto" class="mx-auto mt-4 max-w-6xl px-6" />
</div>
