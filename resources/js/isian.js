/**
 * Perilaku isian bersama portal wali, formulir PPDB, dan panel staf (Task 14.4, docs/ui-ux.md bagian 4):
 * - isian angka saja: huruf dibuang sejak diketik atau ditempel (nol di depan dipertahankan);
 * - isian nominal rupiah Filament: pesan batas di peramban, tanpa spinner;
 * - isian type="number": gulir mouse tidak mengubah nilai;
 * - dropdown buatan sendiri (Alpine.data 'pilihanTelaga') untuk <x-isian.pilihan>;
 * - saran kota untuk isian Tempat Lahir (input[data-saran-kota]), dari berkas statis /data/kota.json.
 * Semuanya hanya kemudahan pengguna: server tetap memeriksa ulang.
 */

/** Menyamakan huruf besar kecil dan aksen agar pencarian "yogya" menemukan "Yogyakarta". */
function normal(teks) {
    return String(teks ?? '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
}

/** True bila isian Filament berawalan "Rp" dan bertopeng uang (nominal rupiah). */
function isianNominal(el) {
    return el instanceof HTMLInputElement
        && el.hasAttribute('x-mask:dynamic')
        && el.closest('.fi-input-wrp')?.querySelector('.fi-input-wrp-label')?.textContent.trim() === 'Rp';
}

/** True bila isian Filament hanya boleh berisi angka: inputmode numeric atau data-angka-saja, selain nominal dan number. */
function isianAngkaSaja(el) {
    return el instanceof HTMLInputElement
        && el.type !== 'number'
        && el.closest('.fi-input-wrp') !== null
        && (el.hasAttribute('data-angka-saja') || el.getAttribute('inputmode') === 'numeric')
        && ! isianNominal(el);
}

/** Pesan batas untuk isian nominal Filament (min dan max dibaca dari atribut), atau '' bila lolos. */
export function pesanNominal(el) {
    if (! isianNominal(el)) {
        return '';
    }

    const digit = el.value.replace(/\D/g, '');

    if (digit === '') {
        return '';
    }

    const rupiah = (angka) => `Rp${Number(angka).toLocaleString('id-ID')}`;

    if (el.min !== '' && Number(digit) < Number(el.min)) {
        return `Nominal minimal ${rupiah(el.min)}.`;
    }

    if (el.max !== '' && Number(digit) > Number(el.max)) {
        return `Nominal maksimal ${rupiah(el.max)}.`;
    }

    return '';
}

window.pesanNominal = pesanNominal;

/** Membuang huruf dari isian angka saja, lalu memberi tahu Livewire dan Alpine lewat peristiwa input. */
document.addEventListener('input', (event) => {
    const el = event.target;

    if (isianAngkaSaja(el) && /\D/.test(el.value)) {
        el.value = el.value.replace(/\D/g, '');
        el.dispatchEvent(new Event('input', { bubbles: true }));

        return;
    }

    if (isianNominal(el)) {
        // Dipasang sesudah penangan isian itu sendiri (yang mengosongkan pesan), sehingga pesan batas bertahan.
        el.setCustomValidity(pesanNominal(el));
    }
});

/** Gulir mouse di atas isian angka yang sedang fokus tidak boleh mengubah nilainya. */
document.addEventListener('wheel', (event) => {
    const el = document.activeElement;

    if (el instanceof HTMLInputElement && el.type === 'number' && el === event.target) {
        el.blur();
    }
}, { passive: true });

/* ------------------------------------------------------------------ */
/* Dropdown buatan sendiri untuk <x-isian.pilihan>                      */
/* ------------------------------------------------------------------ */

document.addEventListener('alpine:init', () => {
    /**
     * Dropdown yang menggantikan tampilan <select> bawaan peramban. <select> aslinya tetap ada (tersembunyi) sebagai
     * sumber nilai, sehingga wire:model, formulir biasa, dan validasi wajib berjalan seperti semula. Daftar dibaca
     * dari <option> dan disusun ulang setiap kali opsinya berubah atau Livewire selesai memperbarui halaman.
     */
    window.Alpine.data('pilihanTelaga', (opsi = {}) => ({
        wajib: Boolean(opsi.wajib),
        daftar: [],
        adaKosong: false,
        tulisanKosong: opsi.kosong ?? 'Pilih salah satu',
        batasDari: opsi.batasDari ?? null,
        pesanBatas: opsi.pesanBatas ?? '',
        nilai: '',
        teks: '',
        buka: false,
        keAtas: false,
        aktif: -1,
        cari: '',
        pesanKlien: '',
        disentuh: false,
        diubah: false,
        pengamat: null,
        lepasKait: null,
        ketikan: '',
        waktuKetikan: null,

        /** Menyiapkan daftar, mengamati perubahan opsi, dan ikut menyegarkan tampilan setelah Livewire memperbarui. */
        init() {
            this.muat();
            this.pengamat = new MutationObserver(() => this.muat());
            this.pengamat.observe(this.$refs.isian, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'label', 'selected'] });
            this.lepasKait = window.Livewire?.hook?.('commit', ({ succeed }) => {
                succeed(() => this.$nextTick(() => this.selaraskan()));
            });

            if (this.wajib) {
                this.$nextTick(() => this.periksa());
            }
        },

        /** Membersihkan pengamat saat komponen dibuang dari halaman. */
        destroy() {
            this.pengamat?.disconnect();
            if (typeof this.lepasKait === 'function') this.lepasKait();
        },

        /** Membaca ulang <option> dan <optgroup> dari <select> menjadi daftar yang mudah ditampilkan. */
        muat() {
            const hasil = [];
            let kosong = false;

            for (const o of this.$refs.isian.options) {
                if (o.value === '') {
                    kosong = true;
                    if (o.text.trim() !== '') this.tulisanKosong = o.text.trim();
                    continue;
                }

                hasil.push({
                    nilai: o.value,
                    teks: o.text.trim(),
                    kelompok: o.parentElement?.tagName === 'OPTGROUP' ? o.parentElement.label : '',
                    mati: o.disabled,
                });
            }

            this.daftar = hasil;
            this.adaKosong = kosong;
            this.selaraskan();
        },

        /** Menyamakan tulisan tombol dengan nilai <select> (nilai bisa diubah server tanpa peristiwa input). */
        selaraskan() {
            const nilai = this.$refs.isian.value;
            const dipilih = this.daftar.find((d) => d.nilai === nilai);

            this.nilai = dipilih ? nilai : '';
            this.teks = dipilih ? dipilih.teks : this.tulisanKosong;
        },

        /** True bila belum ada pilihan, sehingga tombol menampilkan petunjuk berwarna redup. */
        get kosong() {
            return this.nilai === '';
        },

        /** True bila daftar cukup panjang sehingga perlu kotak cari. */
        get perluCari() {
            return this.daftar.length > (opsi.cariMulai ?? 8);
        },

        /** Baris yang dapat dipilih (termasuk "Tidak dipilih" untuk isian opsional), sudah disaring oleh kotak cari. */
        get baris() {
            const kata = normal(this.cari);
            const hasil = [];

            if (! this.wajib && this.adaKosong && kata === '') {
                hasil.push({ nilai: '', teks: 'Tidak dipilih', kelompok: '', mati: false, khusus: true, judulBaru: false });
            }

            let kelompokTerakhir = '';

            for (const d of this.daftar) {
                if (kata !== '' && ! normal(d.teks).includes(kata)) continue;

                hasil.push({ ...d, khusus: false, judulBaru: d.kelompok !== '' && d.kelompok !== kelompokTerakhir });
                kelompokTerakhir = d.kelompok;
            }

            return hasil;
        },

        /** Membuka daftar, menyorot pilihan sekarang, dan memindahkan fokus ke kotak cari atau daftar. */
        bukaDaftar() {
            if (this.buka || this.$refs.tombol.matches(':disabled')) return;

            this.cari = '';
            this.buka = true;
            this.diubah = true;
            const sekarang = this.baris.findIndex((b) => b.nilai === this.nilai && ! (b.khusus && this.nilai !== ''));
            this.aktif = sekarang >= 0 ? sekarang : this.baris.findIndex((b) => ! b.mati);

            this.$nextTick(() => {
                this.posisi();
                (this.perluCari ? this.$refs.cari : this.$refs.panel)?.focus({ preventScroll: true });
                this.gulirKeAktif();
            });
        },

        /** Menutup daftar. Fokus dikembalikan ke tombol bila diminta (Escape, pilihan, atau Tab keluar). */
        tutup(kembali = false) {
            if (! this.buka) return;

            this.buka = false;
            this.aktif = -1;
            this.disentuh = true;
            this.periksa();
            if (kembali) this.$refs.tombol.focus({ preventScroll: true });
        },

        /** Membuka ke atas bila ruang di bawah kotak tidak cukup dan di atas lebih lega. */
        posisi() {
            const kotak = this.$refs.tombol.getBoundingClientRect();
            const tinggi = Math.min(this.$refs.panel.scrollHeight, 288) + 8;
            const bawah = window.innerHeight - kotak.bottom;

            this.keAtas = bawah < tinggi && kotak.top > bawah;
            this.$nextTick(() => this.$refs.panel.scrollIntoView({ block: 'nearest' }));
        },

        /** Menggulir daftar agar baris yang disorot terlihat. */
        gulirKeAktif() {
            this.$refs.panel?.querySelector('[data-aktif="true"]')?.scrollIntoView({ block: 'nearest' });
        },

        /** Memilih satu baris: nilainya ditulis ke <select> dan peristiwanya diteruskan agar Livewire ikut tahu. */
        pilih(baris) {
            if (! baris || baris.mati) return;

            const el = this.$refs.isian;
            el.value = baris.nilai;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
            window.dispatchEvent(new CustomEvent('isian-pilihan-berubah', { detail: { id: el.id } }));
            this.selaraskan();
            this.tutup(true);
        },

        /** Menggeser sorotan ke baris berikutnya (arah 1) atau sebelumnya (-1) yang tidak dinonaktifkan. */
        gerak(arah) {
            const jumlah = this.baris.length;
            if (jumlah === 0) return;

            let i = this.aktif;
            for (let n = 0; n < jumlah; n++) {
                i = (i + arah + jumlah) % jumlah;
                if (! this.baris[i].mati) break;
            }

            this.aktif = i;
            this.$nextTick(() => this.gulirKeAktif());
        },

        /** Papan ketik pada tombol: panah, Enter, dan spasi membuka daftar; huruf melompat ke pilihan yang diawali huruf itu. */
        saatTombol(event) {
            if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(event.key)) {
                event.preventDefault();
                this.bukaDaftar();

                return;
            }

            if (event.key.length === 1 && ! event.ctrlKey && ! event.metaKey && ! event.altKey) {
                this.lompatHuruf(event.key);
            }
        },

        /** Papan ketik di dalam daftar: panah, Home, End, Enter, Escape, dan Tab. */
        saatDaftar(event) {
            const tombol = event.key;

            if (tombol === 'ArrowDown' || tombol === 'ArrowUp') {
                event.preventDefault();
                this.gerak(tombol === 'ArrowDown' ? 1 : -1);
            } else if (tombol === 'Home' || tombol === 'End') {
                if (event.target === this.$refs.cari) return;
                event.preventDefault();
                this.aktif = tombol === 'Home' ? 0 : this.baris.length - 1;
                this.gulirKeAktif();
            } else if (tombol === 'Enter') {
                event.preventDefault();
                this.pilih(this.baris[this.aktif]);
            } else if (tombol === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                this.tutup(true);
            } else if (tombol === 'Tab') {
                this.tutup(false);
            } else if (tombol.length === 1 && event.target !== this.$refs.cari && ! event.ctrlKey && ! event.metaKey && ! event.altKey) {
                this.lompatHuruf(tombol);
            }
        },

        /** Melompat ke pilihan pertama yang diawali ketikan terakhir (dikumpulkan selama 0,7 detik). */
        lompatHuruf(huruf) {
            clearTimeout(this.waktuKetikan);
            this.ketikan += normal(huruf);
            this.waktuKetikan = setTimeout(() => { this.ketikan = ''; }, 700);

            const i = this.baris.findIndex((b) => ! b.mati && ! b.khusus && normal(b.teks).startsWith(this.ketikan));
            if (i < 0) return;

            if (this.buka) {
                this.aktif = i;
                this.gulirKeAktif();
            } else {
                this.pilih(this.baris[i]);
            }
        },

        /** Pemeriksaan wajib di peramban: pesan Indonesia dan penahan pengiriman formulir. */
        periksa() {
            const el = this.$refs.isian;
            el.setCustomValidity('');
            this.pesanKlien = (window.pesanBawaanPeramban?.(el) ?? '') || this.pesanBatasan();
            el.setCustomValidity(this.pesanKlien);
        },

        /**
         * Pesan bila nilai pilihan ini melebihi isian lain ditambah satu (Anak Ke paling besar Jumlah Saudara + 1,
         * Task 14.15), atau '' bila lolos atau salah satunya masih kosong.
         */
        pesanBatasan() {
            if (! this.batasDari) return '';

            const lain = document.getElementById(this.batasDari);
            const dasar = lain?.value ?? '';
            const nilai = this.$refs.isian.value;

            if (dasar === '' || nilai === '' || Number(nilai) <= Number(dasar) + 1) return '';

            return this.pesanBatas.replace(':maks', Number(dasar) + 1).replace(':dasar', dasar);
        },
    }));
});

