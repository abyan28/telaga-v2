/*
 * Memulihkan CSS panel yang terpotong atau gagal dimuat (Task 11.4). Di server bawaan PHP lokal, berkas tema yang besar
 * kadang tidak sampai utuh, sehingga bagian akhirnya (gaya tabel dan ikon putar) hilang sampai halaman dimuat ulang.
 * Aturan terakhir di theme.css menetapkan `--telaga-css-lengkap: 1`; jika nilainya tidak terbaca, stylesheet dimuat
 * ulang dengan penanda waktu, dan bila masih gagal halaman dimuat ulang satu kali.
 */
const PENANDA = '--telaga-css-lengkap';
const KUNCI_ULANG = 'telaga-css-ulang';

/** Benar jika aturan terakhir tema sudah berlaku. */
function cssLengkap() {
    return getComputedStyle(document.documentElement).getPropertyValue(PENANDA).trim() === '1';
}

/** Memuat ulang satu stylesheet dan melepas yang lama setelah yang baru siap. */
function muatUlang(tautan) {
    return new Promise((selesai) => {
        const baru = tautan.cloneNode();
        const url = new URL(tautan.href, location.href);
        url.searchParams.set('ulang', Date.now().toString());
        baru.href = url.toString();
        baru.addEventListener('load', () => { tautan.remove(); selesai(); });
        baru.addEventListener('error', () => { baru.remove(); selesai(); });
        tautan.after(baru);
    });
}

/** Memeriksa kelengkapan CSS dan memulihkannya bila perlu. */
async function periksa() {
    if (cssLengkap()) {
        sessionStorage.removeItem(KUNCI_ULANG);
        return;
    }

    const tema = [...document.querySelectorAll('link[rel="stylesheet"]')].filter((l) => !l.href.includes('/fonts/'));
    await Promise.all(tema.map(muatUlang));

    if (!cssLengkap() && !sessionStorage.getItem(KUNCI_ULANG)) {
        sessionStorage.setItem(KUNCI_ULANG, '1');
        location.reload();
    }
}

/** Menunda pemeriksaan sampai stylesheet selesai dimuat. */
function jadwalkan() {
    setTimeout(periksa, 600);
}

if (document.readyState === 'complete') {
    jadwalkan();
} else {
    window.addEventListener('load', jadwalkan, { once: true });
}

document.addEventListener('livewire:navigated', jadwalkan);
