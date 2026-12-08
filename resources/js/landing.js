/*
 * Gerak situs sekolah (ui-ux bagian 5, spec 9.5): blok muncul sekali saat digulir, judul bagian naik per kata,
 * bilah atas bersembunyi saat digulir ke bawah, dan matahari jadwal mengikuti jam yang dipilih.
 * Tanpa skrip ini semua isi tetap tampil. Jika "kurangi gerakan" aktif, hanya matahari yang berpindah tanpa animasi.
 */
const situs = document.querySelector('.situs');
const diam = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Bilah atas bersembunyi saat digulir ke bawah, muncul lagi saat digulir ke atas atau mendapat fokus.
function pasangBilah() {
    const bilah = situs.querySelector('.bilah');
    if (!bilah) return;

    let yLalu = window.scrollY;
    let tunggu = false;

    window.addEventListener(
        'scroll',
        () => {
            if (tunggu) return;
            tunggu = true;
            requestAnimationFrame(() => {
                const y = window.scrollY;
                if (y < 120 || y < yLalu - 6) {
                    bilah.classList.remove('sembunyi');
                } else if (y > yLalu + 6) {
                    bilah.classList.add('sembunyi');
                    bilah.dispatchEvent(new CustomEvent('tutup-laci'));
                }
                yLalu = y;
                tunggu = false;
            });
        },
        { passive: true },
    );
    bilah.addEventListener('focusin', () => bilah.classList.remove('sembunyi'));
}

// Matahari bergerak melengkung mengikuti jam kegiatan yang disorot, diketuk, atau difokus.
function pasangJadwal() {
    const matahari = situs.querySelector('#matahari');
    const butir = [...situs.querySelectorAll('.jadwal li')];
    if (!matahari || butir.length === 0) return;

    const pilih = (i) => {
        butir.forEach((b, j) => b.classList.toggle('aktif', j === i));
        const t = butir.length > 1 ? i / (butir.length - 1) : 0.5;
        const x = -120 + 240 * t;
        const y = -Math.sin(Math.PI * t) * 140 + 10;
        matahari.style.transform = `translate(${x}px, ${y}px)`;
    };

    butir.forEach((b, i) => {
        b.addEventListener('mouseenter', () => pilih(i));
        b.addEventListener('focus', () => pilih(i));
        b.addEventListener('click', () => pilih(i));
    });
    pilih(0);
}

// Judul bagian dipecah per kata untuk animasi. Pembaca layar tetap membaca judul utuh.
function pecahJudul(judul) {
    const kata = judul.textContent.trim().split(/\s+/);
    const utuh = document.createElement('span');
    const pecahan = document.createElement('span');

    utuh.className = 'sr-only';
    utuh.textContent = kata.join(' ');
    pecahan.setAttribute('aria-hidden', 'true');
    kata.forEach((k, i) => {
        const luar = document.createElement('span');
        const dalam = document.createElement('span');
        luar.className = 'kt';
        dalam.textContent = k;
        dalam.style.setProperty('--i', i);
        luar.append(dalam);
        pecahan.append(luar, i < kata.length - 1 ? ' ' : '');
    });
    judul.replaceChildren(utuh, pecahan);
}

// Blok muncul sekali saat terlihat. Anak dari [data-urut] muncul bergantian.
function pasangMuncul() {
    if (diam || !('IntersectionObserver' in window)) return;

    situs.querySelectorAll('[data-urut]').forEach((induk) => {
        const mulai = Number(induk.dataset.mulai || 0);
        [...induk.children].forEach((anak, i) => {
            if (anak.classList.contains('tombol')) return;
            anak.classList.add('m');
            anak.dataset.m = induk.dataset.urut;
            anak.style.setProperty('--d', `${mulai + i * 90}ms`);
        });
    });
    situs.querySelectorAll('.pecah').forEach(pecahJudul);

    const pengamat = new IntersectionObserver(
        (masuk) =>
            masuk.forEach((e) => {
                if (!e.isIntersecting) return;
                const el = e.target;
                el.classList.add('tampil');
                pengamat.unobserve(el);
                // Setelah muncul, kelas gerak dilepas agar efek sorot kartu kembali normal.
                if (el.classList.contains('m')) {
                    setTimeout(() => {
                        el.classList.remove('m');
                        el.style.removeProperty('--d');
                    }, 2200);
                }
            }),
        { threshold: 0.12, rootMargin: '0px 0px -6% 0px' },
    );

    situs.classList.add('siap');
    situs.querySelectorAll('.m, .pecah').forEach((el) => pengamat.observe(el));
}

if (situs) {
    if (diam) {
        situs.querySelectorAll('svg').forEach((s) => s.pauseAnimations && s.pauseAnimations());
    }
    pasangBilah();
    pasangJadwal();
    pasangMuncul();
}
