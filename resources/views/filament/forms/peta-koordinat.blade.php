{{--
    Peta pemilih koordinat di formulir panel staf (Task 14.18). Skrip petanya (komponen Alpine `petaLokasi`,
    resources/js/peta-lokasi.js, termasuk Leaflet) tidak dimuat di setiap halaman: baru diambil peramban saat peta ini
    tampil, sehingga halaman panel lain tidak menanggung bebannya, juga untuk peta di dalam jendela atau tab.
    Peta tidak ikut disegarkan Livewire (wire:ignore), sedangkan isian lintang dan bujur di bawahnya tetap isian formulir biasa.
--}}
<div
    x-data="{ siap: false }"
    x-init="import(@js(\Illuminate\Support\Facades\Vite::asset('resources/js/peta-lokasi.js'))).then(() => { siap = true })"
>
    <p x-show="! siap" class="flex h-72 items-center justify-center rounded-lg border border-gray-300 text-sm text-gray-500 dark:border-white/20 dark:text-gray-400">Memuat peta...</p>

    <template x-if="siap">
        <div x-data="petaLokasi(@js($schemaComponent->getOpsiPeta()))" class="space-y-3">
            <link rel="stylesheet" href="{{ \Illuminate\Support\Facades\Vite::asset('resources/css/peta.css') }}">

            <div
                wire:ignore
                x-ref="peta"
                class="relative isolate z-0 h-72 w-full overflow-hidden rounded-lg border border-gray-300 dark:border-white/20"
                role="application"
                aria-label="{{ $schemaComponent->getLabelPeta() }}"
            ></div>

            <div class="flex flex-wrap items-center gap-3">
                @if ($schemaComponent->adaLokasiSaya())
                    <x-filament::button type="button" color="gray" size="sm" icon="lucide-locate-fixed" x-on:click="lokasiSaya()" x-bind:disabled="memuat">
                        Pakai Lokasi Saya
                    </x-filament::button>
                @endif

                <p x-show="pesan !== ''" x-cloak x-text="pesan" role="status" class="text-sm text-gray-600 dark:text-gray-400"></p>
            </div>
        </div>
    </template>
</div>
