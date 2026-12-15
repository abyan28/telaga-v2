<div class="mx-auto w-full max-w-md">
    <x-kartu class="kartu-kaca">
        <x-masuk.kepala />

        @if ($selesai)
            <h1 class="text-center text-xl font-bold text-tinta">Email Sudah Diganti</h1>
            <p class="mt-2 text-sm text-redup" role="status">Mulai sekarang, masuk dan terima email di {{ $emailBaru }}.</p>
            <x-tombol :href="route('login')" class="mt-6 w-full">Ke Halaman Masuk</x-tombol>
        @elseif (! $berlaku || $errors->has('token'))
            <h1 class="text-center text-xl font-bold text-tinta">Tautan Tidak Berlaku</h1>
            <p class="mt-2 text-sm text-redup" role="alert">{{ $errors->first('token') ?: \App\Actions\Sistem\KonfirmasiGantiEmail::TAUTAN_TIDAK_BERLAKU }}</p>
            <x-tombol jenis="kedua" :href="route('login')" class="mt-6 w-full">Ke Halaman Masuk</x-tombol>
        @else
            <h1 class="text-center text-xl font-bold text-tinta">Konfirmasi Email Baru</h1>
            <p class="mt-2 text-sm text-redup">Email akun Anda akan diganti menjadi <span class="font-semibold text-tinta">{{ $emailBaru }}</span>.</p>

            <form wire:submit="konfirmasi" class="mt-6">
                <x-tombol type="submit" target="konfirmasi" teks-memuat="Menyimpan..." class="w-full">Konfirmasi</x-tombol>
            </form>
        @endif
    </x-kartu>
</div>
