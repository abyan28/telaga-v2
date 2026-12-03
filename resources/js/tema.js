/**
 * Transisi ganti mode terang dan gelap: lingkaran membesar dari tombol (docs/ui-ux.md bagian 5).
 *
 * window.telagaGantiTema(terapkan, tombol) menjalankan `terapkan` (yang mengubah kelas `dark`)
 * di dalam View Transition. Tanpa dukungan peramban, atau saat pengguna memilih
 * "kurangi gerakan", `terapkan` dijalankan langsung tanpa animasi.
 */
window.telagaGantiTema = function (terapkan, tombol) {
    const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (typeof document.startViewTransition !== 'function' || kurangiGerak || !tombol) {
        terapkan();

        return;
    }

    const kotak = tombol.getBoundingClientRect();
    const x = kotak.left + kotak.width / 2;
    const y = kotak.top + kotak.height / 2;
    const radius = Math.hypot(Math.max(x, window.innerWidth - x), Math.max(y, window.innerHeight - y));

    const peralihan = document.startViewTransition(terapkan);

    peralihan.ready
        .then(() => {
            document.documentElement.animate(
                { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${radius}px at ${x}px ${y}px)`] },
                { duration: 550, easing: 'cubic-bezier(.4, 0, .2, 1)', pseudoElement: '::view-transition-new(root)' },
            );
        })
        .catch(() => {});
};
