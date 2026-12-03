/**
 * Gerak sidebar panel staf (docs/ui-ux.md bagian 5), meniru dashboard shadcn:
 * 1. Sorotan hover: satu latar tipis meluncur dari butir ke butir yang disorot.
 * 2. Sorotan aktif: latar butir yang sedang dibuka meluncur dari butir sebelumnya ke butir baru saat pindah halaman.
 *    Mode SPA mengganti seluruh isi halaman, jadi posisi terakhir disimpan di sini (skrip ini tidak ikut diganti).
 * 3. Spinner kecil di tengah atas selama halaman berpindah (bilah progres milik Livewire tidak punya spinner).
 */
const PILIHAN_BUTIR = '.fi-sidebar-item-btn, .fi-sidebar-group-btn';
const PILIHAN_AKTIF = '.fi-sidebar-item.fi-active > .fi-sidebar-item-btn';
const SORTOTAN_HOVER = 'telaga-sorotan-menu';
const SORTOTAN_AKTIF = 'telaga-sorotan-aktif';

/** Posisi dan ukuran sorotan aktif terakhir, relatif terhadap daftar menu. */
let posisiAktifTerakhir = null;

/** Apakah pengguna meminta gerakan dikurangi. */
function kurangiGerak() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

/**
 * Mengukur butir relatif terhadap daftar menu, tidak bergantung pada gulir sidebar.
 */
function ukur(butir, daftar) {
    const kotakDaftar = daftar.getBoundingClientRect();
    const kotakButir = butir.getBoundingClientRect();

    return {
        x: kotakButir.left - kotakDaftar.left,
        y: kotakButir.top - kotakDaftar.top,
        lebar: kotakButir.width,
        tinggi: kotakButir.height,
    };
}

/**
 * Menaruh sorotan pada posisi tertentu.
 */
function taruh(sorotan, posisi) {
    sorotan.style.width = `${posisi.lebar}px`;
    sorotan.style.height = `${posisi.tinggi}px`;
    sorotan.style.transform = `translate(${posisi.x}px, ${posisi.y}px)`;
}

/**
 * Menaruh sorotan tanpa animasi (untuk posisi awal atau penyesuaian ukuran).
 */
function taruhLangsung(sorotan, posisi) {
    sorotan.style.transition = 'none';
    taruh(sorotan, posisi);
    sorotan.getBoundingClientRect();
    sorotan.style.transition = '';
}

/**
 * Mengambil sorotan di dalam daftar menu, atau membuatnya. Mengembalikan [elemen, baruDibuat].
 */
function ambilSorotan(daftar, kelas) {
    let sorotan = daftar.querySelector(`:scope > .${kelas}`);
    let baru = false;

    if (!sorotan) {
        sorotan = document.createElement('span');
        sorotan.className = kelas;
        sorotan.setAttribute('aria-hidden', 'true');
        daftar.prepend(sorotan);
        baru = true;
    }

    return [sorotan, baru];
}

const diamati = new WeakSet();

/**
 * Menaruh sorotan aktif di butir yang sedang dibuka. Setelah pindah halaman, sorotan mulai dari
 * posisi butir sebelumnya lalu meluncur ke butir baru. Sidebar sempat tersembunyi (x-cloak) sesaat
 * setelah halaman berganti, jadi pengukuran ditunda sampai sidebar tampil.
 */
