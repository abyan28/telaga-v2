<div class="mx-auto w-full max-w-md">
    <x-kartu class="kartu-kaca">
        <x-masuk.kepala />

        <h1 class="text-center text-xl font-bold text-tinta">Daftar PPDB</h1>

        @if ($periode === null)
            <div class="mt-4 space-y-2" role="status">
                <p class="font-semibold text-tinta">Pendaftaran belum dibuka.</p>
                <p class="text-sm text-redup">Pantau situs sekolah untuk jadwal pendaftaran berikutnya.</p>
            </div>

            <x-tombol jenis="kedua" :href="\App\Support\AlamatSitus::urlLanding()" class="mt-6 w-full">Kembali ke Halaman Depan</x-tombol>
        @elseif ($sudahPunyaAkun)
            <div class="mt-4 space-y-2" role="status">
                <p class="font-semibold text-tinta">Email ini sudah punya akun. Silakan masuk.</p>
                <p class="text-sm text-redup">Jika lupa kata sandinya, minta tautan baru lewat Lupa Kata Sandi.</p>
            </div>

            <x-tombol :href="route('login')" class="mt-6 w-full">Masuk</x-tombol>
            <x-tombol jenis="kedua" :href="route('lupa-kata-sandi')" class="mt-3 w-full">Lupa Kata Sandi</x-tombol>
        @elseif ($terkirim)
            <div class="mt-4 space-y-2" role="status">
                <p class="font-semibold text-tinta">Silakan cek email Anda.</p>
                <p class="text-sm text-redup">Kami sudah mengirim petunjuk berikutnya ke email itu. Ikuti tautannya untuk membuat kata sandi, lalu isi formulir pendaftaran anak. Periksa juga folder spam.</p>
            </div>

            <x-tombol jenis="kedua" :href="route('login')" class="mt-6 w-full">Ke Halaman Masuk</x-tombol>
        @else
            <form wire:submit="kirim" class="mt-6 space-y-4">
                <x-isian nama="nama" label="Nama Lengkap Orang Tua" wire:model="nama" autocomplete="name" :panjang-max="100" wajib autofocus />

                <x-isian nama="email" label="Email" jenis="email" wire:model="email" autocomplete="email" autocapitalize="none" spellcheck="false" :panjang-max="255" wajib petunjuk="Tautan untuk membuat kata sandi dikirim ke email ini." />

                <x-isian.no-hp wire:model="no_hp" wajib />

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
