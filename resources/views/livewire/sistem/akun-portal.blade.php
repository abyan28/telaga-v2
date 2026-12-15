<div class="space-y-4">
    <x-kartu judul="Data Akun">
        <dl class="grid gap-3 text-sm">
            <div>
                <dt class="text-redup">Nama</dt>
                <dd class="font-semibold text-tinta">{{ $akun->nama }}</dd>
            </div>
            <div>
                <dt class="text-redup">Email</dt>
                <dd class="break-all font-medium text-tinta">{{ $akun->email }}</dd>
            </div>
            <div>
                <dt class="text-redup">Username</dt>
                <dd class="font-medium text-tinta">{{ $akun->username ?? 'Belum dibuat' }}</dd>
            </div>
            <div>
                <dt class="text-redup">Nomor HP</dt>
                <dd class="font-medium text-tinta">{{ $akun->no_hp ?? '-' }}</dd>
            </div>
        </dl>
        <p class="mt-4 text-xs text-redup">Nama dan nomor HP diubah oleh sekolah. Hubungi sekolah jika ada yang keliru.</p>
    </x-kartu>

    <x-kartu judul="Anak">
        @if ($daftarAnak === [])
            <p class="text-sm text-redup">Belum ada anak yang tertaut ke akun ini.</p>
        @else
            <ul class="divide-y divide-garis">
                @foreach ($daftarAnak as $anak)
                    <li class="flex items-center justify-between gap-3 py-2 text-sm first:pt-0 last:pb-0" wire:key="anak-{{ $anak['id'] }}">
                        <span class="truncate font-medium text-tinta">{{ $anak['nama'] }}</span>
                        <span class="shrink-0 text-redup">{{ $anak['kelas'] }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-kartu>

    <x-kartu judul="Keamanan">
        <div class="grid gap-2">
            <x-tombol jenis="kedua" wire:click="buka('ganti-username')" class="w-full justify-start">
                <x-heroicon-o-at-symbol class="size-5" /> Ganti Username
            </x-tombol>
            <x-tombol jenis="kedua" wire:click="buka('ganti-kata-sandi')" class="w-full justify-start">
                <x-heroicon-o-key class="size-5" /> Ganti Kata Sandi
            </x-tombol>
            <x-tombol jenis="kedua" wire:click="buka('ganti-email')" class="w-full justify-start">
                <x-heroicon-o-envelope class="size-5" /> Ganti Email
            </x-tombol>
            <x-tombol jenis="kedua" wire:click="buka('keluar-perangkat')" class="w-full justify-start">
                <x-heroicon-o-device-phone-mobile class="size-5" /> Keluar dari Semua Perangkat
            </x-tombol>
        </div>
    </x-kartu>

    <x-dialog id="ganti-username" judul="Ganti Username">
        <form wire:submit="gantiUsername" class="space-y-4">
            <p>Username dipakai untuk masuk selain email, dan tidak boleh kosong.</p>
            <div>
                <x-isian
                    nama="username"
                    label="Username"
                    wire:model.live.debounce.400ms="username"
                    autocomplete="username"
                    autocapitalize="none"
                    spellcheck="false"
                    :wajib="true"
                    :panjang-min="3"
                    :panjang-max="50"
                    pola="^[A-Za-z0-9._-]+$"
                    pesan-pola="Hanya huruf, angka, titik, garis bawah, dan tanda minus."
                    :galat="$errors->first('username.username')"
                />
                @php
                    // Galat simpan dan hasil pengecekan memakai kalimat yang sama; cukup satu yang tampil.
                    $galatUsername = $errors->first('username.username');
                    $sudahTertulis = $galatUsername !== '' && $galatUsername === \App\Actions\Sistem\UsernameAkun::pesan($statusUsername);
                @endphp
                <x-status-username :status="$sudahTertulis ? '' : $statusUsername" :awal="$akun->username" class="mt-1.5" />
            </div>
            <div class="flex flex-wrap justify-end gap-2">
                <x-tombol jenis="kedua" x-on:click="$dispatch('tutup-dialog', 'ganti-username')">Batal</x-tombol>
                <x-tombol type="submit" target="gantiUsername" teks-memuat="Menyimpan...">Simpan</x-tombol>
            </div>
        </form>
    </x-dialog>

    <x-dialog id="ganti-kata-sandi" judul="Ganti Kata Sandi">
        <form wire:submit="gantiKataSandi" class="space-y-4">
            <p>Perangkat lain yang masih masuk ke akun ini akan dikeluarkan.</p>
            <x-isian nama="kata_sandi_lama" label="Kata Sandi Lama" jenis="password" wire:model="kata_sandi_lama" autocomplete="current-password" :wajib="true" :panjang-max="255" :galat="$errors->first('sandi.kata_sandi_lama')" />
            <x-isian nama="kata_sandi" label="Kata Sandi Baru" jenis="password" wire:model="kata_sandi" autocomplete="new-password" petunjuk="Minimal 8 karakter." :wajib="true" :panjang-min="8" :panjang-max="255" :galat="$errors->first('sandi.kata_sandi')" />
            <x-isian nama="kata_sandi_confirmation" label="Ulangi Kata Sandi Baru" jenis="password" wire:model="kata_sandi_confirmation" autocomplete="new-password" :wajib="true" sama-dengan="isian-kata_sandi" pesan-sama="Kata sandi belum sama." :panjang-max="255" :galat="$errors->first('sandi.kata_sandi_confirmation')" />
            <div class="flex flex-wrap justify-end gap-2">
                <x-tombol jenis="kedua" x-on:click="$dispatch('tutup-dialog', 'ganti-kata-sandi')">Batal</x-tombol>
                <x-tombol type="submit" target="gantiKataSandi" teks-memuat="Menyimpan...">Ganti Kata Sandi</x-tombol>
            </div>
        </form>
    </x-dialog>

    <x-dialog id="ganti-email" judul="Ganti Email">
        <form wire:submit="gantiEmail" class="space-y-4">
            <p>Email baru berlaku setelah Anda menekan tautan konfirmasi yang kami kirim ke email baru. Sampai saat itu, email lama tetap dipakai.</p>
            <x-isian nama="email_baru" label="Email Baru" jenis="email" wire:model="email_baru" autocomplete="email" autocapitalize="none" spellcheck="false" :wajib="true" :panjang-max="255" :galat="$errors->first('email.email_baru')" />
            <x-isian nama="kata_sandi_email" label="Kata Sandi Saat Ini" jenis="password" wire:model="kata_sandi_email" autocomplete="current-password" :wajib="true" :panjang-max="255" :galat="$errors->first('email.kata_sandi')" />
            <div class="flex flex-wrap justify-end gap-2">
                <x-tombol jenis="kedua" x-on:click="$dispatch('tutup-dialog', 'ganti-email')">Batal</x-tombol>
                <x-tombol type="submit" target="gantiEmail" teks-memuat="Mengirim...">Kirim Tautan Konfirmasi</x-tombol>
            </div>
        </form>
    </x-dialog>

    <x-dialog id="keluar-perangkat" judul="Keluar dari Semua Perangkat">
        <form wire:submit="keluarDariPerangkatLain" class="space-y-4">
            <p>Semua perangkat lain yang masih masuk ke akun ini akan dikeluarkan, misalnya ponsel yang hilang. Perangkat ini tetap masuk.</p>
            <x-isian nama="kata_sandi_keluar" label="Kata Sandi Saat Ini" jenis="password" wire:model="kata_sandi_keluar" autocomplete="current-password" :wajib="true" :panjang-max="255" :galat="$errors->first('keluar.kata_sandi')" />
            <div class="flex flex-wrap justify-end gap-2">
                <x-tombol jenis="kedua" x-on:click="$dispatch('tutup-dialog', 'keluar-perangkat')">Batal</x-tombol>
                <x-tombol type="submit" jenis="bahaya" target="keluarDariPerangkatLain" teks-memuat="Memproses...">Keluarkan Perangkat Lain</x-tombol>
            </div>
        </form>
    </x-dialog>
</div>
