{{--
    Halaman publik di panel Pratinjau (ui 2): halaman tanpa skrip di dalam bingkai, diisi dan diberi bingkai bagian oleh
    resources/js/pratinjau-situs.js. $bagian memetakan nama tab ke bagian halaman; kosong untuk berita.
--}}
<div
    wire:ignore
    x-data="telagaPratinjauSitus(@js($bagian ?? []))"
    x-on:isi-tersimpan.window="tersimpan()"
    x-on:pratinjau-segarkan.window="muat()"
>
    <x-pratinjau belum-alpine="belum">
        <div class="telaga-pratinjau-situs" >
            <iframe x-on:load="siap()" sandbox="allow-same-origin" title="Pratinjau situs"></iframe>
        </div>
    </x-pratinjau>
</div>
