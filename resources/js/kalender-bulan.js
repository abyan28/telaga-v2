/**
 * Kalender bulanan Telaga (Task 14.19): keadaan Alpine untuk `resources/views/components/kalender-bulan.blade.php`.
 *
 * Seluruh isi satu bulan sudah dikirim server, sehingga memilih tanggal hanya mengubah `dipilih` tanpa memanggil
 * server. Pindah bulan dilakukan tombol panah lewat Livewire (`geserBulan`). Papan tombol:
 * panah kiri dan kanan pindah sehari, panah atas dan bawah pindah sepekan, Home dan End ke awal dan akhir bulan.
 */

/** Menulis angka dengan nol di depan sampai dua digit. */
function nol(angka) {
    return String(angka).padStart(2, '0');
}

/** Menggeser tanggal ISO sebanyak `hari` hari. */
function geserTanggal(iso, hari) {
    const [t, b, h] = iso.split('-').map(Number);
    const d = new Date(Date.UTC(t, b - 1, h + hari));

    return `${d.getUTCFullYear()}-${nol(d.getUTCMonth() + 1)}-${nol(d.getUTCDate())}`;
}

function daftarkan(Alpine) {
    Alpine.data('kalenderBulan', () => ({
        dipilih: null,

        /** Memilih satu tanggal dan menampilkan kartu keterangannya. */
        pilih(tanggal) {
            this.dipilih = tanggal;
        },

        /** Memindahkan fokus antar tanggal yang dapat diklik dengan tombol panah, Home, dan End. */
        papan(e) {
            const langkah = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[e.key];
            const asal = e.target.closest?.('[data-tanggal]');

            if (!asal) {
                return;
            }

            const semua = Array.from(this.$root.querySelectorAll('[data-tanggal]'));
            let tujuan = null;

            if (e.key === 'Home') {
                tujuan = semua[0];
            } else if (e.key === 'End') {
                tujuan = semua[semua.length - 1];
            } else if (langkah !== undefined) {
                let calon = asal.dataset.tanggal;

                for (let i = 0; i < 31 && !tujuan; i++) {
                    calon = geserTanggal(calon, langkah);
                    tujuan = this.$root.querySelector(`[data-tanggal="${calon}"]`);

                    if (!tujuan && calon.slice(0, 7) !== asal.dataset.tanggal.slice(0, 7)) {
                        break;
                    }
                }
            }

            if (tujuan) {
                e.preventDefault();
                tujuan.focus();
            }
        },
    }));
}

if (window.Alpine) {
    daftarkan(window.Alpine);
} else {
    document.addEventListener('alpine:init', () => daftarkan(window.Alpine));
}
