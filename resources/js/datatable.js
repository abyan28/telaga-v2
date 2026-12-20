/*
 * Kartu datatable panel staf (App\Filament\Support\Datatable):
 * - Bilah alat selalu satu baris. Bila tidak muat, isinya dilipat bertahap menurut lebar sebenarnya (ui-ux bagian 2):
 *   tombol kedua ke menu ⋯, tab yang tidak muat ke dropdown "Lainnya", semua tab menjadi satu dropdown, lalu unduh
 *   ke menu ⋯ dan tombol utama menjadi ikon +.
 * - Mode ikon: kotak cari melipat menjadi ikon, mengembang di dalam baris saat diklik, dan ditutup dengan tombol ×.
 * - Lencana jumlah saringan yang bernilai 0 disembunyikan (Filament menampilkannya sebagai "0").
 * Tombol asli tidak dipindah: menu ⋯ hanya meneruskan klik, sehingga aksi dan izinnya tetap.
 */
const SEMBUNYI = 'telaga-dt-tersembunyi';
const IKON_TUTUP = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>';

/** Lebar terakhir dan keadaan kotak cari tiap bilah alat. */
const lebarTerakhir = new WeakMap();
const sedangTerbuka = new WeakMap();

const pengamat = new ResizeObserver((daftar) => {
    daftar.forEach(({ target }) => {
        if (lebarTerakhir.get(target) !== target.clientWidth) {
            tata(target);
        }
    });
});

/** Apakah bilah alat memakai mode ikon. */
function modeIkon(bilah) {
    return bilah.querySelector(':scope > .telaga-dt-mode[data-mode="ikon"]') !== null;
}

/** Isian kotak cari pada bilah alat. */
function isianCari(bilah) {
    return bilah.querySelector('.fi-ta-search-field input');
}

/** Apakah ada isi bilah alat yang melewati tepinya (menyusut atau tidak muat). Bilah yang rata kanan meluber ke kiri. */
function meluber(bilah) {
    const gaya = getComputedStyle(bilah);
    const kotak = bilah.getBoundingClientRect();
    const kiri = kotak.left + parseFloat(gaya.paddingLeft);
    const kanan = kotak.right - parseFloat(gaya.paddingRight);

    return [...bilah.children].some((anak) => {
        const satu = anak.getBoundingClientRect();

        return anak.offsetWidth > 0 && (satu.right > kanan + 1 || satu.left < kiri - 1);
    });
}

/** Menambahkan tombol × pada kotak cari mode ikon (dipasang ulang setelah Livewire memperbarui halaman). */
function pasangTombolTutup(bilah) {
    const pembungkus = bilah.querySelector('.fi-ta-search-field .fi-input-wrp');

    if (!modeIkon(bilah) || !pembungkus || pembungkus.querySelector('.telaga-dt-tutup')) {
        return;
    }

    const tombol = document.createElement('button');
    tombol.type = 'button';
    tombol.className = 'telaga-dt-tutup';
    tombol.setAttribute('aria-label', 'Tutup pencarian');
    tombol.innerHTML = IKON_TUTUP;
    tombol.addEventListener('mousedown', (peristiwa) => peristiwa.preventDefault());
    tombol.addEventListener('click', (peristiwa) => {
        peristiwa.stopPropagation();
        const isian = isianCari(bilah);

        if (isian.value !== '') {
            isian.value = '';
            isian.dispatchEvent(new Event('input', { bubbles: true }));
        }

        isian.blur();
        tombol.blur();
        tata(bilah);
    });
    pembungkus.append(tombol);
}

/** Butir menu ⋯ yang meneruskan klik ke tombol asli. */
function butirProksi(asal, menu) {
    const butir = document.createElement('button');
    butir.type = 'button';
    butir.className = 'fi-dropdown-list-item telaga-dt-proksi';

    // Ikon pemutar saat memuat (wire:loading) dilewati, karena salinannya akan tetap tersembunyi.
    const ikon = [...asal.querySelectorAll('svg')].find((svg) => ![...svg.attributes].some((atribut) => atribut.name.startsWith('wire:loading')));

    if (ikon) {
        butir.append(ikon.cloneNode(true));
    }

    const teks = document.createElement('span');
    teks.className = 'fi-dropdown-list-item-label';
    teks.textContent = asal.textContent.trim() || asal.getAttribute('aria-label') || asal.title;
    butir.append(teks);
    butir.addEventListener('click', () => {
        window.Alpine.$data(menu.querySelector('.fi-dropdown')).close();
        asal.click();
    });

    return butir;
}

