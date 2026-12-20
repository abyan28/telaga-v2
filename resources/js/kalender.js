/**
 * Kalender Telaga (Task 14.3): satu pemilih tanggal untuk panel staf, portal wali, dan formulir PPDB.
 *
 * Dipasang lewat `x-data="kalenderTelaga({...})"` oleh `App\Filament\Forms\DatePicker` (panel staf) dan komponen
 * `x-isian.tanggal` (portal dan PPDB), sehingga tampilan dan perilakunya sama di ketiga tempat.
 * - Tanggal dapat diketik `dd/mm/yyyy` (garis miring muncul sendiri) atau dipilih dari kalender.
 * - Bulan dan tahun berupa pilihan, hari di luar batas diredam, dan ada pintasan Hari ini dan Hapus.
 * - Di layar sempit (di bawah 640 px) kalender muncul sebagai lembar dari bawah.
 * - Tanggal selesai dibatasi tanggal mulai langsung di peramban (`tidakSebelum`), tanpa kirim data ke server.
 * Nilai yang disimpan selalu berformat ISO (yyyy-mm-dd). Server tetap memeriksa ulang semua aturan.
 */

const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const HARI = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const HARI_PENUH = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

/** Menulis angka dengan nol di depan sampai selebar `lebar`. */
function nol(angka, lebar = 2) {
    return String(angka).padStart(lebar, '0');
}

/** Menyusun tanggal ISO dari tahun, bulan (1 sampai 12), dan hari. */
function susunIso(tahun, bulan, hari) {
    return `${nol(tahun, 4)}-${nol(bulan)}-${nol(hari)}`;
}

/** Membaca tanggal ISO menjadi {tahun, bulan, hari}, atau null bila bukan tanggal yang ada di kalender. */
function uraiIso(iso) {
    const cocok = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(iso ?? ''));

    if (!cocok) {
        return null;
    }

    const [tahun, bulan, hari] = [Number(cocok[1]), Number(cocok[2]), Number(cocok[3])];
    const t = new Date(Date.UTC(tahun, bulan - 1, hari));

    if (t.getUTCFullYear() !== tahun || t.getUTCMonth() !== bulan - 1 || t.getUTCDate() !== hari) {
        return null;
    }

    return { tahun, bulan, hari };
}

/** Mengubah 2027-03-05 menjadi 05/03/2027. */
function tampilkan(iso) {
    const u = uraiIso(iso);

    return u ? `${nol(u.hari)}/${nol(u.bulan)}/${nol(u.tahun, 4)}` : '';
}

/** Membaca teks dd/mm/yyyy menjadi ISO. Mengembalikan null bila belum lengkap atau bukan tanggal yang ada. */
function uraiTeks(teks) {
    const cocok = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(String(teks ?? '').trim());

    if (!cocok) {
        return null;
    }

    const iso = susunIso(Number(cocok[3]), Number(cocok[2]), Number(cocok[1]));

    return uraiIso(iso) ? iso : null;
}

/** Tanggal hari ini (zona waktu peramban) dalam format ISO. */
function hariIniIso() {
    const d = new Date();

    return susunIso(d.getFullYear(), d.getMonth() + 1, d.getDate());
}

/** Menggeser tanggal ISO sebanyak `hari` hari. */
function geserHari(iso, hari) {
    const u = uraiIso(iso);
    const t = new Date(Date.UTC(u.tahun, u.bulan - 1, u.hari + hari));

    return susunIso(t.getUTCFullYear(), t.getUTCMonth() + 1, t.getUTCDate());
}

/** Menggeser tanggal ISO sebanyak `bulan` bulan; hari dipangkas ke akhir bulan tujuan (31 Maret menjadi 28 Februari). */
function geserBulan(iso, bulan) {
    const u = uraiIso(iso);
    const tujuan = new Date(Date.UTC(u.tahun, u.bulan - 1 + bulan, 1));
    const akhir = new Date(Date.UTC(tujuan.getUTCFullYear(), tujuan.getUTCMonth() + 1, 0)).getUTCDate();

    return susunIso(tujuan.getUTCFullYear(), tujuan.getUTCMonth() + 1, Math.min(u.hari, akhir));
}

/** Nomor hari dalam pekan yang dimulai Senin (0 sampai 6). */
function hariPekan(iso) {
    const u = uraiIso(iso);

    return (new Date(Date.UTC(u.tahun, u.bulan - 1, u.hari)).getUTCDay() + 6) % 7;
}

