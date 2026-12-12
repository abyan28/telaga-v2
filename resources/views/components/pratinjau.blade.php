{{--
    Panel "Pratinjau" di samping isian (ui 2). Di layar lebar menempel di kanan dan dapat disembunyikan; di layar
    sempit menjadi tombol yang membuka pratinjau satu layar penuh. Dipakai bersama halaman yang punya pratinjau.
--}}
@props(['belumDisimpan' => false, 'belumAlpine' => null])

<aside
    {{ $attributes->class('telaga-pratinjau') }}
    x-data="{ tutup: $persist(false).as('telaga-pratinjau-tutup'), penuh: false }"
    x-bind:class="{ 'telaga-pratinjau-tutup': tutup, 'telaga-pratinjau-penuh': penuh }"
    x-on:keydown.escape.window="penuh = false"
>
    <button type="button" class="telaga-pratinjau-buka" x-on:click="tutup = false; penuh = true">
        <x-filament::icon icon="lucide-eye" />
        <span>Pratinjau</span>
    </button>

    <div class="telaga-pratinjau-kartu">
        <div class="telaga-pratinjau-kepala">
            <x-filament::icon icon="lucide-eye" />
            <h3>Pratinjau</h3>

            @if ($belumDisimpan)
                <x-filament::badge color="warning">Belum disimpan</x-filament::badge>
            @elseif ($belumAlpine)
                <x-filament::badge color="warning" x-show="{{ $belumAlpine }}" x-cloak>Belum disimpan</x-filament::badge>
            @endif

            <button type="button" class="telaga-pratinjau-sembunyi" x-on:click="tutup = true" aria-label="Sembunyikan pratinjau">
                <x-filament::icon icon="lucide-panel-right-close" />
            </button>
            <button type="button" class="telaga-pratinjau-kembali" x-on:click="penuh = false" aria-label="Tutup pratinjau">
                <x-filament::icon icon="lucide-x" />
            </button>
        </div>

        <div class="telaga-pratinjau-isi">{{ $slot }}</div>
    </div>
</aside>
