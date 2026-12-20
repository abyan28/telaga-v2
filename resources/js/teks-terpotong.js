// Teks yang terpotong elipsis (menu, pilihan, sel tabel) menampilkan isi lengkapnya saat disorot (Task 12.2).
const PEMICU = 'a, button, li, td, th, label';

const terpotong = (el) => el.scrollWidth > el.clientWidth && getComputedStyle(el).textOverflow === 'ellipsis';

// Elemen yang teksnya boleh menjadi tooltip pemicu: pemicu itu sendiri dan isinya, kecuali isi pemicu lain di
// dalamnya (misalnya butir menu di dalam grup sidebar). Di luar pemicu, hanya elemen di bawah kursor yang diperiksa,
// agar pembungkus besar seperti body atau sidebar tidak ikut memakai teks terpotong dari tempat lain (notes 147).
const calonTeks = (sasaran, pemicu) => (pemicu
    ? [sasaran, ...sasaran.querySelectorAll('*')].filter((el) => el.closest(PEMICU) === sasaran)
    : [sasaran]);

document.addEventListener('mouseover', (kejadian) => {
    if (!(kejadian.target instanceof Element)) {
        return;
    }

    const pemicu = kejadian.target.closest(PEMICU);
    const sasaran = pemicu ?? kejadian.target;

    if (sasaran.title && !sasaran.dataset.judulOtomatis) {
        return;
    }

    const teks = calonTeks(sasaran, pemicu).find(terpotong);

    if (teks) {
        sasaran.title = teks.textContent.trim();
        sasaran.dataset.judulOtomatis = '1';
    } else if (sasaran.dataset.judulOtomatis) {
        sasaran.removeAttribute('title');
        delete sasaran.dataset.judulOtomatis;
    }
});
