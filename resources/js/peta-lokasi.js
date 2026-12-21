/**
 * Peta pemilih koordinat: rumah murid di Data Tambahan portal wali (spec 4A.3), serta titik absen, lokasi peta situs, dan
 * koordinat rumah murid di panel staf (Task 14.18). Leaflet dibundel lewat Vite, jadi tidak memuat skrip dari CDN. Hanya
 * ubin petanya yang diambil dari OpenStreetMap, dan atribusinya tampil di peta.
 *
 * Dipakai sebagai komponen Alpine di dalam komponen Livewire: `x-data="petaLokasi({ lintang, bujur, pusat })"`; `pusat` adalah
 * titik sekolah dari pengaturan. Mengetuk peta atau menggeser pin mengisi lintang dan bujur di komponen Livewire (tanpa
 * permintaan ke server sampai Simpan ditekan). Mengetik koordinat di isiannya memindahkan pin. Pilihan lain:
 * - `jalur`: nama properti Livewire, bawaannya `{ lintang: 'isian.lintang', bujur: 'isian.bujur', radius: null }`; jalur
 *   `radius` (meter) menggambar lingkaran di sekitar pin;
 * - `batas`: rentang yang diterima, bawaannya wilayah Indonesia;
 * - `judulPin`: nama pin untuk pembaca layar;
 * - `tujuan`: tempat yang dipilih, dipakai di pesan (bawaannya "rumah Anda").
 */
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

/** Jalur isian Livewire bawaan (portal wali). */
const JALUR_BAWAAN = { lintang: 'isian.lintang', bujur: 'isian.bujur', radius: null };

/** Pusat awal peta jika halaman tidak memberi titik sekolah: tengah wilayah Indonesia. */
const PUSAT_INDONESIA = [-2.5, 118];

/** Batas koordinat bawaan yang diterima server (AturanIsianMurid), agar pin tidak jatuh di luar Indonesia. */
const BATAS_BAWAAN = { lintang: [-11, 6], bujur: [95, 141] };

/** Pin berupa SVG satu warna, agar tidak bergantung pada berkas gambar bawaan Leaflet. */
const IKON_PIN = L.divIcon({
    className: 'peta-pin',
    html: '<svg width="32" height="40" viewBox="0 0 32 40" aria-hidden="true"><path d="M16 0C7.2 0 0 7 0 15.7 0 27.5 16 40 16 40s16-12.5 16-24.3C32 7 24.8 0 16 0Z" fill="#0f766e" stroke="#fff" stroke-width="2"/><circle cx="16" cy="15" r="5.5" fill="#fff"/></svg>',
    iconSize: [32, 40],
    iconAnchor: [16, 40],
});

/** Apakah angka koordinat berada dalam batas yang diterima. */
function dalamBatas(lintang, bujur, batas) {
    return Number.isFinite(lintang) && Number.isFinite(bujur)
        && lintang >= batas.lintang[0] && lintang <= batas.lintang[1]
        && bujur >= batas.bujur[0] && bujur <= batas.bujur[1];
}

