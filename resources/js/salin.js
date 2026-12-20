/**
 * Penyalin papan klip yang berjalan juga di HTTP biasa (Task 14.2, catatan 134). Peramban hanya menyediakan
 * `navigator.clipboard` di halaman HTTPS atau localhost, sedangkan lingkungan lokal memakai `http://telaga.test`.
 * Bila tidak tersedia, objek penggantinya dipasang dengan cara cadangan (kotak teks sementara dan `execCommand`),
 * sehingga semua tombol salin (tautan aktivasi, kolom `copyable` Filament) tetap memanggil `writeText` seperti biasa.
 */
function salinCadangan(teks) {
    const kotak = document.createElement('textarea');
    kotak.value = teks;
    kotak.setAttribute('readonly', '');
    kotak.style.cssText = 'position: fixed; top: 0; left: 0; width: 1px; height: 1px; padding: 0; border: 0; opacity: 0;';
    document.body.appendChild(kotak);

    const fokusAwal = document.activeElement;
    kotak.focus({ preventScroll: true });
    kotak.select();
    kotak.setSelectionRange(0, teks.length);

    let berhasil = false;

    try {
        berhasil = document.execCommand('copy');
    } catch (galat) {
        berhasil = false;
    }

    kotak.remove();
    fokusAwal?.focus?.({ preventScroll: true });

    return berhasil;
}

if (!navigator.clipboard) {
    Object.defineProperty(navigator, 'clipboard', {
        configurable: true,
        value: {
            writeText: (teks) => new Promise((selesai, gagal) => {
                if (salinCadangan(String(teks))) {
                    selesai();
                } else {
                    gagal(new Error('Gagal menyalin ke papan klip.'));
                }
            }),
        },
    });
}
