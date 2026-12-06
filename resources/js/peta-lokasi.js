/**
 * Peta pemilih koordinat rumah di halaman Data Tambahan portal wali (spec 4A.3). Leaflet dibundel lewat Vite, jadi tidak
 * memuat skrip dari CDN. Hanya ubin petanya yang diambil dari OpenStreetMap, dan atribusinya tampil di peta.
 *
 * Dipakai sebagai komponen Alpine di dalam komponen Livewire: `x-data="petaLokasi({ lintang, bujur, pusat })"`; `pusat` adalah titik sekolah dari pengaturan. Mengetuk peta atau
 * menggeser pin mengisi `isian.lintang` dan `isian.bujur` di komponen Livewire (tanpa permintaan ke server sampai wali
 * menekan Simpan). Mengetik koordinat di isiannya memindahkan pin.
 */
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

/** Pusat awal peta jika halaman tidak memberi titik sekolah: tengah wilayah Indonesia. */
const PUSAT_INDONESIA = [-2.5, 118];

/** Batas koordinat yang diterima server (AturanIsianMurid), dipakai juga di sini agar pin tidak jatuh di luar Indonesia. */
const LINTANG = [-11, 6];
const BUJUR = [95, 141];

/** Pin berupa SVG satu warna, agar tidak bergantung pada berkas gambar bawaan Leaflet. */
const IKON_PIN = L.divIcon({
    className: 'peta-pin',
    html: '<svg width="32" height="40" viewBox="0 0 32 40" aria-hidden="true"><path d="M16 0C7.2 0 0 7 0 15.7 0 27.5 16 40 16 40s16-12.5 16-24.3C32 7 24.8 0 16 0Z" fill="#0f766e" stroke="#fff" stroke-width="2"/><circle cx="16" cy="15" r="5.5" fill="#fff"/></svg>',
    iconSize: [32, 40],
    iconAnchor: [16, 40],
});

/** Apakah angka koordinat berada di wilayah Indonesia. */
function diIndonesia(lintang, bujur) {
    return Number.isFinite(lintang) && Number.isFinite(bujur)
        && lintang >= LINTANG[0] && lintang <= LINTANG[1]
        && bujur >= BUJUR[0] && bujur <= BUJUR[1];
}

/** Mendaftarkan komponen Alpine `petaLokasi`. */
function daftarkan(Alpine) {
    Alpine.data('petaLokasi', (awal = {}) => ({
        peta: null,
        pin: null,
        pesan: '',
        memuat: false,

        /** Membuat peta, memasang pin jika koordinat sudah ada, dan mengikuti isian koordinat di Livewire. */
        init() {
            const lintang = Number.parseFloat(awal.lintang);
            const bujur = Number.parseFloat(awal.bujur);
            const ada = diIndonesia(lintang, bujur);

            const pusat = Array.isArray(awal.pusat) && diIndonesia(awal.pusat[0], awal.pusat[1]) ? awal.pusat : null;

            this.peta = L.map(this.$refs.peta, { scrollWheelZoom: false }).setView(ada ? [lintang, bujur] : (pusat ?? PUSAT_INDONESIA), ada || pusat ? 16 : 5);

            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
            }).addTo(this.peta);

            if (ada) {
                this.letakkanPin(lintang, bujur);
            }

            this.peta.on('click', (kejadian) => this.pilih(kejadian.latlng.lat, kejadian.latlng.lng));

            // Mengetik koordinat di isian memindahkan pin.
            const ikuti = () => {
                const a = Number.parseFloat(this.$wire.isian.lintang);
                const b = Number.parseFloat(this.$wire.isian.bujur);

                if (diIndonesia(a, b)) {
                    this.letakkanPin(a, b);
                    this.peta.setView([a, b], Math.max(this.peta.getZoom(), 15));
                }
            };

            this.$wire.$watch('isian.lintang', ikuti);
            this.$wire.$watch('isian.bujur', ikuti);
        },

        /** Memasang pin yang dapat digeser di titik itu, atau memindahkannya jika sudah ada. */
        letakkanPin(lintang, bujur) {
            if (this.pin) {
                this.pin.setLatLng([lintang, bujur]);

                return;
            }

            this.pin = L.marker([lintang, bujur], { draggable: true, icon: IKON_PIN, keyboard: true, title: 'Geser pin ke rumah Anda' }).addTo(this.peta);
            this.pin.on('dragend', () => {
                const titik = this.pin.getLatLng();
                this.pilih(titik.lat, titik.lng);
            });
        },

        /** Mengisi lintang dan bujur dari titik yang dipilih, lalu menaruh pin di sana. */
        pilih(lintang, bujur) {
            if (!diIndonesia(lintang, bujur)) {
                this.pesan = 'Titik itu di luar wilayah Indonesia. Pilih titik lain.';

                return;
            }

            this.pesan = '';
            this.letakkanPin(lintang, bujur);
            this.$wire.$set('isian.lintang', lintang.toFixed(7), false);
            this.$wire.$set('isian.bujur', bujur.toFixed(7), false);
        },

        /** Meminta lokasi perangkat lewat peramban. Pesan jelas ditampilkan jika izin ditolak atau lokasi tidak tersedia. */
        lokasiSaya() {
            if (!('geolocation' in navigator)) {
                this.pesan = 'Peramban ini tidak dapat membaca lokasi. Ketuk peta di rumah Anda.';

                return;
            }

            this.memuat = true;
            this.pesan = 'Mencari lokasi Anda...';

            navigator.geolocation.getCurrentPosition(
                (posisi) => {
                    this.memuat = false;
                    this.pilih(posisi.coords.latitude, posisi.coords.longitude);

                    if (this.pesan === '') {
                        this.peta.setView([posisi.coords.latitude, posisi.coords.longitude], 17);
                        this.pesan = 'Lokasi terisi. Geser pin jika belum tepat di rumah Anda.';
                    }
                },
                (galat) => {
                    this.memuat = false;
                    this.pesan = galat.code === galat.PERMISSION_DENIED
                        ? 'Izin lokasi ditolak. Izinkan lokasi di pengaturan peramban, atau ketuk peta di rumah Anda.'
                        : 'Lokasi belum dapat dibaca. Ketuk peta di rumah Anda.';
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 },
            );
        },
    }));
}

if (window.Alpine) {
    daftarkan(window.Alpine);
} else {
    document.addEventListener('alpine:init', () => daftarkan(window.Alpine));
}
