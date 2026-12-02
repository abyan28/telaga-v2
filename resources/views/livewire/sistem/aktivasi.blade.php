<div class="mx-auto w-full max-w-md">
    <x-kartu>
        @if (! $berlaku || $errors->has('token'))
            <h1 class="text-2xl font-bold text-tinta">Tautan tidak berlaku</h1>
            <p class="mt-2 text-sm text-redup" role="alert">{{ $errors->first('token') ?: \App\Actions\Sistem\AktifkanAkun::TAUTAN_TIDAK_BERLAKU }}</p>
            <x-tombol jenis="kedua" :href="route('login')" class="mt-6 w-full">Ke halaman masuk</x-tombol>
        @else
            <h1 class="text-2xl font-bold text-tinta">{{ $ulang ? 'Aktifkan kembali akun' : 'Aktifkan akun' }}</h1>
            <p class="mt-1 text-sm text-redup">{{ $nama }} · {{ $email }}</p>

            <form wire:submit="aktifkan" class="mt-6 space-y-4">
                <x-isian
                    nama="username"
                    label="Username (boleh dikosongkan)"
                    wire:model="username"
                    autocomplete="username"
                    autocapitalize="none"
                    spellcheck="false"
                    petunjuk="Dipakai untuk masuk selain email. 3–50 karakter: huruf, angka, titik, garis bawah, atau tanda minus."
                />

                <x-isian
                    nama="kata_sandi"
                    :label="$ulang && $punyaKataSandi ? 'Kata sandi baru (boleh dikosongkan)' : 'Kata sandi'"
                    jenis="password"
                    wire:model="kata_sandi"
                    autocomplete="new-password"
                    :petunjuk="$ulang && $punyaKataSandi ? 'Kosongkan untuk tetap memakai kata sandi lama. Minimal 8 karakter.' : 'Minimal 8 karakter.'"
                    :wajib="! ($ulang && $punyaKataSandi)"
                />
                <x-isian nama="kata_sandi_confirmation" label="Ulangi kata sandi" jenis="password" wire:model="kata_sandi_confirmation" autocomplete="new-password" />

                <x-tombol type="submit" target="aktifkan" teks-memuat="Menyimpan..." class="w-full">{{ $ulang ? 'Aktifkan kembali dan masuk' : 'Aktifkan dan masuk' }}</x-tombol>
            </form>
        @endif
    </x-kartu>
</div>