/* ------------------------------------------------------------------ */
/* Saran kota untuk isian Tempat Lahir                                  */
/* ------------------------------------------------------------------ */

let daftarKota = null;

/** Memuat berkas statis daftar kota sekali saja; peramban menyimpannya sehingga kunjungan berikutnya tanpa unduhan. */
function muatKota() {
    daftarKota ??= fetch('/data/kota.json', { headers: { Accept: 'application/json' } })
        .then((jawaban) => (jawaban.ok ? jawaban.json() : []))
        .catch(() => []);

    return daftarKota;
}

const saran = {
    panel: null,
    isian: null,
    hasil: [],
    aktif: -1,
};

/** Membuat panel saran (sekali) di <body>, agar tidak terpotong dialog atau kartu yang menggulir. */
function panelSaran() {
    if (saran.panel) return saran.panel;

    const panel = document.createElement('ul');
    panel.className = 'telaga-pil-panel telaga-saran';
    panel.setAttribute('role', 'listbox');
    panel.id = 'saran-tempat-lahir';
    panel.hidden = true;
    // mousedown dicegah agar fokus tetap di isian (dialog Filament menjebak fokus di dalamnya).
    panel.addEventListener('mousedown', (event) => {
        event.preventDefault();
        const baris = event.target.closest('[data-kota]');
        if (baris) pilihSaran(baris.dataset.kota);
    });
    document.body.appendChild(panel);
    saran.panel = panel;

    return panel;
}

