<div class="mx-auto w-full max-w-md">
    <x-kartu>
        @if ($selesai)
            <h1 class="text-2xl font-bold text-tinta">Email sudah diganti</h1>
            <p class="mt-2 text-sm text-redup" role="status">Mulai sekarang, masuk dan terima email di {{ $emailBaru }}.</p>
            <x-tombol :href="route('login')" class="mt-6 w-full">Ke halaman masuk</x-tombol>
        @elseif (! $berlaku || $errors->has('token'))
            <h1 class="text-2xl font-bold text-tinta">Tautan tidak berlaku</h1>
            <p class="mt-2 text-sm text-redup" role="alert">{{ $errors->first('token') ?: \App\Actions\Sistem\KonfirmasiGantiEmail::TAUTAN_TIDAK_BERLAKU }}</p>
            <x-tombol jenis="kedua" :href="route('login')" class="mt-6 w-full">Ke halaman masuk</x-tombol>
        @else
            <h1 class="text-2xl font-bold text-tinta">Konfirmasi email baru</h1>
            <p class="mt-2 text-sm text-redup">Email akun Anda akan diganti menjadi <span class="font-semibold text-tinta">{{ $emailBaru }}</span>.</p>

            <form wire:submit="konfirmasi" class="mt-6">
                <x-tombol type="submit" target="konfirmasi" teks-memuat="Menyimpan..." class="w-full">Konfirmasi</x-tombol>
            </form>
        @endif
    </x-kartu>
</div>
