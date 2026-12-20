/*
 * Tombol di atas halaman panel di ponsel (ui-ux bagian 2): pindah ke bilah yang menempel di bawah layar. Satu atau dua
 * tombol selebar bilah; tiga atau lebih menjadi tombol utama dan ⋯ yang membuka daftar dari bawah, aksi berbahaya
 * paling bawah. Tombol aslinya yang dipakai, jadi izin, jendela konfirmasi, dan tautannya tetap sama.
 */
const PONSEL = window.matchMedia('(max-width: 639px)');

const IKON_LAGI = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>';
const IKON_TUTUP = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>';

// Menutup daftar dan mengembalikan tombol ⋯.
function tutup(bilah) {
    bilah.classList.remove('telaga-lembar-buka');
    const lagi = bilah.querySelector('.telaga-aksi-lagi');

    if (lagi) {
        lagi.setAttribute('aria-expanded', 'false');
        lagi.querySelector('.telaga-aksi-ikon').innerHTML = IKON_LAGI;
    }
}

// Tombol ⋯ (atau "Kelola Akun" bila halaman tidak punya tombol utama).
function tombolLagi(bilah, label) {
    const lagi = document.createElement('button');
    lagi.type = 'button';
    lagi.className = label ? 'telaga-aksi-lagi telaga-aksi-kelola' : 'telaga-aksi-lagi';
    lagi.setAttribute('aria-expanded', 'false');
    lagi.setAttribute('aria-label', label || 'Aksi lain');
    lagi.innerHTML = `<span class="telaga-aksi-ikon">${IKON_LAGI}</span>${label ? `<span>${label}</span>` : ''}`;
    lagi.addEventListener('click', () => {
        const buka = bilah.classList.toggle('telaga-lembar-buka');
        lagi.setAttribute('aria-expanded', String(buka));
        lagi.querySelector('.telaga-aksi-ikon').innerHTML = buka ? IKON_TUTUP : IKON_LAGI;
    });

    return lagi;
}

// Ruang di bawah halaman setinggi bilah, agar isi dan footer tidak tertutup.
function ukur(bilah) {
    if (bilah.isConnected && bilah.classList.contains('telaga-bilah-aksi') && ! bilah.classList.contains('telaga-lembar-buka')) {
        document.documentElement.style.setProperty('--telaga-bilah', `${bilah.offsetHeight}px`);
    }
}

// Tinggi bilah berubah saat lebar layar berubah (tombol turun atau kembali sebaris), jadi diukur ulang.
const pengamat = new ResizeObserver((daftar) => daftar.forEach(({ target }) => ukur(target)));

function tata() {
    const halaman = document.querySelector('.fi-page');
    // Tombol halaman ada di kartu yang dikenai aksinya (Task 14.5); halaman lama masih di kepala halaman.
    const bilah = halaman?.querySelector('.telaga-aksi-kartu-ponsel, .fi-header-actions-ctn');
    const deret = bilah?.querySelector('.fi-ac');
    const kepala = bilah?.closest('.fi-header');
    const tombol = deret ? [...deret.children].filter((satu) => satu.matches('a, button, .fi-dropdown')) : [];
    const aksi = tombol.filter((satu) => ! satu.classList.contains('telaga-aksi-lagi'));
    // Halaman berdatatable sudah memindahkan tombolnya ke bilah alat tabel. Tombol di kartu (Task 14.5) tidak terpengaruh.
    const pakai = PONSEL.matches && aksi.length > 0 && (bilah.classList.contains('telaga-aksi-kartu-ponsel') || ! halaman.querySelector('.telaga-dt-mode'));

    bilah?.classList.toggle('telaga-bilah-aksi', pakai);
    // Kepala halaman yang tinggal berisi tombol tidak lagi menyisakan kartu kosong.
    kepala?.classList.toggle('telaga-kepala-kosong', pakai && ! [...kepala.querySelectorAll('.fi-header-heading, .fi-breadcrumbs, .fi-header-subheading')].some((satu) => satu.getClientRects().length > 0));

    if (! pakai) {
        aksi.forEach((satu) => satu.classList.remove('telaga-aksi-utama', 'telaga-aksi-lain'));
        deret?.querySelector('.telaga-aksi-lagi')?.remove();
        bilah?.classList.remove('telaga-lembar-buka');
        document.documentElement.style.removeProperty('--telaga-bilah');

        return;
    }

    const label = document.body.dataset.telagaKelola;
    const dilipat = Boolean(label) || aksi.length >= 3;
    const aman = aksi.filter((satu) => ! satu.classList.contains('fi-color-danger'));
    const utama = label ? null : aksi.find((satu) => satu.hasAttribute('data-telaga-utama')) ?? aman.find((satu) => ! satu.classList.contains('fi-color')) ?? aman[0] ?? aksi[0];

    aksi.forEach((satu) => {
        satu.classList.toggle('telaga-aksi-utama', satu === utama);
        satu.classList.toggle('telaga-aksi-lain', dilipat && satu !== utama);
    });

    if (dilipat && ! deret.querySelector('.telaga-aksi-lagi')) {
        deret.append(tombolLagi(bilah, label));
    }

    ukur(bilah);
    pengamat.observe(bilah);
}

// Ketukan di luar daftar hanya menutupnya; memilih aksi menutup daftar lalu menjalankan aksinya.
document.addEventListener(
    'click',
    (kejadian) => {
        const bilah = document.querySelector('.telaga-lembar-buka');

        if (! bilah) {
            return;
        }

        if (! bilah.contains(kejadian.target)) {
            kejadian.preventDefault();
            kejadian.stopPropagation();
            tutup(bilah);
        } else if (kejadian.target.closest('.telaga-aksi-lain')) {
            setTimeout(() => tutup(bilah));
        } else if (kejadian.target === bilah) {
            tutup(bilah);
        }
    },
    true,
);

document.addEventListener('keydown', (kejadian) => {
    const bilah = document.querySelector('.telaga-lembar-buka');

    if (kejadian.key === 'Escape' && bilah) {
        tutup(bilah);
    }
});

document.addEventListener('livewire:init', () => window.Livewire?.hook('morphed', () => queueMicrotask(tata)));
document.addEventListener('livewire:navigated', tata);
PONSEL.addEventListener('change', tata);
window.addEventListener('load', tata);

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', tata);
} else {
    tata();
}