/** Menaruh panel tepat di bawah isian (atau di atasnya bila ruang bawah sempit), selebar isian. */
function letakkanSaran() {
    const { panel, isian } = saran;
    if (! panel || ! isian || panel.hidden) return;

    const kotak = isian.getBoundingClientRect();
    const tinggi = Math.min(panel.scrollHeight, 256) + 8;
    const bawah = window.innerHeight - kotak.bottom;
    const keAtas = bawah < tinggi && kotak.top > bawah;

    panel.style.left = `${kotak.left}px`;
    panel.style.width = `${kotak.width}px`;
    panel.style.top = keAtas ? 'auto' : `${kotak.bottom + 4}px`;
    panel.style.bottom = keAtas ? `${window.innerHeight - kotak.top + 4}px` : 'auto';
}

/** Menutup panel saran dan melepas isian yang sedang dilayani. */
function tutupSaran() {
    if (! saran.panel) return;

    saran.panel.hidden = true;
    saran.aktif = -1;
    saran.isian?.setAttribute('aria-expanded', 'false');
    saran.isian?.removeAttribute('aria-activedescendant');
}

/** Menulis kota pilihan ke isian dan memberi tahu Livewire lewat peristiwa input. */
function pilihSaran(kota) {
    const isian = saran.isian;
    if (! isian) return;

    isian.value = kota;
    isian.dispatchEvent(new Event('input', { bubbles: true }));
    isian.dispatchEvent(new Event('change', { bubbles: true }));
    tutupSaran();
}

