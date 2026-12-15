/**
 * Sesi yang sudah habis membuat permintaan Livewire ditolak dengan status 419. Tanpa penanganan ini peramban
 * memunculkan dialog bawaan berbahasa Inggris ("This page has expired."). Pengguna diarahkan ke halaman masuk,
 * yang menampilkan pesan berbahasa Indonesia lewat ?sesi=berakhir.
 */
function pasang() {
    window.Livewire.hook('request', ({ fail }) => {
        fail(({ status, preventDefault }) => {
            if (status !== 419) {
                return;
            }

            preventDefault();
            window.location.assign('/login?sesi=berakhir');
        });
    });
}

if (window.Livewire) {
    pasang();
} else {
    document.addEventListener('livewire:init', pasang);
}
