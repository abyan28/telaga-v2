<div class="mx-auto w-full max-w-md">
    <x-kartu class="kartu-kaca">
        <h1 class="text-2xl font-bold text-tinta">Daftar PPDB</h1>

        @if ($periode === null)
            <div class="mt-4 space-y-2" role="status">
                <p class="font-semibold text-tinta">Pendaftaran belum dibuka.</p>
                <p class="text-sm text-redup">Pantau halaman depan sekolah untuk jadwal pendaftaran berikutnya.</p>
            </div>

            <x-tombol jenis="kedua" :href="url('/')" class="mt-6 w-full">Kembali ke Halaman Depan</x-tombol>
        @elseif ($terkirim)
            <div class="mt-4 space-y-2" role="status">
                <p class="font-semibold text-tinta">Silakan cek email Anda.</p>
                <p class="text-sm text-redup">Kami sudah mengirim petunjuk berikutnya ke email itu. Ikuti tautannya untuk membuat kata sandi, lalu isi formulir pendaftaran anak. Periksa juga folder spam.</p>
            </div>

            <x-tombol jenis="kedua" :href="route('login')" class="mt-6 w-full">Ke Halaman Masuk</x-tombol>
        @else
            <p class="mt-1 text-sm text-redup">{{ $periode->nama() }}. Buat akun orang tua dulu, lalu isi formulir pendaftaran anak setelah masuk.</p>

            <ul class="mt-4 space-y-1 text-sm text-redup">
                <li>{{ $syaratUsia }}</li>
                @if ($periode->tanggal_tutup)
                    <li>Pendaftaran ditutup {{ $periode->tanggal_tutup->translatedFormat('j F Y') }}.</li>
                @endif
                <li>Siapkan: {{ $periode->dokumenWajib->pluck('nama')->implode(', ') }}.</li>
            </ul>

            <form wire:submit="kirim" class="mt-6 space-y-4">
                <x-isian nama="nama" label="Nama lengkap orang tua" wire:model="nama" autocomplete="name" :panjang-max="100" wajib autofocus />

                <x-isian nama="email" label="Email" jenis="email" wire:model="email" autocomplete="email" autocapitalize="none" spellcheck="false" :panjang-max="255" wajib petunjuk="Tautan untuk membuat kata sandi dikirim ke email ini." />

                <x-turnstile />

                <x-tombol type="submit" target="kirim" teks-memuat="Mengirim..." class="w-full">Daftar</x-tombol>
            </form>

            <p class="mt-4 text-sm text-redup">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center font-semibold text-utama-teks hover:underline">Masuk</a>
            </p>
        @endif
    </x-kartu>
</div>
