@props(['foto', 'judul'])
{{-- Galeri kegiatan (ui 9) di latar krem: judul, pengantar, dan polaroid yang bergeser terus. --}}
<section id="galeri" data-bagian="galeri" aria-labelledby="judul-galeri" class="krem band layar">
    <div class="isi"><x-landing.kepala :isi="$judul" id="judul-galeri" /></div>
    <x-landing.galeri-polaroid :foto="$foto" class="m" data-m="naik" />
</section>
