{{-- Menu untuk tombol yang tidak muat di bilah alat tabel; isinya diisi resources/js/datatable.js. --}}
<div class="telaga-dt-lebih">
    <x-filament::dropdown placement="bottom-end" width="xs">
        <x-slot name="trigger">
            <x-filament::icon-button icon="lucide-ellipsis" color="gray" label="Aksi lain" class="telaga-aksi telaga-aksi-netral" />
        </x-slot>

        <div class="fi-dropdown-list telaga-dt-lebih-isi" wire:ignore></div>
    </x-filament::dropdown>
</div>