function daftarkan(Alpine) {
    Alpine.data('kalenderTelaga', (opsi = {}) => ({
        // Nilai ISO; terhubung ke Livewire lewat entangle bila ada, selain itu nilai biasa.
        state: opsi.state ?? opsi.nilai ?? '',
        min: opsi.min ?? null,
        max: opsi.max ?? null,
        tidakSebelum: opsi.tidakSebelum ?? null,
        jalur: opsi.jalur ?? null,
        mulaiLokal: undefined,
        nonaktif: opsi.nonaktif ?? [],
        wajib: Boolean(opsi.wajib),
        bacaSaja: Boolean(opsi.bacaSaja),
        teks: '',
        pesan: '',
        disentuh: false,
        buka: false,
        lembar: false,
        keAtas: false,
        bulan: 1,
        tahun: 2000,
        fokus: null,
        dariDalam: false,
        namaBulan: BULAN,
        namaHari: HARI,
        namaHariPenuh: HARI_PENUH,

        /** Menyiapkan tampilan awal, pantauan nilai dari luar, dan pantauan tanggal mulai. */
        init() {
            this.lembar = window.matchMedia('(max-width: 639px)').matches;
            this.selaraskan();

            this.$watch('state', () => {
                if (this.dariDalam) {
                    return;
                }

                this.selaraskan();
                this.periksa();
            });

            if (this.tidakSebelum && this.$wire) {
                // Nilai dari server atau Livewire menggantikan nilai kiriman langsung dari kalender tanggal mulai.
                this.$wire.$watch(this.tidakSebelum, () => {
                    this.mulaiLokal = undefined;
                    this.periksa();
                });
            }

            this.$nextTick(() => this.periksa());
        },

        /** Nilai tersimpan sebagai yyyy-mm-dd saja (Livewire kadang mengirim tanggal dengan jam, misalnya 2026-12-21 00:00:00). */
        get nilaiIso() {
            return uraiIso(this.state) ? String(this.state).slice(0, 10) : '';
        },

        /** Mengisi kotak teks dari nilai yang tersimpan. */
        selaraskan() {
            this.teks = this.state ? tampilkan(this.state) : '';
        },

        /** Tanggal mulai saat ini: kiriman langsung dari kalender mulai, atau nilai Livewire di peramban (tanpa ke server). */
        get batasAwal() {
            if (this.mulaiLokal !== undefined) {
                return this.mulaiLokal || null;
            }

            const nilai = this.tidakSebelum && this.$wire ? this.$wire.$get(this.tidakSebelum) : null;

            return uraiIso(nilai) ? String(nilai).slice(0, 10) : null;
        },

        /** Batas paling awal yang berlaku: batas tetap atau tanggal mulai, mana yang lebih akhir. */
        get batasMin() {
            return [this.min, this.batasAwal].filter(Boolean).sort().pop() ?? null;
        },

        /** Menulis nilai dari dalam komponen tanpa memicu penyelarasan ulang kotak teks, lalu mengabari kalender lain. */
        tulis(nilai) {
            this.dariDalam = true;
            this.state = nilai;
            this.$nextTick(() => {
                this.dariDalam = false;
            });

            if (this.jalur) {
                window.dispatchEvent(new CustomEvent('kalender-berubah', { detail: { jalur: this.jalur, nilai } }));
            }
        },

        /** Kalender lain berubah. Bila itu tanggal mulai milik kalender ini dan tanggal ini jadi lebih awal darinya, dikosongkan. */
        saatKalenderLain(detail) {
            if (!this.tidakSebelum || detail.jalur !== this.tidakSebelum) {
                return;
            }

            this.mulaiLokal = detail.nilai || null;

            if (this.nilaiIso && this.mulaiLokal && this.nilaiIso < this.mulaiLokal) {
                this.tulis('');
                this.teks = '';
            }

            this.periksa();
        },

        /** Apakah tanggal tidak boleh dipilih (di luar batas atau dinonaktifkan). */
        mati(iso) {
            return Boolean((this.batasMin && iso < this.batasMin) || (this.max && iso > this.max) || this.nonaktif.includes(iso));
        },

        /** Memeriksa isi kotak teks dan memasang pesan galat berbahasa Indonesia. */
        periksa() {
            const el = this.$refs.teks;
            const t = this.teks.trim();
            let pesan = '';

            if (t === '') {
                if (this.wajib) {
                    pesan = 'Wajib diisi.';
                }
            } else {
                const iso = uraiTeks(t);

                if (iso === null) {
                    pesan = /^\d{2}\/\d{2}\/\d{4}$/.test(t) ? 'Tanggal tidak ada di kalender.' : 'Format tanggal harus dd/mm/yyyy.';
                } else if (this.batasMin && iso < this.batasMin) {
                    pesan = `Tanggal tidak boleh sebelum ${tampilkan(this.batasMin)}.`;
                } else if (this.max && iso > this.max) {
                    pesan = `Tanggal tidak boleh setelah ${tampilkan(this.max)}.`;
                } else if (this.nonaktif.includes(iso)) {
                    pesan = 'Tanggal ini tidak dapat dipilih.';
                }
            }

            this.pesan = pesan;
            el?.setCustomValidity(pesan);
        },

        /** Mengetik: hanya angka, garis miring muncul sendiri, dan nilai tersimpan hanya bila tanggalnya sah. */
        saatDiketik(kejadian) {
            const menghapus = String(kejadian.inputType ?? '').startsWith('delete');
            const angka = kejadian.target.value.replace(/\D/g, '').slice(0, 8);
            let hasil = angka.slice(0, 2);

            if (angka.length > 2) {
                hasil += `/${angka.slice(2, 4)}`;
            } else if (angka.length === 2 && !menghapus) {
                hasil += '/';
            }

            if (angka.length > 4) {
                hasil += `/${angka.slice(4)}`;
            } else if (angka.length === 4 && !menghapus) {
                hasil += '/';
            }

            this.teks = hasil;
            kejadian.target.value = hasil;
            this.periksa();

            const iso = uraiTeks(hasil);

            this.tulis(iso !== null && this.pesan === '' ? iso : '');

            if (iso !== null && this.pesan === '') {
                this.sorot(iso);
            }
        },

        /** Meninggalkan kotak teks: pesan mulai tampil. */
        saatKeluar() {
            this.disentuh = true;
            this.periksa();
        },

        /** Pintasan papan ketik di kotak teks: panah bawah membuka kalender. */
        saatTombol(kejadian) {
            if (kejadian.key === 'ArrowDown' && !this.bacaSaja) {
                kejadian.preventDefault();
                this.bukaPanel(true);
            }

            if (kejadian.key === 'Escape' && this.buka) {
                kejadian.preventDefault();
                kejadian.stopPropagation();
                this.tutup();
            }
        },

        /** Memutar tampilan kalender ke bulan tanggal tertentu. */
        sorot(iso) {
            const u = uraiIso(iso);

            if (u) {
                this.bulan = u.bulan;
                this.tahun = u.tahun;
            }

            this.fokus = iso;
        },

        /** Daftar tahun yang dapat dipilih, mengikuti batas bila ada. */
        get daftarTahun() {
            const sekarang = new Date().getFullYear();
            const dari = this.batasMin ? uraiIso(this.batasMin).tahun : sekarang - 100;
            const sampai = this.max ? uraiIso(this.max).tahun : sekarang + 15;
            const hasil = [];

            for (let t = Math.max(dari, 1900); t <= Math.max(sampai, dari); t++) {
                hasil.push(t);
            }

            if (!hasil.includes(this.tahun)) {
                hasil.push(this.tahun);
                hasil.sort((a, b) => a - b);
            }

            return hasil;
        },

        /** 42 sel kalender (enam pekan mulai Senin) untuk bulan dan tahun yang sedang ditampilkan. */
        get sel() {
            const awal = susunIso(this.tahun, this.bulan, 1);
            const mulai = geserHari(awal, -hariPekan(awal));
            const hariIni = hariIniIso();
            const hasil = [];

            for (let i = 0; i < 42; i++) {
                const iso = geserHari(mulai, i);
                const u = uraiIso(iso);

                hasil.push({
                    iso,
                    hari: u.hari,
                    luar: u.bulan !== this.bulan,
                    mati: this.mati(iso),
                    dipilih: iso === this.nilaiIso,
                    ini: iso === hariIni,
                    fokus: iso === (this.fokus || this.nilaiIso || hariIni),
                    label: `${HARI_PENUH[hariPekan(iso)]}, ${u.hari} ${BULAN[u.bulan - 1]} ${u.tahun}`,
                });
            }

            return hasil;
        },

        /** Membuka kalender. `denganPapanKetik` memindahkan fokus ke hari yang disorot. */
        bukaPanel(denganPapanKetik = false) {
            if (this.bacaSaja) {
                return;
            }

            this.lembar = window.matchMedia('(max-width: 639px)').matches;

            const hariIni = hariIniIso();
            let awal = this.nilaiIso || hariIni;

            if (this.batasMin && awal < this.batasMin) awal = this.batasMin;
            if (this.max && awal > this.max) awal = this.max;

            this.sorot(awal);

            const r = this.$refs.teks.getBoundingClientRect();

            this.keAtas = !this.lembar && window.innerHeight - r.bottom < 380 && r.top > 380;
            this.buka = true;

            this.$nextTick(() => {
                if (denganPapanKetik || this.lembar) {
                    this.fokusHari();
                }
            });
        },

        /** Membuka bila tertutup, menutup bila terbuka (tombol ikon kalender). */
        gantiPanel() {
            if (this.buka) {
                this.tutup();
            } else {
                this.bukaPanel(false);
            }
        },

        /** Menutup kalender. `kembaliKeTeks` mengembalikan fokus ke kotak teks (bukan di layar sentuh). */
        tutup(kembaliKeTeks = false) {
            if (!this.buka) {
                return;
            }

            this.buka = false;
            this.disentuh = true;
            this.periksa();

            if (kembaliKeTeks && !this.lembar) {
                this.$refs.teks.focus();
            }
        },

        /** Memindahkan fokus papan ketik ke tombol hari yang disorot. Menunggu panel tampil dan sel selesai digambar (ulang sampai delapan kali). */
        fokusHari(percobaan = 0) {
            const tombol = this.$refs.panel?.querySelector('[data-hari][tabindex="0"]');

            tombol?.focus({ preventScroll: true });

            if (document.activeElement !== tombol && percobaan < 8) {
                requestAnimationFrame(() => this.fokusHari(percobaan + 1));
            }
        },

        /** Memilih tanggal. Hari yang diredam diabaikan. */
        pilih(iso) {
            if (this.mati(iso)) {
                return;
            }

            this.tulis(iso);
            this.teks = tampilkan(iso);
            this.disentuh = true;
            this.periksa();
            this.tutup(true);
            this.$refs.teks.dispatchEvent(new Event('change', { bubbles: true }));
        },

        /** Pintasan Hari ini: memilih tanggal hari ini bila boleh. */
        pilihHariIni() {
            const iso = hariIniIso();

            if (this.mati(iso)) {
                this.sorot(iso);

                return;
            }

            this.pilih(iso);
        },

        /** Pintasan Hapus: mengosongkan tanggal. */
        hapus() {
            this.tulis('');
            this.teks = '';
            this.disentuh = true;
            this.periksa();
            this.tutup(true);
            this.$refs.teks.dispatchEvent(new Event('change', { bubbles: true }));
        },

        /** Bulan sebelumnya atau sesudahnya (panah di kepala kalender). */
        geser(arah) {
            const baru = geserBulan(susunIso(this.tahun, this.bulan, 1), arah);

            this.bulan = uraiIso(baru).bulan;
            this.tahun = uraiIso(baru).tahun;
        },

        /** Panah bulan sebelumnya dimatikan bila seluruh bulan itu di luar batas. */
        get bisaMundur() {
            return !this.batasMin || susunIso(this.tahun, this.bulan, 1) > this.batasMin;
        },

        /** Panah bulan sesudahnya dimatikan bila seluruh bulan itu di luar batas. */
        get bisaMaju() {
            if (!this.max) {
                return true;
            }

            return geserBulan(susunIso(this.tahun, this.bulan, 1), 1) <= this.max;
        },

        /** Papan ketik di dalam kalender: panah, Home, End, PageUp, PageDown, Enter, dan Escape. */
        saatTombolKalender(kejadian) {
            const dasar = this.fokus || this.nilaiIso || hariIniIso();
            let tujuan = null;

            switch (kejadian.key) {
                case 'ArrowLeft': tujuan = geserHari(dasar, -1); break;
                case 'ArrowRight': tujuan = geserHari(dasar, 1); break;
                case 'ArrowUp': tujuan = geserHari(dasar, -7); break;
                case 'ArrowDown': tujuan = geserHari(dasar, 7); break;
                case 'Home': tujuan = geserHari(dasar, -hariPekan(dasar)); break;
                case 'End': tujuan = geserHari(dasar, 6 - hariPekan(dasar)); break;
                case 'PageUp': tujuan = geserBulan(dasar, kejadian.shiftKey ? -12 : -1); break;
                case 'PageDown': tujuan = geserBulan(dasar, kejadian.shiftKey ? 12 : 1); break;
                case 'Escape':
                    kejadian.preventDefault();
                    kejadian.stopPropagation();
                    this.tutup(true);

                    return;
                default:
                    return;
            }

            kejadian.preventDefault();
            this.sorot(tujuan);
            this.$nextTick(() => this.fokusHari());
        },

        /** Fokus keluar dari seluruh komponen (Tab): kalender menutup. */
        saatFokusKeluar(kejadian) {
            const tujuan = kejadian.relatedTarget;

            if (this.buka && tujuan && !this.$root.contains(tujuan)) {
                this.tutup();
            }
        },
    }));
}

if (window.Alpine) {
    daftarkan(window.Alpine);
} else {
    document.addEventListener('alpine:init', () => daftarkan(window.Alpine));
}