/** Menyusun daftar saran dari ketikan: yang diawali ketikan lebih dulu, lalu yang memuatnya, paling banyak 60. */
async function tampilkanSaran(isian) {
    const kata = normal(isian.value);
    const semua = await muatKota();
    const awal = [];
    const memuat = [];

    for (const kota of semua) {
        const n = normal(kota);

        if (kata === '' || n.startsWith(kata)) awal.push(kota);
        else if (n.includes(kata)) memuat.push(kota);
    }

    saran.isian = isian;
    saran.hasil = [...awal, ...memuat].slice(0, 60);
    saran.aktif = -1;

    const panel = panelSaran();

    if (saran.hasil.length === 0 || (saran.hasil.length === 1 && saran.hasil[0] === isian.value)) {
        tutupSaran();

        return;
    }

    panel.replaceChildren(...saran.hasil.map((kota, i) => {
        const baris = document.createElement('li');
        baris.id = `saran-tempat-lahir-${i}`;
        baris.dataset.kota = kota;
        baris.setAttribute('role', 'option');
        baris.className = 'telaga-pil-opsi';
        baris.textContent = kota;

        return baris;
    }));
    panel.hidden = false;
    isian.setAttribute('aria-expanded', 'true');
    isian.setAttribute('aria-controls', panel.id);
    letakkanSaran();
}

