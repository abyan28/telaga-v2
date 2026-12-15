<div class="mx-auto w-full max-w-md">
    <x-kartu class="kartu-kaca">
        <x-masuk.kepala />

        <h1 class="text-center text-xl font-bold text-tinta">Masuk</h1>

        @if (request()->query('sesi') === 'berakhir')
            <p class="mt-4 rounded-kontrol bg-permukaan-2 px-4 py-3 text-sm text-tinta" role="status">Sesi Anda telah berakhir. Silakan masuk kembali.</p>
        @endif

        @if (session('pesan'))
            <p class="mt-4 rounded-kontrol bg-permukaan-2 px-4 py-3 text-sm text-tinta" role="status">{{ session('pesan') }}</p>
        @endif

        @if ($aktivasiUlangTerkirim)
            <div class="mt-6 space-y-2" role="status">
                <p class="font-semibold text-tinta">Silakan cek email Anda.</p>
                <p class="text-sm text-redup">Tautan untuk mengaktifkan kembali akun berlaku 24 jam. Periksa juga folder spam.</p>
            </div>
        @elseif ($tawarkanAktivasiUlang)
            <form wire:submit="mintaAktivasiUlang" class="mt-6 space-y-4">
                <p class="text-sm text-tinta">
                    Akun Anda sedang nonaktif karena tidak ada lagi anak yang bersekolah di sini.
                    Kami dapat mengirim tautan ke email Anda untuk mengaktifkannya kembali.
                </p>

                <x-turnstile />

                @error('batas')
                    <p class="text-sm text-bahaya" role="alert">{{ $message }}</p>
                @enderror

                <x-tombol type="submit" target="mintaAktivasiUlang" class="w-full">Kirim Tautan Aktivasi Ulang</x-tombol>
            </form>
        @else
            <form wire:submit="masuk" class="mt-6 space-y-4">
                <x-isian nama="identitas" label="Email atau Username" wire:model="identitas" autocomplete="username" autocapitalize="none" spellcheck="false" :panjang-max="255" wajib autofocus />
                <x-isian nama="kata_sandi" label="Kata Sandi" jenis="password" wire:model="kata_sandi" autocomplete="current-password" :panjang-max="255" wajib />

                <div class="flex items-center justify-between gap-3">
                    <label class="flex min-h-11 items-center gap-2 text-sm text-tinta">
                        <input type="checkbox" wire:model="ingat" class="size-5 rounded border-garis text-utama focus:ring-utama-teks">
                        Ingat Saya
                    </label>

                    <a href="{{ route('lupa-kata-sandi') }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-utama-teks hover:underline">Lupa Kata Sandi?</a>
                </div>

                <x-tombol type="submit" target="masuk" teks-memuat="Memeriksa..." class="w-full">Masuk</x-tombol>
            </form>
        @endif
    </x-kartu>
</div>
