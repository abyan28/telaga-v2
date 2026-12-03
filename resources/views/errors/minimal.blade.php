{{--
    Kerangka semua halaman galat (menggantikan errors::minimal bawaan Laravel). Judul dan keterangan berbahasa Indonesia
    dipilih menurut kode galat. Gaya ditulis langsung di sini tanpa Vite, agar halaman 500 tetap tampil walau aset rusak.
--}}
@php
    $kode = trim($__env->yieldContent('code'));

    [$judul, $keterangan] = match ($kode) {
        '401' => ['Perlu masuk', 'Silakan masuk dulu untuk membuka halaman ini.'],
        '402' => ['Pembayaran diperlukan', 'Halaman ini belum dapat dibuka.'],
        '403' => ['Akses ditolak', 'Akun Anda tidak punya izin untuk membuka halaman ini. Hubungi Admin sekolah jika Anda merasa seharusnya boleh.'],
        '404' => ['Halaman tidak ditemukan', 'Alamatnya mungkin salah ketik, atau datanya sudah tidak ada atau tidak dapat Anda lihat.'],
        '419' => ['Sesi berakhir', 'Halaman terlalu lama dibiarkan terbuka. Muat ulang halaman, lalu coba lagi.'],
        '429' => ['Terlalu banyak permintaan', 'Tunggu sebentar, lalu coba lagi.'],
        '503' => ['Sedang dalam perawatan', 'Sistem sedang diperbarui. Silakan coba lagi beberapa saat lagi.'],
        default => ['Terjadi kesalahan', 'Ada masalah di server. Coba lagi beberapa saat lagi. Jika terus terjadi, beri tahu Admin sekolah.'],
    };
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $judul }} · TELAGA</title>
        <link rel="icon" href="{{ asset('images/logo-ra.png') }}">
        <script>
            // Mengikuti pilihan mode di panel (kunci yang sama dengan sakelar mode), atau setelan perangkat.
            (function () {
                var mode = localStorage.getItem('filament:theme:mode');
                var gelap = mode === 'dark' || ((mode === null || mode === 'system') && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', gelap);
            })();
        </script>
        <style>
            :root { --latar: #FAF7F1; --permukaan: #FFFFFF; --garis: #E4DDCF; --tinta: #1E2B28; --redup: #56605C; --utama: #0E6B63; --di-utama: #FFFFFF; --muda: #DDEFEA; }
            .dark { --latar: #121816; --permukaan: #1A2220; --garis: #2F3B38; --tinta: #EAF0EE; --redup: #A7B3AF; --utama: #5CC2B5; --di-utama: #121816; --muda: #173A35; }
            * { box-sizing: border-box; }
            body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: var(--latar); color: var(--tinta); font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; line-height: 1.5; }
            main { width: 100%; max-width: 440px; background: var(--permukaan); border: 1px solid var(--garis); border-radius: 14px; padding: 32px 28px; text-align: center; box-shadow: 0 1px 2px rgba(0, 0, 0, .04); }
            img { display: block; width: 48px; height: 48px; margin: 0 auto; }
            .kode { display: inline-block; margin-top: 16px; padding: 2px 10px; border-radius: 999px; background: var(--muda); color: var(--utama); font-size: 13px; font-weight: 600; font-variant-numeric: tabular-nums; }
            h1 { margin: 12px 0 8px; font-size: 20px; font-weight: 700; }
            p { margin: 0; color: var(--redup); font-size: 14px; }
            .tombol { display: flex; flex-wrap: wrap; gap: 8px; justify-content: center; margin-top: 24px; }
            a, button { display: inline-flex; align-items: center; min-height: 40px; padding: 0 16px; border-radius: 8px; font: inherit; font-size: 14px; font-weight: 600; text-decoration: none; cursor: pointer; transition: transform .15s ease, opacity .15s ease, background-color .15s ease; }
            a { background: var(--utama); color: var(--di-utama); border: 1px solid var(--utama); }
            button { background: transparent; color: var(--tinta); border: 1px solid var(--garis); }
            a:hover { opacity: .9; }
            button:hover { background: var(--latar); }
            a:active, button:active { transform: scale(.97); }
            a:focus-visible, button:focus-visible { outline: 2px solid var(--utama); outline-offset: 2px; }
            @media (prefers-reduced-motion: reduce) { a, button { transition: none; } a:active, button:active { transform: none; } }
        </style>
    </head>
    <body>
        <main>
            <img src="{{ asset('images/logo-ra.png') }}" alt="Logo RA Al Kautsar">
            <div class="kode">Galat {{ $kode }}</div>
            <h1>{{ $judul }}</h1>
            <p>{{ $keterangan }}</p>
            <div class="tombol">
                <button type="button" onclick="history.back()">Kembali</button>
                <a href="{{ url('/') }}">Kembali ke halaman awal</a>
            </div>
        </main>
    </body>
</html>