/** Menyorot baris saran ke-i dan menggulirnya ke terlihat. */
function sorotSaran(i) {
    saran.aktif = i;
    [...saran.panel.children].forEach((baris, n) => baris.setAttribute('data-aktif', String(n === i)));
    const baris = saran.panel.children[i];

    if (baris) {
        saran.isian.setAttribute('aria-activedescendant', baris.id);
        baris.scrollIntoView({ block: 'nearest' });
    }
}

document.addEventListener('focusin', (event) => {
    const el = event.target;

    if (el instanceof HTMLInputElement && el.hasAttribute('data-saran-kota')) {
        el.setAttribute('role', 'combobox');
        el.setAttribute('aria-autocomplete', 'list');
        el.setAttribute('autocomplete', 'off');
        muatKota();
    }
});

document.addEventListener('input', (event) => {
    const el = event.target;

    if (el instanceof HTMLInputElement && el.hasAttribute('data-saran-kota') && document.activeElement === el) {
        tampilkanSaran(el);
    }
});

document.addEventListener('keydown', (event) => {
    const el = event.target;

    if (! (el instanceof HTMLInputElement) || ! el.hasAttribute('data-saran-kota')) return;

    const terbuka = saran.panel && ! saran.panel.hidden && saran.isian === el;

    if (event.key === 'ArrowDown') {
        event.preventDefault();

        if (! terbuka) {
            tampilkanSaran(el).then(() => sorotSaran(0));
        } else {
            sorotSaran((saran.aktif + 1) % saran.hasil.length);
        }
    } else if (terbuka && event.key === 'ArrowUp') {
        event.preventDefault();
        sorotSaran((saran.aktif - 1 + saran.hasil.length) % saran.hasil.length);
    } else if (terbuka && event.key === 'Enter' && saran.aktif >= 0) {
        event.preventDefault();
        pilihSaran(saran.hasil[saran.aktif]);
    } else if (terbuka && event.key === 'Escape') {
        event.stopPropagation();
        tutupSaran();
    } else if (terbuka && event.key === 'Tab') {
        tutupSaran();
    }
}, true);

document.addEventListener('focusout', (event) => {
    if (event.target === saran.isian) tutupSaran();
});

window.addEventListener('resize', letakkanSaran);
window.addEventListener('scroll', letakkanSaran, true);
