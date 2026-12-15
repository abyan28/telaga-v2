<div class="mx-auto w-full max-w-md">
    <x-kartu class="kartu-kaca">
        <x-masuk.kepala />

        @if (! $berlaku || $errors->has('token'))
            <h1 class="text-center text-xl font-bold text-tinta">Tautan Tidak Berlaku</h1>
            <p class="mt-2 text-center text-sm text-redup" role="alert">{{ $errors->first('token') ?: \App\Actions\Sistem\AktifkanAkun::TAUTAN_TIDAK_BERLAKU }}</p>
            <x-tombol jenis="kedua" :href="route('login')" class="mt-6 w-full">Ke Halaman Masuk</x-tombol>
        @else
            <h1 class="text-center text-xl font-bold text-tinta">{{ $ulang ? 'Aktifkan Kembali Akun' : 'Aktifkan Akun' }}</h1>
            <p class="mt-1 text-center text-sm text-redup">{{ $nama }} · {{ $email }}</p>

            <form wire:submit="aktifkan" class="mt-6 space-y-4">
                <div>
                    {{-- Ketersediaan dicek ke server setiap kali berhenti mengetik (400 ms). --}}
                    <x-isian
                        nama="username"
                        label="Username"
                        wire:model.live.debounce.400ms="username"
                        autocomplete="username"
                        autocapitalize="none"
                        spellcheck="false"
                        :panjang-min="3"
                        :panjang-max="50"
                        pola="^[A-Za-z0-9._-]+$"
                        pesan-pola="Hanya huruf, angka, titik, garis bawah, dan tanda minus."
                        petunjuk="Dibuat dari email Anda. Boleh diganti, dan dipakai untuk masuk selain email."
                    />
                    <x-status-username :status="$statusUsername" :awal="$usernameAwal" class="mt-1.5" />
                </div>

                <x-isian
                    nama="kata_sandi"
                    :label="$ulang && $punyaKataSandi ? 'Kata Sandi Baru (Boleh Dikosongkan)' : 'Kata Sandi'"
                    jenis="password"
                    wire:model="kata_sandi"
                    autocomplete="new-password"
                    :petunjuk="$ulang && $punyaKataSandi ? 'Kosongkan untuk tetap memakai kata sandi lama. Minimal 8 karakter.' : 'Minimal 8 karakter.'"
                    :wajib="! ($ulang && $punyaKataSandi)"
                    :panjang-min="8"
                    :panjang-max="255"
                />
                <x-isian
                    nama="kata_sandi_confirmation"
                    label="Ulangi Kata Sandi"
                    jenis="password"
                    wire:model="kata_sandi_confirmation"
                    autocomplete="new-password"
                    sama-dengan="isian-kata_sandi"
                    pesan-sama="Kata sandi belum sama."
                    :panjang-max="255"
                />

                <x-tombol type="submit" target="aktifkan" teks-memuat="Menyimpan..." class="w-full">{{ $ulang ? 'Aktifkan Kembali dan Masuk' : 'Aktifkan dan Masuk' }}</x-tombol>
            </form>
        @endif
    </x-kartu>
</div>
