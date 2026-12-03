@php
    use Filament\Support\Icons\Heroicon;
@endphp
{{-- Sakelar mode terang dan gelap di bilah atas panel staf. Menggantikan tiga pilihan di menu akun. Kunci `filament:theme:mode` sama dengan portal wali. --}}
<div
    x-data="{
        gelap: document.documentElement.classList.contains('dark'),
        ganti() {
            this.gelap = ! this.gelap
            const terapkan = () => {
                document.documentElement.classList.toggle('dark', this.gelap)
                window.dispatchEvent(new CustomEvent('theme-changed', { detail: this.gelap ? 'dark' : 'light' }))
            }
            window.telagaGantiTema ? window.telagaGantiTema(terapkan, this.$refs.tombol) : terapkan()
        },
    }"
    class="telaga-sakelar-mode"
>
    <button
        type="button"
        x-ref="tombol"
        x-on:click="ganti()"
        x-bind:aria-pressed="gelap"
        aria-label="Mode Gelap"
        class="fi-icon-btn fi-color-gray fi-size-lg telaga-tombol-ikon"
    >
        <span x-show="! gelap">
            <x-filament::icon :icon="Heroicon::OutlinedMoon" class="fi-icon-btn-icon" />
        </span>
        <span x-show="gelap" x-cloak>
            <x-filament::icon :icon="Heroicon::OutlinedSun" class="fi-icon-btn-icon" />
        </span>
    </button>
</div>
