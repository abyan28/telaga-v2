/*
 * Kartu datatable panel staf (App\Filament\Support\Datatable):
 * - Mode ikon: kotak cari melipat menjadi ikon, dan mengembang saat diklik. Klik di ikon memfokuskan isiannya.
 * - Lencana jumlah saringan yang bernilai 0 disembunyikan (Filament menampilkannya sebagai "0").
 */
document.addEventListener('click', (peristiwa) => {
    const pembungkus = peristiwa.target.closest?.('.fi-ta-search-field .fi-input-wrp');
    const modeIkon = pembungkus?.closest('.fi-ta-header-toolbar')?.querySelector(':scope > .telaga-dt-mode[data-mode="ikon"]');

    if (modeIkon) {
        pembungkus.querySelector('input')?.focus();
    }
});

/** Menandai lencana saringan yang kosong agar disembunyikan lewat CSS. */
function rapikanLencanaSaringan() {
    document.querySelectorAll('.fi-ta-filters-dropdown .fi-icon-btn-badge-ctn').forEach((lencana) => {
        lencana.classList.toggle('telaga-lencana-kosong', lencana.textContent.trim() === '0');
    });
}

document.addEventListener('livewire:init', () => {
    window.Livewire?.hook('morphed', rapikanLencanaSaringan);
});
document.addEventListener('livewire:navigated', rapikanLencanaSaringan);

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', rapikanLencanaSaringan);
} else {
    rapikanLencanaSaringan();
}
