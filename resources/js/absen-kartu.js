/**
 * Layar absen kartu NFC (spec 13.3). Membaca kartu lewat Web NFC (hanya Chrome Android lewat HTTPS), menjaga layar
 * tetap menyala, dan memberi tahu pegawai lewat bip dan suara perempuan berbahasa Indonesia. Aturan absen sepenuhnya di
 * server (CatatAbsenKartu); berkas ini hanya membaca kartu, menampilkan hasil, dan mengatur waktu tampil.
 */

/** Lama kartu yang sama diabaikan setelah profil hilang, dalam milidetik, agar kartu yang masih menempel tidak terbaca ulang. */
export const JEDA_KARTU_SAMA = 3000;

/**
 * Apakah peramban punya pembaca NFC. `pembaca` dapat diganti saat dites.
 */
export function adaNfc(pembaca = window.NDEFReader) {
    return typeof pembaca === 'function';
}

/**
 * Mulai membaca kartu terus-menerus. `saatKartu` menerima nomor seri (teks) tiap kartu terbaca, dan `saatGalat` menerima
 * kode galat. Mengembalikan fungsi untuk berhenti.
 */
export async function bacaKartu(saatKartu, saatGalat, pembaca = window.NDEFReader) {
    const pengendali = new AbortController();
    const baca = new pembaca();

    baca.onreading = (kejadian) => saatKartu(String(kejadian.serialNumber ?? ''));
    baca.onreadingerror = () => saatGalat('kartu-tidak-terbaca');

    await baca.scan({ signal: pengendali.signal });

    return () => pengendali.abort();
}

/**
 * Membaca satu kartu lalu berhenti (tombol Pindai Kartu di formulir Daftarkan Kartu). Menolak bila tidak terbaca dalam
 * `batas` milidetik.
 */
export function bacaSatuKartu(pembaca = window.NDEFReader, batas = 20000) {
    return new Promise((selesai, gagal) => {
        const pengendali = new AbortController();
        const timer = setTimeout(() => {
            pengendali.abort();
            gagal(new Error('Kartu tidak terbaca. Coba lagi.'));
        }, batas);
        const baca = new pembaca();

        baca.onreading = (kejadian) => {
            clearTimeout(timer);
            pengendali.abort();
            selesai(String(kejadian.serialNumber ?? ''));
        };
        baca.onreadingerror = () => {
            clearTimeout(timer);
            pengendali.abort();
            gagal(new Error('Kartu tidak terbaca dengan baik. Coba lagi.'));
        };
        baca.scan({ signal: pengendali.signal }).catch((galat) => {
            clearTimeout(timer);
            gagal(galat);
        });
    });
}

/**
 * Memutar bip pendek: dua nada naik untuk berhasil, satu nada rendah panjang untuk ditolak.
 */
export function bip(berhasil, konteks) {
    if (! konteks) {
        return;
    }

    const nada = berhasil ? [[880, 0, 0.12], [1175, 0.16, 0.14]] : [[220, 0, 0.45]];

    nada.forEach(([frekuensi, mulai, lama]) => {
        const osilator = konteks.createOscillator();
        const penguat = konteks.createGain();
        const awal = konteks.currentTime + mulai;

        osilator.type = berhasil ? 'sine' : 'square';
        osilator.frequency.value = frekuensi;
        penguat.gain.setValueAtTime(0.0001, awal);
        penguat.gain.exponentialRampToValueAtTime(0.25, awal + 0.01);
        penguat.gain.exponentialRampToValueAtTime(0.0001, awal + lama);
        osilator.connect(penguat).connect(konteks.destination);
        osilator.start(awal);
        osilator.stop(awal + lama + 0.02);
    });
}

/**
 * Mengucapkan kalimat dengan suara Indonesia, memilih suara perempuan bila ada. Diam bila peramban tidak mendukung.
 */
export function ucapkan(kalimat) {
    if (! kalimat || ! ('speechSynthesis' in window)) {
        return;
    }

    const suara = window.speechSynthesis.getVoices().filter((s) => s.lang && s.lang.toLowerCase().replace('_', '-').startsWith('id'));
    const perempuan = suara.find((s) => /female|perempuan|wanita|damayanti|gadis|google/i.test(s.name)) ?? suara[0];
    const ucapan = new SpeechSynthesisUtterance(kalimat);

    ucapan.lang = 'id-ID';
    ucapan.rate = 0.95;

    if (perempuan) {
        ucapan.voice = perempuan;
    }

    window.speechSynthesis.cancel();
    window.speechSynthesis.speak(ucapan);
}