/** Mendaftarkan komponen Alpine `petaLokasi`. */
function daftarkan(Alpine) {
    Alpine.data('petaLokasi', (awal = {}) => ({
        peta: null,
        pin: null,
        lingkaran: null,
        pesan: '',
        memuat: false,
        jalur: { ...JALUR_BAWAAN, ...(awal.jalur ?? {}) },
        batas: { ...BATAS_BAWAAN, ...(awal.batas ?? {}) },
        tujuan: awal.tujuan ?? 'rumah Anda',

        /** Membuat peta, memasang pin jika koordinat sudah ada, dan mengikuti isian koordinat di Livewire. */
        init() {
            // Nilai awal dari halaman (portal wali), atau dibaca dari isian formulir Livewire bila tidak diberikan (panel staf).
            const lintang = Number.parseFloat(awal.lintang ?? this.$wire.$get(this.jalur.lintang));
            const bujur = Number.parseFloat(awal.bujur ?? this.$wire.$get(this.jalur.bujur));
            const ada = dalamBatas(lintang, bujur, this.batas);

            const pusat = Array.isArray(awal.pusat) && dalamBatas(awal.pusat[0], awal.pusat[1], this.batas) ? awal.pusat : null;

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
                const a = Number.parseFloat(this.$wire.$get(this.jalur.lintang));
                const b = Number.parseFloat(this.$wire.$get(this.jalur.bujur));

                if (dalamBatas(a, b, this.batas)) {
                    this.letakkanPin(a, b);
                    this.peta.setView([a, b], Math.max(this.peta.getZoom(), 15));
                }
            };

            this.$wire.$watch(this.jalur.lintang, ikuti);
            this.$wire.$watch(this.jalur.bujur, ikuti);

            if (this.jalur.radius) {
                this.$wire.$watch(this.jalur.radius, () => this.gambarLingkaran(true));
            }

            // Peta di dalam tab atau jendela yang baru dibuka berukuran nol sampai terlihat, jadi ukurannya dihitung ulang.
            new ResizeObserver(() => this.peta.invalidateSize()).observe(this.$refs.peta);
        },

        /** Menggambar atau memperbarui lingkaran radius di sekitar pin; `sesuaikan` memuat seluruh lingkaran di layar. */
        gambarLingkaran(sesuaikan = false) {
            const radius = Number.parseFloat(this.$wire.$get(this.jalur.radius));

            if (! this.pin || ! Number.isFinite(radius) || radius <= 0) {
                this.lingkaran?.remove();
                this.lingkaran = null;

                return;
            }

            const titik = this.pin.getLatLng();

            if (this.lingkaran) {
                this.lingkaran.setLatLng(titik).setRadius(radius);
            } else {
                this.lingkaran = L.circle(titik, { radius, color: '#0f766e', weight: 2, fillColor: '#0f766e', fillOpacity: 0.15 }).addTo(this.peta);
            }

            if (sesuaikan) {
                this.peta.fitBounds(this.lingkaran.getBounds(), { maxZoom: 19, padding: [16, 16] });
            }
        },

        /** Memasang pin yang dapat digeser di titik itu, atau memindahkannya jika sudah ada. */
        letakkanPin(lintang, bujur) {
            if (this.pin) {
                this.pin.setLatLng([lintang, bujur]);
            } else {
                this.pin = L.marker([lintang, bujur], { draggable: true, icon: IKON_PIN, keyboard: true, title: awal.judulPin ?? 'Geser pin ke rumah Anda' }).addTo(this.peta);
                this.pin.on('dragend', () => {
                    const titik = this.pin.getLatLng();
                    this.pilih(titik.lat, titik.lng);
                });
            }

            if (this.jalur.radius) {
                this.gambarLingkaran();
            }
        },

        /** Mengisi lintang dan bujur dari titik yang dipilih, lalu menaruh pin di sana. */
        pilih(lintang, bujur) {
            if (!dalamBatas(lintang, bujur, this.batas)) {
                this.pesan = 'Titik itu di luar wilayah yang diterima. Pilih titik lain.';

                return;
            }

            this.pesan = '';
            this.letakkanPin(lintang, bujur);
            this.$wire.$set(this.jalur.lintang, lintang.toFixed(7), false);
            this.$wire.$set(this.jalur.bujur, bujur.toFixed(7), false);
        },

        /** Meminta lokasi perangkat lewat peramban. Pesan jelas ditampilkan jika izin ditolak atau lokasi tidak tersedia. */
        lokasiSaya() {
            if (!('geolocation' in navigator)) {
                this.pesan = `Peramban ini tidak dapat membaca lokasi. Ketuk peta di ${this.tujuan}.`;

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
                        this.pesan = `Lokasi terisi. Geser pin jika belum tepat di ${this.tujuan}.`;
                    }
                },
                (galat) => {
                    this.memuat = false;
                    this.pesan = galat.code === galat.PERMISSION_DENIED
                        ? `Izin lokasi ditolak. Izinkan lokasi di pengaturan peramban, atau ketuk peta di ${this.tujuan}.`
                        : `Lokasi belum dapat dibaca. Ketuk peta di ${this.tujuan}.`;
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
