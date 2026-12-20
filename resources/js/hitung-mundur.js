/**
 * Hitung mundur pesan "Coba lagi dalam N detik" (atau menit) yang datang dari server (Task 14.2, catatan 92).
 * Server hanya menulis sisa waktu pada saat respons dibuat, jadi angkanya diam sampai halaman dimuat ulang.
 * Di sini setiap teks yang cocok dihitung mundur di peramban tanpa permintaan ke server. Berlaku untuk halaman masuk,
 * Lupa Kata Sandi, dan pemeriksaan kata sandi saat ini (MasukAkun, BatasFormulirEmail, PeriksaKataSandiSaatIni),
 * juga untuk pesan sejenis yang ditambah kelak, asal bunyinya "Coba lagi dalam N detik" atau "N menit".
 */
const POLA = /^([\s\S]*?Coba lagi dalam )(\d+) (detik|menit)([\s\S]*)$/;

const SELESAI = 'Waktu tunggu selesai. Silakan coba lagi.';

/** Teks yang sedang dihitung mundur: node => { akhir (ms), awalan, akhiran, ditulis }. */
const aktif = new Map();

let penghitung = null;

/** Menulis sisa waktu sebagai "N menit" bila lebih dari satu menit, selain itu "N detik". */
function tulisSisa(sisaDetik) {
    return sisaDetik > 60 ? `${Math.ceil(sisaDetik / 60)} menit` : `${Math.max(sisaDetik, 1)} detik`;
}

/** Memperbarui semua teks yang sedang dihitung. Berhenti sendiri jika tidak ada lagi. */
function denyut() {
    const sekarang = Date.now();

    for (const [node, keadaan] of aktif) {
        if (!node.isConnected) {
            aktif.delete(node);
            continue;
        }

        const sisa = Math.ceil((keadaan.akhir - sekarang) / 1000);

        if (sisa <= 0) {
            keadaan.ditulis = SELESAI;
            node.nodeValue = SELESAI;
            aktif.delete(node);
            continue;
        }

        keadaan.ditulis = `${keadaan.awalan}${tulisSisa(sisa)}${keadaan.akhiran}`;

        if (node.nodeValue !== keadaan.ditulis) {
            node.nodeValue = keadaan.ditulis;
        }
    }

    if (aktif.size === 0 && penghitung !== null) {
        clearInterval(penghitung);
        penghitung = null;
    }
}

/** Mendaftarkan satu teks bila bunyinya cocok, atau mengulang hitungannya bila server menulis angka baru. */
function periksaTeks(node) {
    const keadaan = aktif.get(node);

    // Perubahan yang kita tulis sendiri diabaikan; perubahan dari Livewire (angka server) memulai hitungan baru.
    if (keadaan && node.nodeValue === keadaan.ditulis) {
        return;
    }

    const cocok = POLA.exec(node.nodeValue ?? '');

    if (!cocok) {
        aktif.delete(node);
        return;
    }

    const detik = Number(cocok[2]) * (cocok[3] === 'menit' ? 60 : 1);

    aktif.set(node, { akhir: Date.now() + detik * 1000, awalan: cocok[1], akhiran: cocok[4], ditulis: node.nodeValue });

    if (penghitung === null) {
        penghitung = setInterval(denyut, 1000);
    }
}

/** Memeriksa semua teks di dalam satu simpul. */
function periksaSimpul(simpul) {
    if (simpul.nodeType === Node.TEXT_NODE) {
        periksaTeks(simpul);
        return;
    }

    if (simpul.nodeType !== Node.ELEMENT_NODE || !simpul.textContent.includes('Coba lagi dalam')) {
        return;
    }

    const jalan = document.createTreeWalker(simpul, NodeFilter.SHOW_TEXT);

    while (jalan.nextNode()) {
        periksaTeks(jalan.currentNode);
    }
}

function mulai() {
    periksaSimpul(document.body);

    new MutationObserver((catatan) => {
        for (const satu of catatan) {
            if (satu.type === 'characterData') {
                periksaTeks(satu.target);
                continue;
            }

            satu.addedNodes.forEach(periksaSimpul);
        }
    }).observe(document.body, { childList: true, subtree: true, characterData: true });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mulai);
} else {
    mulai();
}