/**
 * Komponen Alpine layar absen kartu. `konfigurasi`: waktuServer (ms), lamaProfil (detik), ringkasan, namaSekolah.
 */
export function layarAbsenKartu(konfigurasi) {
    return {
        keadaan: 'belum',
        galat: '',
        jam: '--.--',
        tanggal: '',
        hasil: null,
        fotoUrl: null,
        sisaProfil: 0,
        lamaProfil: konfigurasi.lamaProfil ?? 5,
        ringkasan: konfigurasi.ringkasan ?? { sudah: 0, dari: 0 },
        pendaftaran: null,
        suaraAktif: localStorage.getItem('telaga.suara') !== 'mati',
        layarDijaga: false,
        layarPenuhAktif: false,
        galatLayarPenuh: '',
        selisihWaktu: konfigurasi.waktuServer - Date.now(),
        konteksSuara: null,
        berhenti: null,
        wakeLock: null,
        terakhir: { nomor: null, sampai: 0 },
        timer: {},
        sibuk: false,
        wire: null,
        pendaftaranDiucapkan: null,

        /** Memulai jam dan pemeriksaan berkala. */
        init() {
            // $wire diambil di sini: dari dalam tombol di <template x-if> ia terikat ke elemen yang kelak dilepas dari halaman.
            this.wire = this.$wire;
            this.detakJam();
            this.timer.jam = setInterval(() => this.detakJam(), 1000);
            this.timer.status = setInterval(() => this.periksaStatus(), 4000);
            this.timer.ringkasan = setInterval(() => this.muatRingkasan(), 60000);
            document.addEventListener('visibilitychange', () => this.jagaLayar());
            document.addEventListener('fullscreenchange', () => { this.layarPenuhAktif = !! document.fullscreenElement; });

            if (! adaNfc()) {
                this.keadaan = 'tidak-didukung';
            }

        },

        /** Menghentikan semua timer saat halaman ditinggalkan (Alpine memanggil destroy). */
        destroy() {
            Object.values(this.timer).forEach((t) => clearInterval(t));
            clearTimeout(this.timer.profil);
            this.berhenti?.();
            this.wakeLock?.release?.();

            if (document.fullscreenElement) {
                document.exitFullscreen().catch(() => {});
            }
        },

        /** Waktu sekarang menurut jam server. */
        sekarang() {
            return new Date(Date.now() + this.selisihWaktu);
        },

        /** Memperbarui jam dan tanggal. */
        detakJam() {
            const waktu = this.sekarang();

            this.jam = waktu.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false }).replace(':', '.');
            this.tanggal = waktu.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        },

        /** Tombol Mulai: izin NFC dan suara hanya dapat diminta lewat sentuhan pengguna. */
        async mulai() {
            this.galat = '';

            try {
                this.konteksSuara = new (window.AudioContext || window.webkitAudioContext)();
                this.konteksSuara.resume().catch(() => {});
            } catch (e) {
                this.konteksSuara = null;
            }

            try {
                this.berhenti = await bacaKartu((nomor) => this.kartuTerbaca(nomor), (kode) => this.galatBaca(kode));
                this.keadaan = 'siap';
                await this.jagaLayar();
                this.periksaStatus();
            } catch (e) {
                this.keadaan = 'galat';
                this.galat = e?.name === 'NotAllowedError'
                    ? 'Izin NFC ditolak. Izinkan NFC untuk situs ini di pengaturan Chrome, lalu muat ulang halaman.'
                    : 'Pembaca NFC tidak dapat dinyalakan. Pastikan NFC menyala di pengaturan HP, lalu coba lagi.';
            }
        },

        /** Tombol Layar penuh: masuk atau keluar layar penuh (bilah URL hilang). Alasan penolakan dicatat agar tampil di layar. */
        layarPenuh() {
            const akar = document.documentElement;

            this.galatLayarPenuh = '';

            if (document.fullscreenElement) {
                this.layarPenuhAktif = false;
                document.exitFullscreen().catch(() => {});

                return;
            }

            if (! akar.requestFullscreen) {
                this.galatLayarPenuh = 'Peramban ini tidak mendukung layar penuh.';

                return;
            }

            this.layarPenuhAktif = true;
            akar.requestFullscreen({ navigationUI: 'hide' }).catch((e) => {
                this.layarPenuhAktif = false;
                this.galatLayarPenuh = `Layar penuh ditolak (${e?.name ?? 'galat'}).`;
            });
        },

        /** Menjaga layar tetap menyala, dan dipasang ulang saat tab kembali tampil. */
        async jagaLayar() {
            if (this.keadaan === 'belum' || ! ('wakeLock' in navigator) || document.visibilityState !== 'visible') {
                return;
            }

            try {
                this.wakeLock = await navigator.wakeLock.request('screen');
                this.layarDijaga = true;
                this.wakeLock.addEventListener('release', () => { this.layarDijaga = false; });
            } catch (e) {
                this.layarDijaga = false;
            }
        },

        /** Kartu tidak terbaca dengan baik oleh pembaca. */
        galatBaca() {
            this.tampilkan({ hasil: 'ditolak', pesan: 'Kartu tidak terbaca dengan baik. Tempelkan sekali lagi.', suara: 'Maaf, kartu tidak terbaca dengan baik. Tempelkan sekali lagi.', lencana: [] });
        },

        /** Kartu terbaca: abaikan bila kartu yang sama masih menempel, selain itu kirim ke server. */
        async kartuTerbaca(nomor) {
            const sekarang = Date.now();

            if (this.sibuk || (nomor === this.terakhir.nomor && sekarang < this.terakhir.sampai)) {
                return;
            }

            this.sibuk = true;
            this.terakhir = { nomor, sampai: sekarang + (this.lamaProfil * 1000) + JEDA_KARTU_SAMA };

            try {
                const hasil = await this.wire.catatKartu(nomor);

                this.tampilkan(hasil);
                this.muatRingkasan();
            } catch (e) {
                this.tampilkan({ hasil: 'ditolak', pesan: 'Kartu tidak dapat diproses. Coba lagi sebentar.', suara: 'Maaf, kartu tidak dapat diproses.', lencana: [] });
            } finally {
                this.sibuk = false;
            }
        },

        /** Menampilkan profil hasil tap, memutar bip dan suara, lalu kembali ke layar siap. */
        tampilkan(hasil) {
            clearTimeout(this.timer.profil);
            this.hasil = hasil;
            this.fotoUrl = hasil.fotoUrl ?? null;
            this.keadaan = 'profil';
            this.sisaProfil = this.lamaProfil;
            this.timer.hitung = setInterval(() => { this.sisaProfil = Math.max(0, this.sisaProfil - 1); }, 1000);

            if (this.suaraAktif) {
                bip(hasil.hasil !== 'ditolak', this.konteksSuara);
                setTimeout(() => ucapkan(hasil.suara), 350);
            }

            this.timer.profil = setTimeout(() => {
                clearInterval(this.timer.hitung);
                this.hasil = null;
                this.keadaan = 'siap';
                this.periksaStatus();
            }, this.lamaProfil * 1000);
        },

        /** Denyut ke server dan pemeriksaan permintaan pendaftaran kartu. */
        async periksaStatus() {
            if (this.keadaan === 'belum' || this.keadaan === 'tidak-didukung') {
                return;
            }

            try {
                const status = await this.wire.status();

                this.selisihWaktu = status.waktu - Date.now();
                this.lamaProfil = status.lamaProfil;
                this.pendaftaran = status.pendaftaran;

                if (this.pendaftaran && this.pendaftaranDiucapkan !== this.pendaftaran.token) {
                    this.pendaftaranDiucapkan = this.pendaftaran.token;

                    if (this.suaraAktif) {
                        ucapkan(this.pendaftaran.suara);
                    }
                }
            } catch (e) {
                // Sambungan terputus sebentar; pemeriksaan berikutnya mencoba lagi.
            }
        },

        /** Memuat ulang ringkasan kehadiran hari ini. */
        async muatRingkasan() {
            try {
                this.ringkasan = await this.wire.ringkasan();
            } catch (e) {
                // Ringkasan hanya hiasan; biarkan nilai terakhir.
            }
        },

        /** Menyalakan atau mematikan bip dan suara, diingat di perangkat ini. */
        ubahSuara() {
            this.suaraAktif = ! this.suaraAktif;
            localStorage.setItem('telaga.suara', this.suaraAktif ? 'hidup' : 'mati');
        },

        /** Persentase kemajuan "sudah Masuk". */
        get persen() {
            return this.ringkasan.dari > 0 ? Math.round((this.ringkasan.sudah / this.ringkasan.dari) * 100) : 0;
        },

        /** Keliling cincin hitung mundur yang masih tersisa. */
        get cincin() {
            return 390 * (this.lamaProfil > 0 ? this.sisaProfil / this.lamaProfil : 0);
        },
    };
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('layarAbsenKartu', layarAbsenKartu);
});

window.TelagaNfc = { adaNfc, bacaSatuKartu };
