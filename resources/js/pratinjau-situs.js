/*
 * Panel Pratinjau situs di Isi Halaman dan Berita (ui-ux bagian 2). Halaman digambar server dari isian yang belum
 * disimpan, ditaruh di bingkai tanpa skrip selebar panel (tata letak ponsel), lalu bagian milik tab yang sedang dibuka diberi bingkai dan digulirkan.
 */
const JEDA = 700;

document.addEventListener('alpine:init', () => {
    window.Alpine.data('telagaPratinjauSitus', (bagian) => {
        // Disimpan di luar data Alpine: elemennya ada di dalam komponen panel, yang punya $refs sendiri.
        let wadah = null;
        let bingkai = null;

        return {
            belum: false,
            awal: null,
            tunda: null,
            urutan: 0,
            tab: null,
            terlihat: false,

            init() {
                wadah = this.$el.querySelector('.telaga-pratinjau-situs');
                bingkai = wadah.querySelector('iframe');
                this.awal = JSON.stringify(this.$wire.data);
                this.$watch('$wire.data', () => this.jadwalkan());

                new ResizeObserver(() => this.periksaTampil()).observe(wadah);

                const tab = document.querySelector('.telaga-profil-tab');

                if (tab) {
                    new MutationObserver(() => this.tabBerubah()).observe(tab, { subtree: true, attributes: true, attributeFilter: ['class'] });
                    this.tab = this.namaTab();
                }

                this.muat();
            },

        // Menggambar ulang setelah pengetikan berhenti sebentar.
            jadwalkan() {
                this.belum = JSON.stringify(this.$wire.data) !== this.awal;
                clearTimeout(this.tunda);
                this.tunda = setTimeout(() => this.muat(), JEDA);
            },

            tersimpan() {
                this.awal = JSON.stringify(this.$wire.data);
                this.belum = false;
            },

            async muat() {
                const nomor = ++this.urutan;
                const html = await this.$wire.htmlPratinjau();

                // Jawaban lama yang datang belakangan diabaikan.
                if (nomor !== this.urutan) {
                    return;
                }

                const situs = bingkai.contentDocument?.querySelector('.situs');

                if (! situs) {
                    bingkai.srcdoc = html;

                    return;
                }

                // Hanya isinya yang diganti, agar posisi gulir tidak kembali ke atas.
                situs.innerHTML = new DOMParser().parseFromString(html, 'text/html').querySelector('.situs').innerHTML;
                this.tandai(false);
            },

            siap() {
                this.tandai(true);
            },

            // Bingkai yang baru dibuka (di ponsel atau setelah disembunyikan) digulirkan ke bagiannya.
            periksaTampil() {
                const tampil = wadah.clientWidth > 0;

                if (tampil && ! this.terlihat) {
                    this.tandai(true);
                }

                this.terlihat = tampil;
            },

            namaTab() {
                return document.querySelector('.telaga-profil-tab .fi-tabs-item.fi-active .fi-tabs-item-label')?.textContent.trim() ?? null;
            },

            tabBerubah() {
                const nama = this.namaTab();

                if (nama !== this.tab) {
                    this.tab = nama;
                    this.tandai(true);
                }
            },

        // Memberi bingkai dan nama pada bagian milik tab yang dibuka, lalu menggulirkannya bila diminta.
            tandai(gulir) {
                const dokumen = bingkai.contentDocument;

                if (! dokumen?.body) {
                    return;
                }

                dokumen.querySelectorAll('[data-pratinjau-aktif]').forEach((satu) => satu.removeAttribute('data-pratinjau-aktif'));

                let pertama = null;

                Object.entries(bagian[this.tab] ?? {}).forEach(([id, nama]) => {
                    const tujuan = dokumen.querySelector(id === 'kaki' ? 'footer.kaki' : `[data-bagian="${id}"]`);

                    if (tujuan) {
                        tujuan.setAttribute('data-pratinjau-aktif', nama);
                        pertama ??= tujuan;
                    }
                });

                if (gulir && pertama) {
                    const jendela = dokumen.defaultView;
                    const kepala = dokumen.querySelector('.bilah')?.offsetHeight ?? 0;

                    jendela.scrollTo({ top: pertama.getBoundingClientRect().top + jendela.scrollY - kepala, behavior: 'smooth' });
                }
            },
        };
    });
});
