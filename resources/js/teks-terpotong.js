// Teks yang terpotong elipsis (menu, pilihan, sel tabel) menampilkan isi lengkapnya saat disorot (Task 12.2).
const terpotong = (el) => el.scrollWidth > el.clientWidth && getComputedStyle(el).textOverflow === 'ellipsis';

document.addEventListener('mouseover', (kejadian) => {
    const sasaran = kejadian.target.closest('a, button, li, td, th, label') ?? kejadian.target;

    if (sasaran.title && !sasaran.dataset.judulOtomatis) {
        return;
    }

    const teks = [kejadian.target, sasaran, ...sasaran.querySelectorAll('*')].find(terpotong);

    if (teks) {
        sasaran.title = teks.textContent.trim();
        sasaran.dataset.judulOtomatis = '1';
    } else if (sasaran.dataset.judulOtomatis) {
        sasaran.removeAttribute('title');
        delete sasaran.dataset.judulOtomatis;
    }
});
