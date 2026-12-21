{{-- Pilihan tampilan Hari Libur: Kalender atau Daftar (Task 14.19). --}}
<x-filament::tabs label="Tampilan hari libur" data-halaman="hari-libur-tampilan">
    <x-filament::tabs.item :active="$this->tampilanAktif() === 'kalender'" icon="lucide-calendar-days" wire:click="$set('tampilan', 'kalender')">Kalender</x-filament::tabs.item>
    <x-filament::tabs.item :active="$this->tampilanAktif() === 'daftar'" icon="lucide-list" wire:click="$set('tampilan', 'daftar')">Daftar</x-filament::tabs.item>
</x-filament::tabs>
