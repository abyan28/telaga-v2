<div class="mx-auto w-full max-w-md">
    <x-kartu class="kartu-kaca">
        <x-masuk.kepala />

        <h1 class="text-center text-xl font-bold text-tinta">Lupa Kata Sandi</h1>

        @if ($terkirim)
            <div class="mt-4 space-y-2" role="status">
                <p class="font-semibold text-tinta">Silakan cek email Anda.</p>
                <p class="text-sm break-words text-redup">Petunjuk sudah dikirim ke {{ $email }}. Periksa juga folder spam.</p>
            </div>

            <x-tombol jenis="kedua" :href="route('login')" class="mt-6 w-full">Kembali ke Halaman Masuk</x-tombol>
        @else
            <form wire:submit="kirim" class="mt-6 space-y-4">
                <x-isian nama="email" label="Email" jenis="email" wire:model="email" autocomplete="email" autocapitalize="none" spellcheck="false" :panjang-max="255" wajib autofocus />

                <x-turnstile />

                <x-tombol type="submit" target="kirim" teks-memuat="Mengirim..." class="w-full">Kirim Tautan</x-tombol>
            </form>

            <a href="{{ route('login') }}" class="mt-4 inline-flex min-h-11 items-center text-sm font-semibold text-utama-teks hover:underline">Kembali ke Halaman Masuk</a>
        @endif
    </x-kartu>
</div>