/** Memindahkan tombol ke menu ⋯: tombol asli disembunyikan dan butir penggantinya ditambahkan. */
function keMenuLebih(bilah, asal) {
    const menu = bilah.querySelector(':scope > .telaga-dt-lebih');

    if (!menu) {
        return;
    }

    bilah.classList.add('telaga-dt-ada-lebih');
    asal.forEach((tombol) => menu.querySelector('.telaga-dt-lebih-isi').append(butirProksi(tombol, menu)));
}

/** Mengembalikan bilah alat ke keadaan tanpa lipatan. */
function bongkar(bilah) {
    bilah.classList.remove('telaga-dt-ada-lebih', 'telaga-dt-lipat-tab', 'telaga-dt-ringkas', 'telaga-dt-mentok');
    bilah.querySelectorAll(`.${SEMBUNYI}`).forEach((el) => el.classList.remove(SEMBUNYI));
    bilah.querySelector(':scope > .telaga-dt-lebih .telaga-dt-lebih-isi')?.replaceChildren();
}

/** Menyesuaikan dropdown tab dengan pil yang masih tampil: isinya, teks pemicunya, dan penanda tab aktif. */
function labeliDropdownTab(bilah, pil) {
    const tersembunyi = pil.filter((butir) => butir.classList.contains(SEMBUNYI)).map((butir) => butir.dataset.kunci);
    bilah.querySelectorAll('.telaga-dt-lainnya [data-kunci]').forEach((butir) => {
        butir.classList.toggle(SEMBUNYI, !tersembunyi.includes(butir.dataset.kunci));
    });

    const aktif = pil.find((butir) => butir.classList.contains('telaga-dt-pil-aktif'));
    const pemicu = bilah.querySelector('.telaga-dt-lainnya-pemicu');
    const aktifTersembunyi = aktif?.classList.contains(SEMBUNYI) ?? false;

    pemicu.classList.toggle('telaga-dt-pil-aktif', aktifTersembunyi);
    pemicu.querySelector('.telaga-dt-lainnya-teks').textContent = aktifTersembunyi ? aktif.querySelector('.telaga-dt-pil-nama').textContent.trim() : 'Lainnya';
    pemicu.querySelector('.telaga-dt-pil-jumlah').textContent = aktifTersembunyi ? (aktif.querySelector('.telaga-dt-pil-jumlah')?.textContent.trim() ?? '') : '';
}

/** Langkah 2 dan 3: pil dari belakang masuk ke dropdown sampai muat. */
function lipatTab(bilah, sempit) {
    const pil = [...bilah.querySelectorAll(':scope > .telaga-dt-pil > .telaga-dt-pil-butir')];

    if (pil.length === 0) {
        return;
    }

    bilah.classList.add('telaga-dt-lipat-tab');

    for (let i = pil.length - 1; i >= 0 && sempit(); i -= 1) {
        pil[i].classList.add(SEMBUNYI);
        labeliDropdownTab(bilah, pil);
    }

    labeliDropdownTab(bilah, pil);
}

/**
 * Mengakhiri pengukuran tanpa animasi. Selama pengukuran kotak cari yang terbuka dikecilkan sementara (160 px), jadi
 * begitu kelasnya dilepas lebar kembali ke ukuran semula; tanpa penahan transisi, kembalinya terlihat sebagai kotak cari
 * yang menyusut lalu melebar setiap kali hasil cari dimuat ulang (Task 14.6, catatan 106).
 */
function akhiriUkur(bilah) {
    bilah.classList.add('telaga-dt-tenang');
    void bilah.offsetWidth;
    bilah.classList.remove('telaga-dt-ukur');
    void bilah.offsetWidth;
    requestAnimationFrame(() => requestAnimationFrame(() => bilah.classList.remove('telaga-dt-tenang')));
}

