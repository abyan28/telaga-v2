{{-- Bilah atas di dalam kartu isi (kerangka inset, ui-ux bagian 2): tombol sidebar di kiri; lencana tahun ajaran, sakelar mode, lonceng, dan menu akun (avatar) di kanan. --}}
<div class="telaga-bilah-atas" x-data="{}">
    <button
        type="button"
        x-on:click="$store.sidebar.isOpen ? $store.sidebar.close() : $store.sidebar.open($event.currentTarget)"
        x-bind:aria-expanded="$store.sidebar.isOpen"
        aria-controls="fi-main-sidebar"
        aria-label="Buka atau Tutup Sidebar"
        class="fi-icon-btn fi-color-gray fi-size-lg telaga-tombol-ikon"
    >
        <x-filament::icon icon="lucide-panel-left" class="fi-icon-btn-icon" />
    </button>

    <div class="telaga-bilah-atas-kanan">
        @include('filament.lencana-tahun-ajaran')
        @include('filament.sakelar-mode')
        <livewire:sistem.lonceng-notifikasi :url-semua="$urlNotifikasi" />
        @livewire(\Filament\Livewire\SimpleUserMenu::class)
    </div>
</div>
