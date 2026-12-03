<div class="mx-auto w-full max-w-md">
    <x-kartu class="kartu-kaca">
        <h1 class="text-2xl font-bold text-tinta">Buat Kata Sandi Baru</h1>
        <p class="mt-1 text-sm text-redup">Untuk akun {{ $email }}. Setelah disimpan, perangkat lain yang masih masuk ke akun ini akan dikeluarkan.</p>

        @error('token')
            <p class="mt-4 rounded-kontrol bg-bahaya-muda px-4 py-3 text-sm text-tinta" role="alert">{{ $message }}</p>
            <x-tombol jenis="kedua" :href="route('lupa-kata-sandi')" class="mt-4 w-full">Minta Tautan Baru</x-tombol>
        @else
            <form wire:submit="simpan" class="mt-6 space-y-4">
                <x-isian nama="kata_sandi" label="Kata Sandi Baru" jenis="password" wire:model="kata_sandi" autocomplete="new-password" petunjuk="Minimal 8 karakter." :panjang-min="8" :panjang-max="255" wajib autofocus />
                <x-isian nama="kata_sandi_confirmation" label="Ulangi Kata Sandi Baru" jenis="password" wire:model="kata_sandi_confirmation" autocomplete="new-password" sama-dengan="isian-kata_sandi" pesan-sama="Kata sandi belum sama." :panjang-max="255" wajib />

                <x-tombol type="submit" target="simpan" teks-memuat="Menyimpan..." class="w-full">Simpan dan Masuk</x-tombol>
            </form>
        @enderror
    </x-kartu>
</div>
