/**
 * Pesan validasi peramban berbahasa Indonesia (docs/ui-ux.md bagian 4).
 * Pemeriksaan di peramban hanya memudahkan pengguna. Server selalu memeriksa ulang.
 *
 * window.pesanBawaanPeramban(el) mengembalikan pesan untuk isian yang belum lolos pemeriksaan
 * bawaan peramban (wajib, jenis email, panjang, pola, rentang), atau '' jika lolos.
 * Dipakai komponen isian Blade dan isian Filament di panel staf.
 */

/** Mengubah 2027-03-05 menjadi 05/03/2027 agar mudah dibaca. */
function tanggalIndonesia(iso) {
    const bagian = String(iso).split('-');

    return bagian.length === 3 ? `${bagian[2]}/${bagian[1]}/${bagian[0]}` : iso;
}

/** Menulis angka batas sebagai Rupiah (Rp60.000) jika isiannya berawalan "Rp", selain itu angka biasa. */
function angkaBatas(el, nilai) {
    const awalan = el.closest('.fi-input-wrp')?.querySelector('.fi-input-wrp-label')?.textContent.trim();

    return awalan === 'Rp' ? `Rp${Number(nilai).toLocaleString('id-ID')}` : nilai;
}

window.pesanBawaanPeramban = function (el) {
    const v = el.validity;

    // Isian nominal rupiah Filament bertopeng uang (type text): batasnya diperiksa di isian.js.
    const nominal = window.pesanNominal?.(el) ?? '';

    if (nominal !== '') {
        return nominal;
    }

    if (v.valid) {
        return '';
    }

    const tanggal = ['date', 'month', 'week', 'time', 'datetime-local'].includes(el.type);

    if (v.valueMissing) {
        if (el.type === 'file') return 'Pilih berkas terlebih dahulu.';
        if (el.tagName === 'SELECT') return 'Pilih salah satu.';
        if (el.type === 'checkbox') return 'Centang kotak ini untuk melanjutkan.';

        return 'Wajib diisi.';
    }

    if (v.typeMismatch) {
        if (el.type === 'email') return 'Alamat email tidak valid. Contoh: nama@contoh.com';
        if (el.type === 'url') return 'Alamat situs tidak valid. Awali dengan https://';

        return 'Format isian belum sesuai.';
    }

    if (v.patternMismatch) return el.title || 'Format isian belum sesuai.';
    if (v.tooShort) return `Minimal ${el.minLength} karakter.`;
    if (v.tooLong) return `Maksimal ${el.maxLength} karakter.`;

    if (v.rangeUnderflow) {
        return tanggal ? `Tanggal tidak boleh sebelum ${tanggalIndonesia(el.min)}.` : `Nilai tidak boleh kurang dari ${angkaBatas(el, el.min)}.`;
    }

    if (v.rangeOverflow) {
        return tanggal ? `Tanggal tidak boleh setelah ${tanggalIndonesia(el.max)}.` : `Nilai tidak boleh lebih dari ${angkaBatas(el, el.max)}.`;
    }

    if (v.stepMismatch) return 'Nilai tidak sesuai kelipatan yang diizinkan.';
    if (v.badInput) return 'Isian tidak dapat dibaca. Periksa penulisannya.';

    return el.validationMessage;
};

/**
 * Isian yang ditolak peramban tanpa pesan sendiri (misalnya pilihan wajib Filament tanpa ValidasiPeramban)
 * mendapat pesan Indonesia, bukan pesan bawaan peramban seperti "Please select an item in the list.".
 * Isian yang sudah memasang pesan sendiri (validity.customError) dibiarkan. Pesan dilepas lagi saat isian berubah.
 */
document.addEventListener('invalid', (event) => {
    const isian = event.target;

    if (isian.validity.customError) {
        return;
    }

    isian.setCustomValidity(window.pesanBawaanPeramban(isian));
    isianBerpesanUmum.add(isian);
}, true);

/**
 * Isian yang pesannya dipasang penangan di atas. Dicatat di sini, bukan di atribut data, karena Livewire membuang
 * atribut yang tidak ada di HTML server saat isian dirender ulang (misalnya isian yang wajibnya berubah menurut
 * isian lain), sehingga pesan lama tertinggal dan menahan formulir yang sebenarnya sudah benar.
 */
const isianBerpesanUmum = new WeakSet();

/** Melepas pesan dari penangan di atas saat isian berubah, agar peramban memeriksa ulang dari awal. */
function lepasPesanUmum(event) {
    const isian = event.target;

    if (isian && isianBerpesanUmum.has(isian)) {
        isian.setCustomValidity('');
        isianBerpesanUmum.delete(isian);
    }
}

document.addEventListener('input', lepasPesanUmum, true);
document.addEventListener('change', lepasPesanUmum, true);

/**
 * Meminta setiap isian formulir memeriksa ulang dirinya tepat sebelum peramban memeriksa formulir.
 * Nilai yang diisi Livewire atau server (draf yang dibuka kembali, kode pos otomatis) tidak memicu
 * peristiwa input, sehingga pesan lama dapat tertinggal dan menahan formulir yang sebenarnya sudah benar.
 * Peristiwa click pada tombol kirim selalu terjadi sebelum pemeriksaan, termasuk saat Enter ditekan.
 */
document.addEventListener('click', (event) => {
    const tombol = event.target.closest?.('button, input');

    if (! tombol || tombol.type !== 'submit' || ! tombol.form) {
        return;
    }

    for (const isian of tombol.form.elements) {
        lepasPesanUmum({ target: isian });
        isian.dispatchEvent(new CustomEvent('periksa-ulang'));
    }
}, true);

/**
 * Isian yang tidak lolos pemeriksaan peramban tetapi berada di tab yang sedang tersembunyi (Pengaturan, Isi Halaman,
 * Task 11.8): tab itu dibuka lalu pesannya ditampilkan, supaya tombol Simpan tidak diam tanpa sebab.
 */
document.addEventListener(
    'invalid',
    (kejadian) => {
        const isian = kejadian.target;
        const panel = isian.closest?.('[role="tabpanel"]');

        if (!panel || isian.offsetParent !== null) {
            return;
        }

        // Peramban memberi peristiwa invalid ke setiap isian yang salah. Hanya isian pertama yang membuka tabnya;
        // jika tidak, tab-tab saling berebut dan layar berpindah bolak-balik tanpa menampilkan pesan.
        if (isian.form?.querySelector(':invalid') !== isian) {
            return;
        }

        const tombol = document.getElementById(panel.getAttribute('aria-labelledby') ?? '');

        if (tombol) {
            tombol.click();
            setTimeout(() => isian.reportValidity?.(), 80);
        }
    },
    true,
);