/** Menghitung ulang lipatan bilah alat menurut lebar sebenarnya. */
function tata(bilah) {
    if (!bilah.matches('.telaga-dt-bilah-tambah') && !bilah.querySelector(':scope > .telaga-dt-mode')) {
        return;
    }

    pasangTombolTutup(bilah);

    const isian = isianCari(bilah);
    const terbuka = modeIkon(bilah) && isian !== null && (document.activeElement === isian || isian.value !== '');
    const sempit = () => meluber(bilah);

    bilah.classList.add('telaga-dt-ukur');
    bongkar(bilah);
    bilah.classList.toggle('telaga-cari-buka', terbuka);

    const tombol = [...bilah.querySelectorAll(':scope > .telaga-dt-tambah .fi-ac > *')];
    // Tombol utama adalah yang berwarna primer; tombol bahaya (merah) tidak dihitung.
    const utama = tombol.find((satu) => satu.classList.contains('fi-color-primary')) ?? tombol.at(-1);
    const tambahan = tombol.filter((satu) => satu !== utama);

    // Langkah 1: tombol selain tombol utama masuk ke menu satu per satu dari belakang, sampai muat.
    const terlipat = [];

    for (let i = tambahan.length - 1; i >= 0 && sempit(); i -= 1) {
        tambahan[i].classList.add(SEMBUNYI);
        bilah.classList.add('telaga-dt-ada-lebih');
        terlipat.unshift(tambahan[i]);
    }

    if (terlipat.length > 0) {
        keMenuLebih(bilah, terlipat);
    }

    if (sempit()) {
        lipatTab(bilah, sempit);
    }

    if (sempit()) {
        const unduh = bilah.querySelector('.telaga-dt-unduh');

        if (unduh) {
            const butir = [...(unduh.closest('.fi-dropdown')?.querySelectorAll('.fi-dropdown-list-item') ?? [])];
            keMenuLebih(bilah, butir.length > 0 ? butir : [unduh]);
            unduh.closest('.fi-ta-actions')?.classList.add(SEMBUNYI);
        }

        if (utama) {
            bilah.classList.add('telaga-dt-ringkas');
            utama.title = utama.textContent.trim();
        }
    }

    if (sempit()) {
        bilah.classList.add('telaga-dt-mentok');
    }

    // Kotak cari dianimasikan hanya saat keadaannya berubah, bukan setiap kali halaman diperbarui.
    if (terbuka && !sedangTerbuka.get(bilah)) {
        bilah.classList.remove('telaga-cari-buka');
        void bilah.offsetWidth;
        bilah.classList.remove('telaga-dt-ukur');
        void bilah.offsetWidth;
        bilah.classList.add('telaga-cari-buka');
    } else {
        akhiriUkur(bilah);
    }

    sedangTerbuka.set(bilah, terbuka);
    lebarTerakhir.set(bilah, bilah.clientWidth);
}

/** Menandai lencana saringan yang kosong agar disembunyikan lewat CSS. */
function rapikanLencanaSaringan() {
    document.querySelectorAll('.fi-ta-filters-dropdown .fi-icon-btn-badge-ctn').forEach((lencana) => {
        lencana.classList.toggle('telaga-lencana-kosong', lencana.textContent.trim() === '0');
    });
}

/** Menata semua bilah alat di halaman dan mengamati perubahan lebarnya. */
function tataSemua() {
    rapikanLencanaSaringan();
    document.querySelectorAll('.fi-ta-header-toolbar, .telaga-dt-bilah-tambah').forEach((bilah) => {
        pengamat.observe(bilah);
        tata(bilah);
    });
}

document.addEventListener('click', (peristiwa) => {
    const pembungkus = peristiwa.target.closest?.('.fi-ta-search-field .fi-input-wrp');
    const bilah = pembungkus?.closest('.fi-ta-header-toolbar');

    if (bilah && modeIkon(bilah)) {
        pembungkus.querySelector('input')?.focus();
    }
});

['focusin', 'focusout'].forEach((jenis) => {
    document.addEventListener(jenis, (peristiwa) => {
        const bilah = peristiwa.target.closest?.('.fi-ta-search-field')?.closest('.fi-ta-header-toolbar');

        if (bilah) {
            setTimeout(() => tata(bilah));
        }
    });
});

document.addEventListener('livewire:init', () => {
    window.Livewire?.hook('morphed', tataSemua);
});
document.addEventListener('livewire:navigated', tataSemua);
document.fonts?.ready.then(tataSemua);
// Lebar huruf dan gaya bisa baru lengkap setelah skrip pertama kali jalan.
document.fonts?.addEventListener('loadingdone', tataSemua);
window.addEventListener('load', tataSemua);

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', tataSemua);
} else {
    tataSemua();
}