function letakkanAktif(percobaan = 0) {
    const daftar = document.querySelector('.fi-sidebar-nav-groups');

    if (!daftar) {
        return;
    }

    const butir = daftar.querySelector(PILIHAN_AKTIF);
    const [sorotan, baru] = ambilSorotan(daftar, SORTOTAN_AKTIF);

    if (!diamati.has(daftar)) {
        diamati.add(daftar);
        let ukuranTerakhir = `${daftar.offsetWidth}x${daftar.offsetHeight}`;

        // Sidebar diciutkan, dibuka, atau kelompok menu dilipat: sorotan menyesuaikan tanpa animasi.
        new ResizeObserver(() => {
            const ukuranBaru = `${daftar.offsetWidth}x${daftar.offsetHeight}`;
            const sebelumnyaTersembunyi = ukuranTerakhir.startsWith('0x');

            // Pengamat berbunyi sekali saat mulai mengamati, dan saat sidebar baru tampil: keduanya bukan perubahan ukuran.
            if (ukuranBaru === ukuranTerakhir || sebelumnyaTersembunyi) {
                ukuranTerakhir = ukuranBaru;

                return;
            }

            ukuranTerakhir = ukuranBaru;

            const aktif = daftar.querySelector(PILIHAN_AKTIF);
            const pil = daftar.querySelector(`:scope > .${SORTOTAN_AKTIF}`);

            if (aktif && pil) {
                posisiAktifTerakhir = ukur(aktif, daftar);
                taruhLangsung(pil, posisiAktifTerakhir);
            }
        }).observe(daftar);
    }

    if (!butir) {
        sorotan.style.opacity = '0';

        return;
    }

    sorotan.style.opacity = '1';

    if (baru && posisiAktifTerakhir && !kurangiGerak()) {
        taruhLangsung(sorotan, posisiAktifTerakhir);
    }

    if (butir.offsetWidth === 0) {
        if (percobaan < 120) {
            setTimeout(() => letakkanAktif(percobaan + 1), 30);
        }

        return;
    }

    const tujuan = ukur(butir, daftar);

    if (baru && !(posisiAktifTerakhir && !kurangiGerak())) {
        taruhLangsung(sorotan, tujuan);
    }

    taruh(sorotan, tujuan);
    posisiAktifTerakhir = tujuan;
}

// Sebelum halaman diganti, posisi butir aktif yang lama dicatat dari tampilan lama yang masih utuh.
document.addEventListener('livewire:navigate', () => {
    const daftar = document.querySelector('.fi-sidebar-nav-groups');
    const butir = daftar?.querySelector(PILIHAN_AKTIF);

    if (butir && butir.offsetWidth > 0) {
        posisiAktifTerakhir = ukur(butir, daftar);
    }
});

document.addEventListener('livewire:navigated', () => letakkanAktif());

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => letakkanAktif());
} else {
    letakkanAktif();
}

/* ---- Sorotan hover ---- */
document.addEventListener('mouseover', (peristiwa) => {
    const butir = peristiwa.target.closest?.(PILIHAN_BUTIR);
    const daftar = butir?.closest('.fi-sidebar-nav-groups');

    if (!butir || !daftar || kurangiGerak()) {
        return;
    }

    const [sorotan, baru] = ambilSorotan(daftar, SORTOTAN_HOVER);
    const posisi = ukur(butir, daftar);

    if (baru) {
        taruhLangsung(sorotan, posisi);
    }

    taruh(sorotan, posisi);

    // Butir yang sedang dibuka sudah punya latar sendiri, jadi sorotan hover tidak ditumpuk di atasnya.
    if (butir.matches(PILIHAN_AKTIF)) {
        delete sorotan.dataset.tampil;
    } else {
        sorotan.dataset.tampil = '1';
    }
});

document.addEventListener('mouseout', (peristiwa) => {
    const daftar = peristiwa.target.closest?.('.fi-sidebar-nav-groups');

    if (!daftar || daftar.contains(peristiwa.relatedTarget)) {
        return;
    }

    const sorotan = daftar.querySelector(`:scope > .${SORTOTAN_HOVER}`);

    if (sorotan) {
        delete sorotan.dataset.tampil;
    }
});

/* ---- Spinner pindah halaman ---- */
let penundaSpinner = null;

/**
 * Mengambil elemen spinner di pojok kanan atas, membuatnya bila belum ada.
 */
function ambilSpinner() {
    let spinner = document.querySelector('.telaga-spinner');

    if (!spinner) {
        spinner = document.createElement('div');
        spinner.className = 'telaga-spinner';
        spinner.setAttribute('aria-hidden', 'true');
        spinner.innerHTML = '<span class="telaga-spinner-cincin"></span>';
        document.body.append(spinner);
    }

    return spinner;
}

document.addEventListener('livewire:navigate', () => {
    clearTimeout(penundaSpinner);
    // Ditunda sebentar supaya perpindahan yang cepat tidak berkedip.
    penundaSpinner = setTimeout(() => ambilSpinner().setAttribute('data-tampil', '1'), 150);
});

document.addEventListener('livewire:navigated', () => {
    clearTimeout(penundaSpinner);
    document.querySelector('.telaga-spinner')?.removeAttribute('data-tampil');
});
