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
    x-bind:aria-pressed="gelap"
    aria-label="Mode gelap"
    {{ $attributes->class('transisi-warna inline-flex size-11 items-center justify-center rounded-kontrol text-tinta hover:bg-permukaan-2') }}
>
    <x-heroicon-o-moon class="size-6" x-show="! gelap" />
    <x-heroicon-o-sun class="size-6" x-show="gelap" x-cloak />
</button>
