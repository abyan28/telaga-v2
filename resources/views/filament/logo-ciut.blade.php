{{-- Ikon logo kecil di kepala sidebar saat sidebar diciutkan. --}}
<div x-data x-show="! $store.sidebar.isOpen" x-cloak class="telaga-logo-ciut">
    <a href="{{ filament()->getHomeUrl() }}" aria-label="Beranda">
        <x-logo />
    </a>
</div>
