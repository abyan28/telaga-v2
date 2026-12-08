@props(['bentuk' => 'ikon'])   {{-- ikon | geser (matahari dan bulan, dipakai situs sekolah) --}}
{{-- Sakelar mode gelap. Pilihan disimpan di peramban (kunci `filament:theme:mode`, sama dengan panel staf). --}}
<button
    type="button"
    x-data="{
        gelap: document.documentElement.classList.contains('dark'),
        ganti() {
            this.gelap = ! this.gelap;
            const terapkan = () => {
                document.documentElement.classList.toggle('dark', this.gelap);
                localStorage.setItem('filament:theme:mode', this.gelap ? 'dark' : 'light');
                window.dispatchEvent(new CustomEvent('theme-changed', { detail: this.gelap ? 'dark' : 'light' }));
            };
            // Lingkaran membesar dari tombol (resources/js/tema.js), langsung berganti jika tidak didukung.
            window.telagaGantiTema ? window.telagaGantiTema(terapkan, this.$el) : terapkan();
        },
    }"
    x-on:click="ganti()"
    @if ($bentuk === 'geser')
        role="switch"
        x-bind:aria-checked="gelap.toString()"
    @else
        x-bind:aria-pressed="gelap"
    @endif
    aria-label="Mode gelap"
    {{ $attributes->class(['transisi-warna inline-flex items-center justify-center rounded-kontrol text-tinta', 'h-11 w-16' => $bentuk === 'geser', 'size-11 hover:bg-permukaan-2' => $bentuk !== 'geser']) }}
>
    @if ($bentuk === 'geser')
        {{-- Posisi bulatan mengikuti kelas `dark`, jadi tidak berkedip sebelum Alpine jalan. --}}
        <span class="relative block h-8 w-15 rounded-full border-2 border-garis bg-permukaan-2 transition-colors duration-300 dark:bg-utama">
            <span class="absolute left-0.5 top-0.5 flex size-6 items-center justify-center rounded-full bg-permukaan text-aksen-teks shadow transition-transform duration-300 motion-reduce:transition-none dark:translate-x-7">
                <x-heroicon-o-sun class="size-4 dark:hidden" aria-hidden="true" />
                <x-heroicon-o-moon class="hidden size-4 dark:block" aria-hidden="true" />
            </span>
        </span>
    @else
        <x-heroicon-o-moon class="size-6" x-show="! gelap" />
        <x-heroicon-o-sun class="size-6" x-show="gelap" x-cloak />
    @endif
</button>
