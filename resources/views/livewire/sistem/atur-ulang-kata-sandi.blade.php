<div class="mx-auto w-full max-w-md">
    <x-kartu class="kartu-kaca">
        <x-masuk.kepala />

        <h1 class="text-center text-xl font-bold text-tinta">Buat Kata Sandi Baru</h1>
        @if (! $berlaku || $errors->has('token'))
            {{-- Tautan salah, sudah dipakai, atau kedaluwarsa: ditolak sejak dibuka, tanpa formulir. --}}
            <p class="mt-4 rounded-kontrol bg-bahaya-muda px-4 py-3 text-sm text-tinta" role="alert">{{ $errors->first('token') ?: \App\Actions\Sistem\AturUlangKataSandi::TAUTAN_TIDAK_BERLAKU }}</p>
            <x-tombol jenis="kedua" :href="route('lupa-kata-sandi')" class="mt-4 w-full">Minta Tautan Baru</x-tombol>
        @else
            <p class="mt-1 text-center text-sm text-redup">Untuk akun {{ $email }}. Setelah disimpan, perangkat lain yang masih masuk ke akun ini akan dikeluarkan.</p>

            <form wire:submit="simpan" class="mt-6 space-y-4">
                <x-isian nama="kata_sandi" label="Kata Sandi Baru" jenis="password" wire:model="kata_sandi" autocomplete="new-password" petunjuk="Minimal 8 karakter." :panjang-min="8" :panjang-max="255" wajib autofocus />
                <x-isian nama="kata_sandi_confirmation" label="Ulangi Kata Sandi Baru" jenis="password" wire:model="kata_sandi_confirmation" autocomplete="new-password" sama-dengan="isian-kata_sandi" pesan-sama="Kata sandi belum sama." :panjang-max="255" wajib />

                <x-tombol type="submit" target="simpan" teks-memuat="Menyimpan..." class="w-full">Simpan dan Masuk</x-tombol>
            </form>
        @endif
    </x-kartu>
</div>
