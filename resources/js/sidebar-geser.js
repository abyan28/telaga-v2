/**
 * Sorotan menu sidebar yang meluncur (docs/ui-ux.md bagian 5), meniru dashboard shadcn:
 * satu latar tipis berpindah halus dari butir menu ke butir yang disorot, lalu memudar saat kursor pergi.
 * Memakai delegasi peristiwa di dokumen, jadi tetap bekerja setelah halaman berganti lewat mode SPA.
 */
const PILIHAN_BUTIR = '.fi-sidebar-item-btn, .fi-sidebar-group-btn';

/**
 * Mengambil atau membuat elemen sorotan di dalam daftar menu.
 */
function ambilSorotan(daftar) {
    let sorotan = daftar.querySelector(':scope > .telaga-sorotan-menu');

    if (!sorotan) {
        sorotan = document.createElement('span');
        sorotan.className = 'telaga-sorotan-menu';
        sorotan.setAttribute('aria-hidden', 'true');
        daftar.prepend(sorotan);
    }

    return sorotan;
}

document.addEventListener('mouseover', (peristiwa) => {
    const butir = peristiwa.target.closest?.(PILIHAN_BUTIR);
    const daftar = butir?.closest('.fi-sidebar-nav-groups');

    if (!butir || !daftar || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const sorotan = ambilSorotan(daftar);
    const kotakDaftar = daftar.getBoundingClientRect();
    const kotakButir = butir.getBoundingClientRect();

    sorotan.style.width = `${kotakButir.width}px`;
    sorotan.style.height = `${kotakButir.height}px`;
    sorotan.style.transform = `translate(${kotakButir.left - kotakDaftar.left}px, ${kotakButir.top - kotakDaftar.top}px)`;
    sorotan.dataset.tampil = '1';
});

document.addEventListener('mouseout', (peristiwa) => {
    const daftar = peristiwa.target.closest?.('.fi-sidebar-nav-groups');

    if (!daftar || daftar.contains(peristiwa.relatedTarget)) {
        return;
    }

    const sorotan = daftar.querySelector(':scope > .telaga-sorotan-menu');

    if (sorotan) {
        delete sorotan.dataset.tampil;
    }
});
